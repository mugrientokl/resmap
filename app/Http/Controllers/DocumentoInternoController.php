<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\DetalleVenta;
use App\Models\GuiaDespacho;
use App\Models\InventarioMovimiento;
use App\Models\NotaCredito;
use App\Models\Producto;
use App\Models\ReservaInventario;
use App\Models\Venta;
use App\Rules\CorreoConDominio;
use App\Rules\RutChileno;
use App\Services\ResumenInternoVentaPdf;
use App\Support\ConfiguracionSistema;
use App\Support\Rut;
use App\Support\TextoPersona;
use App\Support\ZonasAtencion;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DocumentoInternoController extends Controller
{
    private const TRASLADOS = [
        'venta' => 'Operación constituye venta',
        'interno' => 'Traslado interno entre bodegas',
        'otro' => 'Otros traslados no venta',
    ];

    private const MOTIVOS = [
        1 => 'Anula documento de referencia (devolución total)',
        2 => 'Corrige texto del documento de referencia',
        3 => 'Corrige montos',
    ];

    public function guias(Request $request): View
    {
        $datos = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'estado' => ['nullable', Rule::in(['pendiente', 'facturada', 'anulada', 'no_facturable'])],
            'rut' => ['nullable', 'string', 'max:20'],
        ]);
        $guias = GuiaDespacho::query()
            ->when(! empty($datos['desde']), fn (Builder $q) => $q->whereDate('fecha', '>=', $datos['desde']))
            ->when(! empty($datos['hasta']), fn (Builder $q) => $q->whereDate('fecha', '<=', $datos['hasta']))
            ->when(! empty($datos['estado']), fn (Builder $q) => $q->where('estado', $datos['estado']))
            ->when(! empty($datos['rut']), fn (Builder $q) => $q->where('cliente_rut', Rut::normalizar($datos['rut'])))
            ->orderByDesc('fecha')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('reportes.guias', [
            'guias' => $guias,
            'traslados' => self::TRASLADOS,
            'zonasGuia' => ZonasAtencion::disponibles(),
            'actividadesGuia' => config('services.cotizaciones.actividades_emisor'),
        ]);
    }

    public function notas(): View
    {
        return view('reportes.notas-credito', [
            'notas' => NotaCredito::query()->with('venta')->orderByDesc('fecha')->orderByDesc('id')->paginate(20),
            'motivos' => self::MOTIVOS,
        ]);
    }

    public function buscarVenta(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'busqueda' => ['required', Rule::in(['venta', 'folio'])],
            'numero' => ['required', 'integer', 'min:1'],
            'tipo_documento' => ['nullable', Rule::in(['Boleta Electrónica', 'Factura Electrónica'])],
        ]);
        $query = Venta::completadas()->with('cliente');
        if ($datos['busqueda'] === 'venta') {
            $query->where('id_venta', $datos['numero']);
        } else {
            $query->where('folio_sii', $datos['numero'])
                ->when(! empty($datos['tipo_documento']), fn (Builder $q) => $q->where('tipo_documento', $datos['tipo_documento']));
        }
        $ventas = $query->limit(2)->get();
        if ($ventas->count() !== 1) {
            throw ValidationException::withMessages([
                'numero' => $ventas->isEmpty() ? 'No se encontró la venta.' : 'El folio coincide con varias ventas; busca por número interno.',
            ]);
        }
        $venta = $ventas->first();

        return response()->json([
            'id' => $venta->id_venta,
            'tipo_documento' => $venta->tipo_documento,
            'folio' => $venta->folio_sii,
            'cliente' => $venta->nombreClienteVisual(),
            'total' => (float) $venta->total,
            'saldo' => max(0, round((float) $venta->total - (float) NotaCredito::where('venta_id', $venta->id_venta)->sum('total'), 2)),
            'anulada' => NotaCredito::where('venta_id', $venta->id_venta)->where('motivo', 1)->exists(),
        ]);
    }

    public function emitirNota(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'clave_idempotencia' => ['required', 'uuid'],
            'venta_id' => ['required', 'integer'],
            'motivo' => ['required', 'integer', Rule::in([1, 2, 3])],
            'texto' => ['required_if:motivo,2', 'nullable', 'string', 'max:2000'],
            'monto' => ['required_if:motivo,3', 'nullable', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);
        $huella = hash('sha256', json_encode([
            (int) $datos['venta_id'], (int) $datos['motivo'],
            $datos['texto'] ?? null, $datos['monto'] ?? null,
        ], JSON_THROW_ON_ERROR));

        try {
            $nota = DB::transaction(function () use ($request, $datos, $huella): NotaCredito {
                $existente = NotaCredito::where('clave_idempotencia', $datos['clave_idempotencia'])->first();
                if ($existente !== null) {
                    abort_unless($existente->user_id === $request->user()->id && hash_equals($existente->huella, $huella), 409, 'La clave de esta operación ya se usó con otros datos. Actualiza la página antes de intentar nuevamente.');

                    return $existente;
                }
                $venta = Venta::completadas()->whereKey($datos['venta_id'])->lockForUpdate()->firstOrFail();
                $venta->load(['detalles.producto', 'cliente']);
                $notas = NotaCredito::where('venta_id', $venta->id_venta)->get();
                if ($venta->anulada_at !== null || $notas->contains('motivo', 1)) {
                    throw ValidationException::withMessages(['venta_id' => 'Esta venta ya fue anulada.']);
                }
                $saldo = round((float) $venta->total - (float) $notas->sum('total'), 2);
                $motivo = (int) $datos['motivo'];
                $total = $motivo === 1 ? $saldo : ($motivo === 3 ? (float) $datos['monto'] : 0.0);
                if ($total < 0 || $total > $saldo) {
                    throw ValidationException::withMessages(['monto' => 'El monto supera el saldo disponible de la venta.']);
                }
                $netoRestante = round((float) $venta->neto - (float) $notas->sum('neto'), 2);
                $ivaRestante = round((float) $venta->iva - (float) $notas->sum('iva'), 2);
                $agotaSaldo = $motivo === 1 || ($total > 0 && $total === $saldo);
                $neto = 0.0;
                $iva = 0.0;
                if ($agotaSaldo) {
                    $neto = $netoRestante;
                    $iva = $ivaRestante;
                } elseif ($total > 0 && (float) $venta->total > 0) {
                    $neto = min($netoRestante, round($total * (float) $venta->neto / (float) $venta->total, 2));
                    if (round((float) $venta->neto + (float) $venta->iva, 2) === round((float) $venta->total, 2)) {
                        $neto = max($neto, round($total - $ivaRestante, 2));
                        $iva = round($total - $neto, 2);
                    } else {
                        $iva = min($ivaRestante, round($total * (float) $venta->iva / (float) $venta->total, 2), round($total - $neto, 2));
                    }
                }
                if ($neto < 0 || $iva < 0 || round($neto + $iva, 2) > $total) {
                    throw ValidationException::withMessages(['monto' => 'No es posible distribuir este monto entre neto e IVA.']);
                }
                if ($motivo === 1) {
                    $this->reintegrarStock($venta, $request->user()->id);
                    GuiaDespacho::where('venta_id', $venta->id_venta)->update(['estado' => 'anulada']);
                    $venta->update(['anulada_at' => now()]);
                }

                return NotaCredito::create([
                    'clave_idempotencia' => $datos['clave_idempotencia'], 'huella' => $huella,
                    'venta_id' => $venta->id_venta, 'user_id' => $request->user()->id, 'fecha' => now(),
                    'motivo' => $motivo, 'texto' => $motivo === 2 ? $datos['texto'] : null,
                    'datos_documento' => [
                        'tipo_referencia' => $venta->tipo_documento,
                        'folio' => $venta->folio_sii, 'fecha_referencia' => $venta->fecha->format('d/m/Y'),
                        'cliente' => $venta->nombreClienteVisual(),
                        'rut' => $venta->snapshotDatosCliente()['rut'] ?? null,
                        'datos_cliente' => $venta->snapshotDatosCliente(),
                        'detalles' => $venta->detalles->map(fn (DetalleVenta $d): array => [
                            'descripcion' => $d->descripcion ?: ($d->producto?->nombre ?? 'Producto eliminado'),
                            'cantidad' => $d->cantidad, 'precio_unitario' => $d->precio_unitario, 'subtotal' => $d->subtotal,
                        ])->all(),
                    ],
                    'neto' => $neto, 'iva' => $iva, 'total' => $total,
                ]);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $nota = NotaCredito::where('clave_idempotencia', $datos['clave_idempotencia'])
                ->where('user_id', $request->user()->id)->where('venta_id', $datos['venta_id'])->first();
            if ($nota === null) {
                throw $exception;
            }
            abort_unless(hash_equals($nota->huella, $huella), 409, 'La clave de esta operación ya se usó con otros datos. Actualiza la página antes de intentar nuevamente.');
        }

        return response()->json(['pdf' => route('reportes.notas.pdf', $nota)], 201);
    }

    public function emitirGuia(Request $request): JsonResponse
    {
        if (is_string($request->input('rut'))) {
            $request->merge(['rut' => Rut::normalizar($request->input('rut'))]);
        }
        foreach (['nombre', 'razon_social', 'giro', 'contacto', 'cargo'] as $campo) {
            if (is_string($request->input($campo))) {
                $request->merge([$campo => TextoPersona::normalizar($request->input($campo))]);
            }
        }
        $datos = $request->validate([
            'clave_idempotencia' => ['required', 'uuid'],
            'tipo_traslado' => ['required', Rule::in(array_keys(self::TRASLADOS))],
            'rut' => ['required', 'string', 'max:20', new RutChileno],
            'nombre' => ['required', ...TextoPersona::reglas(50)],
            'razon_social' => ['nullable', ...TextoPersona::reglas(50)],
            'giro' => ['required', ...TextoPersona::reglas(100)],
            'contacto' => ['required', ...TextoPersona::reglas(25)],
            'cargo' => ['nullable', ...TextoPersona::reglas(25)],
            'correo' => ['required', 'email', new CorreoConDominio, 'max:255'],
            'telefono' => ['required', 'string', 'regex:/^\\+56[2-9][0-9]{8}$/'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'region' => ['required', 'string', 'max:100'],
            'comuna' => ['required', 'string', 'max:100'],
            'ciudad' => ['required', 'string', 'max:100'],
            'acteco_emisor' => ['required', Rule::in(array_keys(config('services.cotizaciones.actividades_emisor')))],
            'tipo_venta' => ['required', Rule::in(['del_giro'])],
            'tipo_compra' => ['required', Rule::in(['del_giro'])],
            'forma_pago' => ['required', Rule::in(['Contado', 'Crédito'])],
            'numero_oc' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{1,20}$/'],
            'detalles' => ['required', 'array', 'min:1', 'max:200'],
            'detalles.*.id_producto' => ['required', 'integer', 'distinct', 'exists:productos,id_producto'],
            'detalles.*.cantidad' => ['required', 'integer', 'min:1', 'max:9999'],
        ]);
        ZonasAtencion::validar($datos, ['region', 'comuna', 'ciudad']);
        $datosHuella = $datos;
        unset($datosHuella['clave_idempotencia']);
        $datosHuella['detalles'] = collect($datosHuella['detalles'])->sortBy('id_producto')->values()->all();
        $huella = hash('sha256', json_encode($datosHuella, JSON_THROW_ON_ERROR));

        try {
            $guia = DB::transaction(function () use ($request, $datos, $huella): GuiaDespacho {
                $existente = GuiaDespacho::where('clave_idempotencia', $datos['clave_idempotencia'])->first();
                if ($existente !== null) {
                    abort_unless($existente->user_id === $request->user()->id && hash_equals($existente->huella, $huella), 409, 'La clave de esta operación ya se usó con otros datos. Actualiza la página antes de intentar nuevamente.');

                    return $existente;
                }
                $cliente = Cliente::query()->firstOrCreate(['rut' => $datos['rut']], [
                    'nombre' => $datos['nombre'], 'razon_social' => $datos['razon_social'] ?? null,
                    'giro' => $datos['giro'], 'contacto' => $datos['contacto'],
                    'correo' => $datos['correo'], 'telefono' => $datos['telefono'], 'direccion' => $datos['direccion'] ?? null,
                    'region' => $datos['region'], 'comuna' => $datos['comuna'], 'ciudad' => $datos['ciudad'],
                ]);
                $detalles = collect($datos['detalles'])->sortBy('id_producto');
                $calculados = [];
                $total = 0.0;
                foreach ($detalles as $detalle) {
                    $producto = Producto::whereKey($detalle['id_producto'])->lockForUpdate()->firstOrFail();
                    if (! $producto->activo) {
                        throw ValidationException::withMessages(['detalles' => 'No se puede incluir un producto inactivo.']);
                    }
                    $cantidad = (int) $detalle['cantidad'];
                    if ($datos['tipo_traslado'] === 'venta') {
                        $reservado = ReservaInventario::where('producto_id', $producto->id_producto)
                            ->where('estado', 'activa')->where('expira_at', '>', now())->sum('cantidad');
                        if ($cantidad > (int) $producto->stock - (int) $reservado) {
                            throw ValidationException::withMessages(['detalles' => "Stock insuficiente para {$producto->nombre}."]);
                        }
                    }
                    $precio = $producto->precioVigente();
                    if ($precio < 0) {
                        throw ValidationException::withMessages(['detalles' => "El precio de {$producto->nombre} no es válido."]);
                    }
                    $subtotal = round($precio * $cantidad, 2);
                    $total += $subtotal;
                    $calculados[] = compact('producto', 'cantidad', 'precio', 'subtotal');
                }
                if ($total > 99999999.99) {
                    throw ValidationException::withMessages(['detalles' => 'El total supera el máximo permitido para una venta.']);
                }
                $neto = round($total / ConfiguracionSistema::factorIva(), 2);
                $snapshot = collect($datos)->only(['rut', 'nombre', 'razon_social', 'giro', 'contacto', 'cargo', 'correo', 'telefono', 'direccion', 'region', 'comuna', 'ciudad'])->all();
                $resumen = collect($datos)->only(['acteco_emisor', 'tipo_venta', 'tipo_compra', 'forma_pago', 'numero_oc'])->all() + $snapshot;
                $resumen['giro_emisor'] = config('services.cotizaciones.actividades_emisor')[$datos['acteco_emisor']];
                $guia = GuiaDespacho::create([
                    'clave_idempotencia' => $datos['clave_idempotencia'], 'huella' => $huella, 'user_id' => $request->user()->id,
                    'cliente_id' => $cliente->id_cliente, 'cliente_rut' => $datos['rut'], 'fecha' => now(), 'tipo_traslado' => $datos['tipo_traslado'],
                    'estado' => $datos['tipo_traslado'] === 'venta' ? 'pendiente' : 'no_facturable',
                    'datos_cliente' => $snapshot, 'datos_resumen' => $resumen,
                    'neto' => $neto, 'iva' => round($total - $neto, 2), 'total' => $total,
                ]);
                foreach ($calculados as $item) {
                    $producto = $item['producto'];
                    $guia->detalles()->create([
                        'producto_id' => $producto->id_producto, 'descripcion' => $producto->nombre,
                        'codigo' => $producto->codigo_origen ?: $producto->codigo_barra,
                        'cantidad' => $item['cantidad'], 'precio_unitario' => $item['precio'], 'subtotal' => $item['subtotal'],
                    ]);
                    if ($datos['tipo_traslado'] === 'venta') {
                        $anterior = (int) $producto->stock;
                        $producto->decrement('stock', $item['cantidad']);
                        InventarioMovimiento::create([
                            'id_producto' => $producto->id_producto, 'user_id' => $request->user()->id,
                            'tipo' => 'venta', 'cantidad' => -$item['cantidad'], 'stock_anterior' => $anterior,
                            'stock_nuevo' => $anterior - $item['cantidad'], 'motivo' => 'Salida por guía de despacho interna',
                            'fecha_evento' => now(), 'guia_despacho_id' => $guia->id,
                        ]);
                    }
                }

                return $guia;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $guia = GuiaDespacho::where('clave_idempotencia', $datos['clave_idempotencia'])
                ->where('user_id', $request->user()->id)->first();
            if ($guia === null) {
                throw $exception;
            }
            abort_unless(hash_equals($guia->huella, $huella), 409, 'La clave de esta operación ya se usó con otros datos. Actualiza la página antes de intentar nuevamente.');
        }

        return response()->json(['pdf' => route('guias.pdf', $guia)], 201);
    }

    public function pendientes(Request $request): JsonResponse
    {
        if (is_string($request->input('rut'))) {
            $request->merge(['rut' => Rut::normalizar($request->input('rut'))]);
        }
        $datos = $request->validate(['rut' => ['required', 'string', new RutChileno]]);
        $cliente = Cliente::where('rut', $datos['rut'])->firstOrFail();
        $guias = GuiaDespacho::where('cliente_rut', $datos['rut'])->where('estado', 'pendiente')
            ->orderBy('fecha')->orderBy('id')->get();

        return response()->json([
            'cliente' => $cliente->snapshotDatos(),
            'guias' => $guias->map(fn (GuiaDespacho $guia): array => [
                'id' => $guia->id, 'fecha' => $guia->fecha->format('Y-m-d'), 'total' => (float) $guia->total,
                'vencida' => now()->greaterThan($this->limiteFacturacion($guia->fecha)),
            ]),
        ]);
    }

    private function limiteFacturacion(Carbon $fecha): Carbon
    {
        return $fecha->copy()->startOfMonth()->addMonth()->day(10)->endOfDay();
    }

    public function facturarGuias(Request $request, ResumenInternoVentaPdf $resumenPdf): JsonResponse
    {
        if (is_string($request->input('rut'))) {
            $request->merge(['rut' => Rut::normalizar($request->input('rut'))]);
        }
        $datos = $request->validate([
            'clave_idempotencia' => ['required', 'uuid'],
            'rut' => ['required', 'string', new RutChileno],
            'guias' => ['required', 'array', 'min:1', 'max:200'],
            'guias.*' => ['required', 'integer', 'distinct'],
        ]);
        $idsHuella = array_map('intval', $datos['guias']);
        sort($idsHuella);
        $huella = hash('sha256', json_encode([$datos['rut'], $idsHuella], JSON_THROW_ON_ERROR));
        try {
            $venta = DB::transaction(function () use ($request, $datos, $huella, $resumenPdf): Venta {
                $existente = Venta::where('clave_idempotencia', $datos['clave_idempotencia'])->first();
                if ($existente !== null) {
                    abort_unless($existente->user_id === $request->user()->id
                        && hash_equals($existente->datos_resumen['huella_facturacion_guias'] ?? '', $huella), 409, 'La clave de esta operación ya se usó con otros datos. Actualiza la página antes de intentar nuevamente.');

                    return $existente;
                }
                $cliente = Cliente::where('rut', $datos['rut'])->firstOrFail();
                $guias = GuiaDespacho::whereIn('id', $datos['guias'])->orderBy('id')->lockForUpdate()->get();
                if ($guias->count() !== count($datos['guias'])) {
                    throw ValidationException::withMessages(['guias' => 'Una o más guías no existen.']);
                }
                $periodos = $guias->map(fn (GuiaDespacho $g): string => $g->fecha->format('Y-m'))->unique();
                foreach ($guias as $guia) {
                    if ($guia->cliente_rut !== $datos['rut'] || $guia->estado !== 'pendiente' || $guia->tipo_traslado !== 'venta') {
                        throw ValidationException::withMessages(['guias' => 'Solo se pueden facturar guías de venta pendientes del cliente indicado.']);
                    }
                    if ($guia->fecha->isFuture() || now()->greaterThan($this->limiteFacturacion($guia->fecha))) {
                        throw ValidationException::withMessages(['guias' => 'Una o más guías están fuera del plazo de facturación.']);
                    }
                }
                if ($periodos->count() !== 1) {
                    throw ValidationException::withMessages(['guias' => 'Selecciona guías de un mismo mes.']);
                }
                $total = round((float) $guias->sum('total'), 2);
                $neto = round((float) $guias->sum('neto'), 2);
                $iva = round((float) $guias->sum('iva'), 2);
                if ($total > 99999999.99) {
                    throw ValidationException::withMessages(['guias' => 'El total supera el máximo permitido para una venta.']);
                }
                $primera = $guias->first();
                $resumen = $primera->datos_resumen;
                $resumen['forma_pago'] = 'Crédito';
                $resumen['huella_facturacion_guias'] = $huella;
                $resumen['guias_referencia'] = $guias->map(fn (GuiaDespacho $g): array => [
                    'numero' => $g->id, 'fecha' => $g->fecha->format('d/m/Y'),
                ])->all();
                $venta = Venta::create([
                    'clave_idempotencia' => $datos['clave_idempotencia'], 'fecha' => now(),
                    'tipo_documento' => 'Factura Electrónica', 'folio_sii' => null,
                    'neto' => $neto, 'iva' => $iva, 'total' => $total,
                    'medio_pago' => null, 'estado_sii' => 'Pendiente', 'estado_venta' => 'confirmada',
                    'estado_pago' => 'pendiente', 'estado_facturacion' => 'pendiente', 'estado_entrega' => 'entregada',
                    'stock_descontado_at' => now(), 'user_id' => $request->user()->id,
                    'id_cliente' => $cliente->id_cliente, 'datos_cliente' => $primera->datos_cliente,
                    'contacto' => $primera->datos_cliente['contacto'] ?? null, 'datos_resumen' => $resumen,
                ]);
                $guias->load('detalles');
                if ($guias->contains(fn (GuiaDespacho $guia): bool => $guia->detalles->isEmpty()
                    || $guia->detalles->contains(fn ($detalle): bool => $detalle->producto_id === null))) {
                    throw ValidationException::withMessages(['guias' => 'No se puede facturar una guía cuyo producto fue eliminado.']);
                }
                foreach ($guias as $guia) {
                    foreach ($guia->detalles as $detalle) {
                        DetalleVenta::create([
                            'id_venta' => $venta->id_venta, 'id_producto' => $detalle->producto_id,
                            'descripcion' => $detalle->descripcion, 'cantidad' => $detalle->cantidad,
                            'precio_unitario' => $detalle->precio_unitario, 'subtotal' => $detalle->subtotal,
                        ]);
                    }
                    InventarioMovimiento::where('guia_despacho_id', $guia->id)->update(['id_venta' => $venta->id_venta]);
                    $guia->update(['venta_id' => $venta->id_venta, 'estado' => 'facturada']);
                }
                $venta->update(['resumen_interno_pdf' => base64_encode($resumenPdf->generar($venta))]);

                return $venta;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $venta = Venta::where('clave_idempotencia', $datos['clave_idempotencia'])
                ->where('user_id', $request->user()->id)->first();
            if ($venta === null || empty($venta->datos_resumen['guias_referencia'])) {
                throw $exception;
            }
            abort_unless(hash_equals($venta->datos_resumen['huella_facturacion_guias'] ?? '', $huella), 409, 'La clave de esta operación ya se usó con otros datos. Actualiza la página antes de intentar nuevamente.');
        }

        return response()->json(['pdf' => route('reportes.ventas.resumen', $venta->id_venta)], 201);
    }

    public function pdfGuia(Request $request, GuiaDespacho $guia): Response
    {
        abort_unless($request->user()->tienePermiso('reportes.ver') || (
            $guia->user_id === $request->user()->id
            && $request->user()->tienePermiso('productos.ver')
            && $request->user()->tienePermiso('ventas.crear')
        ), 403);
        $guia->load('detalles');

        return Pdf::loadView('reportes.documento-interno-pdf', [
            'titulo' => 'Guía de despacho', 'numero' => $guia->id, 'fecha' => $guia->fecha,
            'cliente' => $guia->datos_cliente, 'detalles' => $guia->detalles,
            'referencia' => self::TRASLADOS[$guia->tipo_traslado], 'texto' => null,
            'datosResumen' => $guia->datos_resumen, 'estado' => $guia->estado,
            'logo' => ConfiguracionSistema::logoDataUri(),
            'neto' => $guia->neto, 'iva' => $guia->iva, 'total' => $guia->total,
        ])->setPaper('a4')->download('guia-interna-'.$guia->id.'.pdf');
    }

    public function pdfNota(NotaCredito $nota): Response
    {
        $datos = $nota->datos_documento;

        return Pdf::loadView('reportes.documento-interno-pdf', [
            'titulo' => 'Nota de crédito', 'numero' => $nota->id, 'fecha' => $nota->fecha,
            'cliente' => ($datos['datos_cliente'] ?? []) + ['nombre' => $datos['cliente'], 'rut' => $datos['rut']],
            'detalles' => collect($datos['detalles'])->map(fn (array $d): object => (object) $d),
            'referencia' => self::MOTIVOS[$nota->motivo], 'folioReferencia' => $datos['folio'] ?: $nota->venta_id, 'texto' => $nota->texto,
            'datosResumen' => [], 'estado' => null, 'logo' => ConfiguracionSistema::logoDataUri(),
            'neto' => $nota->neto, 'iva' => $nota->iva, 'total' => $nota->total,
        ])->setPaper('a4')->download('nota-credito-interna-'.$nota->id.'.pdf');
    }

    private function reintegrarStock(Venta $venta, int $userId): void
    {
        if ($venta->detalles->isEmpty()) {
            throw ValidationException::withMessages(['venta_id' => 'No se puede anular la venta porque no tiene detalles registrados.']);
        }
        if (GuiaDespacho::where('venta_id', $venta->id_venta)
            ->whereHas('detalles', fn (Builder $query) => $query->whereNull('producto_id'))->exists()) {
            throw ValidationException::withMessages(['venta_id' => 'No se puede reintegrar el stock porque un producto de la guía fue eliminado.']);
        }
        $salidas = InventarioMovimiento::where('id_venta', $venta->id_venta)
            ->where('tipo', 'venta')->where('cantidad', '<', 0)
            ->orderBy('id_producto')->get()->groupBy('id_producto');
        $esperadas = $venta->detalles->whereNotNull('id_producto')
            ->groupBy('id_producto')->map(fn ($items): int => (int) $items->sum('cantidad'));

        foreach ($esperadas as $productoId => $cantidad) {
            if (! $salidas->has($productoId) || -(int) $salidas[$productoId]->sum('cantidad') !== $cantidad) {
                throw ValidationException::withMessages(['venta_id' => 'No se puede reintegrar el stock: las salidas registradas no coinciden con la venta.']);
            }
        }
        if ($salidas->count() !== $esperadas->count()) {
            throw ValidationException::withMessages(['venta_id' => 'No se puede reintegrar el stock: hay salidas sin detalle correspondiente.']);
        }
        foreach ($esperadas->sortKeys() as $productoId => $cantidad) {
            $producto = Producto::whereKey($productoId)->lockForUpdate()->firstOrFail();
            $anterior = (int) $producto->stock;
            if ($anterior > 2147483647 - $cantidad) {
                throw ValidationException::withMessages(['venta_id' => 'El stock resultante excede el máximo permitido.']);
            }
            $producto->increment('stock', $cantidad);
            InventarioMovimiento::create([
                'id_producto' => $productoId, 'user_id' => $userId, 'tipo' => 'ingreso',
                'cantidad' => $cantidad, 'stock_anterior' => $anterior, 'stock_nuevo' => $anterior + $cantidad,
                'motivo' => 'Devolución por anulación de venta', 'fecha_evento' => now(), 'id_venta' => $venta->id_venta,
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\DetalleVenta;
use App\Models\InventarioMovimiento;
use App\Models\Producto;
use App\Models\ReservaInventario;
use App\Models\SolicitudWeb;
use App\Models\Venta;
use App\Rules\CorreoConDominio;
use App\Rules\RutChileno;
use App\Support\ConfiguracionSistema;
use App\Support\Rut;
use App\Support\TelefonoChileno;
use App\Support\TextoPersona;
use App\Support\ZonasAtencion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PosServicioController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'rut' => Rut::normalizar((string) $request->input('rut')),
            'nombre_cliente' => TextoPersona::normalizar($request->input('nombre_cliente')),
            'contacto' => TextoPersona::normalizar($request->input('contacto')),
        ]);
        if (is_string($request->input('telefono_cliente'))) {
            $request->merge(['telefono_cliente' => TelefonoChileno::normalizar($request->input('telefono_cliente'))]);
        }

        $conDatosCliente = $request->boolean('con_datos_cliente');
        $datos = $request->validate([
            'con_datos_cliente' => ['required', 'boolean'],
            'tipo_servicio' => ['required', 'string', 'in:Mantención,Reparación,Soldadura'],
            'descripcion_servicio' => ['required', 'string', 'min:10', 'max:3000'],
            'precio_servicio' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'medio_pago' => ['required', 'string', 'in:Efectivo,Transferencia,Tarjeta,Otro'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'repuestos' => ['nullable', 'array', 'max:100'],
            'repuestos.*.id_producto' => ['required', 'integer', 'distinct', 'exists:productos,id_producto'],
            'repuestos.*.cantidad' => ['required', 'integer', 'min:1', 'max:99999'],
            'tipo_cliente' => [$conDatosCliente ? 'required' : 'nullable', 'in:Persona,Empresa'],
            'rut' => [$conDatosCliente ? 'required' : 'nullable', 'string', 'max:20', new RutChileno],
            'nombre_cliente' => [$conDatosCliente ? 'required' : 'nullable', 'string', 'max:255'],
            'contacto' => [$conDatosCliente ? 'required' : 'nullable', 'string', 'max:255'],
            'cargo' => ['nullable', 'string', 'max:255'],
            'giro_cliente' => [
                Rule::requiredIf($conDatosCliente && $request->input('tipo_cliente') === 'Empresa'),
                'nullable',
                'string',
                'max:255',
            ],
            'correo_cliente' => [$conDatosCliente ? 'required' : 'nullable', 'email', new CorreoConDominio, 'max:255'],
            'telefono_cliente' => ['nullable', 'string', 'regex:/^\+56[2-9][0-9]{8}$/'],
            'direccion_cliente' => ['nullable', 'string', 'max:255'],
            'region_cliente' => ['nullable', 'string', 'max:100'],
            'comuna_cliente' => ['nullable', 'string', 'max:100'],
            'ciudad_cliente' => ['nullable', 'string', 'max:100'],
        ]);

        $claveIdempotencia = $request->header('Idempotency-Key');
        if ($claveIdempotencia !== null && ! Str::isUuid($claveIdempotencia)) {
            throw ValidationException::withMessages(['idempotency_key' => 'La clave de idempotencia no es válida.']);
        }
        if ($claveIdempotencia !== null) {
            $ventaExistente = Venta::query()
                ->where('clave_idempotencia', $claveIdempotencia)
                ->where('user_id', $request->user()->id)
                ->with('cliente')
                ->first();
            if ($ventaExistente !== null) {
                return $this->respuestaRepetida($request, $ventaExistente);
            }
        }

        ZonasAtencion::validar($datos, ['region_cliente', 'comuna_cliente', 'ciudad_cliente']);

        try {
            $resultado = DB::transaction(function () use ($request, $datos, $claveIdempotencia, $conDatosCliente): array {
                $cliente = null;
                $datosCliente = [];

                if ($conDatosCliente) {
                    $datosCliente = [
                        'tipo_cliente' => $datos['tipo_cliente'] ?? 'Persona',
                        'rut' => $datos['rut'],
                        'nombre' => $datos['nombre_cliente'],
                        'razon_social' => $datos['nombre_cliente'],
                        'contacto' => $datos['contacto'],
                        'giro' => $datos['giro_cliente'] ?? null,
                        'correo' => $datos['correo_cliente'],
                        'telefono' => $datos['telefono_cliente'] ?? null,
                        'direccion' => $datos['direccion_cliente'] ?? null,
                        'region' => $datos['region_cliente'] ?? null,
                        'comuna' => $datos['comuna_cliente'] ?? null,
                        'ciudad' => $datos['ciudad_cliente'] ?? null,
                    ];
                    $cliente = Cliente::query()->lockForUpdate()->firstOrCreate(
                        ['rut' => $datos['rut']],
                        [
                            'nombre' => $datos['nombre_cliente'],
                            'contacto' => $datos['contacto'],
                            'razon_social' => $datos['nombre_cliente'],
                            'giro' => $datos['giro_cliente'] ?? null,
                            'correo' => $datos['correo_cliente'],
                            'telefono' => $datos['telefono_cliente'] ?? null,
                            'direccion' => $datos['direccion_cliente'] ?? null,
                            'region' => $datos['region_cliente'] ?? null,
                            'comuna' => $datos['comuna_cliente'] ?? null,
                            'ciudad' => $datos['ciudad_cliente'] ?? null,
                        ]
                    );
                    $cliente->update([
                        'nombre' => $datos['nombre_cliente'],
                        'contacto' => $datos['contacto'],
                        'razon_social' => $datos['nombre_cliente'],
                        'giro' => $datos['giro_cliente'] ?? $cliente->giro,
                        'correo' => $datos['correo_cliente'],
                        'telefono' => $datos['telefono_cliente'] ?? $cliente->telefono,
                        'direccion' => $datos['direccion_cliente'] ?? $cliente->direccion,
                        'region' => $datos['region_cliente'] ?? $cliente->region,
                        'comuna' => $datos['comuna_cliente'] ?? $cliente->comuna,
                        'ciudad' => $datos['ciudad_cliente'] ?? $cliente->ciudad,
                    ]);
                }

                $repuestos = collect($datos['repuestos'] ?? [])->sortBy('id_producto');
                $productos = Producto::query()
                    ->whereIn('id_producto', $repuestos->pluck('id_producto'))
                    ->orderBy('id_producto')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_producto');
                if ($productos->count() !== $repuestos->unique('id_producto')->count()) {
                    throw ValidationException::withMessages(['repuestos' => 'Uno de los repuestos ya no existe.']);
                }

                $totalCentavos = (int) round((float) $datos['precio_servicio'] * 100);
                $detalles = [];
                foreach ($repuestos as $repuesto) {
                    $producto = $productos->get($repuesto['id_producto']);
                    if (! $producto->activo) {
                        throw ValidationException::withMessages(['repuestos' => "El repuesto {$producto->nombre} está inactivo."]);
                    }
                    $reservado = ReservaInventario::query()
                        ->where('producto_id', $producto->id_producto)
                        ->where('estado', 'activa')
                        ->where('expira_at', '>', now())
                        ->sum('cantidad');
                    $disponible = max(0, (int) $producto->stock - (int) $reservado);
                    $cantidad = (int) $repuesto['cantidad'];
                    if ($cantidad > $disponible) {
                        throw ValidationException::withMessages(['repuestos' => "Stock insuficiente para {$producto->nombre}; hay {$disponible} unidades disponibles."]);
                    }
                    $subtotalCentavos = (int) round($producto->precioVigente() * 100) * $cantidad;
                    $totalCentavos += $subtotalCentavos;
                    $detalles[] = compact('producto', 'cantidad', 'subtotalCentavos');
                }
                if ($totalCentavos > 9999999999) {
                    throw ValidationException::withMessages(['precio_servicio' => 'El total supera el máximo permitido para la venta.']);
                }

                $total = $totalCentavos / 100;
                $neto = round($total / ConfiguracionSistema::factorIva(), 2);
                $venta = Venta::create([
                    'clave_idempotencia' => $claveIdempotencia,
                    'fecha' => now(),
                    'tipo_documento' => 'Resumen interno',
                    'folio_sii' => null,
                    'neto' => $neto,
                    'iva' => round($total - $neto, 2),
                    'total' => $total,
                    'medio_pago' => $datos['medio_pago'],
                    'estado_sii' => 'Pendiente',
                    'estado_venta' => 'confirmada',
                    'estado_pago' => 'pagado',
                    'estado_facturacion' => 'pendiente',
                    'estado_entrega' => 'entregada',
                    'monto_pagado' => $total,
                    'confirmada_at' => now(),
                    'entregada_at' => now(),
                    'stock_descontado_at' => now(),
                    'user_id' => $request->user()->id,
                    'id_cliente' => $cliente?->id_cliente,
                    'datos_cliente' => $cliente?->snapshotDatos(),
                    'contacto' => $datos['contacto'] ?? null,
                    'cargo' => $datos['cargo'] ?? null,
                ]);

                DetalleVenta::create([
                    'id_venta' => $venta->id_venta,
                    'id_producto' => null,
                    'descripcion' => $datos['descripcion_servicio'],
                    'cantidad' => 1,
                    'precio_unitario' => $datos['precio_servicio'],
                    'subtotal' => $datos['precio_servicio'],
                ]);
                foreach ($detalles as $detalle) {
                    $producto = $detalle['producto'];
                    DetalleVenta::create([
                        'id_venta' => $venta->id_venta,
                        'id_producto' => $producto->id_producto,
                        'descripcion' => $producto->nombre,
                        'cantidad' => $detalle['cantidad'],
                        'precio_unitario' => $producto->precioVigente(),
                        'subtotal' => $detalle['subtotalCentavos'] / 100,
                    ]);
                    $stockAnterior = (int) $producto->stock;
                    $producto->decrement('stock', $detalle['cantidad']);
                    InventarioMovimiento::create([
                        'id_producto' => $producto->id_producto,
                        'user_id' => $request->user()->id,
                        'tipo' => 'venta',
                        'cantidad' => -$detalle['cantidad'],
                        'stock_anterior' => $stockAnterior,
                        'stock_nuevo' => $stockAnterior - $detalle['cantidad'],
                        'motivo' => 'Repuesto utilizado en servicio manual',
                        'fecha_evento' => now(),
                        'id_venta' => $venta->id_venta,
                    ]);
                }

                SolicitudWeb::create([
                    'fecha' => now(),
                    'estado' => 'Entregado y completado',
                    'tipo_solicitud' => 'servicio',
                    'tipo_servicio' => $datos['tipo_servicio'],
                    'descripcion_servicio' => $datos['descripcion_servicio'],
                    'id_cliente' => $cliente?->id_cliente,
                    'datos_cliente' => $conDatosCliente ? $datosCliente : [],
                    'contacto' => $datos['contacto'] ?? null,
                    'cargo' => $datos['cargo'] ?? null,
                    'venta_id' => $venta->id_venta,
                    'detalles_productos' => [],
                    'observaciones' => $datos['observaciones'] ?? null,
                    'atendida_at' => now(),
                ]);

                return ['venta' => $venta, 'cliente' => $cliente];
            }, attempts: 3);

            $resultado['venta']->load('detalles.producto');
            $request->session()->flash('success', '¡Servicio y venta registrados correctamente!');
            $request->session()->flash('resumen_venta_id', $resultado['venta']->id_venta);

            return response()->json([
                'message' => 'Servicio y venta registrados con éxito.',
                'resultado' => $resultado,
            ], 201);
        } catch (UniqueConstraintViolationException $exception) {
            if ($claveIdempotencia !== null) {
                $ventaExistente = Venta::query()
                    ->where('clave_idempotencia', $claveIdempotencia)
                    ->where('user_id', $request->user()->id)
                    ->with('cliente')
                    ->first();
                if ($ventaExistente !== null) {
                    return $this->respuestaRepetida($request, $ventaExistente);
                }
            }
            Log::error('No se pudo registrar el servicio manual.', ['exception' => $exception]);

            return response()->json(['error' => 'No se pudo registrar el servicio. Verifica los datos e inténtalo nuevamente.'], 400);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Exception $exception) {
            Log::error('No se pudo registrar el servicio manual.', ['exception' => $exception]);

            return response()->json(['error' => 'No se pudo registrar el servicio. Verifica los datos e inténtalo nuevamente.'], 400);
        }
    }

    private function respuestaRepetida(Request $request, Venta $venta): JsonResponse
    {
        $request->session()->flash('success', '¡Servicio y venta registrados correctamente!');
        $request->session()->flash('resumen_venta_id', $venta->id_venta);

        return response()->json([
            'message' => 'El servicio ya había sido registrado; no se descontó stock nuevamente.',
            'resultado' => ['venta' => $venta, 'cliente' => $venta->cliente],
            'repetida' => true,
        ], 201);
    }
}

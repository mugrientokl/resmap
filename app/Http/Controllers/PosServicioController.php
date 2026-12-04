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
use App\Services\ResumenInternoVentaPdf;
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
    public function store(Request $request, ResumenInternoVentaPdf $resumen): JsonResponse
    {
        $request->merge([
            'rut' => Rut::normalizar((string) $request->input('rut')),
            'nombre_cliente' => TextoPersona::normalizar($request->input('nombre_cliente')),
            'apellido' => TextoPersona::normalizar($request->input('apellido')),
            'contacto' => TextoPersona::normalizar($request->input('contacto')),
        ]);
        if (is_string($request->input('telefono_cliente'))) {
            $request->merge(['telefono_cliente' => TelefonoChileno::normalizar($request->input('telefono_cliente'))]);
        }

        $conDatosCliente = $request->boolean('con_datos_cliente');
        $maximoNombre = $request->input('tipo_cliente') === 'Empresa' ? 50 : 25;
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
            'cliente_id' => [$conDatosCliente ? 'nullable' : 'prohibited', 'integer', 'exists:clientes,id_cliente'],
            'rut' => [
                Rule::requiredIf($conDatosCliente && $request->input('tipo_cliente') === 'Empresa'),
                'nullable',
                'string',
                'max:20',
                new RutChileno,
            ],
            'nombre_cliente' => [$conDatosCliente ? 'required' : 'nullable', ...TextoPersona::reglas($maximoNombre)],
            'apellido' => [
                Rule::requiredIf($conDatosCliente && $request->input('tipo_cliente') === 'Persona'),
                'nullable',
                ...TextoPersona::reglas(25),
            ],
            'contacto' => [
                Rule::requiredIf($conDatosCliente && $request->input('tipo_cliente') === 'Empresa'),
                'nullable',
                ...TextoPersona::reglas(25),
            ],
            'cargo' => ['nullable', ...TextoPersona::reglas(25)],
            'giro_cliente' => [
                Rule::requiredIf($conDatosCliente && $request->input('tipo_cliente') === 'Empresa'),
                'nullable',
                ...TextoPersona::reglas(100),
            ],
            'correo_cliente' => [$conDatosCliente ? 'required' : 'nullable', 'email', new CorreoConDominio, 'max:255'],
            'telefono_cliente' => [$conDatosCliente ? 'required' : 'nullable', 'string', 'regex:/^\+56[2-9][0-9]{8}$/'],
            'direccion_cliente' => ['nullable', 'string', 'max:255'],
            'region_cliente' => [$conDatosCliente ? 'required' : 'nullable', 'string', 'max:100'],
            'comuna_cliente' => [$conDatosCliente ? 'required' : 'nullable', 'string', 'max:100'],
            'ciudad_cliente' => [$conDatosCliente ? 'required' : 'nullable', 'string', 'max:100'],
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
            $resultado = DB::transaction(function () use ($request, $datos, $claveIdempotencia, $conDatosCliente, $resumen): array {
                $cliente = null;
                $datosCliente = [];

                if ($conDatosCliente) {
                    $datosCliente = [
                        'tipo_cliente' => $datos['tipo_cliente'] ?? 'Persona',
                        'rut' => $datos['tipo_cliente'] === 'Empresa' ? $datos['rut'] : null,
                        'nombre' => $datos['nombre_cliente'],
                        'apellido' => $datos['tipo_cliente'] === 'Persona' ? $datos['apellido'] : null,
                        'razon_social' => $datos['tipo_cliente'] === 'Empresa' ? $datos['nombre_cliente'] : null,
                        'contacto' => $datos['tipo_cliente'] === 'Empresa' ? $datos['contacto'] : null,
                        'giro' => $datos['tipo_cliente'] === 'Empresa' ? ($datos['giro_cliente'] ?? null) : null,
                        'correo' => $datos['correo_cliente'],
                        'telefono' => $datos['telefono_cliente'] ?? null,
                        'direccion' => $datos['tipo_cliente'] === 'Empresa' ? ($datos['direccion_cliente'] ?? null) : null,
                        'region' => $datos['region_cliente'] ?? null,
                        'comuna' => $datos['comuna_cliente'] ?? null,
                        'ciudad' => $datos['ciudad_cliente'] ?? null,
                    ];

                    if (! empty($datos['cliente_id'])) {
                        $cliente = Cliente::query()
                            ->whereKey($datos['cliente_id'])
                            ->lockForUpdate()
                            ->firstOrFail();
                        $clienteEsEmpresa = filled($cliente->rut);
                        if ($clienteEsEmpresa !== ($datos['tipo_cliente'] === 'Empresa')) {
                            throw ValidationException::withMessages([
                                'tipo_cliente' => 'El tipo de cliente no coincide con el cliente seleccionado.',
                            ]);
                        }
                        $cliente->fill($datosCliente)->save();
                    } elseif ($datos['tipo_cliente'] === 'Empresa') {
                        $cliente = Cliente::query()->lockForUpdate()->firstOrCreate(
                            ['rut' => $datos['rut']],
                            $datosCliente,
                        );
                        $cliente->fill($datosCliente)->save();
                    } else {
                        $cliente = Cliente::create($datosCliente);
                    }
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
                    'datos_cliente' => $conDatosCliente ? $datosCliente : null,
                    'contacto' => $datosCliente['contacto'] ?? null,
                    'cargo' => $conDatosCliente && $datos['tipo_cliente'] === 'Empresa' ? ($datos['cargo'] ?? null) : null,
                    'datos_resumen' => $conDatosCliente ? [
                        'tipo_cliente' => $datos['tipo_cliente'],
                        'nombre' => $datos['nombre_cliente'],
                        'apellido' => $datos['apellido'] ?? null,
                        'rut' => $datos['tipo_cliente'] === 'Empresa' ? $datos['rut'] : null,
                        'giro' => $datos['giro_cliente'] ?? null,
                        'direccion' => $datos['direccion_cliente'] ?? null,
                        'region' => $datos['region_cliente'] ?? null,
                        'comuna' => $datos['comuna_cliente'] ?? null,
                        'ciudad' => $datos['ciudad_cliente'] ?? null,
                        'contacto' => $datos['contacto'] ?? null,
                        'correo' => $datos['correo_cliente'],
                        'telefono' => $datos['telefono_cliente'] ?? null,
                        'forma_pago' => 'Contado',
                        'medio_pago' => $datos['medio_pago'],
                    ] : null,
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

                $solicitud = SolicitudWeb::create([
                    'fecha' => now(),
                    'estado' => 'Finalizado y pagado',
                    'tipo_solicitud' => 'servicio',
                    'tipo_servicio' => $datos['tipo_servicio'],
                    'descripcion_servicio' => $datos['descripcion_servicio'],
                    'id_cliente' => $cliente?->id_cliente,
                    'datos_cliente' => $conDatosCliente ? $datosCliente : [],
                    'contacto' => $datosCliente['contacto'] ?? null,
                    'cargo' => $conDatosCliente && $datos['tipo_cliente'] === 'Empresa' ? ($datos['cargo'] ?? null) : null,
                    'venta_id' => $venta->id_venta,
                    'detalles_productos' => [],
                    'observaciones' => $datos['observaciones'] ?? null,
                    'atendida_at' => now(),
                ]);

                if ($conDatosCliente) {
                    $venta->setRelation('solicitudServicio', $solicitud);
                    $venta->setRelation('cliente', $cliente);
                    $venta->resumen_interno_pdf = base64_encode($resumen->generar($venta));
                    $venta->save();
                }

                return ['venta' => $venta, 'cliente' => $cliente];
            }, attempts: 3);

            $resultado['venta']->load('detalles.producto');
            $request->session()->flash('success', '¡Servicio y venta registrados correctamente!');
            if ($resultado['venta']->resumen_interno_pdf !== null) {
                $request->session()->flash('resumen_venta_id', $resultado['venta']->id_venta);
            }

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
        if ($venta->resumen_interno_pdf !== null || ! empty($venta->datos_resumen)) {
            $request->session()->flash('resumen_venta_id', $venta->id_venta);
        }

        return response()->json([
            'message' => 'El servicio ya había sido registrado; no se descontó stock nuevamente.',
            'resultado' => ['venta' => $venta, 'cliente' => $venta->cliente],
            'repetida' => true,
        ], 201);
    }
}

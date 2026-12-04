<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\InventarioMovimiento;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\ReservaInventario;
use App\Support\ConfiguracionSistema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventarioMovimientoController extends Controller
{
    private const MOVIMIENTOS_POR_TIPO = [
        'ingreso' => ['Compra / Adquisición'],
        'egreso' => ['Merma / Daño', 'Devolución', 'Uso interno'],
        'ajuste' => ['Ajuste de inventario'],
        'adquisicion' => ['Compra / Adquisición'],
        'merma' => ['Merma / Daño'],
    ];

    private const MOTIVOS_FILTRO = [
        'grupo:compra' => 'Compra / Adquisición',
        'grupo:merma' => 'Merma / Daño',
        'grupo:devolucion' => 'Devolución al proveedor',
        'grupo:ajuste' => 'Ajuste de inventario',
        'grupo:uso_interno' => 'Uso interno',
        'grupo:venta' => 'Venta',
        'grupo:stock_inicial' => 'Stock inicial',
    ];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'producto' => ['nullable', 'integer', 'exists:productos,id_producto'],
            'buscar_producto' => ['nullable', 'string', 'max:255'],
            'tipo' => ['nullable', 'string', 'in:adquisicion,merma,ajuste,ingreso,egreso'],
            'motivo' => ['nullable', 'string', 'max:255'],
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_desde'],
        ]);

        $movimientos = InventarioMovimiento::with(['producto.categoria', 'usuario', 'venta.cliente'])
            ->when(isset($filters['producto']), function ($query) use ($filters): void {
                $query->where('id_producto', $filters['producto']);
            })
            ->when(isset($filters['buscar_producto']) && ! isset($filters['producto']), function ($query) use ($filters): void {
                $busqueda = trim($filters['buscar_producto']);
                if ($busqueda !== '') {
                    $query->whereHas('producto', function ($producto) use ($busqueda): void {
                        $termino = '%'.mb_strtolower($busqueda, 'UTF-8').'%';
                        $producto->where(function ($consulta) use ($termino): void {
                            $consulta->whereRaw('LOWER(nombre) LIKE ?', [$termino])
                                ->orWhereRaw('LOWER(codigo_barra) LIKE ?', [$termino])
                                ->orWhereRaw('LOWER(codigo_origen) LIKE ?', [$termino]);
                        });
                    });
                }
            })
            ->when(isset($filters['tipo']), function ($query) use ($filters): void {
                $query->where('tipo', $filters['tipo']);
            })
            ->when(isset($filters['motivo']), function ($query) use ($filters): void {
                if (\array_key_exists($filters['motivo'], self::MOTIVOS_FILTRO)) {
                    $query->whereRaw(
                        '(case
                            when tipo = ? then ?
                            when tipo = ? or motivo = ? then ?
                            when tipo = ? or motivo = ? then ?
                            when motivo = ? then ?
                            when motivo = ? then ?
                            when tipo = ? then ?
                            when motivo in (?, ?, ?) then ?
                            else ?
                        end) = ?',
                        [
                            'venta', 'grupo:venta',
                            'adquisicion', 'Compra / Adquisición', 'grupo:compra',
                            'merma', 'Merma / Daño', 'grupo:merma',
                            'Devolución', 'grupo:devolucion',
                            'Uso interno', 'grupo:uso_interno',
                            'ajuste', 'grupo:ajuste',
                            'Producto creado', 'Stock inicial', 'Stock inicial reconstruido para el historial de ventas', 'grupo:stock_inicial',
                            'grupo:desconocido', $filters['motivo'],
                        ],
                    );
                } else {
                    $query->where('motivo', $filters['motivo']);
                }
            })
            ->when(isset($filters['fecha_desde']), function ($query) use ($filters): void {
                $query->whereDate('fecha_evento', '>=', $filters['fecha_desde']);
            })
            ->when(isset($filters['fecha_hasta']), function ($query) use ($filters): void {
                $query->whereDate('fecha_evento', '<=', $filters['fecha_hasta']);
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('inventario.movimientos', [
            'movimientos' => $movimientos,
            'catalogoProductos' => $this->catalogoProductos(),
            'categorias' => Categoria::orderBy('nombre_categoria')->get(),
            'proveedores' => Proveedor::orderBy('nombre')->get(),
            'motivos' => self::MOTIVOS_FILTRO,
            'productoFiltrado' => isset($filters['producto'])
                ? Producto::with('categoria')->find($filters['producto'])
                : null,
            'porcentajeGanancia' => ConfiguracionSistema::porcentajeGanancia(),
            'porcentajeIva' => ConfiguracionSistema::porcentajeIva(),
        ]);
    }

    /**
     * @return array<int, array{id: int, categoria: ?int, stock: int, precio: float, costo_promedio_neto: ?float, margen_objetivo: float, busqueda: string, etiqueta: string, ultima_adquisicion: ?array{fecha: ?string, cantidad: ?int, costo_total: ?float, costo_unitario_neto: ?float, proveedor: ?string}}>
     */
    private function catalogoProductos(): array
    {
        $ultimasAdquisiciones = InventarioMovimiento::query()
            ->whereIn('id_movimiento', InventarioMovimiento::query()
                ->selectRaw('MAX(id_movimiento)')
                ->where('cantidad', '>', 0)
                ->where(function ($query): void {
                    $query->where('tipo', 'adquisicion')
                        ->orWhere('motivo', 'Compra / Adquisición')
                        ->orWhere(function ($query): void {
                            $query->where('tipo', 'ingreso')->whereNotNull('precio_entrada');
                        });
                })
                ->groupBy('id_producto'))
            ->get(['id_movimiento', 'id_producto', 'fecha_evento', 'created_at', 'cantidad_adquirida', 'precio_entrada', 'costo_unitario_neto', 'proveedor'])
            ->keyBy('id_producto');

        return DB::table('productos')
            ->leftJoin('categorias', 'categorias.id_categoria', '=', 'productos.id_categoria')
            ->orderBy('productos.nombre')
            ->get([
                'productos.id_producto', 'productos.nombre', 'productos.codigo_barra', 'productos.codigo_origen',
                'productos.stock', 'productos.id_categoria', 'categorias.nombre_categoria',
                'productos.precio', 'productos.costo_promedio_neto', 'productos.margen_objetivo',
            ])
            ->map(function (object $producto) use ($ultimasAdquisiciones): array {
                $categoria = $producto->nombre_categoria ?? 'Sin Categoría';
                $adquisicion = $ultimasAdquisiciones->get($producto->id_producto);

                return [
                    'id' => $producto->id_producto,
                    'categoria' => $producto->id_categoria,
                    'stock' => (int) $producto->stock,
                    'precio' => (float) $producto->precio,
                    'costo_promedio_neto' => $producto->costo_promedio_neto !== null ? (float) $producto->costo_promedio_neto : null,
                    'margen_objetivo' => (float) $producto->margen_objetivo,
                    'busqueda' => trim($producto->nombre.' '.$categoria.' '.$producto->codigo_barra.' '.($producto->codigo_origen ?? '')),
                    'etiqueta' => $producto->nombre.' | Cat: '.$categoria.' | Stock: '.$producto->stock,
                    'ultima_adquisicion' => $adquisicion ? [
                        'fecha' => ($adquisicion->fecha_evento ?? $adquisicion->created_at)?->format('d/m/Y'),
                        'cantidad' => $adquisicion->cantidad_adquirida !== null ? (int) $adquisicion->cantidad_adquirida : null,
                        'costo_total' => $adquisicion->precio_entrada !== null ? (float) $adquisicion->precio_entrada : null,
                        'costo_unitario_neto' => $adquisicion->costo_unitario_neto !== null
                            ? (float) $adquisicion->costo_unitario_neto
                            : ($adquisicion->precio_entrada !== null && $adquisicion->cantidad_adquirida > 0
                                ? round((float) $adquisicion->precio_entrada / $adquisicion->cantidad_adquirida, 2)
                                : null),
                        'proveedor' => $adquisicion->proveedor,
                    ] : null,
                ];
            })
            ->all();
    }

    public function show(InventarioMovimiento $movimiento)
    {
        $movimiento->load(['producto.categoria', 'usuario', 'venta.cliente', 'venta.detalles.producto']);

        return response()->json([
            'id_movimiento' => $movimiento->id_movimiento,
            'fecha' => $movimiento->created_at?->format('d/m/Y H:i'),
            'fecha_evento' => $movimiento->fecha_evento?->format('d/m/Y'),
            'tipo' => $movimiento->tipo,
            'motivo' => $movimiento->motivo,
            'cantidad' => $movimiento->cantidad,
            'stock_anterior' => $movimiento->stock_anterior,
            'stock_nuevo' => $movimiento->stock_nuevo,
            'producto' => $movimiento->producto?->nombre ?? 'Producto eliminado',
            'usuario' => $movimiento->usuario?->name ?? 'Sistema',
            'proveedor' => $movimiento->proveedor,
            'contacto_proveedor' => $movimiento->contacto_proveedor,
            'documento_proveedor' => $movimiento->documento_proveedor,
            'precio_entrada' => $movimiento->precio_entrada !== null ? (float) $movimiento->precio_entrada : null,
            'cantidad_adquirida' => $movimiento->cantidad_adquirida,
            'precio_unitario_adquisicion' => $movimiento->costo_unitario_neto !== null
                ? (float) $movimiento->costo_unitario_neto
                : ($movimiento->precio_entrada !== null && $movimiento->cantidad_adquirida > 0
                    ? round((float) $movimiento->precio_entrada / $movimiento->cantidad_adquirida, 2)
                    : null),
            'costo_total_neto' => $movimiento->costo_total_neto !== null
                ? (float) $movimiento->costo_total_neto
                : $movimiento->precio_entrada,
            'precio_venta_recomendado' => $movimiento->costo_unitario_neto !== null
                ? Producto::calcularPrecioVentaRecomendado(
                    (float) $movimiento->costo_unitario_neto,
                    ConfiguracionSistema::porcentajeGanancia(),
                    ConfiguracionSistema::porcentajeIva(),
                )
                : null,
            'observaciones' => $movimiento->observaciones,
            'venta' => $movimiento->venta ? [
                'id_venta' => $movimiento->venta->id_venta,
                'tipo_documento' => $movimiento->venta->tipo_documento,
                'cliente' => data_get($movimiento->venta->snapshotDatosCliente(), 'nombre') ?: ($movimiento->venta->cliente?->nombre ?? 'Sin cliente'),
                'total' => (float) $movimiento->venta->total,
                'detalles' => $movimiento->venta->detalles->map(fn ($detalle): array => [
                    'producto' => $detalle->producto?->nombre ?? ($detalle->descripcion ?: 'Producto eliminado'),
                    'cantidad' => $detalle->cantidad,
                    'subtotal' => (float) $detalle->subtotal,
                ])->values(),
            ] : null,
        ]);
    }

    public function store(Request $request)
    {
        if (\is_string($request->input('documento_proveedor'))) {
            $documento = trim((string) $request->input('documento_proveedor'));
            $request->merge([
                'documento_proveedor' => $documento === '' ? null : $documento,
            ]);
        }
        $multiple = $request->has('productos');
        $requiereProveedor = $request->input('tipo') === 'adquisicion'
            || \in_array($request->input('motivo'), ['Compra / Adquisición', 'Devolución'], true);

        $rules = [
            'tipo' => ['required', 'string', Rule::in(array_keys(self::MOVIMIENTOS_POR_TIPO))],
            'motivo' => ['required', 'string', 'max:255'],
            'fecha_evento' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'proveedor_id' => [Rule::requiredIf($requiereProveedor), 'nullable', 'integer', 'exists:proveedores,id'],
            'documento_proveedor' => ['nullable', 'string', 'regex:/^[0-9]{1,10}$/'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
        $esCompra = $request->input('tipo') === 'adquisicion' || $request->input('motivo') === 'Compra / Adquisición';
        if ($multiple) {
            $rules += [
                'productos' => ['required', 'array', 'min:1', 'max:100'],
                'productos.*.id_producto' => ['required', 'integer', 'distinct', 'exists:productos,id_producto'],
                'productos.*.cantidad' => ['required', 'integer', 'regex:/^[0-9]{1,5}$/', 'min:'.($request->input('tipo') === 'ajuste' ? 0 : 1), 'max:99999'],
                'productos.*.precio_entrada' => [Rule::requiredIf($esCompra), 'nullable', 'numeric', 'min:0', 'max:99999999.99'],
                'productos.*.aplicar_precio_venta' => ['nullable', 'boolean'],
                'productos.*.precio_venta_manual' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            ];
        } else {
            $rules += [
                'id_producto' => ['required', 'exists:productos,id_producto'],
                'stock_nuevo' => [Rule::requiredIf($request->input('tipo') === 'ajuste'), 'nullable', 'integer', 'regex:/^[0-9]{1,5}$/', 'min:0', 'max:99999'],
                'cantidad' => ['nullable', 'required_if:tipo,adquisicion,merma,ingreso,egreso', 'integer', 'regex:/^[0-9]{1,5}$/', 'min:1', 'max:99999'],
                'precio_entrada' => ['nullable', 'required_if:tipo,adquisicion', 'numeric', 'min:0', 'max:99999999.99'],
                'aplicar_precio_venta' => ['nullable', 'boolean'],
                'precio_venta_manual' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            ];
        }
        $validated = $request->validate($rules, [
            'tipo.required' => 'Selecciona primero el tipo de movimiento.',
            'motivo.required' => 'Selecciona un movimiento.',
            'fecha_evento.before_or_equal' => 'La fecha del evento no puede ser posterior a hoy.',
            'productos.*.cantidad.max' => 'La cantidad máxima es 99999.',
            'productos.*.cantidad.regex' => 'La cantidad admite como máximo cinco dígitos.',
            'cantidad.max' => 'La cantidad máxima es 99999.',
            'cantidad.regex' => 'La cantidad admite como máximo cinco dígitos.',
            'stock_nuevo.max' => 'El nuevo stock máximo es 99999.',
            'stock_nuevo.regex' => 'El nuevo stock admite como máximo cinco dígitos.',
            'documento_proveedor.regex' => 'El folio admite solo números enteros y hasta 10 dígitos.',
        ], ['motivo' => 'movimiento']);

        if ($validated['motivo'] === 'Devolución' && ($validated['tipo'] ?? 'ajuste') !== 'egreso') {
            throw ValidationException::withMessages(['tipo' => 'Una devolución al proveedor debe ser un egreso.']);
        }
        if ($validated['motivo'] === 'Compra / Adquisición' && ! \in_array($validated['tipo'] ?? 'ajuste', ['ingreso', 'adquisicion'], true)) {
            throw ValidationException::withMessages(['tipo' => 'Una adquisición debe ser un ingreso.']);
        }
        if (! \in_array($validated['motivo'], self::MOVIMIENTOS_POR_TIPO[$validated['tipo']], true)) {
            throw ValidationException::withMessages(['motivo' => 'El movimiento no corresponde al tipo seleccionado.']);
        }
        if (! $multiple && $esCompra && ! isset($validated['precio_entrada'])) {
            throw ValidationException::withMessages(['precio_entrada' => 'El costo neto de la adquisición es obligatorio.']);
        }

        try {
            DB::transaction(function () use ($validated, $request, $requiereProveedor, $multiple, $esCompra): void {
                $tipo = $validated['tipo'];
                $proveedor = $requiereProveedor
                    ? Proveedor::query()->whereKey($validated['proveedor_id'])->lockForUpdate()->first()
                    : null;
                if ($requiereProveedor && ! $proveedor) {
                    throw ValidationException::withMessages(['proveedor_id' => 'El proveedor seleccionado ya no existe.']);
                }
                if ($proveedor && filled($validated['documento_proveedor'] ?? null)
                    && InventarioMovimiento::query()
                        ->where('proveedor_id', $proveedor->id)
                        ->whereRaw('UPPER(TRIM(documento_proveedor)) = ?', [$validated['documento_proveedor']])
                        ->exists()) {
                    throw ValidationException::withMessages([
                        'documento_proveedor' => 'Este folio ya fue registrado para el proveedor seleccionado.',
                    ]);
                }

                $lineas = $multiple ? $validated['productos'] : [[
                    'id_producto' => $validated['id_producto'],
                    'cantidad' => $tipo === 'ajuste' ? ($validated['stock_nuevo'] ?? 0) : ($validated['cantidad'] ?? 0),
                    'precio_entrada' => $validated['precio_entrada'] ?? null,
                    'aplicar_precio_venta' => (bool) ($validated['aplicar_precio_venta'] ?? false),
                    'precio_venta_manual' => $validated['precio_venta_manual'] ?? null,
                ]];
                usort($lineas, fn (array $primera, array $segunda): int => (int) $primera['id_producto'] <=> (int) $segunda['id_producto']);
                foreach ($lineas as $linea) {
                    $producto = Producto::query()->whereKey($linea['id_producto'])->lockForUpdate()->firstOrFail();
                    $stockAnterior = (int) $producto->stock;
                    $cantidad = match ($tipo) {
                        'adquisicion', 'ingreso' => (int) $linea['cantidad'],
                        'merma', 'egreso' => -((int) $linea['cantidad']),
                        default => (int) $linea['cantidad'] - $stockAnterior,
                    };

                    $stockNuevo = $stockAnterior + $cantidad;

                    if ($stockNuevo < 0) {
                        throw new \RuntimeException('La merma o egreso no puede superar el stock disponible.');
                    }
                    if ($stockNuevo > 2147483647) {
                        throw new \RuntimeException('El stock resultante supera el máximo permitido.');
                    }
                    $stockReservado = ReservaInventario::query()
                        ->where('producto_id', $producto->id_producto)
                        ->where('estado', 'activa')
                        ->where('expira_at', '>', now())
                        ->sum('cantidad');
                    if ($stockNuevo < $stockReservado) {
                        throw new \RuntimeException('El ajuste dejaría menos stock físico que las unidades reservadas para cotizaciones vigentes.');
                    }

                    $datosProducto = ['stock' => $stockNuevo, 'modo_precio' => 'manual'];
                    if ($esCompra && isset($linea['precio_entrada']) && $cantidad > 0) {
                        $costoUnitarioNeto = (float) $linea['precio_entrada'];
                        $costoPromedio = Producto::calcularCostoPromedioPonderado(
                            $stockAnterior,
                            $producto->costo_promedio_neto !== null ? (float) $producto->costo_promedio_neto : null,
                            $cantidad,
                            $costoUnitarioNeto,
                        );
                        $datosProducto['costo_promedio_neto'] = $costoPromedio;

                        if ((bool) ($linea['aplicar_precio_venta'] ?? false)) {
                            $precioVenta = isset($linea['precio_venta_manual'])
                                && $linea['precio_venta_manual'] !== ''
                                ? (float) $linea['precio_venta_manual']
                                : Producto::calcularPrecioVentaRecomendado(
                                    $costoUnitarioNeto,
                                    ConfiguracionSistema::porcentajeGanancia(),
                                    ConfiguracionSistema::porcentajeIva(),
                                );
                            if ($precioVenta > 99999999.99) {
                                throw new \RuntimeException('El precio resultante supera el máximo permitido.');
                            }
                            $datosProducto['precio'] = round($precioVenta, 2);
                        }
                    }
                    $producto->update($datosProducto);

                    InventarioMovimiento::create([
                        'id_producto' => $producto->id_producto,
                        'user_id' => $request->user()->getAuthIdentifier(),
                        'tipo' => $tipo,
                        'cantidad' => $cantidad,
                        'stock_anterior' => $stockAnterior,
                        'stock_nuevo' => $stockNuevo,
                        'motivo' => $validated['motivo'],
                        'fecha_evento' => $validated['fecha_evento'],
                        'proveedor_id' => $proveedor?->id,
                        'proveedor' => $proveedor?->nombre,
                        'contacto_proveedor' => $proveedor?->contacto,
                        'documento_proveedor' => $validated['documento_proveedor'] ?? null,
                        'precio_entrada' => $esCompra
                            ? round((float) ($linea['precio_entrada'] ?? 0) * $cantidad, 2)
                            : null,
                        'cantidad_adquirida' => $esCompra ? $cantidad : null,
                        'costo_unitario_neto' => $esCompra ? (float) ($linea['precio_entrada'] ?? 0) : null,
                        'costo_total_neto' => $esCompra
                            ? round((float) ($linea['precio_entrada'] ?? 0) * $cantidad, 2)
                            : null,
                        'observaciones' => $validated['observaciones'] ?? null,
                    ]);
                }
            });
        } catch (\RuntimeException $exception) {
            return redirect()->back()->withInput()->withErrors(['cantidad' => $exception->getMessage()]);
        }

        return redirect()->route('inventario.movimientos')->with('success', 'Stock ajustado y movimiento registrado.');
    }
}

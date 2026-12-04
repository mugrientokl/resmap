<?php

namespace Database\Seeders;

use App\Services\RegistroActividad;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class HistorialDosMesesSeeder extends Seeder
{
    private int $adminId;

    private object $proveedor;

    /** @var array<int, object> */
    private array $productos = [];

    /** @var array<int, array<string, mixed>> */
    private array $clientes = [];

    /** @var array<int, array<string, mixed>> */
    private array $planes = [];

    /** @var array<int, int> */
    private array $stockActual = [];

    /** @var array<int, int> */
    private array $stockHistorico = [];

    /** @var array<string, bool> */
    private array $ruts = [];

    private Carbon $inicio;

    private int $documento = 240000;

    private string $ultimaCotizacionHash = '';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Este seeder solo puede ejecutarse en local o testing.');
        }
        if (app()->environment('local') && ! $this->command?->option('force')) {
            throw new RuntimeException('La regeneración local requiere la opción --force.');
        }
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $host = DB::connection()->getConfig('host');
            if (app()->environment('local') && ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
                throw new RuntimeException('La regeneración solo está permitida sobre una base de datos local.');
            }
        }
        if (DB::table('jobs')->exists()) {
            throw new RuntimeException('Hay trabajos pendientes. Procesa o vacía la cola antes de regenerar el historial.');
        }

        $this->adminId = (int) DB::table('users')
            ->where('rol', 'Administrador')
            ->value('id');
        $this->proveedor = DB::table('proveedores')->orderBy('id')->first();
        $this->productos = DB::table('productos')
            ->where('activo', true)
            ->where('precio', '>', 0)
            ->orderBy('id_producto')
            ->get()
            ->all();

        if ($this->adminId === 0 || $this->proveedor === null || count($this->productos) < 10) {
            throw new RuntimeException('Se requiere un administrador, un proveedor y al menos 10 productos activos.');
        }

        mt_srand(20261204);
        $this->inicio = now()->startOfMonth()->subMonthsNoOverflow(2)->startOfMonth();
        $this->stockActual = collect($this->productos)
            ->pluck('stock', 'id_producto')
            ->map(fn ($stock): int => (int) $stock)
            ->all();

        DB::transaction(function (): void {
            $this->limpiarHistorial();
            $this->crearClientes();
            $this->crearPlanes();
            $this->registrarStockInicialHistorico();

            foreach ($this->planes as $plan) {
                match ($plan['tipo']) {
                    'pos' => $this->crearVentaPos($plan),
                    'cotizacion' => $this->crearCotizacionCompletada($plan),
                    'servicio' => $this->crearServicioCompletado($plan),
                };
            }

            $this->validarInventarioPreservado();
            $registro = app(RegistroActividad::class)->evento(
                'sistema',
                'importado',
                'Historial operativo de dos meses generado para pruebas',
                'Sistema',
                userId: $this->adminId,
                actorNombre: 'Administrador',
                nuevos: [
                    'periodo_desde' => $this->inicio->toDateString(),
                    'periodo_hasta' => $this->inicio->copy()->addMonthsNoOverflow(2)->subDay()->toDateString(),
                    'ventas_completadas' => count($this->planes),
                    'ventas_pos' => collect($this->planes)->where('tipo', 'pos')->count(),
                    'ventas_cotizacion' => collect($this->planes)->where('tipo', 'cotizacion')->count(),
                    'servicios' => collect($this->planes)->where('tipo', 'servicio')->count(),
                    'clientes' => count($this->clientes),
                    'inventario_preservado' => count($this->stockActual),
                ],
            );
            if ($registro === null || DB::table('auditorias')->count() !== 1) {
                throw new RuntimeException('No se pudo dejar el único registro consolidado de actividad.');
            }
        }, attempts: 3);

        $this->command?->info('Historial de dos meses generado: '.count($this->planes).' ventas completas.');
        $this->command?->info('Inventario, categorías, usuarios y proveedores preservados.');
    }

    private function limpiarHistorial(): void
    {
        $tablas = [
            'eventos_webhook_whatsapp',
            'mensajes_whatsapp',
            'eventos_reserva',
            'reservas_inventario',
            'eventos_facturacion',
            'ordenes_compra',
            'inventario_movimientos',
            'cotizacion_detalles',
            'cotizacion_versiones',
            'cotizaciones',
            'detalle_ventas',
            'auditorias',
            'cliente_contactos_historial',
            'notifications',
            'failed_jobs',
            'jobs',
        ];

        DB::table('solicitud_webs')->update(['venta_id' => null]);
        DB::table('ventas')->update(['cotizacion_version_id' => null]);
        foreach ($tablas as $tabla) {
            DB::table($tabla)->delete();
        }
        DB::table('solicitud_webs')->delete();
        DB::table('ventas')->delete();
        DB::table('clientes')->delete();
    }

    private function crearClientes(): void
    {
        $nombres = ['Camila', 'Matías', 'Francisca', 'Sebastián', 'Valentina', 'Cristóbal', 'Javiera', 'Felipe', 'Constanza', 'Nicolás', 'Daniela', 'Ignacio', 'Fernanda', 'Rodrigo', 'Carolina', 'Pablo'];
        $apellidos = ['González', 'Muñoz', 'Rojas', 'Díaz', 'Pérez', 'Soto', 'Contreras', 'Silva', 'Martínez', 'Sepúlveda', 'Morales', 'Rodríguez'];
        $empresas = [
            'Maestranza Los Volcanes SpA',
            'Transportes Cordillera Ltda.',
            'Constructora Alameda Sur SpA',
            'Forestal Río Laja Ltda.',
            'Servicios Mecánicos Andina SpA',
            'Comercial Bío Bío Ltda.',
            'Agrícola Valle Verde SpA',
            'Metalúrgica San Carlos Ltda.',
        ];
        $calles = ['Av. Alemania 1840', 'Calle O’Higgins 920', 'Av. Los Carrera 640', 'Camino a Nacimiento 2150', 'Pasaje Los Aromos 144', 'Av. Las Industrias 780'];
        $zonas = [
            ['Biobío', 'Los Ángeles', 'Los Ángeles'],
            ['Biobío', 'Concepción', 'Concepción'],
            ['Biobío', 'San Pedro de la Paz', 'San Pedro de la Paz'],
            ['Biobío', 'Chiguayante', 'Chiguayante'],
            ['Ñuble', 'Chillán', 'Chillán'],
        ];

        for ($indice = 0; $indice < 32; $indice++) {
            $empresa = $indice % 3 === 0;
            $nombre = $empresa
                ? $empresas[$indice % count($empresas)]
                : $nombres[$indice % count($nombres)];
            $apellido = $empresa ? null : $apellidos[$indice % count($apellidos)].' '.$apellidos[($indice + 5) % count($apellidos)];
            $contacto = $empresa
                ? $nombres[($indice + 3) % count($nombres)].' '.$apellidos[($indice + 7) % count($apellidos)]
                : trim($nombre.' '.$apellido);
            $zona = $zonas[$indice % count($zonas)];
            $rut = $this->generarRut($empresa);
            $correoBase = Str::slug(trim($nombre.' '.($apellido ?? '')), '.');
            $datos = [
                'tipo_cliente' => $empresa ? 'Empresa' : 'Persona',
                'rut' => $rut,
                'nombre' => $nombre,
                'apellido' => $apellido,
                'contacto' => $empresa ? $contacto : $contacto,
                'razon_social' => $empresa ? $nombre : null,
                'giro' => $empresa ? ['Maestranza', 'Transporte de carga', 'Construcción', 'Servicios industriales'][($indice / 3) % 4] : null,
                'correo' => $correoBase.'.'.($indice + 10).'@example.test',
                'telefono' => '+569'.mt_rand(50000000, 99999999),
                'telefono_whatsapp' => '+569'.mt_rand(50000000, 99999999),
                'direccion' => $calles[$indice % count($calles)].' #'.mt_rand(12, 980),
                'region' => $zona[0],
                'comuna' => $zona[1],
                'ciudad' => $zona[2],
                'consentimiento_whatsapp_at' => $this->inicio->copy()->addDays($indice % 14),
                'consentimiento_whatsapp_origen' => 'catalogo',
            ];
            $creado = $this->inicio->copy()->subDays(10 + $indice)->setTime(9, mt_rand(0, 59));
            $id = DB::table('clientes')->insertGetId([
                ...collect($datos)->except('tipo_cliente')->all(),
                'created_at' => $creado,
                'updated_at' => $creado,
            ]);
            $this->clientes[] = [...$datos, 'id' => $id, 'empresa' => $empresa, 'creado_at' => $creado];
        }
    }

    private function generarRut(bool $empresa): string
    {
        do {
            $numero = $empresa ? mt_rand(76000000, 97999999) : mt_rand(9000000, 22999999);
            $suma = 0;
            $factor = 2;
            foreach (array_reverse(str_split((string) $numero)) as $digito) {
                $suma += (int) $digito * $factor;
                $factor = $factor === 7 ? 2 : $factor + 1;
            }
            $resto = 11 - ($suma % 11);
            $dv = $resto === 11 ? '0' : ($resto === 10 ? 'K' : (string) $resto);
            $rut = $numero.'-'.$dv;
        } while (isset($this->ruts[$rut]));

        $this->ruts[$rut] = true;

        return $rut;
    }

    private function crearPlanes(): void
    {
        for ($mes = 0; $mes < 2; $mes++) {
            $inicioMes = $this->inicio->copy()->addMonthsNoOverflow($mes);
            $total = $mes === 0 ? 48 : 52;
            $origenes = array_merge(
                array_fill(0, $mes === 0 ? 28 : 30, 'pos'),
                array_fill(0, $mes === 0 ? 14 : 15, 'cotizacion'),
                array_fill(0, $mes === 0 ? 6 : 7, 'servicio'),
            );
            shuffle($origenes);
            foreach ($origenes as $indice => $tipo) {
                $dia = 1 + (int) floor($indice * ($inicioMes->daysInMonth - 1) / max(1, $total - 1));
                $fecha = $inicioMes->copy()->day($dia)->setTime(mt_rand(9, 18), mt_rand(0, 59), mt_rand(0, 59));
                $lineas = $this->lineasProductos($tipo === 'servicio' ? mt_rand(0, 2) : mt_rand(1, 4), $tipo);
                $cliente = $tipo === 'pos' && $indice % 4 === 0
                    ? null
                    : $this->clienteAleatorio();
                $this->planes[] = [
                    'tipo' => $tipo,
                    'fecha' => $fecha,
                    'cliente' => $cliente,
                    'lineas' => $lineas,
                    'medio_pago' => ['Efectivo', 'Transferencia', 'Tarjeta'][mt_rand(0, 2)],
                ];
            }
        }
        usort($this->planes, fn (array $a, array $b): int => $a['fecha']->getTimestamp() <=> $b['fecha']->getTimestamp());
    }

    private function clienteAleatorio(): array
    {
        return $this->clientes[array_rand($this->clientes)];
    }

    /** @return array<int, array{producto: object, cantidad: int, precio: float, subtotal: float}> */
    private function lineasProductos(int $cantidadLineas, string $tipo): array
    {
        $lineas = [];
        $limitePopular = min(120, count($this->productos));
        while (count($lineas) < $cantidadLineas) {
            $indice = mt_rand(1, 100) <= 70
                ? mt_rand(0, $limitePopular - 1)
                : mt_rand(0, count($this->productos) - 1);
            $producto = $this->productos[$indice];
            $cantidad = $tipo === 'cotizacion' ? mt_rand(1, 8) : mt_rand(1, 4);
            $lineas[(int) $producto->id_producto] = [
                'producto' => $producto,
                'cantidad' => $cantidad,
                'precio' => round((float) $producto->precio, 2),
                'subtotal' => round((float) $producto->precio * $cantidad, 2),
            ];
        }

        return array_values($lineas);
    }

    private function registrarStockInicialHistorico(): void
    {
        $vendido = [];
        foreach ($this->planes as $plan) {
            foreach ($plan['lineas'] as $linea) {
                $id = (int) $linea['producto']->id_producto;
                $vendido[$id] = ($vendido[$id] ?? 0) + (int) $linea['cantidad'];
            }
        }

        foreach ($vendido as $idProducto => $cantidadVendida) {
            $producto = collect($this->productos)->first(fn (object $item): bool => (int) $item->id_producto === $idProducto);
            $stockInicial = (int) $this->stockActual[$idProducto] + $cantidadVendida;
            $cantidadEntrada = $stockInicial;
            $costoUnitario = round((float) $producto->precio / 1.19 / 1.35, 2);
            $fecha = $this->inicio->copy()->subDays(2)->setTime(9, 30);
            DB::table('inventario_movimientos')->insert([
                'id_producto' => $idProducto,
                'user_id' => $this->adminId,
                'tipo' => 'adquisicion',
                'cantidad' => $cantidadEntrada,
                'stock_anterior' => 0,
                'stock_nuevo' => $stockInicial,
                'motivo' => 'Compra / Adquisición',
                'proveedor_id' => $this->proveedor->id,
                'proveedor' => $this->proveedor->nombre,
                'contacto_proveedor' => $this->proveedor->contacto,
                'documento_proveedor' => 'FC-'.(++$this->documento),
                'precio_entrada' => round($costoUnitario * $cantidadEntrada, 2),
                'cantidad_adquirida' => $cantidadEntrada,
                'costo_unitario_neto' => $costoUnitario,
                'costo_total_neto' => round($costoUnitario * $cantidadEntrada, 2),
                'observaciones' => 'Abastecimiento inicial del período.',
                'fecha_evento' => $fecha->toDateString(),
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ]);
            $this->stockHistorico[$idProducto] = $stockInicial;
        }
    }

    /** @param array<string, mixed> $plan */
    private function crearVentaPos(array $plan): void
    {
        $lineas = $plan['lineas'];
        $cliente = $plan['cliente'];
        $total = round(array_sum(array_column($lineas, 'subtotal')), 2);
        $neto = round($total / 1.19, 2);
        $idVenta = $this->insertarVenta($plan, [
            'tipo_documento' => $cliente && $cliente['empresa'] ? 'Factura Electrónica' : 'Boleta Electrónica',
            'cotizacion_version_id' => null,
            'neto' => $neto,
            'iva' => round($total - $neto, 2),
            'total' => $total,
            'medio_pago' => $plan['medio_pago'],
        ]);
        $this->insertarDetallesYSalidas($idVenta, $lineas, $plan['fecha']);
    }

    /** @param array<string, mixed> $plan */
    private function crearCotizacionCompletada(array $plan): void
    {
        $cliente = $plan['cliente'];
        $lineas = $plan['lineas'];
        $fechaSolicitud = $plan['fecha']->copy()->subDays(mt_rand(2, 5));
        $fechaRevision = $fechaSolicitud->copy()->addMinutes(mt_rand(20, 120));
        $fechaAceptada = $plan['fecha']->copy()->subMinutes(mt_rand(5, 30));
        $snapshot = $this->datosCliente($cliente);
        $idSolicitud = DB::table('solicitud_webs')->insertGetId([
            'fecha' => $fechaSolicitud,
            'estado' => 'Entregado y completado',
            'tipo_solicitud' => 'pedido',
            'id_cliente' => $cliente['id'],
            'datos_cliente' => $snapshot,
            'contacto' => $cliente['contacto'],
            'cargo' => $cliente['empresa'] ? 'Encargado de compras' : null,
            'detalles_productos' => json_encode(array_map(fn (array $linea): array => [
                'id_producto' => $linea['producto']->id_producto,
                'cantidad' => $linea['cantidad'],
            ], $lineas), JSON_THROW_ON_ERROR),
            'atendida_at' => $plan['fecha'],
            'created_at' => $fechaSolicitud,
            'updated_at' => $plan['fecha'],
        ]);
        $idCotizacion = DB::table('cotizaciones')->insertGetId([
            'solicitud_id' => $idSolicitud,
            'creada_por' => $this->adminId,
            'estado' => 'aceptada',
            'ultima_version' => 1,
            'revisada_at' => $fechaRevision,
            'created_at' => $fechaSolicitud,
            'updated_at' => $fechaAceptada,
        ]);
        $totalProductos = round(array_sum(array_column($lineas, 'subtotal')), 2);
        $neto = round($totalProductos / 1.19, 2);
        $idVersion = DB::table('cotizacion_versiones')->insertGetId([
            'cotizacion_id' => $idCotizacion,
            'revisada_por' => $this->adminId,
            'numero_version' => 1,
            'estado' => 'aceptada',
            'neto' => $neto,
            'iva' => round($totalProductos - $neto, 2),
            'costo_despacho' => 0,
            'total' => $totalProductos,
            'metodo_entrega' => 'por_coordinar',
            'vigente_hasta' => $fechaRevision->copy()->addDays(7),
            'enviada_at' => $fechaRevision,
            'email_estado' => 'aceptado_por_smtp',
            'whatsapp_estado' => 'aceptado_por_meta',
            'aceptada_at' => $fechaAceptada,
            'telefono_aceptacion' => $cliente['telefono'],
            'datos_cliente' => $snapshot,
            'created_at' => $fechaRevision,
            'updated_at' => $fechaAceptada,
        ]);

        foreach ($lineas as $linea) {
            DB::table('cotizacion_detalles')->insert([
                'version_id' => $idVersion,
                'producto_id' => $linea['producto']->id_producto,
                'nombre_producto' => $linea['producto']->nombre,
                'codigo_producto' => $linea['producto']->codigo_barra,
                'cantidad' => $linea['cantidad'],
                'precio_unitario' => $linea['precio'],
                'subtotal' => $linea['subtotal'],
                'created_at' => $fechaRevision,
                'updated_at' => $fechaRevision,
            ]);
        }

        $idVenta = $this->insertarVenta($plan, [
            'tipo_documento' => $cliente['empresa'] ? 'Factura Electrónica' : 'Boleta Electrónica',
            'cotizacion_version_id' => $idVersion,
            'neto' => $neto,
            'iva' => round($totalProductos - $neto, 2),
            'total' => $totalProductos,
            'medio_pago' => $plan['medio_pago'],
        ]);
        $this->insertarDetallesYSalidas($idVenta, $lineas, $plan['fecha']);
        DB::table('solicitud_webs')->where('id_solicitud', $idSolicitud)->update(['venta_id' => $idVenta]);
    }

    /** @param array<string, mixed> $plan */
    private function crearServicioCompletado(array $plan): void
    {
        $cliente = $plan['cliente'];
        $lineas = $plan['lineas'];
        $precioServicio = (float) [25000, 35000, 48000, 62000, 85000, 115000][mt_rand(0, 5)];
        $descripcion = [
            'Mantención preventiva de equipos y revisión del sistema eléctrico.',
            'Reparación de falla hidráulica y ajuste de componentes.',
            'Soldadura estructural y reforzamiento de pieza metálica.',
        ][mt_rand(0, 2)];
        $tipoServicio = ['Mantención', 'Reparación', 'Soldadura'][mt_rand(0, 2)];
        $total = round($precioServicio + array_sum(array_column($lineas, 'subtotal')), 2);
        $neto = round($total / 1.19, 2);
        $snapshot = $this->datosCliente($cliente);
        $idSolicitud = DB::table('solicitud_webs')->insertGetId([
            'fecha' => $plan['fecha']->copy()->subDays(1),
            'estado' => 'Finalizado y pagado',
            'tipo_solicitud' => 'servicio',
            'tipo_servicio' => $tipoServicio,
            'descripcion_servicio' => $descripcion,
            'id_cliente' => $cliente['id'],
            'datos_cliente' => $snapshot,
            'contacto' => $cliente['contacto'],
            'cargo' => $cliente['empresa'] ? 'Encargado de mantención' : null,
            'detalles_productos' => json_encode([]),
            'observaciones' => 'Trabajo finalizado y entrega conforme.',
            'atendida_at' => $plan['fecha'],
            'created_at' => $plan['fecha']->copy()->subDay(),
            'updated_at' => $plan['fecha'],
        ]);
        $idVenta = $this->insertarVenta($plan, [
            'tipo_documento' => 'Resumen interno',
            'cotizacion_version_id' => null,
            'neto' => $neto,
            'iva' => round($total - $neto, 2),
            'total' => $total,
            'medio_pago' => $plan['medio_pago'],
        ], $descripcion);
        DB::table('detalle_ventas')->insert([
            'id_venta' => $idVenta,
            'id_producto' => null,
            'descripcion' => $descripcion,
            'cantidad' => 1,
            'precio_unitario' => $precioServicio,
            'subtotal' => $precioServicio,
            'created_at' => $plan['fecha'],
            'updated_at' => $plan['fecha'],
        ]);
        $this->insertarDetallesYSalidas($idVenta, $lineas, $plan['fecha']);
        DB::table('solicitud_webs')->where('id_solicitud', $idSolicitud)->update(['venta_id' => $idVenta]);
    }

    /** @param array<string, mixed> $plan */
    private function insertarVenta(array $plan, array $valores, ?string $descripcionServicio = null): int
    {
        $cliente = $plan['cliente'];
        $datosCliente = $cliente ? $this->datosCliente($cliente) : null;
        $formaPago = 'Contado';
        $datosResumen = [
            'nombre' => $cliente['nombre'] ?? null,
            'apellido' => $cliente['apellido'] ?? null,
            'rut' => $cliente['rut'] ?? null,
            'giro' => $cliente['giro'] ?? null,
            'contacto' => $cliente['contacto'] ?? null,
            'correo' => $cliente['correo'] ?? null,
            'telefono' => $cliente['telefono'] ?? null,
            'direccion' => $cliente['direccion'] ?? null,
            'region' => $cliente['region'] ?? null,
            'comuna' => $cliente['comuna'] ?? null,
            'ciudad' => $cliente['ciudad'] ?? null,
            'forma_pago' => $formaPago,
            'medio_pago' => $plan['medio_pago'],
            'tipo_venta' => 'del_giro',
            'tipo_compra' => 'del_giro',
        ];

        return DB::table('ventas')->insertGetId([
            'fecha' => $plan['fecha'],
            'tipo_documento' => $valores['tipo_documento'],
            'folio_sii' => $plan['tipo'] === 'pos' && $cliente === null ? mt_rand(10000, 99999) : null,
            'neto' => $valores['neto'],
            'iva' => $valores['iva'],
            'total' => $valores['total'],
            'medio_pago' => $valores['medio_pago'],
            'estado_sii' => 'Pendiente',
            'user_id' => $this->adminId,
            'id_cliente' => $cliente['id'] ?? null,
            'contacto' => $cliente['contacto'] ?? null,
            'cargo' => $cliente && $cliente['empresa'] ? 'Encargado de compras' : null,
            'datos_cliente' => $datosCliente,
            'datos_resumen' => $cliente || $descripcionServicio ? json_encode($datosResumen, JSON_THROW_ON_ERROR) : null,
            'cotizacion_version_id' => $valores['cotizacion_version_id'],
            'estado_venta' => 'confirmada',
            'estado_pago' => 'pagado',
            'estado_facturacion' => 'pendiente',
            'estado_entrega' => 'entregada',
            'monto_pagado' => $valores['total'],
            'pago_confirmado_at' => $plan['fecha'],
            'stock_descontado_at' => $plan['fecha'],
            'confirmada_at' => $plan['fecha'],
            'entregada_at' => $plan['fecha'],
            'created_at' => $plan['fecha'],
            'updated_at' => $plan['fecha'],
        ]);
    }

    /** @param array<int, array{producto: object, cantidad: int, precio: float, subtotal: float}> $lineas */
    private function insertarDetallesYSalidas(int $idVenta, array $lineas, Carbon $fecha): void
    {
        foreach ($lineas as $linea) {
            DB::table('detalle_ventas')->insert([
                'id_venta' => $idVenta,
                'id_producto' => $linea['producto']->id_producto,
                'descripcion' => $linea['producto']->nombre,
                'cantidad' => $linea['cantidad'],
                'precio_unitario' => $linea['precio'],
                'subtotal' => $linea['subtotal'],
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ]);
            $idProducto = (int) $linea['producto']->id_producto;
            $stockAnterior = $this->stockHistorico[$idProducto];
            $stockNuevo = $stockAnterior - (int) $linea['cantidad'];
            if ($stockNuevo < 0) {
                throw new RuntimeException("Stock histórico negativo para {$linea['producto']->nombre}.");
            }
            DB::table('inventario_movimientos')->insert([
                'id_producto' => $idProducto,
                'user_id' => $this->adminId,
                'tipo' => 'venta',
                'cantidad' => -(int) $linea['cantidad'],
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $stockNuevo,
                'motivo' => 'Venta registrada',
                'fecha_evento' => $fecha->toDateString(),
                'id_venta' => $idVenta,
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ]);
            $this->stockHistorico[$idProducto] = $stockNuevo;
        }
    }

    /** @param array<string, mixed> $cliente */
    private function datosCliente(array $cliente): string
    {
        return json_encode(collect($cliente)->except(['id', 'empresa', 'creado_at'])->all(), JSON_THROW_ON_ERROR);
    }

    private function validarInventarioPreservado(): void
    {
        $diferencias = DB::table('productos')
            ->whereIn('id_producto', array_keys($this->stockHistorico))
            ->get(['id_producto', 'stock'])
            ->filter(fn (object $producto): bool => (int) $producto->stock !== ($this->stockHistorico[(int) $producto->id_producto] ?? (int) $producto->stock));
        if ($diferencias->isNotEmpty()) {
            throw new RuntimeException('El inventario histórico no termina en el stock actual.');
        }
        foreach ($this->stockActual as $idProducto => $stock) {
            if (($this->stockHistorico[$idProducto] ?? $stock) !== $stock) {
                throw new RuntimeException("El stock del producto {$idProducto} no fue preservado.");
            }
        }
    }
}

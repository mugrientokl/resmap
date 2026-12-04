<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CotizacionVersion;
use App\Models\SolicitudWeb;
use App\Models\User;
use App\Models\Venta;
use App\Services\ResumenInternoVentaPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResumenInternoVentaTest extends TestCase
{
    public function test_pos_can_register_simple_sale_without_customer_data(): void
    {
        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        $categoriaId = DB::table('categorias')->insertGetId([
            'nombre_categoria' => 'Ventas simples',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $productoId = DB::table('productos')->insertGetId([
            'codigo_barra' => 'RES-SIMPLE',
            'nombre' => 'Producto simple',
            'precio' => 1190,
            'stock' => 5,
            'stock_critico' => 1,
            'id_categoria' => $categoriaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($vendedor)->postJson('/ventas', [
            'con_datos_cliente' => false,
            'medio_pago' => 'Tarjeta',
            'detalles' => [['id_producto' => $productoId, 'cantidad' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('folio_sii');
        $this->postJson('/ventas', [
            'con_datos_cliente' => false,
            'medio_pago' => 'Tarjeta',
            'folio_sii' => 12345678901,
            'detalles' => [['id_producto' => $productoId, 'cantidad' => 1]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('folio_sii');
        $this->actingAs($vendedor)->postJson('/ventas', [
            'con_datos_cliente' => false,
            'folio_sii' => 125438,
            'detalles' => [['id_producto' => $productoId, 'cantidad' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('medio_pago');
        $this->assertDatabaseCount('ventas', 0);

        $this->actingAs($vendedor)->postJson('/ventas', [
            'con_datos_cliente' => false,
            'folio_sii' => 125438,
            'medio_pago' => 'Efectivo',
            'detalles' => [['id_producto' => $productoId, 'cantidad' => 2]],
        ])->assertCreated();

        $venta = Venta::firstOrFail();
        $this->assertNull($venta->id_cliente);
        $this->assertNull($venta->datos_cliente);
        $this->assertSame('Efectivo', $venta->medio_pago);
        $this->assertSame(125438, $venta->folio_sii);
        $this->assertSame(2380, (int) $venta->total);
        $this->assertDatabaseCount('clientes', 0);
        $this->assertSame(3, (int) DB::table('productos')->where('id_producto', $productoId)->value('stock'));

        $this->postJson('/ventas', [
            'con_datos_cliente' => false,
            'medio_pago' => 'Efectivo',
            'detalles' => [['id_producto' => $productoId, 'cantidad' => 1]],
        ])->assertCreated()
            ->assertJsonPath('resultado.venta.folio_sii', null);

        $ventaEfectivo = Venta::query()->latest('id_venta')->firstOrFail();
        $this->assertNull($ventaEfectivo->folio_sii);
        $this->assertSame(2, (int) DB::table('productos')->where('id_producto', $productoId)->value('stock'));

        $this->postJson('/ventas', [
            'con_datos_cliente' => false,
            'medio_pago' => 'Transferencia',
            'detalles' => [['id_producto' => $productoId, 'cantidad' => 1]],
        ])->assertCreated();

        $ventaTransferencia = Venta::query()->latest('id_venta')->firstOrFail();
        $this->assertNull($ventaTransferencia->folio_sii);
        $this->assertSame(1, (int) DB::table('productos')->where('id_producto', $productoId)->value('stock'));

        $this->get('/pos')
            ->assertOk()
            ->assertSee('Registrar venta simple')
            ->assertSee('Datos del cliente')
            ->assertSee('id="panel-datos-cliente"', false);
    }

    use RefreshDatabase;

    public function test_pos_sale_offers_internal_summary_download_as_pdf(): void
    {
        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        $categoriaId = DB::table('categorias')->insertGetId([
            'nombre_categoria' => 'Pruebas',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $productoId = DB::table('productos')->insertGetId([
            'codigo_barra' => 'RES-001',
            'nombre' => 'Producto resumen',
            'precio' => 1190,
            'stock' => 5,
            'stock_critico' => 1,
            'id_categoria' => $categoriaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $datosVenta = [
            'tipo_documento' => 'Boleta Electrónica',
            'medio_pago' => 'Efectivo',
            'detalles' => [['id_producto' => $productoId, 'cantidad' => 1]],
        ];

        $this->actingAs($vendedor)
            ->postJson('/ventas', [...$datosVenta, 'detalles' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('detalles');
        $this->assertDatabaseCount('clientes', 0);

        $this->actingAs($vendedor)->postJson('/ventas', $datosVenta)->assertCreated();

        $venta = Venta::firstOrFail();
        $this->assertNull($venta->datos_cliente);
        $this->assertArrayNotHasKey('giro', $venta->datos_resumen);
        $this->assertSame('del_giro', $venta->datos_resumen['tipo_venta']);
        $this->assertSame('del_giro', $venta->datos_resumen['tipo_compra']);
        $this->assertSame('Contado', $venta->datos_resumen['forma_pago']);
        $this->assertNotEmpty($venta->datos_resumen['giro_emisor']);
        $this->assertDatabaseCount('clientes', 0);
        $vistaBoleta = app(ResumenInternoVentaPdf::class)->vista($venta)->render();
        $this->assertStringContainsString('Boleta Electrónica', $vistaBoleta);
        $this->assertStringContainsString('BOLETA ELECTRÓNICA', $vistaBoleta);
        $this->assertStringContainsString('R.U.T.: 76.991.966-K', $vistaBoleta);
        $this->assertStringContainsString('RESMAP SPA - LOS ÁNGELES', $vistaBoleta);
        $this->assertStringContainsString('Venta simple', $vistaBoleta);
        $this->assertStringNotContainsString('Información adicional', $vistaBoleta);

        $this->get('/pos')
            ->assertOk()
            ->assertSee('Registrar venta')
            ->assertSee('Giro del cliente (opcional para boleta)')
            ->assertSee('Datos de venta y facturación')
            ->assertSee('Tipo de documento *')
            ->assertSee('Datos del emisor')
            ->assertSee('Datos del cliente o receptor')
            ->assertDontSee('id="tipo-cliente-venta-persona"', false)
            ->assertDontSee('id="tipo-cliente-venta-empresa"', false)
            ->assertDontSee('Datos para el resumen interno')
            ->assertSee('id="tipo_venta"', false)
            ->assertDontSee('id="tipo_compra"', false)
            ->assertDontSee('Registrar venta e imprimir')
            ->assertSee(route('ventas.resumen-interno', $venta->id_venta), false)
            ->assertSee('Imprimir resumen interno de la venta');

        $this->view('reportes.venta-pdf', [
            'venta' => $venta->load(['user', 'detalles.producto']),
            'cliente' => Cliente::desdeSnapshot($venta->snapshotDatosCliente()),
            'despacho' => 0,
            'logoDataUri' => '',
        ])
            ->assertDontSeeText('CLIENTE / RECEPTOR')
            ->assertSeeText('Tipo de compra: Del giro')
            ->assertSeeInOrder(['Código', 'Producto'])
            ->assertDontSeeText('Modalidad de entrega');

        $respuesta = $this->get(route('ventas.resumen-interno', $venta->id_venta));
        $respuesta->assertOk();
        $this->assertStringContainsString('application/pdf', $respuesta->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());

        $this->get(route('ventas.resumen-interno', ['venta' => $venta->id_venta, 'imprimir' => 1]))
            ->assertOk()
            ->assertSee('window.print()', false)
            ->assertSeeText('Documento interno');
    }

    public function test_customer_giro_is_required_for_invoice_but_optional_for_boleta(): void
    {
        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        $categoriaId = DB::table('categorias')->insertGetId([
            'nombre_categoria' => 'Pruebas',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $productoId = DB::table('productos')->insertGetId([
            'codigo_barra' => 'RES-002',
            'nombre' => 'Producto resumen opcional',
            'precio' => 1190,
            'stock' => 5,
            'stock_critico' => 1,
            'id_categoria' => $categoriaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $datos = [
            'tipo_documento' => 'Boleta Electrónica',
            'medio_pago' => 'Efectivo',
            'rut' => '12.345.678-5',
            'nombre_cliente' => 'Cliente POS',
            'contacto' => 'Contacto POS',
            'correo_cliente' => 'cliente@example.test',
            'direccion_cliente' => 'Av. Norte 123',
            'region_cliente' => 'Biobío',
            'comuna_cliente' => 'Los Ángeles',
            'ciudad_cliente' => 'Los Ángeles',
            'acteco_emisor' => '475201',
            'tipo_venta' => 'del_giro',
            'tipo_compra' => 'del_giro',
            'detalles' => [['id_producto' => $productoId, 'cantidad' => 1]],
        ];

        $this->actingAs($vendedor)->postJson('/ventas', $datos)->assertCreated();
        $this->assertArrayNotHasKey('giro', Venta::firstOrFail()->datos_resumen);

        $datos['tipo_documento'] = 'Factura Electrónica';
        $datos['rut'] = '11.111.111-1';
        $this->actingAs($vendedor)
            ->postJson('/ventas', $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('giro_cliente');
        $this->assertDatabaseCount('ventas', 1);
    }

    public function test_pos_boleta_with_customer_uses_the_person_form_without_rut_or_company_fields(): void
    {
        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        $categoriaId = DB::table('categorias')->insertGetId(['nombre_categoria' => 'Boleta Persona']);
        $productoId = DB::table('productos')->insertGetId([
            'codigo_barra' => 'BOL-PER-001',
            'nombre' => 'Repuesto boleta persona',
            'precio' => 1190,
            'stock' => 2,
            'stock_critico' => 1,
            'id_categoria' => $categoriaId,
        ]);

        $this->actingAs($vendedor)->postJson('/ventas', [
            'con_datos_cliente' => true,
            'tipo_cliente' => 'Persona',
            'tipo_documento' => 'Boleta Electrónica',
            'medio_pago' => 'Transferencia',
            'nombre_cliente' => 'María',
            'apellido' => 'Soto Pérez',
            'correo_cliente' => 'maria@example.test',
            'telefono_cliente' => '+56987654321',
            'region_cliente' => 'Biobío',
            'comuna_cliente' => 'Los Ángeles',
            'ciudad_cliente' => 'Los Ángeles',
            'detalles' => [['id_producto' => $productoId, 'cantidad' => 1]],
        ])->assertCreated();

        $venta = Venta::query()->firstOrFail();
        $this->assertSame('Boleta Electrónica', $venta->tipo_documento);
        $this->assertSame('Soto Pérez', $venta->snapshotDatosCliente()['apellido']);
        $this->assertNull($venta->snapshotDatosCliente()['rut']);
        $this->assertDatabaseHas('clientes', [
            'nombre' => 'María',
            'apellido' => 'Soto Pérez',
            'rut' => null,
        ]);
    }

    public function test_quote_summary_is_only_available_when_the_sale_is_completed(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        [$solicitud, $venta] = $this->crearCotizacionConVenta($admin, [
            'estado_venta' => 'confirmada',
            'estado_facturacion' => 'pendiente',
            'estado_entrega' => 'pendiente',
        ]);

        $this->actingAs($admin)
            ->get(route('solicitudes.show', $solicitud->id_solicitud))
            ->assertOk()
            ->assertDontSee(route('solicitudes.pdf', $solicitud->id_solicitud), false);

        $this->get(route('solicitudes.pdf', $solicitud->id_solicitud))->assertForbidden();
        $this->get(route('ventas.resumen-interno', $venta->id_venta))->assertNotFound();

        $venta->update(['stock_descontado_at' => now()]);

        $this->postJson(route('ventas.generar-resumen', $venta->id_venta), [
            'correo' => 'cliente@empresa',
        ])->assertUnprocessable()->assertJsonValidationErrors('correo');

        $this->get(route('solicitudes.show', $solicitud->id_solicitud))
            ->assertSee(route('ventas.generar-resumen', $venta->id_venta), false)
            ->assertSee('Generar resumen interno')
            ->assertDontSee(route('solicitudes.pdf', $solicitud->id_solicitud), false);

        $respuesta = $this->get(route('solicitudes.pdf', $solicitud->id_solicitud));
        $respuesta->assertNotFound();
        $this->get(route('ventas.resumen-interno', $venta->id_venta))->assertNotFound();
        $this->get(route('reportes.ventas.resumen', $venta->id_venta))->assertNotFound();
    }

    public function test_legacy_quote_summary_is_frozen_on_first_report_download(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        [$solicitud, $venta] = $this->crearCotizacionConVenta($admin, [
            'estado_venta' => 'confirmada',
            'estado_facturacion' => 'pendiente',
            'estado_entrega' => 'pendiente',
        ]);
        $venta->update([
            'stock_descontado_at' => now(),
            'datos_resumen' => ['nombre' => 'Cliente histórico', 'acteco_emisor' => 'PRUEBA-001'],
        ]);

        $this->actingAs($admin)->get(route('solicitudes.show', $solicitud->id_solicitud))
            ->assertDontSee('Generar resumen interno');
        $primeraDescarga = $this->get(route('reportes.ventas.resumen', $venta->id_venta))->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF', $primeraDescarga);
        $this->assertNotNull($venta->fresh()->resumen_interno_pdf);

        $venta->update(['total' => 99999]);
        $this->assertSame($primeraDescarga, $this->get(route('reportes.ventas.resumen', $venta->id_venta))->assertOk()->getContent());
    }

    public function test_seller_can_download_generated_quote_summary_from_its_detail_without_reports_access(): void
    {
        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        [$solicitud, $venta] = $this->crearCotizacionConVenta($vendedor, ['estado_venta' => 'confirmada']);
        $venta->update(['stock_descontado_at' => now(), 'estado_pago' => 'pagado']);
        $urlDescarga = route('ventas.resumen-interno', $venta->id_venta);

        $this->actingAs($vendedor)->get(route('solicitudes.show', $solicitud->id_solicitud))
            ->assertDontSee($urlDescarga, false);
        $this->get($urlDescarga)->assertNotFound();
        $this->get(route('reportes.ventas.resumen', $venta->id_venta))->assertForbidden();

        $this->post(route('ventas.generar-resumen', $venta->id_venta), [
            'tipo_documento' => 'Factura Electrónica',
            'medio_pago' => 'Transferencia',
            'forma_pago' => 'Contado',
            'acteco_emisor' => '453000',
            'tipo_venta' => 'del_giro',
            'tipo_compra' => 'del_giro',
            'nombre' => 'Empresa de prueba',
            'rut' => '12.345.678-5',
            'giro' => 'Comercio de repuestos',
            'direccion' => 'Calle 123',
            'region' => 'Biobío',
            'comuna' => 'Los Ángeles',
            'ciudad' => 'Los Ángeles',
            'contacto' => 'Contacto de prueba',
            'correo' => 'prueba@example.test',
            'telefono' => '+56912345678',
            'numero_oc' => 'OCPRUEBA',
        ])->assertRedirect()->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Resumen interno generado. Puedes descargarlo desde el detalle de la cotización.');
        $pdfGuardado = base64_decode($venta->fresh()->resumen_interno_pdf, true);
        $this->assertStringStartsWith('%PDF', $pdfGuardado);
        $this->get(route('solicitudes.show', $solicitud->id_solicitud))
            ->assertSeeInOrder(['Descargar cotización PDF', 'Descargar resumen interno PDF'])
            ->assertSee($urlDescarga, false);
        $this->get($urlDescarga)->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertContent($pdfGuardado);
        $venta->update(['total' => 99999]);
        $this->get($urlDescarga)->assertContent($pdfGuardado);

        $sinPermisos = User::factory()->create(['rol' => 'Vendedor']);
        $sinPermisos->forceFill(['permisos' => []])->save();
        $this->actingAs($sinPermisos)->get($urlDescarga)->assertForbidden();
        $sinPermisos->forceFill(['permisos' => ['ventas.ver']])->save();
        $this->actingAs($sinPermisos->fresh())->get($urlDescarga)->assertForbidden();
        $sinPermisos->forceFill(['permisos' => ['cotizaciones.ver']])->save();
        $this->actingAs($sinPermisos->fresh())->get($urlDescarga)->assertOk()->assertContent($pdfGuardado);
    }

    public function test_quote_summary_locks_the_only_available_service_area(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        [$solicitud, $venta] = $this->crearCotizacionConVenta($admin, ['estado_venta' => 'confirmada']);
        $venta->update(['stock_descontado_at' => now(), 'estado_pago' => 'pagado']);

        $this->actingAs($admin)
            ->get(route('solicitudes.show', $solicitud->id_solicitud))
            ->assertOk()
            ->assertSee('name="region" value="Biobío" data-zona-bloqueada="true"', false)
            ->assertSee('name="comuna" value="Los Ángeles" data-zona-bloqueada="true"', false)
            ->assertSee('name="ciudad" value="Los Ángeles" data-zona-bloqueada="true"', false)
            ->assertSee('resumen-zona-bloqueada', false);

        $html = app(ResumenInternoVentaPdf::class)->vista($venta)->render();
        $this->assertStringContainsString('FACTURA ELECTRÓNICA', $html);
        $this->assertStringContainsString('RESUMEN INTERNO NO TRIBUTARIO', $html);
        $this->assertStringContainsString('RESMAP SPA - LOS ÁNGELES', $html);
    }

    /**
     * @param  array<string, string>  $estados
     * @return array{0: SolicitudWeb, 1: Venta}
     */
    private function crearCotizacionConVenta(User $usuario, array $estados): array
    {
        $cliente = Cliente::create(['rut' => '11.111.111-1', 'nombre' => 'Cliente B2B']);
        $solicitud = SolicitudWeb::create([
            'fecha' => now(),
            'estado' => 'Pendiente',
            'tipo_solicitud' => 'productos',
            'id_cliente' => $cliente->id_cliente,
            'detalles_productos' => [],
        ]);
        $cotizacion = Cotizacion::create([
            'solicitud_id' => $solicitud->id_solicitud,
            'creada_por' => $usuario->id,
            'estado' => 'aceptada',
            'ultima_version' => 1,
        ]);
        $version = CotizacionVersion::create([
            'cotizacion_id' => $cotizacion->id_cotizacion,
            'numero_version' => 1,
            'estado' => 'aceptada',
            'neto' => 1000,
            'iva' => 190,
            'costo_despacho' => 0,
            'total' => 1190,
            'metodo_entrega' => 'retiro',
            'vigente_hasta' => now()->addDays(7),
        ]);
        $venta = Venta::create([
            'fecha' => now(),
            'tipo_documento' => 'Factura Electrónica',
            'neto' => 1000,
            'iva' => 190,
            'total' => 1190,
            'medio_pago' => 'Transferencia',
            'estado_pago' => 'pagado',
            'cotizacion_version_id' => $version->id_version,
            'user_id' => $usuario->id,
            'id_cliente' => $cliente->id_cliente,
        ] + $estados);
        $solicitud->update(['venta_id' => $venta->id_venta]);

        return [$solicitud, $venta];
    }
}

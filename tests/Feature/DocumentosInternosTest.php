<?php

namespace Tests\Feature;

use App\Models\Cotizacion;
use App\Models\CotizacionVersion;
use App\Models\GuiaDespacho;
use App\Models\NotaCredito;
use App\Models\SolicitudWeb;
use App\Models\User;
use App\Models\Venta;
use App\Services\ResumenInternoVentaPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentosInternosTest extends TestCase
{
    use RefreshDatabase;

    public function test_guia_sale_invoice_and_cancellation_change_stock_only_once(): void
    {
        $this->travelTo(Carbon::parse('2025-01-15 12:00:00'));
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(10);
        $datos = $this->datosGuia($producto, 2);
        $this->actingAs($admin);

        $primera = $this->postJson(route('guias.emitir'), $datos)->assertCreated()->json();
        $this->postJson(route('guias.emitir'), $datos)->assertCreated()->assertJsonPath('pdf', $primera['pdf']);
        $modificada = $datos;
        $modificada['detalles'][0]['cantidad'] = 3;
        $this->postJson(route('guias.emitir'), $modificada)->assertConflict();
        $this->get($primera['pdf'])->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $datos['clave_idempotencia'] = (string) Str::uuid();
        $datos['detalles'][0]['cantidad'] = 1;
        $this->postJson(route('guias.emitir'), $datos)->assertCreated();
        $this->assertSame(7, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));

        $guias = GuiaDespacho::orderBy('id')->pluck('id')->all();
        $facturacion = ['rut' => $datos['rut'], 'guias' => $guias, 'clave_idempotencia' => (string) Str::uuid()];
        $this->travelTo(Carbon::parse('2025-02-10 23:59:00'));
        $respuesta = $this->postJson(route('reportes.guias.facturar'), $facturacion)->assertCreated()->json();
        $this->postJson(route('reportes.guias.facturar'), $facturacion)->assertCreated()->assertJsonPath('pdf', $respuesta['pdf']);
        $this->postJson(route('reportes.guias.facturar'), [...$facturacion, 'guias' => [$guias[0]]])->assertConflict();
        $this->get($respuesta['pdf'])->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $venta = Venta::firstOrFail();
        $this->assertSame(3570.0, (float) $venta->total);
        $this->assertNull($venta->medio_pago);
        $this->assertSame('Crédito', $venta->datos_resumen['forma_pago']);
        $this->getJson(route('reportes.ventas.detalle', $venta->id_venta))->assertOk()->assertJsonPath('medio_pago', 'Crédito');
        $this->get(route('reportes.index', ['anio' => 2025]))->assertOk()->assertSee('Crédito');
        $this->assertSame(7, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));
        $this->assertSame(2, GuiaDespacho::where('estado', 'facturada')->count());
        $vista = app(ResumenInternoVentaPdf::class)->vista($venta)->render();
        $this->assertStringContainsString('Ref. guía de despacho N.º '.$guias[0], $vista);
        $this->assertStringContainsString('Ref. guía de despacho N.º '.$guias[1], $vista);
        $this->assertStringContainsString(': Crédito', $vista);
        $this->assertStringNotContainsString('<td>Pagado</td>', $vista);
        $this->assertStringNotContainsString('<td>Saldo</td>', $vista);
        $facturacion['clave_idempotencia'] = (string) Str::uuid();
        $this->postJson(route('reportes.guias.facturar'), $facturacion)->assertUnprocessable();
        $this->assertSame(1, Venta::count());

        $nota = ['venta_id' => $venta->id_venta, 'motivo' => 1, 'clave_idempotencia' => (string) Str::uuid()];
        $respuestaNota = $this->postJson(route('reportes.notas.emitir'), $nota)->assertCreated()->json();
        $this->postJson(route('reportes.notas.emitir'), $nota)->assertCreated()->assertJsonPath('pdf', $respuestaNota['pdf']);
        $this->postJson(route('reportes.notas.emitir'), [...$nota, 'motivo' => 2, 'texto' => 'Otro texto'])->assertConflict();
        $datosPdfNota = [];
        View::composer('reportes.documento-interno-pdf', function ($vista) use (&$datosPdfNota): void {
            $datosPdfNota = $vista->getData();
        });
        $this->get($respuestaNota['pdf'])->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($venta->id_venta, $datosPdfNota['folioReferencia']);
        $this->assertSame('Anula documento de referencia (devolución total)', $datosPdfNota['referencia']);
        $this->view('reportes.documento-interno-pdf', $datosPdfNota)
            ->assertSeeText('Motivo')
            ->assertDontSeeText('Referencia / motivo')
            ->assertSeeText('Folio:')
            ->assertDontSeeText('Venta interna #');
        $this->assertSame(10, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));
        $this->assertSame(2, GuiaDespacho::where('estado', 'anulada')->count());
        $this->assertSame(1, NotaCredito::count());
        $this->assertNotNull($venta->fresh()->anulada_at);
        $this->getJson(route('reportes.ventas.detalle', $venta->id_venta))->assertOk()->assertJsonPath('estado_venta', 'anulada');
        $nota['clave_idempotencia'] = (string) Str::uuid();
        $this->postJson(route('reportes.notas.emitir'), $nota)->assertUnprocessable();
        $this->assertSame(10, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));
    }

    public function test_credit_corrections_do_not_return_stock_and_reduce_the_later_cancellation(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $this->actingAs($admin)->postJson('/ventas', [
            'con_datos_cliente' => false, 'medio_pago' => 'Efectivo', 'folio_sii' => 123,
            'detalles' => [['id_producto' => $producto, 'cantidad' => 2]],
        ])->assertCreated();
        $venta = Venta::firstOrFail();
        $venta->tipo_documento = 'Factura Electrónica';
        $venta->estado_pago = 'credito_parcial';
        $vistaFactura = app(ResumenInternoVentaPdf::class)->vista($venta)->render();
        $this->assertStringNotContainsString('<td>Pagado</td>', $vistaFactura);
        $this->assertStringNotContainsString('<td>Saldo</td>', $vistaFactura);
        $this->getJson(route('reportes.notas.buscar', ['busqueda' => 'folio', 'numero' => 123]))
            ->assertOk()->assertJsonPath('id', $venta->id_venta);
        $respuestaNota = $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 2, 'texto' => 'Texto corregido', 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();
        $datosPdfNota = [];
        View::composer('reportes.documento-interno-pdf', function ($vista) use (&$datosPdfNota): void {
            $datosPdfNota = $vista->getData();
        });
        $this->get($respuestaNota->json('pdf'))->assertOk();
        $this->assertSame(123, $datosPdfNota['folioReferencia']);
        $this->assertSame('Corrige texto del documento de referencia', $datosPdfNota['referencia']);
        $this->assertSame('Texto corregido', $datosPdfNota['texto']);
        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 3, 'monto' => 1190, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();
        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 3, 'monto' => 1191, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertUnprocessable()->assertJsonValidationErrors('monto');
        $this->assertSame(3, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));
        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 1, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();
        $this->assertSame(5, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));
        $this->assertSame(1190.0, (float) NotaCredito::where('motivo', 1)->firstOrFail()->total);
        $this->assertSame(2380.0, (float) NotaCredito::sum('total'));
    }

    public function test_reports_count_credit_in_the_month_it_is_issued(): void
    {
        $this->travelTo(Carbon::parse('2025-01-15 12:00:00'));
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $this->actingAs($admin)->postJson('/ventas', [
            'con_datos_cliente' => false, 'medio_pago' => 'Efectivo',
            'detalles' => [['id_producto' => $producto, 'cantidad' => 1]],
        ])->assertCreated();
        $venta = Venta::firstOrFail();
        $this->travelTo(Carbon::parse('2025-02-05 12:00:00'));
        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 3, 'monto' => 500, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();

        $this->get(route('reportes.index', ['anio' => 2025, 'mes' => 1]))
            ->assertOk()->assertViewHas('totalNotas', 0.0);
        $this->get(route('reportes.index', ['anio' => 2025, 'mes' => 2]))
            ->assertOk()->assertViewHas('totalNotas', 500.0)->assertDontSee('Total neto del período');
        $csv = $this->get(route('reportes.exportar', ['formato' => 'csv', 'anio' => 2025, 'mes' => 2]))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Notas de crédito del período";500', $csv);
    }

    public function test_expired_and_non_sale_guides_cannot_be_invoiced(): void
    {
        $this->travelTo(Carbon::parse('2025-01-15 12:00:00'));
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $datos = $this->datosGuia($producto, 1);
        $this->actingAs($admin)->postJson(route('guias.emitir'), $datos)->assertCreated();
        $guiaVenta = GuiaDespacho::firstOrFail();
        $datos['clave_idempotencia'] = (string) Str::uuid();
        $datos['tipo_traslado'] = 'interno';
        $this->postJson(route('guias.emitir'), $datos)->assertCreated();
        $otra = GuiaDespacho::orderByDesc('id')->firstOrFail();
        $this->assertSame(4, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));
        $this->postJson(route('reportes.guias.facturar'), [
            'rut' => $datos['rut'], 'guias' => [$otra->id], 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertUnprocessable();
        $this->travelTo(Carbon::parse('2025-02-11 00:00:00'));
        $this->postJson(route('reportes.guias.facturar'), [
            'rut' => $datos['rut'], 'guias' => [$guiaVenta->id], 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertUnprocessable();
        $this->assertSame(0, Venta::count());
        $this->assertSame('pendiente', $guiaVenta->fresh()->estado);
    }

    public function test_sellers_cannot_issue_credit_notes_or_invoice_guides(): void
    {
        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        $this->actingAs($vendedor);
        $this->postJson(route('reportes.notas.emitir'), [])->assertForbidden();
        $this->postJson(route('reportes.guias.facturar'), [])->assertForbidden();
        $this->assertSame(0, NotaCredito::count());
        $this->assertSame(0, Venta::count());
    }

    public function test_insufficient_stock_does_not_create_a_guide_or_customer(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(1);
        $this->actingAs($admin)->postJson(route('guias.emitir'), $this->datosGuia($producto, 2))
            ->assertUnprocessable()->assertJsonValidationErrors('detalles');
        $this->assertDatabaseCount('guias_despacho', 0);
        $this->assertDatabaseCount('clientes', 0);
        $this->assertSame(1, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));
    }

    public function test_guide_quantity_must_be_an_integer_between_one_and_9999(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(10000);
        $this->actingAs($admin);

        foreach ([0, 10000, '1e2', '1.5'] as $cantidad) {
            $datos = $this->datosGuia($producto, 1);
            $datos['detalles'][0]['cantidad'] = $cantidad;
            $this->postJson(route('guias.emitir'), $datos)
                ->assertUnprocessable()->assertJsonValidationErrors('detalles.0.cantidad');
        }
        $this->assertDatabaseCount('guias_despacho', 0);
        $this->postJson(route('guias.emitir'), $this->datosGuia($producto, 9999))->assertCreated();
        $this->assertSame(1, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));
    }

    public function test_ambiguous_folio_requires_search_by_sale_number(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $this->actingAs($admin)->postJson('/ventas', [
            'con_datos_cliente' => false, 'medio_pago' => 'Efectivo', 'folio_sii' => 123,
            'detalles' => [['id_producto' => $producto, 'cantidad' => 1]],
        ])->assertCreated();
        $venta = Venta::firstOrFail();
        $otra = $venta->replicate();
        $otra->tipo_documento = 'Factura Electrónica';
        $otra->save();

        $this->getJson(route('reportes.notas.buscar', ['busqueda' => 'folio', 'numero' => 123]))
            ->assertUnprocessable()->assertJsonValidationErrors('numero');
        $this->getJson(route('reportes.notas.buscar', ['busqueda' => 'venta', 'numero' => $otra->id_venta]))
            ->assertOk()->assertJsonPath('id', $otra->id_venta);
    }

    public function test_sale_without_matching_stock_movements_cannot_be_cancelled(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $this->actingAs($admin)->postJson('/ventas', [
            'con_datos_cliente' => false, 'medio_pago' => 'Efectivo',
            'detalles' => [['id_producto' => $producto, 'cantidad' => 1]],
        ])->assertCreated();
        $venta = Venta::firstOrFail();
        DB::table('inventario_movimientos')->where('id_venta', $venta->id_venta)->update(['cantidad' => -2]);

        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 1, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertUnprocessable()->assertJsonValidationErrors('venta_id');
        $this->assertSame(4, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));
        $this->assertNull($venta->fresh()->anulada_at);
        $this->assertDatabaseCount('notas_credito', 0);
    }

    public function test_seller_may_download_own_guide_but_not_another_sellers_guide(): void
    {
        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        $otro = User::factory()->create(['rol' => 'Vendedor']);
        $producto = $this->producto(5);
        $respuesta = $this->actingAs($vendedor)->postJson(route('guias.emitir'), $this->datosGuia($producto, 1))->assertCreated();
        $this->get($respuesta->json('pdf'))->assertOk();
        $this->actingAs($otro)->get($respuesta->json('pdf'))->assertForbidden();
    }

    public function test_guide_and_credit_pages_render_their_forms(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $this->actingAs($admin)->get(route('productos.index'))->assertOk()->assertDontSee('Emitir guía de despacho');
        $this->get(route('reportes.guias.index'))->assertOk()
            ->assertSee('Emitir guía de despacho')->assertSee('Facturar guías')
            ->assertSee('Atención / contacto')->assertSee('Cargo o área')
            ->assertSee('id="guia-region"', false);
        $this->get(route('reportes.notas.index'))->assertOk()->assertSee('Emitir nota');
    }

    public function test_admin_navigation_lists_documents_after_activity_without_report_header_links(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $reporte = $this->actingAs($admin)->get(route('reportes.index'))->assertOk()
            ->assertSeeInOrder(['Registro de Actividad', 'Guías de despacho', 'Notas de crédito', 'Clientes']);
        preg_match('~<header class="report-sales-header\b.*?</header>~s', $reporte->getContent(), $cabecera);
        $this->assertNotEmpty($cabecera);
        $this->assertStringNotContainsString(route('reportes.guias.index'), $cabecera[0]);
        $this->assertStringNotContainsString(route('reportes.notas.index'), $cabecera[0]);

        foreach (['reportes.guias.index', 'reportes.notas.index'] as $ruta) {
            $contenido = $this->get(route($ruta))->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~href="'.preg_quote(route($ruta), '~').'" class="nav-link"\s+aria-current="page"~', $contenido);
            $this->assertDoesNotMatchRegularExpression('~href="'.preg_quote(route('reportes.index'), '~').'" class="nav-link"\s+aria-current="page"~', $contenido);
        }

        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        $this->actingAs($vendedor)->get(route('productos.index'))->assertOk()
            ->assertDontSee(route('reportes.guias.index'), false)
            ->assertDontSee(route('reportes.notas.index'), false);
    }

    public function test_guide_validates_company_contact_and_accepts_optional_address(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $datos = $this->datosGuia($producto, 1);
        $this->actingAs($admin)->postJson(route('guias.emitir'), [
            ...$datos, 'correo' => 'empresa@localhost', 'contacto' => '123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['correo', 'contacto']);
        unset($datos['direccion']);
        $datos['cargo'] = 'Compras';
        $this->postJson(route('guias.emitir'), $datos)->assertCreated();
        $this->assertDatabaseCount('guias_despacho', 1);
        $this->assertSame('Compras', GuiaDespacho::firstOrFail()->datos_cliente['cargo']);
    }

    public function test_deleting_a_product_preserves_the_guide_and_blocks_unsafe_billing(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $datos = $this->datosGuia($producto, 1);
        $this->actingAs($admin)->postJson(route('guias.emitir'), $datos)->assertCreated();
        $guia = GuiaDespacho::firstOrFail();

        $this->delete(route('productos.destroy', $producto))->assertRedirect();
        $this->get(route('guias.pdf', $guia))->assertOk();
        $this->postJson(route('reportes.guias.facturar'), [
            'rut' => $datos['rut'], 'guias' => [$guia->id], 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertUnprocessable()->assertJsonValidationErrors('guias');
        $this->assertSame('pendiente', $guia->fresh()->estado);
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_billed_invoice_remains_downloadable_when_its_product_is_deleted(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $datos = $this->datosGuia($producto, 1);
        $this->actingAs($admin)->postJson(route('guias.emitir'), $datos)->assertCreated();
        $guia = GuiaDespacho::firstOrFail();
        $respuesta = $this->postJson(route('reportes.guias.facturar'), [
            'rut' => $datos['rut'], 'guias' => [$guia->id], 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();
        $pdfOriginal = $this->get($respuesta->json('pdf'))->assertOk()->getContent();

        $this->delete(route('productos.destroy', $producto))->assertRedirect();
        $this->assertSame($pdfOriginal, $this->get($respuesta->json('pdf'))->assertOk()->getContent());
        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $guia->fresh()->venta_id, 'motivo' => 1, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertUnprocessable();
    }

    public function test_cancelled_service_sale_cannot_receive_a_later_payment(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $this->actingAs($admin)->postJson('/ventas', [
            'con_datos_cliente' => false, 'medio_pago' => 'Efectivo',
            'detalles' => [['id_producto' => $producto, 'cantidad' => 1]],
        ])->assertCreated();
        $venta = Venta::firstOrFail();
        $venta->update(['estado_pago' => 'pendiente']);
        DB::table('solicitud_webs')->insert([
            'fecha' => now(), 'estado' => 'Finalizado pendiente de pago', 'tipo_solicitud' => 'servicio',
            'id_cliente' => null, 'venta_id' => $venta->id_venta, 'detalles_productos' => '[]',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 1, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();

        $this->post(route('ventas.confirmar-pago', $venta), ['medio_pago' => 'Efectivo'])->assertSessionHasErrors('venta');
        $this->assertSame('pendiente', $venta->fresh()->estado_pago);
        $this->getJson(route('solicitudes.index'))->assertOk()
            ->assertJsonPath('data.0.estado_comercial.titulo', 'Venta anulada');
    }

    public function test_pending_service_payment_uses_the_balance_after_a_credit_correction(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $this->actingAs($admin)->postJson('/ventas', [
            'con_datos_cliente' => false, 'medio_pago' => 'Efectivo',
            'detalles' => [['id_producto' => $producto, 'cantidad' => 1]],
        ])->assertCreated();
        $venta = Venta::firstOrFail();
        $venta->update(['estado_pago' => 'pendiente', 'monto_pagado' => 0]);
        $solicitudId = DB::table('solicitud_webs')->insertGetId([
            'fecha' => now(), 'estado' => 'Finalizado pendiente de pago', 'tipo_solicitud' => 'servicio',
            'id_cliente' => null, 'venta_id' => $venta->id_venta, 'detalles_productos' => '[]',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 3, 'monto' => 190, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();

        $this->get(route('solicitudes.show', $solicitudId))->assertOk()->assertSee('Saldo pendiente: $ 1.000');
        $this->post(route('ventas.confirmar-pago', $venta), ['medio_pago' => 'Efectivo'])->assertSessionHasNoErrors();
        $this->assertSame(1000.0, (float) $venta->fresh()->monto_pagado);
        $this->assertSame(4, (int) DB::table('productos')->where('id_producto', $producto)->value('stock'));
    }

    public function test_quotation_status_and_filters_reflect_credit_correction_and_cancellation(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $this->actingAs($admin)->postJson('/ventas', [
            'con_datos_cliente' => false, 'medio_pago' => 'Efectivo',
            'detalles' => [['id_producto' => $producto, 'cantidad' => 1]],
        ])->assertCreated();
        $solicitud = SolicitudWeb::create([
            'fecha' => now(), 'estado' => 'Pendiente', 'tipo_solicitud' => 'productos',
            'detalles_productos' => [],
        ]);
        $cotizacion = Cotizacion::create([
            'solicitud_id' => $solicitud->id_solicitud, 'creada_por' => $admin->id,
            'estado' => 'aceptada', 'ultima_version' => 1,
        ]);
        $version = CotizacionVersion::create([
            'cotizacion_id' => $cotizacion->id_cotizacion, 'revisada_por' => $admin->id,
            'numero_version' => 1, 'estado' => 'aceptada', 'neto' => 1000, 'iva' => 190,
            'costo_despacho' => 0, 'total' => 1190, 'metodo_entrega' => 'retiro', 'vigente_hasta' => now()->addWeek(),
        ]);
        $venta = Venta::firstOrFail();
        $venta->update([
            'cotizacion_version_id' => $version->id_version, 'estado_venta' => 'confirmada',
            'estado_pago' => 'credito_parcial', 'monto_pagado' => 500, 'stock_descontado_at' => now(),
        ]);
        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 3, 'monto' => 190, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();
        $this->get(route('solicitudes.seguimiento', $solicitud))->assertOk()->assertSee('Saldo pendiente: $ 500');

        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 1, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();
        $this->get(route('solicitudes.seguimiento', $solicitud))->assertOk()->assertSee('Venta anulada')->assertSee('Nadie; proceso finalizado');
        $this->getJson(route('solicitudes.index', ['estado' => 'pendiente_pago']))->assertJsonCount(0, 'data');
        $this->getJson(route('solicitudes.index', ['estado' => 'cerrada']))->assertJsonPath('data.0.estado_comercial.titulo', 'Venta anulada');
    }

    public function test_credit_notes_keep_non_taxed_charges_separate_from_net_and_vat(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->producto(5);
        $this->actingAs($admin)->postJson('/ventas', [
            'con_datos_cliente' => false, 'medio_pago' => 'Efectivo',
            'detalles' => [['id_producto' => $producto, 'cantidad' => 1]],
        ])->assertCreated();
        $venta = Venta::firstOrFail();
        $venta->update(['total' => 1390]);

        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 3, 'monto' => 139, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();
        $nota = NotaCredito::firstOrFail();
        $this->assertSame(100.0, (float) $nota->neto);
        $this->assertSame(19.0, (float) $nota->iva);
        $this->assertSame(139.0, (float) $nota->total);
        $this->postJson(route('reportes.notas.emitir'), [
            'venta_id' => $venta->id_venta, 'motivo' => 1, 'clave_idempotencia' => (string) Str::uuid(),
        ])->assertCreated();
        $this->assertSame(1251.0, (float) NotaCredito::where('motivo', 1)->firstOrFail()->total);
    }

    private function producto(int $stock): int
    {
        $categoria = DB::table('categorias')->insertGetId(['nombre_categoria' => 'Prueba documentos', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('productos')->insertGetId([
            'codigo_barra' => 'DOC-001', 'nombre' => 'Repuesto prueba', 'precio' => 1190,
            'stock' => $stock, 'stock_critico' => 1, 'id_categoria' => $categoria,
            'activo' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function datosGuia(int $producto, int $cantidad): array
    {
        return [
            'clave_idempotencia' => (string) Str::uuid(), 'tipo_traslado' => 'venta',
            'rut' => '76991966-K', 'nombre' => 'Empresa prueba', 'giro' => 'Repuestos',
            'contacto' => 'Juan Perez', 'correo' => 'prueba@example.com', 'telefono' => '+56912345678',
            'direccion' => 'Calle 123', 'region' => 'Biobío', 'comuna' => 'Los Ángeles', 'ciudad' => 'Los Ángeles',
            'acteco_emisor' => array_key_first(config('services.cotizaciones.actividades_emisor')),
            'tipo_venta' => 'del_giro', 'tipo_compra' => 'del_giro', 'forma_pago' => 'Contado',
            'detalles' => [['id_producto' => $producto, 'cantidad' => $cantidad]],
        ];
    }
}

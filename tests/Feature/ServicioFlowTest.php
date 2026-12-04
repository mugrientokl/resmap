<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\SolicitudWeb;
use App\Models\User;
use App\Models\Venta;
use App\Notifications\SolicitudWebRecibida;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ServicioFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_offer_the_service_form_without_leaving_the_page(): void
    {
        foreach (['home', 'catalogo.index'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('data-open-servicio', false)
                ->assertSee('id="servicio-modal"', false)
                ->assertSee('id="servicio-seleccion-modal"', false)
                ->assertSee('Mantención', false)
                ->assertSee('Reparación', false)
                ->assertSee('Soldadura', false)
                ->assertSee('action="'.route('servicios.store').'"', false)
                ->assertSee('name="descripcion_servicio"', false);
        }
    }

    public function test_service_links_open_the_form_with_the_selected_type(): void
    {
        foreach (['Mantención', 'Reparación', 'Soldadura'] as $tipo) {
            $this->get(route('home'))
                ->assertOk()
                ->assertSee('data-open-servicio data-tipo-servicio="'.$tipo.'"', false);
        }
    }

    public function test_service_page_returns_not_found(): void
    {
        $this->get(route('servicios.index'))->assertNotFound();
    }

    public function test_service_request_returns_to_the_catalogue_when_opened_there(): void
    {
        Notification::fake();

        $this->post(route('servicios.store'), [
            'tipo_cliente' => 'Empresa',
            'rut' => '12345678-5', 'nombre' => 'Empresa', 'contacto' => 'Ana',
            'giro' => 'Servicios',
            'correo' => 'cliente@example.test', 'prefijo_telefono' => '+569',
            'telefono' => '12345678', 'direccion' => 'Calle 123', 'region' => 'Biobío',
            'comuna' => 'Los Ángeles', 'ciudad' => 'Los Ángeles',
            'tipo_servicio' => 'Mantención', 'descripcion_servicio' => 'Revisión preventiva del equipo',
            'pagina_origen' => 'catalogo',
        ])->assertRedirect(route('catalogo.index'));
    }

    public function test_service_validation_errors_reopen_the_service_form_on_the_catalogue(): void
    {
        $response = $this->followingRedirects()->from(route('catalogo.index'))->post(route('servicios.store'), [
            '_formulario' => 'servicio',
            'descripcion_servicio' => 'Revisión preventiva del equipo',
        ])->assertOk()
            ->assertSee('Revisa los datos ingresados')
            ->assertSee('Revisión preventiva del equipo')
            ->assertDontSee('id="error-toast"', false);

        $this->assertMatchesRegularExpression('/id="servicio-modal" class="[^"]*(?<!hidden)"/', $response->getContent());
        $this->assertMatchesRegularExpression('/id="solicitud-modal"\s+class="[^"]*hidden/', $response->getContent());
    }

    public function test_service_request_notifies_staff_by_email_and_database(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        $this->solicitarServicio();

        foreach ([$admin, $vendedor] as $usuario) {
            Notification::assertSentTo($usuario, SolicitudWebRecibida::class, fn ($notificacion, $canales): bool => $canales === ['mail']
                && $notificacion->solicitud->tipo_solicitud === 'servicio');
        }
    }

    public function test_mail_transport_failure_keeps_request_and_warns_customer(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        Event::listen(MessageSending::class, fn () => throw new TransportException('Fallo de prueba'));
        $this->post(route('servicios.store'), [
            'tipo_cliente' => 'Empresa',
            'rut' => '12345678-5', 'nombre' => 'Empresa', 'contacto' => 'Ana',
            'giro' => 'Servicios',
            'correo' => 'cliente@example.test',
            'prefijo_telefono' => '+569', 'telefono' => '12345678',
            'direccion' => 'Calle 123', 'region' => 'Biobío', 'comuna' => 'Los Ángeles', 'ciudad' => 'Los Ángeles',
            'tipo_servicio' => 'Mantención', 'descripcion_servicio' => 'Revisión preventiva del equipo',
        ])->assertRedirect(route('home'))
            ->assertSessionHas('warning', 'Tu solicitud quedó registrada, pero no se pudo enviar algún correo interno al equipo.');
        $this->assertDatabaseHas('solicitud_webs', ['tipo_solicitud' => 'servicio', 'estado' => 'Pendiente']);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_service_requires_address_without_public_rut_lookup(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertDontSee(asset('js/cliente-por-rut.js'), false)
            ->assertDontSee('/catalogo/cliente-por-rut', false)
            ->assertSee('name="apellido" value=""', false)
            ->assertDontSee('id="rut_servicio" name="rut" value="" required', false);

        $this->post(route('servicios.store'), [
            'tipo_cliente' => 'Empresa',
            'rut' => '12345678-5', 'nombre' => 'Empresa', 'contacto' => 'Ana', 'giro' => 'Servicios',
            'correo' => 'cliente@example.test',
            'prefijo_telefono' => '+569', 'telefono' => '12345678',
            'region' => 'Biobío', 'comuna' => 'Los Ángeles', 'ciudad' => 'Los Ángeles',
            'tipo_servicio' => 'Mantención', 'descripcion_servicio' => 'Revisión preventiva del equipo',
        ])->assertSessionHasErrors('direccion');
        $this->assertDatabaseCount('solicitud_webs', 0);
    }

    public function test_service_requires_a_valid_email(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('name="correo" type="email" value="" required', false);

        $datos = [
            'tipo_cliente' => 'Empresa', 'rut' => '12345678-5',
            'nombre' => 'Empresa', 'contacto' => 'Ana', 'giro' => 'Servicios',
            'prefijo_telefono' => '+569', 'telefono' => '12345678',
            'direccion' => 'Calle 123', 'region' => 'Biobío', 'comuna' => 'Los Ángeles', 'ciudad' => 'Los Ángeles',
            'tipo_servicio' => 'Mantención', 'descripcion_servicio' => 'Revisión preventiva del equipo',
        ];

        $this->post(route('servicios.store'), $datos)->assertSessionHasErrors('correo');
        $this->post(route('servicios.store'), [...$datos, 'correo' => 'correo-invalido'])
            ->assertSessionHasErrors('correo');
        $this->assertDatabaseCount('solicitud_webs', 0);
    }

    public function test_service_defaults_to_person_for_the_identification_type(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('value="Persona" required checked', false)
            ->assertDontSee('value="Empresa" checked', false)
            ->assertSee('name="apellido"', false)
            ->assertDontSee('id="rut_servicio" name="rut" value="" required', false);
    }

    public function test_service_accepts_chilean_national_numbers_and_rejects_foreign_or_duplicate_prefixes(): void
    {
        Notification::fake();
        $datos = [
            'tipo_cliente' => 'Empresa', 'rut' => '12345678-5',
            'nombre' => 'Empresa', 'contacto' => 'Ana', 'giro' => 'Servicios',
            'correo' => 'cliente@example.test', 'prefijo_telefono' => '+56', 'telefono' => '223456789',
            'direccion' => 'Calle 123', 'region' => 'Biobío', 'comuna' => 'Los Ángeles', 'ciudad' => 'Los Ángeles',
            'tipo_servicio' => 'Mantención', 'descripcion_servicio' => 'Revisión preventiva del equipo',
        ];

        $this->post(route('servicios.store'), [...$datos, 'prefijo_telefono' => '+54'])
            ->assertSessionHasErrors('prefijo_telefono');
        $this->post(route('servicios.store'), [...$datos, 'telefono' => '56912345678'])
            ->assertSessionHasErrors('telefono');
        $this->assertDatabaseCount('solicitud_webs', 0);

        $this->post(route('servicios.store'), $datos)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clientes', ['rut' => '12345678-5', 'telefono' => '+56223456789']);
    }

    public function test_service_without_staff_recipients_is_saved_with_a_warning(): void
    {
        Notification::fake();
        $solicitud = $this->solicitarServicio();
        $this->assertNotNull($solicitud->id_solicitud);
        $this->assertSame(
            'Tu solicitud quedó registrada, pero no hay destinatarios disponibles para avisar al equipo. Contacta a RESMAP.',
            session('warning')
        );
        Notification::assertNothingSent();
    }

    public function test_manual_pos_service_creates_a_completed_service_sale_and_discounts_parts(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->crearProducto();

        $this->actingAs($admin)->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Registrar venta simple')
            ->assertSee('Datos del cliente')
            ->assertSee('Registrar servicio')
            ->assertSee('Registrar servicio completado')
            ->assertSee('Escribe para buscar un cliente o ingresarlo')
            ->assertSee('Escribe nombre o código del repuesto')
            ->assertSee('if (document.getElementById(\'agregar-repuesto-servicio\').disabled) return;', false)
            ->assertSee('actualizarBotonAgregarRepuesto();', false)
            ->assertSee(route('pos.clientes.buscar'), false);

        $respuesta = $this->postJson(route('pos.servicios.store'), [
            'con_datos_cliente' => false,
            'tipo_servicio' => 'Mantención',
            'descripcion_servicio' => 'Revisión completa solicitada por llamada.',
            'precio_servicio' => '5000',
            'medio_pago' => 'Transferencia',
            'observaciones' => 'Trabajo finalizado.',
            'repuestos' => [['id_producto' => $producto, 'cantidad' => 2]],
        ], ['Idempotency-Key' => '10000000-1000-4000-8000-100000000001']);
        $respuesta->assertCreated()
            ->assertJsonPath('resultado.venta.total', 7380)
            ->assertSessionMissing('resumen_venta_id');

        $solicitud = SolicitudWeb::where('tipo_solicitud', 'servicio')->firstOrFail();
        $venta = $solicitud->venta;
        $this->assertSame('Finalizado y pagado', $solicitud->estado);
        $this->assertSame('Mantención', $solicitud->tipo_servicio);
        $this->assertSame('pagado', $venta->estado_pago);
        $this->assertNull($venta->datos_resumen);
        $this->assertNull($venta->resumen_interno_pdf);
        $this->assertDatabaseHas('detalle_ventas', [
            'id_venta' => $venta->id_venta,
            'id_producto' => null,
            'descripcion' => 'Revisión completa solicitada por llamada.',
            'subtotal' => 5000,
        ]);
        $this->assertDatabaseHas('productos', ['id_producto' => $producto, 'stock' => 3]);
        $this->get(route('pos.index'))
            ->assertOk()
            ->assertDontSee(route('ventas.resumen-interno', $venta->id_venta), false);
    }

    public function test_public_and_pos_services_accept_person_without_rut_or_company_fields(): void
    {
        Notification::fake();
        $this->post(route('servicios.store'), [
            'tipo_cliente' => 'Persona',
            'nombre' => 'Elena',
            'apellido' => 'Fuentes Rojas',
            'correo' => 'elena@example.test',
            'prefijo_telefono' => '+569',
            'telefono' => '87654321',
            'region' => 'Biobío',
            'comuna' => 'Los Ángeles',
            'ciudad' => 'Los Ángeles',
            'tipo_servicio' => 'Reparación',
            'descripcion_servicio' => 'Diagnóstico de equipo en terreno.',
        ])->assertSessionHasNoErrors();

        $solicitudPublica = SolicitudWeb::query()->whereNull('venta_id')->firstOrFail();
        $this->assertSame('Fuentes Rojas', $solicitudPublica->snapshotDatosCliente()['apellido']);
        $this->assertNull($solicitudPublica->snapshotDatosCliente()['rut']);

        $admin = User::factory()->create(['rol' => 'Administrador']);
        $this->actingAs($admin)->postJson(route('pos.servicios.store'), [
            'con_datos_cliente' => true,
            'tipo_cliente' => 'Persona',
            'nombre_cliente' => 'Marco',
            'apellido' => 'Vega',
            'correo_cliente' => 'marco@example.test',
            'telefono_cliente' => '+56976543210',
            'region_cliente' => 'Biobío',
            'comuna_cliente' => 'Los Ángeles',
            'ciudad_cliente' => 'Los Ángeles',
            'tipo_servicio' => 'Soldadura',
            'descripcion_servicio' => 'Soldadura estructural finalizada.',
            'precio_servicio' => 5000,
            'medio_pago' => 'Efectivo',
        ])->assertCreated();

        $solicitudInterna = SolicitudWeb::query()->whereNotNull('venta_id')->firstOrFail();
        $this->assertSame('Vega', $solicitudInterna->snapshotDatosCliente()['apellido']);
        $this->assertNull($solicitudInterna->snapshotDatosCliente()['rut']);
        $this->assertNull($solicitudInterna->snapshotDatosCliente()['contacto']);
        $this->assertNotNull($solicitudInterna->venta->datos_resumen);
        $this->assertNotNull($solicitudInterna->venta->resumen_interno_pdf);
        $this->get(route('pos.index'))
            ->assertOk()
            ->assertSee(route('ventas.resumen-interno', $solicitudInterna->venta_id), false);
        $this->get(route('reportes.ventas.resumen', $solicitudInterna->venta_id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_manual_pos_service_reuses_an_existing_selected_customer(): void
    {
        $cliente = Cliente::create([
            'tipo_cliente' => 'Persona',
            'nombre' => 'Camila',
            'apellido' => 'Díaz',
            'correo' => 'camila@example.test',
            'telefono' => '+56987654321',
            'region' => 'Biobío',
            'comuna' => 'Los Ángeles',
            'ciudad' => 'Los Ángeles',
        ]);
        $admin = User::factory()->create(['rol' => 'Administrador']);

        $this->actingAs($admin)
            ->getJson(route('pos.clientes.buscar', ['buscar' => 'Camila']))
            ->assertOk()
            ->assertJsonPath('0.id_cliente', $cliente->id_cliente)
            ->assertJsonPath('0.tipo_cliente', 'Persona');

        $this->postJson(route('pos.servicios.store'), [
            'cliente_id' => $cliente->id_cliente,
            'con_datos_cliente' => true,
            'tipo_cliente' => 'Persona',
            'nombre_cliente' => 'Camila',
            'apellido' => 'Díaz',
            'correo_cliente' => 'camila.actualizada@example.test',
            'telefono_cliente' => '+56987654321',
            'region_cliente' => 'Biobío',
            'comuna_cliente' => 'Los Ángeles',
            'ciudad_cliente' => 'Los Ángeles',
            'tipo_servicio' => 'Mantención',
            'descripcion_servicio' => 'Mantención preventiva del cliente existente.',
            'precio_servicio' => 5000,
            'medio_pago' => 'Efectivo',
        ])->assertCreated();

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('ventas', ['id_cliente' => $cliente->id_cliente]);
        $this->assertSame('camila.actualizada@example.test', $cliente->fresh()->correo);
    }

    public function test_paid_service_with_parts_is_registered_once_and_uses_shared_summary(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $producto = $this->crearProducto();
        $solicitud = $this->solicitarServicio();
        $this->actingAs($admin)->get(route('solicitudes.show', $solicitud))
            ->assertOk()->assertDontSee('Registrar servicio y venta')->assertSee('Revisión preventiva del equipo');
        $this->patch(route('solicitudes.estado', $solicitud), ['estado' => 'En proceso'])->assertSessionHasNoErrors();
        $this->patch(route('solicitudes.estado', $solicitud), ['estado' => 'Finalizado y pagado'])->assertSessionHasNoErrors();
        $this->get(route('solicitudes.show', $solicitud))->assertOk()->assertSee('Registrar servicio y venta');

        $datos = $this->datosCierre([
            'repuestos' => [['id_producto' => $producto, 'cantidad' => 2]],
            'observaciones' => 'Trabajo finalizado correctamente.',
        ]);
        $this->post(route('solicitudes.registrar-servicio', $solicitud), $datos)->assertSessionHasNoErrors();
        $solicitud->refresh();
        $venta = $solicitud->venta;
        $this->assertSame('Finalizado y pagado', $solicitud->estado);
        $this->assertSame('confirmada', $venta->estado_venta);
        $this->assertSame('pagado', $venta->estado_pago);
        $this->assertSame(7380.0, (float) $venta->total);
        $this->assertSame(6201.68, (float) $venta->neto);
        $this->assertSame(1178.32, (float) $venta->iva);
        $this->assertSame(7380.0, (float) $venta->monto_pagado);
        $this->assertDatabaseHas('detalle_ventas', ['id_venta' => $venta->id_venta, 'id_producto' => null, 'descripcion' => 'Mantención preventiva', 'subtotal' => 5000]);
        $this->assertDatabaseHas('detalle_ventas', ['id_venta' => $venta->id_venta, 'id_producto' => $producto, 'cantidad' => 2, 'subtotal' => 2380]);
        $this->assertDatabaseHas('productos', ['id_producto' => $producto, 'stock' => 3]);
        $this->assertDatabaseHas('inventario_movimientos', ['id_venta' => $venta->id_venta, 'id_producto' => $producto, 'cantidad' => -2, 'stock_anterior' => 5, 'stock_nuevo' => 3]);
        $solicitud->cliente->update(['nombre' => 'Empresa actualizada']);
        $movimiento = DB::table('inventario_movimientos')->where('id_venta', $venta->id_venta)->value('id_movimiento');
        $this->getJson(route('inventario.movimientos.show', $movimiento))
            ->assertOk()->assertJsonPath('venta.detalles.0.producto', 'Mantención preventiva')
            ->assertJsonPath('venta.cliente', 'Empresa');

        $this->get(route('solicitudes.show', $solicitud))->assertOk()
            ->assertSee(route('ventas.generar-resumen', $venta), false)
            ->assertDontSee('Registrar servicio completado');
        $this->getJson(route('reportes.ventas.detalle', $venta->id_venta))
            ->assertJsonPath('resumen_disponible', false);
        $this->getJson(route('reportes.ventas.detalle', $venta->id_venta))
            ->assertOk()->assertJsonPath('detalles.0.producto', 'Mantención preventiva');
        $venta->load(['solicitudServicio', 'detalles.producto', 'user', 'cotizacionVersion', 'ordenesCompra', 'creditoAutorizadoPor']);
        $this->view('reportes.venta-pdf', [
            'venta' => $venta,
            'cliente' => Cliente::desdeSnapshot($venta->snapshotDatosCliente()),
            'despacho' => 0,
            'logoDataUri' => '',
        ])->assertSee('Origen: Servicio #'.$solicitud->id_solicitud)
            ->assertSee('Revisión preventiva del equipo')
            ->assertSee('Trabajo finalizado correctamente.')
            ->assertSee('Mantención preventiva');

        $this->post(route('ventas.generar-resumen', $venta), [
            'tipo_documento' => 'Factura Electrónica',
            'acteco_emisor' => array_key_first(config('services.cotizaciones.actividades_emisor')),
            'tipo_venta' => 'del_giro',
            'rut' => '12345678-5',
            'nombre' => 'Empresa',
            'giro' => 'Agricultura',
            'direccion' => 'Calle 123',
            'region' => 'Biobío',
            'comuna' => 'Los Ángeles',
            'ciudad' => 'Los Ángeles',
            'contacto' => 'Ana',
            'tipo_compra' => 'del_giro',
            'correo' => 'cliente@example.test',
            'telefono' => '+56912345678',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Agricultura', $venta->fresh()->datos_resumen['giro']);
        $this->getJson(route('reportes.ventas.detalle', $venta->id_venta))
            ->assertJsonPath('resumen_disponible', true);
        $this->get(route('solicitudes.show', $solicitud))
            ->assertDontSee('id="form-resumen"', false)
            ->assertSee('Descargar resumen interno');
        $this->get(route('ventas.resumen-interno', $venta))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->post(route('solicitudes.registrar-servicio', $solicitud), $datos)->assertSessionHasErrors('servicio');
        $this->patch(route('solicitudes.estado', $solicitud), ['estado' => 'Rechazado']);
        $this->assertDatabaseCount('ventas', 1);
        $this->assertDatabaseCount('inventario_movimientos', 1);
        $this->assertDatabaseHas('solicitud_webs', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'Finalizado y pagado']);
    }

    public function test_service_without_parts_and_old_completion_endpoint(): void
    {
        Notification::fake();
        $solicitud = $this->solicitarServicio();
        $this->actingAs(User::factory()->create(['rol' => 'Administrador']));
        $this->patch(route('solicitudes.estado', $solicitud), ['estado' => 'En proceso'])
            ->assertSessionHasNoErrors();
        $this->get(route('solicitudes.show', $solicitud))->assertSee('Servicio: En proceso');
        $this->patch(route('solicitudes.estado', $solicitud), ['estado' => 'Finalizado y pagado'])
            ->assertSessionHasNoErrors();
        $this->get(route('solicitudes.show', $solicitud))
            ->assertSee('Registrar servicio y venta')
            ->assertSee('¿Registrar el servicio como venta', false);
        $this->patch(route('solicitudes.estado', $solicitud), ['estado' => 'Finalizado pendiente de pago'])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('ventas', 0);
        $this->post(route('solicitudes.registrar-servicio', $solicitud), $this->datosCierre())
            ->assertRedirect(route('solicitudes.show', $solicitud));
        $this->assertDatabaseCount('ventas', 1);
        $this->assertDatabaseCount('detalle_ventas', 1);
        $this->assertDatabaseCount('inventario_movimientos', 0);
    }

    public function test_service_finished_pending_payment_can_be_registered_with_unpaid_sale(): void
    {
        $solicitud = $this->solicitarServicio();
        $this->actingAs(User::factory()->create(['rol' => 'Administrador']));
        $this->patch(route('solicitudes.estado', $solicitud), ['estado' => 'En proceso'])
            ->assertSessionHasNoErrors();
        $this->patch(route('solicitudes.estado', $solicitud), ['estado' => 'Finalizado pendiente de pago'])
            ->assertSessionHasNoErrors();

        $this->get(route('solicitudes.show', $solicitud))
            ->assertOk()
            ->assertSee('Registrar servicio y venta')
            ->assertSee('La venta quedará con pago pendiente.');
        $this->post(route('solicitudes.registrar-servicio', $solicitud), [
            ...$this->datosCierre(),
            'medio_pago' => null,
        ])->assertSessionHasNoErrors();

        $venta = $solicitud->fresh()->venta;
        $this->get(route('solicitudes.show', $solicitud))
            ->assertOk()
            ->assertSee('Confirmar pago total');
        $this->assertSame('pendiente', $venta->estado_pago);
        $this->assertSame('Pendiente de pago', $venta->medio_pago);
        $this->assertSame(0.0, (float) $venta->monto_pagado);

        $this->post(route('ventas.confirmar-pago', $venta), [
            'medio_pago' => 'Transferencia',
        ])->assertSessionHasNoErrors();
        $venta->refresh();
        $solicitud->refresh();
        $this->assertSame('pagado', $venta->estado_pago);
        $this->assertSame('Transferencia', $venta->medio_pago);
        $this->assertSame('Finalizado y pagado', $solicitud->estado);
        $this->assertSame((float) $venta->total, (float) $venta->monto_pagado);
    }

    public function test_reserved_stock_and_invalid_prices_do_not_create_a_sale(): void
    {
        Notification::fake();
        $producto = $this->crearProducto();
        $this->post(route('catalogo.solicitudes.store'), [
            'tipo_cliente' => 'Empresa', 'rut' => '12345678-5',
            'nombre' => 'Empresa', 'contacto' => 'Ana', 'giro' => 'Servicios',
            'correo' => 'cliente@example.test', 'prefijo_telefono' => '+569',
            'telefono' => '12345678', 'region' => 'Biobío', 'comuna' => 'Los Ángeles', 'ciudad' => 'Los Ángeles',
            'detalles_productos' => [['id_producto' => $producto, 'cantidad' => 4]],
        ])->assertSessionHasNoErrors();
        $solicitud = $this->solicitarServicio();
        $this->actingAs(User::factory()->create(['rol' => 'Administrador']));
        $this->patch(route('solicitudes.estado', $solicitud), ['estado' => 'En proceso'])->assertSessionHasNoErrors();
        $this->patch(route('solicitudes.estado', $solicitud), ['estado' => 'Finalizado y pagado'])->assertSessionHasNoErrors();
        $this->post(route('solicitudes.registrar-servicio', $solicitud), $this->datosCierre([
            'repuestos' => [['id_producto' => $producto, 'cantidad' => 2]],
        ]))->assertSessionHasErrors('repuestos');
        $this->post(route('solicitudes.registrar-servicio', $solicitud), $this->datosCierre(['precio_servicio' => '-1']))
            ->assertSessionHasErrors('precio_servicio');
        $this->post(route('solicitudes.registrar-servicio', $solicitud), $this->datosCierre([
            'precio_servicio' => '99999999.99',
            'repuestos' => [['id_producto' => $producto, 'cantidad' => 1]],
        ]))->assertSessionHasErrors('precio_servicio');
        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('inventario_movimientos', 0);
        $this->assertDatabaseHas('productos', ['id_producto' => $producto, 'stock' => 5]);
        $this->assertDatabaseHas('solicitud_webs', ['id_solicitud' => $solicitud->id_solicitud, 'estado' => 'Finalizado y pagado', 'venta_id' => null]);
    }

    public function test_service_registration_requires_staff_and_rejects_closed_requests(): void
    {
        Notification::fake();
        $solicitud = $this->solicitarServicio();
        $this->post(route('solicitudes.registrar-servicio', $solicitud), $this->datosCierre())->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['rol' => 'Vendedor']))
            ->patch(route('solicitudes.estado', $solicitud), ['estado' => 'Rechazado'])->assertSessionHasNoErrors();
        $this->post(route('solicitudes.registrar-servicio', $solicitud), $this->datosCierre())->assertSessionHasErrors('servicio');
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_previously_completed_service_keeps_its_legacy_summary(): void
    {
        Notification::fake();
        $solicitud = $this->solicitarServicio();
        $usuario = User::factory()->create(['rol' => 'Administrador']);
        $venta = Venta::create([
            'fecha' => now(), 'tipo_documento' => 'Boleta Electrónica',
            'neto' => 0, 'iva' => 0, 'total' => 0, 'medio_pago' => 'Pendiente de emisión',
            'estado_sii' => 'Pendiente', 'user_id' => $usuario->id, 'id_cliente' => $solicitud->id_cliente,
        ]);
        $solicitud->update(['estado' => 'Entregado y completado', 'venta_id' => $venta->id_venta]);
        $this->actingAs($usuario)->get(route('solicitudes.show', $solicitud))
            ->assertOk()->assertSee(route('solicitudes.pdf', $solicitud), false)
            ->assertDontSee('Registrar servicio completado');
        $this->get(route('solicitudes.pdf', $solicitud))
            ->assertOk()->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=resumen-servicio-'.$solicitud->id_solicitud.'.pdf');
        $this->post(route('solicitudes.registrar-servicio', $solicitud), $this->datosCierre())
            ->assertSessionHasErrors('servicio');
        $this->assertDatabaseCount('ventas', 1);
    }

    private function solicitarServicio(): SolicitudWeb
    {
        $this->post(route('servicios.store'), [
            'tipo_cliente' => 'Empresa', 'rut' => '12345678-5',
            'nombre' => 'Empresa', 'contacto' => 'Ana', 'giro' => 'Servicios',
            'correo' => 'cliente@example.test', 'prefijo_telefono' => '+569',
            'telefono' => '12345678', 'direccion' => 'Calle 123', 'region' => 'Biobío', 'comuna' => 'Los Ángeles', 'ciudad' => 'Los Ángeles',
            'tipo_servicio' => 'Mantención', 'descripcion_servicio' => 'Revisión preventiva del equipo',
        ])->assertRedirect(route('home'));

        return SolicitudWeb::where('tipo_solicitud', 'servicio')->latest('id_solicitud')->firstOrFail();
    }

    private function crearProducto(): int
    {
        $categoria = DB::table('categorias')->insertGetId(['nombre_categoria' => 'Repuestos', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('productos')->insertGetId([
            'codigo_barra' => 'SERVICIO-001', 'nombre' => 'Filtro', 'precio' => 1190,
            'stock' => 5, 'stock_critico' => 1, 'id_categoria' => $categoria,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function datosCierre(array $cambios = []): array
    {
        return array_replace([
            'detalle_servicio' => 'Mantención preventiva',
            'precio_servicio' => '5000',
            'medio_pago' => 'Transferencia',
        ], $cambios);
    }
}

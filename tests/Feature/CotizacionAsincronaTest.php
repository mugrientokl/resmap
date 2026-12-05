<?php

namespace Tests\Feature;

use App\Jobs\EnviarCotizacionEmail;
use App\Jobs\EnviarCotizacionWhatsApp;
use App\Mail\CotizacionCliente;
use App\Models\CotizacionVersion;
use App\Models\User;
use App\Services\CotizacionPdf;
use App\Services\WhatsAppCloudApi;
use App\Support\ConfiguracionSistema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\MixedPart;
use Symfony\Component\Mime\Part\Multipart\RelatedPart;
use Symfony\Component\Mime\Part\TextPart;
use Tests\TestCase;

class CotizacionAsincronaTest extends TestCase
{
    use RefreshDatabase;

    public function test_quote_delivery_is_dispatched_without_blocking_external_channels(): void
    {
        $version = $this->createQuote();
        $solicitudId = $version->cotizacion->solicitud_id;
        Queue::fake();

        $this->post(route('cotizaciones.enviar', $version))
            ->assertRedirect(route('solicitudes.show', $solicitudId))
            ->assertSessionHas(
                'success',
                'La cotización quedó en cola para envío. Puedes revisar el estado de cada canal.',
            );

        Queue::assertPushed(EnviarCotizacionEmail::class, fn (EnviarCotizacionEmail $job): bool => $job->versionId === $version->id_version);
        Queue::assertPushed(EnviarCotizacionWhatsApp::class, fn (EnviarCotizacionWhatsApp $job): bool => $job->versionId === $version->id_version
            && $job->telefono === '+56912345678');
        $this->assertSame('cliente@example.test', $version->snapshotDatosCliente()['correo']);
        $this->assertDatabaseHas('cotizacion_versiones', [
            'id_version' => $version->id_version,
            'estado' => 'enviada',
            'email_estado' => 'en_cola',
            'whatsapp_estado' => 'en_cola',
        ]);
    }

    public function test_quote_sender_marks_whatsapp_as_authorized_from_the_request_snapshot(): void
    {
        $version = $this->createQuote();
        Queue::fake();

        $this->post(route('cotizaciones.enviar', $version))->assertSessionHasNoErrors();

        Queue::assertPushed(EnviarCotizacionWhatsApp::class);
        $this->assertDatabaseHas('cotizacion_versiones', [
            'id_version' => $version->id_version,
            'whatsapp_estado' => 'en_cola',
        ]);
    }

    public function test_quote_email_uses_the_address_stored_in_the_request_snapshot(): void
    {
        $version = $this->createQuote();
        Queue::fake();
        Mail::fake();
        $this->post(route('cotizaciones.enviar', $version))->assertSessionHasNoErrors();
        DB::table('clientes')->where('id_cliente', $version->cotizacion->solicitud->id_cliente)
            ->update(['correo' => 'cambiado@example.test', 'telefono_whatsapp' => '+56999999999']);
        $pdf = Mockery::mock(CotizacionPdf::class);
        $pdf->shouldReceive('generar')->once()->withArgs(
            fn (CotizacionVersion $jobVersion): bool => $jobVersion->id_version === $version->id_version
        )->andReturn('%PDF-1.4 prueba');

        (new EnviarCotizacionEmail($version->id_version, 'https://example.test/pdf'))->handle($pdf);

        Mail::assertSent(
            CotizacionCliente::class,
            fn (CotizacionCliente $mail): bool => $mail->hasTo('cliente@example.test')
                && ! $mail->hasTo('cambiado@example.test')
        );
    }

    public function test_delivery_status_requires_permission_and_reports_changes_without_writing_data(): void
    {
        $version = $this->createQuote();
        Queue::fake();
        $this->post(route('cotizaciones.enviar', $version))->assertSessionHasNoErrors();
        $url = route('cotizaciones.estado-envio', $version);

        $this->getJson($url)->assertOk()->assertExactJson([
            'email_estado' => 'en_cola',
            'whatsapp_estado' => 'en_cola',
            'pendiente' => true,
        ]);
        $version->update(['email_estado' => 'aceptado_por_smtp', 'whatsapp_estado' => 'fallido']);
        $this->getJson($url)->assertOk()->assertExactJson([
            'email_estado' => 'aceptado_por_smtp',
            'whatsapp_estado' => 'fallido',
            'pendiente' => false,
        ]);
        $version->update(['estado' => 'aceptada', 'whatsapp_estado' => 'en_cola']);
        $this->getJson($url)->assertOk()->assertExactJson([
            'email_estado' => 'aceptado_por_smtp',
            'whatsapp_estado' => 'cancelado',
            'pendiente' => false,
        ]);
        $this->assertSame('en_cola', $version->fresh()->whatsapp_estado);

        $this->actingAs(User::factory()->create(['rol' => 'Vendedor', 'permisos' => ['dashboard.ver']]))
            ->getJson($url)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->getJson($url)->assertUnauthorized();
    }

    public function test_response_and_replacement_cancel_only_pending_deliveries(): void
    {
        $version = $this->createQuote();
        Queue::fake();
        $this->post(route('cotizaciones.enviar', $version))->assertSessionHasNoErrors();
        $version->update(['email_estado' => 'aceptado_por_smtp']);
        $this->post(route('cotizaciones.respuesta-interna', $version), ['decision' => 'cambios_solicitados'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cotizacion_versiones', [
            'id_version' => $version->id_version,
            'email_estado' => 'aceptado_por_smtp',
            'whatsapp_estado' => 'cancelado',
        ]);

        $version->update(['whatsapp_estado' => 'en_cola']);
        $this->post(route('solicitudes.cotizacion.crear', $version->cotizacion->solicitud_id))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cotizacion_versiones', [
            'id_version' => $version->id_version,
            'estado' => 'reemplazada',
            'email_estado' => 'aceptado_por_smtp',
            'whatsapp_estado' => 'cancelado',
        ]);
    }

    public function test_late_jobs_cancel_obsolete_deliveries_without_contacting_providers(): void
    {
        $version = $this->createQuote();
        Queue::fake();
        Mail::fake();
        $this->post(route('cotizaciones.enviar', $version))->assertSessionHasNoErrors();
        $version->cotizacion->update(['ultima_version' => 2]);
        $pdf = Mockery::mock(CotizacionPdf::class);
        $pdf->shouldNotReceive('generar');
        $whatsapp = Mockery::mock(WhatsAppCloudApi::class);
        $whatsapp->shouldNotReceive('enviarPlantillaCotizacion');

        (new EnviarCotizacionEmail($version->id_version, 'https://example.test/pdf'))->handle($pdf);
        (new EnviarCotizacionWhatsApp($version->id_version, '+56912345678', 'https://example.test/pdf'))->handle($whatsapp);

        Mail::assertNothingSent();
        $this->assertDatabaseHas('cotizacion_versiones', [
            'id_version' => $version->id_version,
            'email_estado' => 'cancelado',
            'whatsapp_estado' => 'cancelado',
        ]);
    }

    public function test_public_delivery_uses_direct_download_and_the_commercial_quote_number(): void
    {
        $version = $this->createQuote();
        $datos = $version->snapshotDatosCliente();
        $nuevaSolicitudId = DB::table('solicitud_webs')->insertGetId([
            'fecha' => now(),
            'estado' => 'Pendiente',
            'tipo_solicitud' => 'productos',
            'id_cliente' => $version->cotizacion->solicitud->id_cliente,
            'datos_cliente' => json_encode($datos),
            'detalles_productos' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $version->cotizacion->update(['solicitud_id' => $nuevaSolicitudId]);
        Queue::fake();

        $this->post(route('cotizaciones.enviar', $version))->assertRedirect();

        $correo = Queue::pushed(EnviarCotizacionEmail::class)->first();
        $whatsapp = Queue::pushed(EnviarCotizacionWhatsApp::class)->first();
        $this->assertNotNull($correo);
        $this->assertNotNull($whatsapp);
        $this->assertStringContainsString('/cotizaciones/'.$version->id_version.'/documento?', $correo->urlPdf);
        $this->assertStringContainsString(''.$version->id_version.'/documento-externo?', $whatsapp->sufijoUrl);
        $this->assertStringNotContainsString('documento-externo', $correo->urlPdf);

        $version = $version->fresh(['cotizacion', 'detalles']);
        $mail = new CotizacionCliente($version, $correo->urlPdf, '%PDF-1.4');
        $this->assertSame(
            'Cotización RESMAP #'.$nuevaSolicitudId.' - versión '.$version->numero_version,
            $mail->envelope()->subject,
        );
        $this->assertSame('cotizacion-'.$nuevaSolicitudId.'-v'.$version->numero_version.'.pdf', $mail->attachments()[0]->as);
        $contenidoCorreo = $mail->render();
        $this->assertStringContainsString('Descargar cotización PDF', $contenidoCorreo);
        $this->assertStringNotContainsString('VIGENCIA', $contenidoCorreo);
        $this->assertStringNotContainsString('La cotización incluye los productos', $contenidoCorreo);
        $this->assertStringContainsString('Gracias por considerar a RESMAP', $contenidoCorreo);
        $this->assertStringContainsString('Total con IVA', $contenidoCorreo);
        $this->assertStringContainsString('background:#b52f25', $contenidoCorreo);
        $this->assertStringContainsString('cid:resmap-logo', $contenidoCorreo);

        auth()->logout();
        $ruta = (string) parse_url($correo->urlPdf, PHP_URL_PATH).'?'.(string) parse_url($correo->urlPdf, PHP_URL_QUERY);
        $this->get($ruta)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader(
                'content-disposition',
                'attachment; filename="cotizacion-'.$nuevaSolicitudId.'-v'.$version->numero_version.'.pdf"',
            );
    }

    public function test_quote_email_uses_the_selected_system_logo_path(): void
    {
        DB::table('configuraciones')->updateOrInsert(
            ['clave' => 'logo_sistema'],
            ['valor' => 'logo-sin-fondo'],
        );

        $this->assertStringEndsWith('images/resmap sin fondo.png', (string) ConfiguracionSistema::logoRutaFisica());
    }

    public function test_quote_email_embeds_the_selected_transparent_logo_on_the_corporate_background(): void
    {
        Storage::fake('public');
        $imagen = imagecreatetruecolor(20, 20);
        imagealphablending($imagen, false);
        imagesavealpha($imagen, true);
        $transparente = imagecolorallocatealpha($imagen, 0, 0, 0, 127);
        imagefill($imagen, 0, 0, $transparente);
        $blanco = imagecolorallocate($imagen, 255, 255, 255);
        imagefilledrectangle($imagen, 10, 10, 19, 19, $blanco);
        ob_start();
        imagewebp($imagen);
        $webp = ob_get_clean();
        imagedestroy($imagen);
        Storage::disk('public')->put('logos-personalizados/prueba.webp', $webp);
        DB::table('configuraciones')->insert([
            ['clave' => 'logo_sistema', 'valor' => 'personalizado:prueba'],
            ['clave' => 'logo_personalizado:prueba', 'valor' => 'logos-personalizados/prueba.webp'],
        ]);

        $version = $this->createQuote();
        $mail = (new CotizacionCliente($version, 'https://example.test/pdf', '%PDF-1.4'))
            ->from('sistema@example.test')
            ->to('cliente@example.test');
        $enviado = $mail->send(Mail::mailer('array'));
        $this->assertNotNull($enviado);
        $mensaje = $enviado->getSymfonySentMessage()->getOriginalMessage();
        $this->assertInstanceOf(MixedPart::class, $mensaje->getBody());
        [$relacionado, $pdf] = $mensaje->getBody()->getParts();
        $this->assertInstanceOf(RelatedPart::class, $relacionado);
        $this->assertInstanceOf(DataPart::class, $pdf);
        $this->assertSame('application/pdf', $pdf->getContentType());
        [$html, $logo] = $relacionado->getParts();
        $this->assertInstanceOf(TextPart::class, $html);
        $this->assertInstanceOf(DataPart::class, $logo);
        $this->assertSame('image/png', $logo->getContentType());
        $this->assertStringContainsString('cid:'.$logo->getContentId(), $html->getBody());
        $this->assertStringContainsString('background:#b52f25', $html->getBody());
        $this->assertStringContainsString('Content-ID: <'.$logo->getContentId().'>', $mensaje->toString());
        $png = $logo->getBody();
        $this->assertStringStartsWith("\x89PNG", $png);
        $convertido = imagecreatefromstring($png);
        $this->assertNotFalse($convertido);
        $color = imagecolorsforindex($convertido, imagecolorat($convertido, 0, 0));
        $this->assertSame([
            'red' => 181,
            'green' => 47,
            'blue' => 37,
            'alpha' => 0,
        ], $color);
        $colorLogo = imagecolorsforindex($convertido, imagecolorat($convertido, 15, 15));
        $this->assertGreaterThan(240, $colorLogo['red']);
        $this->assertGreaterThan(240, $colorLogo['green']);
        $this->assertGreaterThan(240, $colorLogo['blue']);
        imagedestroy($convertido);
    }

    private function createQuote(): CotizacionVersion
    {
        Notification::fake();
        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.api_version' => 'v25.0',
            'services.whatsapp.phone_number_id' => 'test-phone',
            'services.whatsapp.access_token' => 'test-token',
            'services.whatsapp.quote_template' => 'test-template',
        ]);
        $categoriaId = DB::table('categorias')->insertGetId([
            'nombre_categoria' => 'Prueba',
        ]);
        $productoId = DB::table('productos')->insertGetId([
            'codigo_barra' => 'ASY001',
            'nombre' => 'Producto asíncrono',
            'precio' => 1190,
            'stock' => 2,
            'stock_critico' => 1,
            'id_categoria' => $categoriaId,
        ]);
        $this->post(route('catalogo.solicitudes.store'), [
            'rut' => '12345678-5',
            'nombre' => 'Cliente',
            'apellido' => 'De Prueba',
            'contacto' => 'Contacto',
            'correo' => 'cliente@example.test',
            'prefijo_telefono' => '+569',
            'telefono' => '12345678',
            'region' => 'Biobío',
            'comuna' => 'Los Ángeles',
            'ciudad' => 'Los Ángeles',
            'detalles_productos' => [
                ['id_producto' => $productoId, 'cantidad' => 1],
            ],
        ])->assertRedirect(route('catalogo.index'));

        $solicitudId = (int) DB::table('solicitud_webs')->value('id_solicitud');
        $this->actingAs(User::factory()->create(['rol' => 'Administrador']))
            ->post(route('solicitudes.cotizacion.crear', $solicitudId))
            ->assertSessionHasNoErrors();

        return CotizacionVersion::query()->firstOrFail();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdministracionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_gain_and_iva_percentages(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);

        $this->actingAs($admin)
            ->get(route('configuracion.index', ['seccion' => 'precios']))
            ->assertOk()
            ->assertSee('Ganancia e IVA')
            ->assertSee('porcentaje_ganancia', false)
            ->assertSee('porcentaje_iva', false);

        $this->put(route('configuracion.precios.actualizar'), [
            'porcentaje_ganancia' => '35',
            'porcentaje_iva' => '19.5',
        ])->assertRedirect(route('configuracion.index', ['seccion' => 'precios']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('configuraciones', [
            'clave' => 'precio_porcentaje_ganancia',
            'valor' => '35.00',
        ]);
        $this->assertDatabaseHas('configuraciones', [
            'clave' => 'precio_porcentaje_iva',
            'valor' => '19.50',
        ]);

        $this->put(route('configuracion.precios.actualizar'), [
            'porcentaje_ganancia' => '-1',
            'porcentaje_iva' => '101',
        ])->assertSessionHasErrors(['porcentaje_ganancia', 'porcentaje_iva']);
    }

    public function test_home_footer_shows_contact_information_only_to_public_visitors(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('<section class="home-contact-section', false)
            ->assertSee('<section class="home-footer-info', false)
            ->assertSee('© RESMAP 2026. Todos Los Derechos Reservados.');

        foreach (['Administrador', 'Vendedor'] as $role) {
            $user = User::factory()->create(['rol' => $role]);

            $this->actingAs($user)->get(route('home'))->assertOk()
                ->assertDontSee('<section class="home-contact-section', false)
                ->assertDontSee('<section class="home-footer-info', false)
                ->assertSee('© RESMAP 2026. Todos Los Derechos Reservados.');
        }

        $this->app['auth']->forgetGuards();
        $this->get(route('catalogo.index'))->assertOk()
            ->assertSee('<section class="home-footer-info', false)
            ->assertSee('© RESMAP 2026. Todos Los Derechos Reservados.')
            ->assertSee('catalogo-filters catalogo-master-shell resmap-glass mt-2', false);
    }

    public function test_staff_navigation_is_lateral_and_respects_existing_permissions(): void
    {
        DB::table('configuraciones')->insert(['clave' => 'posicion_navegacion', 'valor' => 'superior']);

        foreach (['Administrador', 'Vendedor'] as $role) {
            $user = User::factory()->create(['rol' => $role]);
            $response = $this->actingAs($user)->get(route('dashboard'))->assertOk()
                ->assertSee('navegacion-izquierda')
                ->assertDontSee('navegacion-superior public-navigation')
                ->assertDontSee('href="'.route('catalogo.index').'"', false)
                ->assertDontSee('href="'.route('servicios.index').'"', false);

            $content = $response->getContent();
            $navigationLinks = explode('</nav>', explode('id="main-menu"', $content, 2)[1], 2)[0];
            $profileMenu = explode('</div>', explode('id="profile-menu"', $content, 2)[1], 2)[0];
            $response->assertSeeInOrder(['id="profile-menu-button"', 'href="'.route('dashboard').'"'], false);
            $this->assertStringContainsString(route('perfil.show'), $profileMenu);
            $this->assertStringContainsString(route('logout'), $profileMenu);

            foreach (['reportes.index', 'inventario.movimientos', 'actividad.index'] as $route) {
                $this->assertStringNotContainsString(route($route), $profileMenu);
                if ($role === 'Administrador') {
                    $this->assertStringContainsString('href="'.route($route).'"', $navigationLinks);
                } else {
                    $response->assertDontSee('href="'.route($route).'"', false);
                }
            }

            foreach (['categorias.index', 'proveedores.index', 'usuarios.index', 'backups.index', 'configuracion.index'] as $route) {
                if ($role === 'Administrador') {
                    $this->assertStringContainsString('href="'.route($route).'"', $navigationLinks);
                } else {
                    $response->assertDontSee('href="'.route($route).'"', false);
                }
            }
        }
    }

    public function test_navigation_marks_the_current_management_section(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);

        foreach (['dashboard', 'categorias.index', 'proveedores.index', 'usuarios.index', 'backups.index', 'configuracion.index'] as $page) {
            $response = $this->actingAs($admin)->get(route($page))->assertOk();
            $this->assertMatchesRegularExpression(
                '/<a href="'.preg_quote(route($page), '/').'"[^>]*aria-current="page"/',
                $response->getContent(),
            );
        }
    }

    public function test_visual_configuration_is_admin_only(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $seller = User::factory()->create(['rol' => 'Vendedor']);

        $this->actingAs($seller)->get('/administracion')->assertForbidden();
        $this->actingAs($admin)->get('/administracion')->assertOk()
            ->assertSee('Fondo 1')
            ->assertSee('Fondo 4')
            ->assertSee('<details data-ajuste-desplegable open', false)
            ->assertSee('Estilo del sistema')
            ->assertSee('Logo del sistema')
            ->assertSee('Tamaño de fuente')
            ->assertSee('</summary>', false);
    }

    public function test_admin_can_switch_visual_submodules_logo_and_font(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);

        $this->actingAs($admin)
            ->get(route('configuracion.index', ['seccion' => 'ajustes-visuales']))
            ->assertOk()
            ->assertSee('Ajustes visuales')
            ->assertSee('Logo del sistema')
            ->assertSee('RESMAP Logo 2')
            ->assertSee('RESMAP Repuestos Eléctricos')
            ->assertSee('Tamaño de fuente');

        $this->actingAs($admin)
            ->put(route('configuracion.logo.actualizar'), ['logo' => 'logo-sin-fondo'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('configuraciones', ['clave' => 'logo_sistema', 'valor' => 'logo-sin-fondo']);

        $this->actingAs($admin)
            ->put(route('configuracion.fuente.actualizar'), ['tamano_fuente' => 'grande'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'tamano_fuente' => 'grande']);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('style="font-size: 18px"', false)
            ->assertSee(asset('images/resmap sin fondo.png'), false);
    }

    public function test_admin_can_switch_system_style_and_backgrounds_follow_modern_style(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);

        $this->actingAs($admin)
            ->get(route('configuracion.index', ['seccion' => 'ajustes-visuales']))
            ->assertOk()
            ->assertSee('Estilo del sistema')
            ->assertSee('Moderno')
            ->assertSee('Clásico')
            ->assertSee('Fondo del sistema');

        $this->actingAs($admin)
            ->put(route('configuracion.estilo.actualizar'), ['estilo' => 'clasico'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('configuraciones', ['clave' => 'estilo_sistema', 'valor' => 'clasico']);

        $this->actingAs($admin)
            ->get(route('configuracion.index', ['seccion' => 'ajustes-visuales']))
            ->assertOk()
            ->assertDontSee('Fondo del sistema');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('estilo-clasico', false)
            ->assertSee('navegacion-izquierda', false);

        $this->actingAs($admin)
            ->put(route('configuracion.estilo.actualizar'), ['estilo' => 'moderno'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('configuraciones', ['clave' => 'estilo_sistema', 'valor' => 'moderno']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('estilo-moderno', false)
            ->assertDontSee('estilo-clasico', false);
    }

    public function test_admin_can_disable_notification_types(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);

        $this->actingAs($admin)
            ->get(route('configuracion.index', ['seccion' => 'notificaciones']))
            ->assertOk()
            ->assertSee('Correos operativos internos')
            ->assertDontSee('Stock crítico de productos');

        $this->actingAs($admin)
            ->put(route('configuracion.notificaciones.actualizar'), [
                'notificaciones' => ['solicitudes'],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('configuraciones', ['clave' => 'notificacion_cotizaciones', 'valor' => '0']);
        $this->assertDatabaseHas('configuraciones', ['clave' => 'notificacion_solicitudes', 'valor' => '1']);
        $this->assertDatabaseMissing('configuraciones', ['clave' => 'notificacion_ordenes_compra']);
    }

    public function test_price_configuration_requires_password_then_consumes_authorization_once(): void
    {
        $admin = User::factory()->create([
            'rol' => 'Administrador',
            'password' => 'Clave-Segura-Precios-2026',
        ]);
        $valores = [
            'porcentaje_ganancia' => '35.50',
            'porcentaje_iva' => '19.00',
        ];

        $this->actingAs($admin)->put(route('configuracion.precios.actualizar'), $valores)
            ->assertForbidden();
        $this->postJson(route('configuracion.precios.autorizar'), [
            ...$valores,
            'password' => 'clave-incorrecta',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseMissing('configuraciones', ['clave' => 'precio_porcentaje_ganancia', 'valor' => '35.50']);

        $this->postJson(route('configuracion.precios.autorizar'), [
            ...$valores,
            'password' => 'Clave-Segura-Precios-2026',
        ])->assertOk();
        $this->put(route('configuracion.precios.actualizar'), [
            ...$valores,
            'porcentaje_iva' => '20.00',
        ])->assertForbidden();
        $this->assertDatabaseMissing('configuraciones', ['clave' => 'precio_porcentaje_ganancia', 'valor' => '35.50']);

        $this->postJson(route('configuracion.precios.autorizar'), [
            ...$valores,
            'password' => 'Clave-Segura-Precios-2026',
        ])->assertOk();
        $this->put(route('configuracion.precios.actualizar'), $valores)
            ->assertRedirect(route('configuracion.index', ['seccion' => 'precios']))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('configuraciones', ['clave' => 'precio_porcentaje_ganancia', 'valor' => '35.50']);
        $this->assertDatabaseHas('configuraciones', ['clave' => 'precio_porcentaje_iva', 'valor' => '19.00']);

        $this->put(route('configuracion.precios.actualizar'), $valores)->assertForbidden();
    }

    public function test_admin_can_upload_and_delete_custom_logo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['rol' => 'Administrador']);

        $this->actingAs($admin)
            ->post(route('configuracion.logos.subir'), [
                'logo' => UploadedFile::fake()->image('personalizado.png', 320, 180),
            ])
            ->assertSessionHasNoErrors();

        $registro = DB::table('configuraciones')
            ->where('clave', 'like', 'logo_personalizado:%')
            ->first();
        $this->assertNotNull($registro);
        Storage::disk('public')->assertExists($registro->valor);

        $id = substr($registro->clave, strlen('logo_personalizado:'));
        $this->actingAs($admin)
            ->delete(route('configuracion.logos.eliminar', $id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('configuraciones', ['clave' => $registro->clave]);
        $this->assertDatabaseHas('configuraciones', ['clave' => 'logo_sistema', 'valor' => 'logo-renovado']);
        Storage::disk('public')->assertMissing($registro->valor);
    }

    public function test_admin_can_select_default_and_upload_delete_custom_background(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['rol' => 'Administrador']);

        $this->actingAs($admin)
            ->put(route('configuracion.fondo.actualizar'), ['fondo' => 'fondo-3'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('configuraciones', ['clave' => 'fondo_sistema', 'valor' => 'fondo-3']);

        $this->actingAs($admin)
            ->post(route('configuracion.fondos.subir'), [
                'fondo' => UploadedFile::fake()->image('personalizado.jpg', 640, 360),
            ])
            ->assertSessionHasNoErrors();

        $registro = DB::table('configuraciones')
            ->where('clave', 'like', 'fondo_personalizado:%')
            ->first();
        $this->assertNotNull($registro);
        Storage::disk('public')->assertExists($registro->valor);

        $id = substr($registro->clave, strlen('fondo_personalizado:'));
        $this->actingAs($admin)
            ->put(route('configuracion.fondo.actualizar'), ['fondo' => 'personalizado:'.$id])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->delete(route('configuracion.fondos.eliminar', $id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('configuraciones', ['clave' => $registro->clave]);
        $this->assertDatabaseHas('configuraciones', ['clave' => 'fondo_sistema', 'valor' => 'fondo-1']);
        Storage::disk('public')->assertMissing($registro->valor);
    }

    public function test_user_creation_generates_unique_username_and_stores_personal_data(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);

        $datos = [
            'nombre' => 'juan',
            'apellido_paterno' => 'pÉREZ',
            'apellido_materno' => 'SOTO',
            'run' => '11.111.111-1',
            'correo' => 'juan@example.cl',
            'telefono' => '212345678',
            'rol' => 'Vendedor',
        ];

        $this->actingAs($admin)->post(route('usuarios.store'), $datos)
            ->assertStatus(200)
            ->assertSessionHasNoErrors()
            ->assertSee('initial-username', false)
            ->assertSee('Copiar credenciales', false);

        $this->assertDatabaseHas('users', [
            'username' => 'juan.soto',
            'name' => 'Juan Pérez Soto',
            'run' => '11111111-1',
            'email' => 'juan@example.cl',
            'telefono' => '+56212345678',
        ]);

        $datos['run'] = '12.345.678-5';
        $datos['correo'] = 'juan2@example.cl';
        $this->actingAs($admin)->post(route('usuarios.store'), $datos)
            ->assertStatus(200)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['username' => 'juan.soto2']);

    }

    public function test_user_management_displays_each_flash_notification_only_once(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $response = $this->actingAs($admin)->withSession([
            'success' => 'Cuenta creada correctamente.',
            'warning' => 'Revisa el correo enviado.',
        ])->get(route('usuarios.index'))->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), 'Cuenta creada correctamente.'));
        $this->assertSame(1, substr_count($response->getContent(), 'Revisa el correo enviado.'));
    }

    public function test_permission_panels_start_collapsed_and_preserve_each_users_selections(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $seller = User::factory()->create(['rol' => 'Vendedor']);
        $seller->forceFill(['permisos' => ['reportes.ver']])->save();

        $response = $this->actingAs($admin)->get(route('usuarios.index'))->assertOk()
            ->assertSee('Permisos del vendedor')
            ->assertSee('Configurar permisos')
            ->assertSee('1 seleccionado');

        $content = $response->getContent();
        $this->assertMatchesRegularExpression('/<details data-permissions class="[^"]+"\\s*>/', $content);
        $this->assertStringContainsString('name="permisos[]" value="productos.ver" checked', $content);
        $this->assertStringContainsString('name="permisos[]" value="reportes.ver" checked', $content);
        foreach (array_keys(config('permisos.opciones')) as $permiso) {
            $this->assertSame(2, substr_count($content, 'name="permisos[]" value="'.$permiso.'"'));
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ZonasAtencionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_service_accepts_only_the_configured_city_and_matching_region_and_commune(): void
    {
        Notification::fake();
        $datos = $this->datosServicio();

        $this->post(route('servicios.store'), [...$datos, 'ciudad' => 'Nacimiento'])
            ->assertSessionHasErrors('ciudad');
        $this->post(route('servicios.store'), [...$datos, 'region' => 'Maule'])
            ->assertSessionHasErrors('ciudad');
        $this->post(route('servicios.store'), [...$datos, 'comuna' => 'Nacimiento'])
            ->assertSessionHasErrors('ciudad');
        $this->assertDatabaseCount('solicitud_webs', 0);

        $this->post(route('servicios.store'), $datos)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clientes', ['region' => 'Biobío', 'comuna' => 'Los Ángeles', 'ciudad' => 'Los Ángeles']);
    }

    public function test_admin_can_enable_and_remove_a_city_but_sellers_cannot(): void
    {
        Notification::fake();
        $zona = ['region' => 'Biobío', 'comuna' => 'Nacimiento', 'ciudad' => 'Nacimiento'];
        $vendedor = User::factory()->create(['rol' => 'Vendedor']);
        $admin = User::factory()->create(['rol' => 'Administrador']);

        $this->actingAs($vendedor)->post(route('configuracion.zonas.agregar'), $zona)->assertForbidden();
        $this->actingAs($admin)->post(route('configuracion.zonas.agregar'), $zona)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('zonas_atencion', $zona);
        $this->post(route('configuracion.zonas.agregar'), $zona)->assertSessionHasErrors('ciudad');
        $this->actingAs($vendedor)->delete(route('configuracion.zonas.eliminar'), $zona)->assertForbidden();
        $this->post(route('servicios.store'), [...$this->datosServicio(), ...$zona])->assertSessionHasNoErrors();

        $this->actingAs($admin)->delete(route('configuracion.zonas.eliminar'), $zona)->assertSessionHasNoErrors();
        $this->post(route('servicios.store'), [...$this->datosServicio(), ...$zona])->assertSessionHasErrors('ciudad');
        $this->assertDatabaseCount('solicitud_webs', 1);
    }

    public function test_public_form_and_configuration_render_available_cities(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('Los Ángeles')
            ->assertSee('id="ciudad_servicio"', false);

        $admin = User::factory()->create(['rol' => 'Administrador']);
        $this->actingAs($admin)->get(route('configuracion.index', ['seccion' => 'zonas']))
            ->assertOk()->assertSee('Los Ángeles')->assertSee('Zonas de atención');
    }

    public function test_internal_service_rejects_non_matching_location_without_creating_a_sale(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $this->actingAs($admin)->postJson(route('pos.servicios.store'), [
            'con_datos_cliente' => true,
            'tipo_servicio' => 'Mantención',
            'descripcion_servicio' => 'Revisión preventiva del equipo',
            'precio_servicio' => 1000,
            'medio_pago' => 'Efectivo',
            'tipo_cliente' => 'Persona',
            'rut' => '12345678-5',
            'nombre_cliente' => 'Cliente',
            'apellido' => 'Prueba',
            'correo_cliente' => 'cliente@example.test',
            'telefono_cliente' => '+56912345678',
            'region_cliente' => 'Biobío',
            'comuna_cliente' => 'Los Ángeles',
            'ciudad_cliente' => 'Nacimiento',
        ])->assertUnprocessable()->assertJsonValidationErrors('ciudad_cliente');

        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_catalog_rejects_an_outside_city_and_ignores_removed_delivery_fields(): void
    {
        Notification::fake();
        $producto = $this->crearProducto();
        $datos = [
            ...$this->datosServicio(),
            'detalles_productos' => [['id_producto' => $producto, 'cantidad' => 1]],
        ];
        $this->post(route('catalogo.solicitudes.store'), [...$datos, 'ciudad' => 'Nacimiento'])
            ->assertSessionHasErrors('ciudad');
        $this->post(route('catalogo.solicitudes.store'), [
            ...$datos,
            'metodo_entrega' => 'despacho',
            'direccion_calle' => 'Calle',
            'direccion_numero' => '123',
            'direccion_region' => 'Biobío',
            'direccion_comuna' => 'Los Ángeles',
            'direccion_ciudad' => 'Nacimiento',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('solicitud_webs', 1);
        $solicitud = DB::table('solicitud_webs')->first();
        $this->assertNull($solicitud->metodo_entrega);
        $this->assertNull($solicitud->direccion_calle);
    }

    public function test_pos_rejects_a_city_from_a_different_commune_without_discounting_stock(): void
    {
        $producto = $this->crearProducto();
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $this->actingAs($admin)->postJson('/ventas', [
            'con_datos_cliente' => true,
            'tipo_cliente' => 'Empresa',
            'tipo_documento' => 'Factura Electrónica',
            'medio_pago' => 'Efectivo',
            'rut' => '12345678-5',
            'nombre_cliente' => 'Cliente',
            'contacto' => 'Contacto',
            'giro_cliente' => 'Comercio',
            'correo_cliente' => 'cliente@example.test',
            'telefono_cliente' => '+56912345678',
            'direccion_cliente' => 'Calle 123',
            'region_cliente' => 'Biobío',
            'comuna_cliente' => 'Los Ángeles',
            'ciudad_cliente' => 'Nacimiento',
            'acteco_emisor' => '453000',
            'tipo_venta' => 'del_giro',
            'tipo_compra' => 'del_giro',
            'detalles' => [['id_producto' => $producto, 'cantidad' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('ciudad_cliente');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseHas('productos', ['id_producto' => $producto, 'stock' => 5]);
    }

    private function crearProducto(): int
    {
        $categoria = DB::table('categorias')->insertGetId([
            'nombre_categoria' => 'Repuestos',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('productos')->insertGetId([
            'codigo_barra' => 'ZONAS-001',
            'nombre' => 'Repuesto',
            'precio' => 1000,
            'stock' => 5,
            'stock_critico' => 1,
            'id_categoria' => $categoria,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function datosServicio(): array
    {
        return [
            'tipo_cliente' => 'Empresa',
            'rut' => '12345678-5',
            'nombre' => 'Cliente',
            'contacto' => 'Contacto',
            'giro' => 'Servicios',
            'correo' => 'cliente@example.test',
            'prefijo_telefono' => '+569',
            'telefono' => '12345678',
            'direccion' => 'Calle 123',
            'region' => 'Biobío',
            'comuna' => 'Los Ángeles',
            'ciudad' => 'Los Ángeles',
            'tipo_servicio' => 'Mantención',
            'descripcion_servicio' => 'Revisión preventiva del equipo',
        ];
    }
}

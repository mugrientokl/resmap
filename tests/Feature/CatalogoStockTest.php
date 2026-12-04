<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\DetalleVenta;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogoStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_assets_preserve_https_when_requested_through_a_trusted_proxy(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST' => 'resmap-test.ngrok-free.dev',
            'HTTP_X_FORWARDED_PORT' => '443',
        ])->get(route('home'))
            ->assertOk()
            ->assertSee('https://resmap-test.ngrok-free.dev/build/assets/', false)
            ->assertDontSee('http://resmap-test.ngrok-free.dev/build/assets/', false);
    }

    public function test_public_pages_show_the_public_navigation_and_mark_the_current_page(): void
    {
        DB::table('configuraciones')->insert(['clave' => 'posicion_navegacion', 'valor' => 'izquierda']);

        foreach (['home', 'catalogo.index'] as $page) {
            $response = $this->get(route($page))->assertOk()
                ->assertSee('navegacion-superior public-navigation')
                ->assertSee('id="public-menu"', false)
                ->assertDontSee('id="public-navigation-position"', false)
                ->assertDontSee('resmap-menu-publico')
                ->assertSee(route('catalogo.index'))
                ->assertSee(route('servicios.index'))
                ->assertSee(route('login'));

            $menuInicio = strpos($response->getContent(), 'id="public-menu"');
            $menuFin = $menuInicio !== false
                ? strpos($response->getContent(), '</div>', $menuInicio)
                : false;
            $publicMenu = $menuInicio !== false && $menuFin !== false
                ? substr($response->getContent(), $menuInicio, $menuFin - $menuInicio)
                : '';
            $this->assertStringNotContainsString('seleccion-cotizacion', $publicMenu);
            $this->assertStringNotContainsString(
                '<li><a href="'.route('catalogo.index').'#seleccion-cotizacion"',
                $response->getContent(),
            );
            if ($page === 'home') {
                $response->assertSee('id="barra-whatsapp"', false);
                $response->assertSee('https://wa.me/56976477124', false);
            } else {
                $response->assertDontSee('id="barra-whatsapp"', false);
            }

            $this->assertMatchesRegularExpression(
                '/<a href="'.preg_quote(route($page), '/').'"[^>]*aria-current="page"/',
                $response->getContent(),
            );
        }
    }

    public function test_catalog_filters_current_prices_categories_and_offer_status_in_partial_results(): void
    {
        $oferta = $this->createProductWithStock(3);
        $normal = $this->createProductWithStock(3);
        $categoriaOferta = DB::table('productos')->where('id_producto', $oferta)->value('id_categoria');
        DB::table('productos')->where('id_producto', $oferta)->update([
            'nombre' => 'Filtro oferta',
            'precio' => 1000,
            'precio_oferta' => 500,
            'oferta_activa' => true,
            'porcentaje_descuento' => 50,
            'oferta_inicio_at' => now()->subDay(),
            'oferta_fin_at' => now()->addDay(),
        ]);
        DB::table('productos')->where('id_producto', $normal)->update(['nombre' => 'Filtro normal', 'precio' => 700]);

        $this->withHeader('X-Catalogo-Resultados', '1')
            ->get(route('catalogo.index', ['tipo_precio' => 'oferta', 'precio_max' => 600, 'categorias' => [$categoriaOferta]]))
            ->assertOk()->assertSee('Filtro oferta')->assertDontSee('Filtro normal')->assertDontSee('catalogo-filtros');

        $this->get(route('catalogo.index', ['tipo_precio' => 'normal']))
            ->assertOk()->assertSee('Filtro normal')->assertDontSee('Filtro oferta');
        $this->get(route('catalogo.index', ['precio_max' => 600]))
            ->assertOk()->assertSee('Filtro oferta')->assertDontSee('Filtro normal');
        $this->get(route('catalogo.index', ['precio_min' => 600]))
            ->assertOk()->assertSee('Filtro normal')->assertDontSee('Filtro oferta');
    }

    public function test_catalog_orders_offers_first_and_then_by_selected_current_price(): void
    {
        $oferta = $this->createProductWithStock(3);
        $normal = $this->createProductWithStock(3);
        DB::table('productos')->where('id_producto', $oferta)->update([
            'nombre' => 'Oferta cara', 'precio' => 2000, 'precio_oferta' => 1500,
            'oferta_activa' => true,
            'porcentaje_descuento' => 25, 'oferta_inicio_at' => now()->subDay(), 'oferta_fin_at' => now()->addDay(),
        ]);
        DB::table('productos')->where('id_producto', $normal)->update(['nombre' => 'Normal barato', 'precio' => 200]);
        $this->withHeader('X-Catalogo-Resultados', '1')
            ->get(route('catalogo.index', ['orden' => 'precio_asc']))
            ->assertOk()->assertSeeInOrder(['Oferta cara', 'Normal barato']);
    }

    public function test_catalog_orders_by_completed_sales_and_alphabetically(): void
    {
        $popular = $this->createProductWithStock(3);
        $otro = $this->createProductWithStock(3);
        DB::table('productos')->where('id_producto', $popular)->update(['nombre' => 'Zeta popular']);
        DB::table('productos')->where('id_producto', $otro)->update(['nombre' => 'Alfa menos vendido']);
        $venta = Venta::create([
            'fecha' => now(), 'tipo_documento' => 'Boleta', 'neto' => 1000,
            'iva' => 190, 'total' => 1190, 'medio_pago' => 'Efectivo',
            'user_id' => User::factory()->create()->id,
        ]);
        DetalleVenta::create([
            'id_venta' => $venta->id_venta, 'id_producto' => $popular,
            'cantidad' => 5, 'precio_unitario' => 1000, 'subtotal' => 5000,
        ]);

        $this->withHeader('X-Catalogo-Resultados', '1')
            ->get(route('catalogo.index', ['orden' => 'populares']))
            ->assertOk()->assertSeeInOrder(['Zeta popular', 'Alfa menos vendido']);
        $this->get(route('catalogo.index', ['orden' => 'nombre_asc']))
            ->assertOk()->assertSeeInOrder(['Alfa menos vendido', 'Zeta popular']);
    }

    public function test_manual_offer_ignores_old_dates_and_invalid_price_ranges_are_rejected(): void
    {
        $producto = $this->createProductWithStock(3);
        DB::table('productos')->where('id_producto', $producto)->update([
            'nombre' => 'Oferta vencida', 'precio' => 1000, 'precio_oferta' => 300,
            'oferta_activa' => true,
            'porcentaje_descuento' => 70, 'oferta_inicio_at' => now()->subDays(3), 'oferta_fin_at' => now()->subDay(),
        ]);

        $this->withHeader('X-Catalogo-Resultados', '1')
            ->get(route('catalogo.index', ['tipo_precio' => 'normal', 'precio_min' => 900]))
            ->assertOk()->assertDontSee('Oferta vencida');
        $this->get(route('catalogo.index', ['tipo_precio' => 'oferta']))
            ->assertOk()->assertSee('Oferta vencida');
        $this->getJson(route('catalogo.index', ['precio_min' => 1000, 'precio_max' => 500]))
            ->assertUnprocessable()->assertJsonValidationErrors('precio_max');
    }

    public function test_request_is_rejected_when_requested_quantity_exceeds_available_stock(): void
    {
        $productId = $this->createProductWithStock(3);

        $response = $this->from('/catalogo')->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'detalles_productos' => [
                ['id_producto' => $productId, 'cantidad' => 4],
            ],
        ]);

        $response->assertRedirect('/catalogo')
            ->assertSessionHasErrors([
                'detalles_productos' => 'Stock insuficiente para Producto de prueba: solicitaste 4 y quedan 3.',
            ]);
        $this->assertDatabaseCount('solicitud_webs', 0);
        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_catalog_form_preserves_customer_data_after_validation_error(): void
    {
        $productId = $this->createProductWithStock(3);
        $datos = [
            ...$this->validCustomerData(),
            'tipo_cliente' => 'Empresa',
            'rut' => '12345678-5',
            'nombre' => 'Cliente de prueba',
            'contacto' => 'Contacto de prueba',
            'giro' => 'Venta de repuestos',
            'cargo' => 'Compras',
            'correo' => 'correo-invalido',
            'prefijo_telefono' => '+56',
            'telefono' => '912345678',
            'direccion' => 'Calle 123',
            'region' => 'Metropolitana de Santiago',
            'comuna' => 'Santiago',
            'detalles_productos' => [['id_producto' => $productId, 'cantidad' => 1]],
        ];

        $response = $this->from(route('catalogo.index'))
            ->post(route('catalogo.solicitudes.store'), $datos)
            ->assertRedirect(route('catalogo.index'))
            ->assertSessionHasErrors('correo');

        $datosNormalizados = [
            ...$datos,
            'nombre' => 'Cliente De Prueba',
            'contacto' => 'Contacto De Prueba',
        ];

        foreach ($datosNormalizados as $campo => $valor) {
            $response->assertSessionHasInput($campo, $valor);
        }

        $this->get(route('catalogo.index'))
            ->assertOk()
            ->assertSee('value="Empresa" checked', false)
            ->assertDontSee('value="Persona" checked', false)
            ->assertSee('name="rut" value="12345678-5"', false)
            ->assertSee('name="nombre" value="Cliente De Prueba"', false)
            ->assertSee('name="giro" value="Venta de repuestos"', false)
            ->assertSee('name="contacto" value="Contacto De Prueba"', false)
            ->assertSee('name="cargo" value="Compras"', false)
            ->assertSee('name="correo" type="email" value="correo-invalido"', false)
            ->assertSee('value="912345678" required', false)
            ->assertSee('name="direccion" value="Calle 123"', false)
            ->assertSee('data-region-initial="Metropolitana de Santiago"', false)
            ->assertSee('data-comuna-initial="Santiago"', false);
    }

    public function test_catalog_defaults_to_person_for_the_customer_type(): void
    {
        $this->get(route('catalogo.index'))
            ->assertOk()
            ->assertSee('value="Persona" required checked', false)
            ->assertDontSee('value="Empresa" checked', false);
    }

    public function test_duplicate_product_lines_are_combined_before_checking_stock(): void
    {
        $productId = $this->createProductWithStock(3);

        $this->from('/catalogo')->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'detalles_productos' => [
                ['id_producto' => $productId, 'cantidad' => 2],
                ['id_producto' => $productId, 'cantidad' => 2],
            ],
        ])->assertRedirect('/catalogo')
            ->assertSessionHasErrors([
                'detalles_productos' => 'Stock insuficiente para Producto de prueba: solicitaste 4 y quedan 3.',
            ]);

        $this->assertDatabaseCount('solicitud_webs', 0);
    }

    public function test_request_is_accepted_when_requested_quantity_matches_available_stock(): void
    {
        $productId = $this->createProductWithStock(3);

        $this->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'detalles_productos' => [
                ['id_producto' => $productId, 'cantidad' => 3],
            ],
        ])->assertRedirect(route('catalogo.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('solicitud_webs', 1);
        $this->assertDatabaseCount('clientes', 0);
        $snapshot = json_decode(DB::table('solicitud_webs')->value('datos_cliente'), true);
        $this->assertSame('+56912345678', $snapshot['telefono']);
    }

    public function test_person_quote_accepts_single_or_compound_surnames_without_rut_and_keeps_requests_separate(): void
    {
        $productId = $this->createProductWithStock(2);

        foreach ([
            [
                'nombre' => 'Ana',
                'apellido' => 'Pérez',
                'correo' => 'ana@example.test',
                'rut' => '12345678-5',
                'contacto' => 'Contacto oculto',
                'giro' => 'Giro oculto',
                'cargo' => 'Cargo oculto',
            ],
            ['nombre' => 'Luis', 'apellido' => 'Soto Del Carmen', 'correo' => 'luis@example.test'],
        ] as $persona) {
            $this->post(route('catalogo.solicitudes.store'), [
                ...$this->validCustomerData(),
                ...$persona,
                'detalles_productos' => [['id_producto' => $productId, 'cantidad' => 1]],
            ])->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseCount('solicitud_webs', 2);
        $this->assertDatabaseHas('solicitud_webs', [
            'datos_cliente->nombre' => 'Ana',
            'datos_cliente->apellido' => 'Pérez',
            'datos_cliente->correo' => 'ana@example.test',
            'datos_cliente->rut' => null,
            'datos_cliente->contacto' => null,
            'datos_cliente->giro' => null,
            'cargo' => null,
        ]);
        $this->assertDatabaseHas('solicitud_webs', [
            'datos_cliente->nombre' => 'Luis',
            'datos_cliente->apellido' => 'Soto Del Carmen',
            'datos_cliente->correo' => 'luis@example.test',
        ]);
    }

    public function test_person_quote_reports_each_missing_contact_and_location_field(): void
    {
        $productId = $this->createProductWithStock(1);
        $datos = [
            ...$this->validCustomerData(),
            'detalles_productos' => [['id_producto' => $productId, 'cantidad' => 1]],
        ];

        foreach (['correo', 'telefono', 'region', 'comuna', 'ciudad'] as $campo) {
            $invalidos = $datos;
            unset($invalidos[$campo]);
            $this->post(route('catalogo.solicitudes.store'), $invalidos)
                ->assertSessionHasErrors($campo);
        }

        $this->assertDatabaseCount('solicitud_webs', 0);
    }

    public function test_catalog_rejects_non_chilean_or_duplicated_phone_prefixes(): void
    {
        $productId = $this->createProductWithStock(3);
        $datos = [
            ...$this->validCustomerData(),
            'detalles_productos' => [['id_producto' => $productId, 'cantidad' => 1]],
        ];

        $this->post(route('catalogo.solicitudes.store'), [...$datos, 'prefijo_telefono' => '+54'])
            ->assertSessionHasErrors('prefijo_telefono');
        $this->post(route('catalogo.solicitudes.store'), [
            ...$datos, 'prefijo_telefono' => '+56', 'telefono' => '56912345678',
        ])->assertSessionHasErrors('telefono');
        $this->assertDatabaseCount('solicitud_webs', 0);
    }

    public function test_catalog_request_success_shows_a_dedicated_confirmation_without_a_duplicate_notification(): void
    {
        $this->withSession(['success' => 'Recibimos tu solicitud. Te enviaremos una cotización que indicará su fecha límite de validez.'])
            ->get(route('catalogo.index'))
            ->assertOk()
            ->assertSee('¡Tu solicitud ha sido enviada con éxito!')
            ->assertSee('Te enviaremos una cotización que indicará su fecha límite de validez.')
            ->assertSee('border-green-300 bg-green-50', false)
            ->assertSee('Cerrar confirmación')
            ->assertDontSee('<p class="text-base font-black">Operación completada</p>', false);

        $this->withSession(['success' => 'Operación de prueba'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Operación completada')
            ->assertSee('Operación de prueba');
    }

    public function test_system_notifications_distinguish_success_and_rejection(): void
    {
        $this->withSession([
            'success' => 'Acción aprobada.',
            'rejected' => 'Acción rechazada.',
            'error' => 'No se pudo completar.',
        ])->get(route('home'))
            ->assertOk()
            ->assertSee('border-green-600 bg-green-50', false)
            ->assertSee('Acción aprobada.')
            ->assertSee('Cotización rechazada')
            ->assertSee('border-red-600 bg-red-50', false)
            ->assertSee('Acción rechazada.')
            ->assertSee('data-auto-dismiss', false);
    }

    public function test_legacy_alternate_number_is_ignored_in_favour_of_contact_number(): void
    {
        $productId = $this->createProductWithStock(3);

        $this->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'preferencia_cotizacion' => 'correo_whatsapp',
            'destino_whatsapp' => 'otro_numero',
            'prefijo_telefono_whatsapp' => '+54',
            'telefono_whatsapp_otro' => '1123456789',
            'detalles_productos' => [
                ['id_producto' => $productId, 'cantidad' => 1],
            ],
        ])->assertRedirect(route('catalogo.index'))
            ->assertSessionHas('success');

        $snapshot = json_decode(DB::table('solicitud_webs')->value('datos_cliente'), true);
        $this->assertSame('+56912345678', $snapshot['telefono']);
        $this->assertSame('catalogo', $snapshot['consentimiento_whatsapp_origen']);
    }

    public function test_request_can_send_whatsapp_to_the_same_number(): void
    {
        $productId = $this->createProductWithStock(3);

        $this->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'preferencia_cotizacion' => 'correo_whatsapp',
            'destino_whatsapp' => 'mismo_numero',
            'detalles_productos' => [
                ['id_producto' => $productId, 'cantidad' => 1],
            ],
        ])->assertRedirect(route('catalogo.index'))
            ->assertSessionHas('success');

        $snapshot = json_decode(DB::table('solicitud_webs')->value('datos_cliente'), true);
        $this->assertSame('+56912345678', $snapshot['telefono_whatsapp']);
    }

    public function test_new_request_does_not_override_whatsapp_opt_out(): void
    {
        $productId = $this->createProductWithStock(3);
        $datos = [
            ...$this->validCustomerData(),
            'detalles_productos' => [
                ['id_producto' => $productId, 'cantidad' => 1],
            ],
        ];
        $this->post(route('catalogo.solicitudes.store'), $datos)->assertSessionHas('success');
        DB::table('clientes')->insert([
            'rut' => '12345678-5',
            'nombre' => 'Cliente',
            'consentimiento_whatsapp_at' => null,
            'consentimiento_whatsapp_origen' => 'whatsapp_opt_out',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post(route('catalogo.solicitudes.store'), $datos)->assertSessionHas('success');
        $snapshot = json_decode(DB::table('solicitud_webs')->latest('id_solicitud')->value('datos_cliente'), true);
        $this->assertNull($snapshot['consentimiento_whatsapp_at']);
        $this->assertSame('whatsapp_opt_out', $snapshot['consentimiento_whatsapp_origen']);
    }

    public function test_stale_alternate_number_is_ignored_when_same_number_is_selected(): void
    {
        $productId = $this->createProductWithStock(3);

        $this->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'preferencia_cotizacion' => 'correo_whatsapp',
            'destino_whatsapp' => 'mismo_numero',
            'telefono_whatsapp_otro' => '123',
            'detalles_productos' => [
                ['id_producto' => $productId, 'cantidad' => 1],
            ],
        ])->assertRedirect(route('catalogo.index'))
            ->assertSessionHas('success');

        $snapshot = json_decode(DB::table('solicitud_webs')->value('datos_cliente'), true);
        $this->assertSame('+56912345678', $snapshot['telefono_whatsapp']);
    }

    public function test_catalog_shows_clear_filters_button(): void
    {
        $this->get(route('catalogo.index'))
            ->assertOk()
            ->assertSee('Limpiar filtros');

        $this->get(route('catalogo.index', ['nombre' => 'repuesto']))
            ->assertOk()
            ->assertSee('Limpiar filtros')
            ->assertSee(route('catalogo.index'), false);
    }

    public function test_catalog_paginates_twenty_four_filtered_products_per_page(): void
    {
        for ($number = 1; $number <= 25; $number++) {
            $productId = $this->createProductWithStock(3);
            DB::table('productos')->where('id_producto', $productId)->update([
                'nombre' => 'Repuesto pagina '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            ]);
        }

        $firstPage = $this->get(route('catalogo.index', ['nombre' => 'Repuesto pagina']))
            ->assertOk()
            ->viewData('productos');

        $this->assertSame(
            array_map(fn (int $number): string => 'Repuesto pagina '.str_pad((string) $number, 2, '0', STR_PAD_LEFT), range(1, 24)),
            $firstPage->pluck('nombre')->all(),
        );
        $this->assertStringContainsString('nombre=Repuesto%20pagina', $firstPage->nextPageUrl());

        $secondPage = $this->get($firstPage->nextPageUrl())
            ->assertOk()
            ->viewData('productos');

        $this->assertSame(['Repuesto pagina 25'], $secondPage->pluck('nombre')->all());
    }

    public function test_inactive_product_is_hidden_and_cannot_be_requested(): void
    {
        $productId = $this->createProductWithStock(3);
        DB::table('productos')->where('id_producto', $productId)->update(['activo' => false]);

        $this->get(route('catalogo.index'))
            ->assertOk()
            ->assertDontSee('Producto de prueba');

        $this->from('/catalogo')->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'detalles_productos' => [
                ['id_producto' => $productId, 'cantidad' => 1],
            ],
        ])->assertRedirect('/catalogo')
            ->assertSessionHasErrors([
                'detalles_productos' => 'No se pueden solicitar productos inactivos: Producto de prueba.',
            ]);

        $this->assertDatabaseCount('solicitud_webs', 0);
    }

    public function test_products_without_available_stock_are_visible_but_cannot_be_requested(): void
    {
        $availableProductId = $this->createProductWithStock(3);
        $unavailableProductId = $this->createProductWithStock(0);
        DB::table('productos')->where('id_producto', $availableProductId)->update([
            'nombre' => 'Producto disponible',
        ]);
        DB::table('productos')->where('id_producto', $unavailableProductId)->update([
            'nombre' => 'Producto agotado',
        ]);

        $response = $this->get(route('catalogo.index'));

        $response->assertOk()
            ->assertSee('Producto disponible')
            ->assertSee('Producto agotado')
            ->assertSee('Agotado')
            ->assertSee('bg-black/40', false);
        $this->assertMatchesRegularExpression(
            '/data-producto-id="'.$unavailableProductId.'"[^>]*disabled/s',
            $response->getContent(),
        );
        $this->assertSame(
            [$unavailableProductId, $availableProductId],
            $response->viewData('productosBuscador')->pluck('id_producto')->all()
        );
        $this->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'detalles_productos' => [['id_producto' => $unavailableProductId, 'cantidad' => 1]],
        ])->assertSessionHasErrors('detalles_productos');
        $this->assertDatabaseCount('solicitud_webs', 0);

        DB::table('productos')->where('id_producto', $unavailableProductId)->update(['stock' => 2]);
        $restored = $this->get(route('catalogo.index', ['nombre' => 'Producto agotado']))->assertOk()
            ->assertSee('Producto agotado')
            ->assertDontSee('bg-black/40', false);
        $this->assertSame(2, $restored->viewData('productos')->first()->stock_disponible);
        $this->assertDoesNotMatchRegularExpression(
            '/data-producto-id="'.$unavailableProductId.'"[^>]*\sdisabled(?:\s|>)/s',
            $restored->getContent(),
        );
        $this->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'detalles_productos' => [['id_producto' => $unavailableProductId, 'cantidad' => 1]],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
    }

    public function test_home_and_catalog_only_offer_kits_with_available_stock_after_reservations(): void
    {
        $availableId = $this->createProductWithStock(3);
        $reservedId = $this->createProductWithStock(1);
        $emptyId = $this->createProductWithStock(0);

        foreach ([
            $availableId => 'Kit disponible',
            $reservedId => 'Kit reservado',
            $emptyId => 'Kit agotado',
        ] as $id => $nombre) {
            DB::table('productos')->where('id_producto', $id)->update([
                'nombre' => $nombre,
                'precio_oferta' => $id === $emptyId ? null : 800,
                'oferta_activa' => $id !== $emptyId,
                'porcentaje_descuento' => $id === $emptyId ? null : 20,
                'oferta_inicio_at' => now()->subHour(),
                'oferta_fin_at' => now()->addDay(),
            ]);
        }

        foreach ([$availableId, $reservedId] as $id) {
            $this->post(route('catalogo.solicitudes.store'), [
                ...$this->validCustomerData(),
                'detalles_productos' => [['id_producto' => $id, 'cantidad' => 1]],
            ])->assertSessionHasNoErrors();
        }

        $home = $this->get(route('home'))->assertOk()
            ->assertSee('Servicios en terreno de mantención, reparación y soldadura')
            ->assertSee('Ofertas destacadas')
            ->assertSee('Kit disponible')
            ->assertDontSee('Kit reservado')
            ->assertDontSee('Kit agotado');
        $this->assertSame([$availableId], $home->viewData('productosOferta')->pluck('id_producto')->all());

        $catalog = $this->get(route('catalogo.index'))->assertOk()
            ->assertSee('Kit disponible')
            ->assertSee('Kit reservado')
            ->assertSee('Kit agotado')
            ->assertSee('Agotado');
        $product = $catalog->viewData('productosBuscador')->firstWhere('id_producto', $availableId);
        $this->assertSame(2, $product->stock_disponible);
        $this->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'detalles_productos' => [['id_producto' => $reservedId, 'cantidad' => 1]],
        ])->assertSessionHasErrors('detalles_productos');
    }

    public function test_product_detail_shows_reserved_stock_only_in_inventory(): void
    {
        $productId = $this->createProductWithStock(3);

        $this->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'detalles_productos' => [['id_producto' => $productId, 'cantidad' => 1]],
        ])->assertSessionHasNoErrors();

        $catalog = $this->get(route('catalogo.index'))->assertOk()
            ->assertSee('data-producto-detalle', false)
            ->assertSee('data-abrir-producto-detalle', false);
        $catalogDialog = explode('</dialog>', explode('<dialog id="producto-detalle"', $catalog->getContent())[1])[0];
        $this->assertStringContainsString('Agregar a la cotización', $catalogDialog);
        $this->assertStringContainsString('class="producto-modal-close"', $catalogDialog);
        $this->assertStringNotContainsString('Stock disponible', $catalogDialog);
        $this->assertStringNotContainsString('Stock crítico', $catalogDialog);

        $inventory = $this->actingAs(User::factory()->create(['rol' => 'Administrador']))
            ->get(route('productos.index'))->assertOk()
            ->assertSee('data-producto-stock="2"', false)
            ->assertSee('data-producto-stock-critico="1"', false);
        $inventoryDialog = explode('</dialog>', explode('<dialog id="producto-detalle"', $inventory->getContent())[1])[0];
        $this->assertStringContainsString('Stock disponible', $inventoryDialog);
        $this->assertStringContainsString('class="producto-modal-close"', $inventoryDialog);
        $this->assertStringContainsString('Stock crítico', $inventoryDialog);
        $this->assertStringNotContainsString('Agregar a la cotización', $inventoryDialog);
    }

    public function test_home_escapes_product_names_before_client_side_rendering(): void
    {
        $productId = $this->createProductWithStock(1);
        $maliciousName = 'Kit <img src=x onerror=alert(1)>';
        DB::table('productos')->where('id_producto', $productId)->update([
            'nombre' => $maliciousName,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee($maliciousName, false)
            ->assertSee('escaparHTML(item.nombre)', false);
    }

    public function test_home_quotation_panel_includes_current_stock_for_catalog_products(): void
    {
        $availableId = $this->createProductWithStock(3);
        $inactiveId = $this->createProductWithStock(2);
        DB::table('productos')->where('id_producto', $inactiveId)->update(['activo' => false]);

        $this->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'detalles_productos' => [['id_producto' => $availableId, 'cantidad' => 1]],
        ])->assertSessionHasNoErrors();

        $home = $this->get(route('home'))->assertOk()
            ->assertSee('id="carrito-modal"', false)
            ->assertSee('id="solicitud-modal"', false)
            ->assertSee('onclick="abrirCarrito()"', false)
            ->assertSee('id="carrito-total-precio"', false);

        $this->assertFalse($home->viewData('productosStock')->contains('id_producto', $inactiveId));
        $this->assertMatchesRegularExpression(
            '/\['.$availableId.',2,"?1000(?:\.00)?"?,"unidad"\]/',
            $home->getContent(),
        );

        $catalog = $this->get(route('catalogo.index'))->assertOk();
        $this->assertMatchesRegularExpression(
            '/\['.$availableId.',2,"?1000(?:\.00)?"?,"unidad"\]/',
            $catalog->getContent(),
        );
    }

    public function test_home_reopens_quotation_form_with_validation_errors(): void
    {
        $productId = $this->createProductWithStock(3);

        $this->from(route('home'))->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'correo' => 'correo-invalido',
            'detalles_productos' => [['id_producto' => $productId, 'cantidad' => 1]],
        ])->assertRedirect(route('home'))->assertSessionHasErrors('correo');

        $this->get(route('home'))->assertOk()
            ->assertSee('value="correo-invalido"', false)
            ->assertSee("document.getElementById('solicitud-modal').classList.remove('hidden')", false);
    }

    public function test_quotation_requires_products_on_home_and_catalog(): void
    {
        foreach (['home', 'catalogo.index'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('id="continuar-cotizacion" type="button" onclick="abrirSolicitud()" disabled', false)
                ->assertSee('Agrega al menos un producto para continuar con la cotización.');
        }

        $this->post(route('catalogo.solicitudes.store'), [
            ...$this->validCustomerData(),
            'detalles_productos' => [],
        ])->assertSessionHasErrors('detalles_productos');

        $this->assertDatabaseCount('solicitud_webs', 0);
    }

    public function test_zero_stock_products_are_critical_and_visible_in_the_catalog(): void
    {
        $unavailableProductId = $this->createProductWithStock(0);
        $availableProductId = $this->createProductWithStock(1);
        DB::table('productos')->where('id_producto', $unavailableProductId)->update([
            'nombre' => 'Producto agotado',
        ]);
        DB::table('productos')->where('id_producto', $availableProductId)->update([
            'nombre' => 'Producto con stock bajo',
        ]);

        $inventario = $this->actingAs(User::factory()->create(['rol' => 'Administrador']))
            ->get(route('productos.index', ['stock' => 'critico']));
        $inventario->assertOk();
        $productosCriticos = $inventario->viewData('productos')->pluck('id_producto')->all();
        sort($productosCriticos);
        $idsEsperados = [$unavailableProductId, $availableProductId];
        sort($idsEsperados);
        $this->assertSame($idsEsperados, $productosCriticos);

        $catalogo = $this->get(route('catalogo.index'));
        $catalogo->assertOk()
            ->assertSee('Producto con stock bajo')
            ->assertSee('Producto agotado');
    }

    public function test_new_products_default_to_unit_and_active(): void
    {
        $productId = $this->createProductWithStock(3);

        $this->assertDatabaseHas('productos', [
            'id_producto' => $productId,
            'unidad' => 'unidad',
            'activo' => true,
        ]);
    }

    public function test_administrator_can_set_product_unit_and_catalog_visibility(): void
    {
        $productId = $this->createProductWithStock(3);
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $product = DB::table('productos')->where('id_producto', $productId)->first();

        $this->actingAs($admin)->put(route('productos.estado-oferta', $productId), [
            'activo' => '0',
            'motivo_desactivacion' => 'Repuesto fuera de línea',
            'oferta_activa' => '0',
        ])->assertRedirect(route('productos.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('productos', [
            'id_producto' => $productId,
            'stock' => 3,
            'activo' => false,
        ]);
        $registro = Auditoria::query()->where('accion', 'producto_desactivado')->firstOrFail();
        $this->assertSame('Repuesto fuera de línea', $registro->datos_nuevos['motivo']);
        $this->assertSame(3, $registro->datos_nuevos['stock_conservado']);

        $this->get(route('productos.index'))
            ->assertOk()
            ->assertSee('Motivo: Repuesto fuera de línea');

        $this->get(route('catalogo.index'))
            ->assertOk()
            ->assertDontSee($product->nombre);
    }

    public function test_deactivating_product_requires_a_reason_and_preserves_stock(): void
    {
        $productId = $this->createProductWithStock(3);
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $product = DB::table('productos')->where('id_producto', $productId)->first();

        $this->actingAs($admin)->put(route('productos.estado-oferta', $productId), [
            'activo' => '0',
            'oferta_activa' => '0',
        ])->assertSessionHasErrors('motivo_desactivacion');

        $this->assertDatabaseHas('productos', [
            'id_producto' => $productId,
            'stock' => 3,
            'activo' => true,
        ]);
        $this->assertDatabaseMissing('auditorias', ['accion' => 'producto_desactivado']);
    }

    public function test_administrator_can_manually_configure_and_remove_a_product_offer(): void
    {
        $productId = $this->createProductWithStock(3);
        $admin = User::factory()->create(['rol' => 'Administrador']);

        $this->actingAs($admin)->put(route('productos.estado-oferta', $productId), [
            'activo' => '1',
            'oferta_activa' => '1',
            'precio_oferta' => '800',
        ])->assertRedirect(route('productos.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('productos', [
            'id_producto' => $productId,
            'precio_oferta' => 800,
            'oferta_activa' => true,
            'porcentaje_descuento' => 20,
        ]);

        $this->get(route('catalogo.index'))->assertOk()
            ->assertSee('Oferta', false);

        $this->actingAs($admin)->put(route('productos.estado-oferta', $productId), [
            'activo' => '1',
            'precio_oferta' => 'invalid',
        ])->assertSessionHasNoErrors()->assertRedirect(route('productos.index'));

        $product = Producto::findOrFail($productId);
        $this->assertFalse($product->estaEnOferta());
        $this->assertSame(1000.0, $product->precioVigente());
        $this->assertNull($product->precio_oferta);
        $this->withHeader('X-Catalogo-Resultados', '1')
            ->get(route('catalogo.index', ['tipo_precio' => 'oferta']))->assertDontSee($product->nombre);
    }

    public function test_offers_require_a_valid_manual_price_and_legacy_prices_are_inactive(): void
    {
        $productId = $this->createProductWithStock(3);
        $admin = User::factory()->create(['rol' => 'Administrador']);
        DB::table('productos')->where('id_producto', $productId)->update([
            'precio_oferta' => 500,
            'oferta_fin_at' => now()->addDay(),
        ]);
        $this->assertFalse(Producto::findOrFail($productId)->estaEnOferta());

        foreach (['0', '0.001', '1000', '1200'] as $precio) {
            $this->actingAs($admin)->put(route('productos.estado-oferta', $productId), [
                'activo' => '1', 'oferta_activa' => '1', 'precio_oferta' => $precio,
            ])->assertSessionHasErrors('precio_oferta');
        }
        $this->assertSame(1000.0, Producto::findOrFail($productId)->precioVigente());
    }

    public function test_pos_and_catalog_use_the_same_manually_set_offer_price(): void
    {
        $productId = $this->createProductWithStock(3);
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $this->actingAs($admin)->put(route('productos.estado-oferta', $productId), [
            'activo' => '1', 'oferta_activa' => '1', 'precio_oferta' => '800',
        ])->assertSessionHasNoErrors();

        $this->getJson(route('pos.productos.buscar', ['buscar' => 'Producto']))
            ->assertOk()->assertJsonPath('0.precio', 800);
        $this->get(route('pos.index'))->assertOk()
            ->assertViewHas('productosDisponibles', fn ($productos) => $productos->firstWhere('id_producto', $productId)->precioVigente() === 800.0);
        $this->get(route('catalogo.index'))->assertOk()
            ->assertViewHas('productosBuscador', fn ($productos) => $productos->firstWhere('id_producto', $productId)->precioVigente() === 800.0);
    }

    public function test_regular_price_changes_preserve_a_valid_manual_offer(): void
    {
        $productId = $this->createProductWithStock(3);
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $this->actingAs($admin)->put(route('productos.estado-oferta', $productId), [
            'activo' => '1', 'oferta_activa' => '1', 'precio_oferta' => '800',
        ])->assertSessionHasNoErrors();
        $producto = Producto::findOrFail($productId);
        $datos = [
            'codigo_barra' => $producto->codigo_barra,
            'nombre' => $producto->nombre,
            'precio' => 800,
            'stock' => $producto->stock,
            'stock_critico' => $producto->stock_critico,
            'id_categoria' => $producto->id_categoria,
            'unidad' => $producto->unidad,
        ];
        $this->put(route('productos.update', $productId), $datos)->assertSessionHasErrors('precio');
        $this->assertSame(1000.0, (float) $producto->fresh()->precio);

        $this->put(route('productos.update', $productId), [...$datos, 'precio' => 1600])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('productos', [
            'id_producto' => $productId, 'precio_oferta' => 800, 'porcentaje_descuento' => 50,
        ]);
    }

    public function test_home_shows_offers_only_when_available_in_both_themes(): void
    {
        $productId = $this->createProductWithStock(3);
        $offer = [
            'precio_oferta' => 800,
            'oferta_activa' => true,
            'porcentaje_descuento' => 20,
            'oferta_inicio_at' => now()->subDay(),
            'oferta_fin_at' => now()->addDay(),
        ];

        foreach (['clasico', 'moderno'] as $theme) {
            DB::table('configuraciones')->updateOrInsert(['clave' => 'estilo_sistema'], ['valor' => $theme]);
            DB::table('productos')->where('id_producto', $productId)->update([
                ...$offer,
                'oferta_activa' => false,
            ]);

            $this->get(route('home'))->assertOk()
                ->assertDontSee('Ofertas destacadas')
                ->assertDontSee('Ver todas las ofertas')
                ->assertSeeInOrder([
                    'banner-principal-repuestos.png',
                    'Cotiza nuestro productos',
                    'banner-servicios-seccion.png',
                    'Contáctanos',
                ]);

            DB::table('productos')->where('id_producto', $productId)->update($offer);

            $this->get(route('home'))->assertOk()
                ->assertSeeInOrder([
                    'banner-principal-repuestos.png',
                    'Ofertas destacadas',
                    'Cotiza nuestro productos',
                    'banner-servicios-seccion.png',
                    'Contáctanos',
                ]);

            DB::table('productos')->where('id_producto', $productId)->update(['stock' => 0]);

            $this->get(route('home'))->assertOk()->assertDontSee('Ofertas destacadas');
            DB::table('productos')->where('id_producto', $productId)->update(['stock' => 3]);
        }
    }

    public function test_home_categories_link_to_filtered_catalog_and_use_their_images(): void
    {
        $firstId = $this->createProductWithStock(3);
        $secondId = $this->createProductWithStock(3);
        $firstCategory = DB::table('productos')->where('id_producto', $firstId)->value('id_categoria');
        $secondCategory = DB::table('productos')->where('id_producto', $secondId)->value('id_categoria');
        DB::table('categorias')->where('id_categoria', $firstCategory)->update(['nombre_categoria' => 'Focos LED']);
        DB::table('categorias')->where('id_categoria', $secondCategory)->update(['nombre_categoria' => 'Bocinas']);
        foreach (['clasico', 'moderno'] as $theme) {
            DB::table('configuraciones')->updateOrInsert(['clave' => 'estilo_sistema'], ['valor' => $theme]);

            $this->get(route('home'))->assertOk()
                ->assertSee('href="'.route('catalogo.index', ['categoria' => $firstCategory]).'"', false)
                ->assertSee('href="'.route('catalogo.index', ['categoria' => $secondCategory]).'"', false)
                ->assertSee(asset('images/categoria-foco.png'), false)
                ->assertSee(asset('images/categoria-bocina.png'), false)
                ->assertSee('href="'.route('catalogo.index').'#catalogo-filtros"', false)
                ->assertSee('Ver todas las categorías')
                ->assertSee('Focos LED')
                ->assertSee('Bocinas');

            $catalog = $this->get(route('catalogo.index', ['categoria' => $firstCategory]))->assertOk();
            $this->assertSame([$firstId], $catalog->viewData('productos')->pluck('id_producto')->all());
            $this->assertContains((string) $firstCategory, $catalog->viewData('categoriasSeleccionadas'));
        }

    }

    public function test_home_displays_only_the_requested_categories_and_banner_order(): void
    {
        $names = ['bocina', 'plumillas', 'baliza', 'cable', 'terminales', 'interruptor', 'relay', 'deutsch', 'foco', 'ampolleta', 'Filtros'];
        foreach ($names as $name) {
            DB::table('categorias')->insert([
                'nombre_categoria' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (['clasico', 'moderno'] as $theme) {
            DB::table('configuraciones')->updateOrInsert(['clave' => 'estilo_sistema'], ['valor' => $theme]);
            $home = $this->get(route('home'))->assertOk()
                ->assertSeeInOrder([
                    'banner-principal-repuestos.png',
                    'Cotiza nuestro productos',
                    'banner-servicios-seccion.png',
                ])
                ->assertSee('href="'.route('catalogo.index').'" class="home-promo-action home-promo-action--catalog', false)
                ->assertSee('href="'.route('servicios.index').'" data-open-servicio class="home-promo-action home-promo-action--service" aria-label="Solicitar servicio"></a>', false)
                ->assertDontSee('aria-roledescription="carrusel"', false)
                ->assertDontSee('Soluciones para mantenerte trabajando');

            foreach (['Mantención', 'Reparación', 'Soldadura'] as $tipo) {
                $home->assertSee('href="'.e(route('servicios.index', ['tipo_servicio' => $tipo])).'" data-open-servicio data-tipo-servicio="'.$tipo.'"', false);
            }

            $this->assertSame(
                array_reverse(array_slice($names, 0, 10)),
                $home->viewData('categorias')->pluck('nombre_categoria')->all(),
            );
            foreach (array_reverse(array_slice($names, 0, 10)) as $name) {
                $home->assertSee(asset("images/categoria-{$name}.png"), false);
            }
        }
    }

    public function test_featured_category_keeps_its_image_when_renamed_and_cleans_up_when_deleted(): void
    {
        $id = DB::table('categorias')->insertGetId([
            'nombre_categoria' => 'ampolleta',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $admin = User::factory()->create(['rol' => 'Administrador']);

        foreach (['Luces principales', 'Lámparas para maquinaria'] as $name) {
            $this->actingAs($admin)->put(route('categorias.update', $id), [
                'nombre_categoria' => $name,
            ])->assertSessionHasNoErrors();

            $this->get(route('home'))->assertOk()
                ->assertSee($name)
                ->assertSee(asset('images/categoria-ampolleta.png'), false)
                ->assertSee('href="'.route('catalogo.index', ['categoria' => $id]).'"', false);
        }

        $this->assertDatabaseHas('configuraciones', ['clave' => 'categoria_destacada:'.$id, 'valor' => 'ampolleta']);
        $this->delete(route('categorias.destroy', $id))->assertRedirect(route('categorias.index'));
        $this->assertDatabaseMissing('configuraciones', ['clave' => 'categoria_destacada:'.$id]);
    }

    private function createProductWithStock(int $stock): int
    {
        $categoryId = DB::table('categorias')->insertGetId([
            'nombre_categoria' => 'Repuestos',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('productos')->insertGetId([
            'codigo_barra' => 'TEST-'.uniqid(),
            'nombre' => DB::table('productos')->where('nombre', 'Producto de prueba')->exists()
                ? 'Producto de prueba '.uniqid()
                : 'Producto de prueba',
            'precio' => 1000,
            'stock' => $stock,
            'stock_critico' => 1,
            'id_categoria' => $categoryId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function validCustomerData(): array
    {
        return [
            'tipo_cliente' => 'Persona',
            'nombre' => 'Cliente',
            'apellido' => 'De Prueba',
            'correo' => 'cliente@example.com',
            'prefijo_telefono' => '+569',
            'telefono' => '12345678',
            'region' => 'Biobío',
            'comuna' => 'Los Ángeles',
            'ciudad' => 'Los Ángeles',
        ];
    }
}

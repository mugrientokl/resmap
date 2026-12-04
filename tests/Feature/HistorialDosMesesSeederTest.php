<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\HistorialDosMesesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HistorialDosMesesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_month_history_preserves_the_master_inventory_and_creates_one_activity(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $categoria = DB::table('categorias')->insertGetId([
            'nombre_categoria' => 'Repuestos de prueba',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $proveedor = DB::table('proveedores')->where('nombre', 'Brajovic')->value('id')
            ?? DB::table('proveedores')->insertGetId([
                'nombre' => 'Brajovic',
                'contacto' => 'Proveedor principal',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        $stocks = [];
        foreach (range(1, 12) as $numero) {
            $id = DB::table('productos')->insertGetId([
                'codigo_barra' => 'HIST-'.$numero,
                'codigo_origen' => 'ORG-'.$numero,
                'nombre' => 'Repuesto histórico '.$numero,
                'precio' => 1000 * $numero,
                'stock' => 20 + $numero,
                'stock_critico' => 3,
                'id_categoria' => $categoria,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $stocks[$id] = 20 + $numero;
        }

        DB::table('auditorias')->insert([
            'user_id' => $admin->id,
            'modelo' => 'Sistema',
            'accion' => 'anterior',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seed(HistorialDosMesesSeeder::class);

        $this->assertSame(100, DB::table('ventas')->count());
        $this->assertSame(29, DB::table('solicitud_webs')->where('tipo_solicitud', 'pedido')->count());
        $this->assertSame(29, DB::table('cotizaciones')->count());
        $this->assertSame(13, DB::table('solicitud_webs')->where('tipo_solicitud', 'servicio')->count());
        $this->assertSame(32, DB::table('clientes')->count());
        $this->assertSame(1, DB::table('auditorias')->count());
        $this->assertDatabaseHas('auditorias', [
            'modelo' => 'Sistema',
            'accion' => 'importado',
            'descripcion' => 'Historial operativo de dos meses generado para pruebas',
        ]);
        $this->assertDatabaseHas('proveedores', [
            'id' => $proveedor,
            'nombre' => 'Brajovic',
        ]);
        foreach ($stocks as $id => $stock) {
            $this->assertSame($stock, (int) DB::table('productos')->where('id_producto', $id)->value('stock'));
            $this->assertSame(1, DB::table('productos')->where('id_producto', $id)->count());
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class ProductExportPdfTest extends TestCase
{
    public function test_admin_can_export_inventory_as_excel_in_the_inventory_column_order(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $categoria = Categoria::create([
            'nombre_categoria' => 'Inventario',
            'descripcion' => 'Productos para validar la exportación Excel.',
        ]);
        DB::table('productos')->insert([
            'codigo_barra' => 'BAR-001',
            'codigo_origen' => 'ORG-001',
            'nombre' => 'Producto Excel',
            'precio' => 1250,
            'stock' => 12,
            'stock_critico' => 3,
            'unidad' => 'unidad',
            'activo' => true,
            'id_categoria' => $categoria->id_categoria,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fecha = now();
        $response = $this->actingAs($admin)->get(route('productos.exportar.excel'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('Content-Disposition', 'attachment; filename=inventario-'.$fecha->format('Y-m-d').'.xlsx');

        $contenido = $response->streamedContent();
        $ruta = tempnam(sys_get_temp_dir(), 'resmap-test-xlsx-');
        file_put_contents($ruta, $contenido);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($ruta) === true);
        $hoja = $zip->getFromName('xl/worksheets/sheet1.xml');
        $tabla = $zip->getFromName('xl/tables/table1.xml');
        $textos = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        unlink($ruta);

        $this->assertStringContainsString('ORG-001', $textos);
        $this->assertStringContainsString('Producto Excel', $textos);
        $this->assertStringContainsString('Estado catálogo', $textos);
        $this->assertStringContainsString('Stock crítico', $textos);
        $this->assertStringContainsString('<autoFilter', $tabla);
        $this->assertStringNotContainsString('Ubicación', $hoja);
        $this->assertStringNotContainsString('Código origen', $hoja);
        $this->assertStringNotContainsString('Código de barra', $hoja);
    }

    use RefreshDatabase;

    public function test_admin_can_export_a_complete_inventory_with_many_products_as_pdf(): void
    {
        $admin = User::factory()->create(['rol' => 'Administrador']);
        $categoria = Categoria::create([
            'nombre_categoria' => 'Inventario',
            'descripcion' => 'Productos para validar la exportación completa.',
        ]);
        $fecha = now();
        $productos = [];

        for ($numero = 1; $numero <= 1000; $numero++) {
            $productos[] = [
                'codigo_barra' => sprintf('INV-%04d', $numero),
                'nombre' => sprintf('Producto de inventario %04d', $numero),
                'precio' => 1000,
                'stock' => 10,
                'stock_critico' => 2,
                'id_categoria' => $categoria->id_categoria,
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ];
        }

        foreach (array_chunk($productos, 100) as $lote) {
            DB::table('productos')->insert($lote);
        }

        $response = $this->actingAs($admin)->get(route('productos.exportar.pdf'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader(
                'Content-Disposition',
                'attachment; filename=inventario-'.$fecha->format('Y-m-d').'.pdf'
            );

        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}

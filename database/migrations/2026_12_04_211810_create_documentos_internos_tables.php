<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guias_despacho', function (Blueprint $table): void {
            $table->id();
            $table->uuid('clave_idempotencia')->unique();
            $table->char('huella', 64);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes', 'id_cliente')->nullOnDelete();
            $table->string('cliente_rut', 20)->index();
            $table->foreignId('venta_id')->nullable()->constrained('ventas', 'id_venta')->restrictOnDelete();
            $table->dateTime('fecha')->index();
            $table->string('tipo_traslado', 30);
            $table->string('estado', 20)->index();
            $table->json('datos_cliente');
            $table->json('datos_resumen');
            $table->decimal('neto', 12, 2);
            $table->decimal('iva', 12, 2);
            $table->decimal('total', 12, 2);
            $table->timestamps();
        });

        Schema::create('guia_despacho_detalles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guia_despacho_id')->constrained('guias_despacho')->restrictOnDelete();
            $table->foreignId('producto_id')->nullable()->constrained('productos', 'id_producto')->nullOnDelete();
            $table->string('descripcion');
            $table->string('codigo')->nullable();
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unitario', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });

        Schema::create('notas_credito', function (Blueprint $table): void {
            $table->id();
            $table->uuid('clave_idempotencia')->unique();
            $table->char('huella', 64);
            $table->foreignId('venta_id')->constrained('ventas', 'id_venta')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('fecha')->index();
            $table->unsignedTinyInteger('motivo');
            $table->text('texto')->nullable();
            $table->json('datos_documento');
            $table->decimal('neto', 12, 2);
            $table->decimal('iva', 12, 2);
            $table->decimal('total', 12, 2);
            $table->timestamps();
        });

        Schema::table('inventario_movimientos', function (Blueprint $table): void {
            $table->foreignId('guia_despacho_id')->nullable()
                ->constrained('guias_despacho')->restrictOnDelete();
        });
        Schema::table('ventas', function (Blueprint $table): void {
            $table->timestamp('anulada_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table): void {
            $table->dropColumn('anulada_at');
        });
        Schema::table('inventario_movimientos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('guia_despacho_id');
        });
        Schema::dropIfExists('notas_credito');
        Schema::dropIfExists('guia_despacho_detalles');
        Schema::dropIfExists('guias_despacho');
    }
};

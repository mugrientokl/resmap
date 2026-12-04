<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table): void {
            $table->string('rut', 20)->nullable()->change();
            $table->string('apellido', 255)->nullable()->after('nombre');
        });

        Schema::table('cotizacion_versiones', function (Blueprint $table): void {
            $table->string('metodo_entrega', 30)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('cotizacion_versiones')->whereNull('metodo_entrega')->update(['metodo_entrega' => 'retiro']);
        Schema::table('cotizacion_versiones', function (Blueprint $table): void {
            $table->string('metodo_entrega', 30)->nullable(false)->change();
        });

        Schema::table('clientes', function (Blueprint $table): void {
            $table->dropColumn('apellido');
            $table->string('rut', 20)->nullable(false)->change();
        });
    }
};

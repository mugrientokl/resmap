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
        Schema::create('zonas_atencion', function (Blueprint $table) {
            $table->id();
            $table->string('region', 100);
            $table->string('comuna', 100);
            $table->string('ciudad', 100);
            $table->unique(['region', 'comuna', 'ciudad']);
        });

        DB::table('zonas_atencion')->insert([
            'region' => 'Biobío',
            'comuna' => 'Los Ángeles',
            'ciudad' => 'Los Ángeles',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zonas_atencion');
    }
};

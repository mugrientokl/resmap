<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuiaDespacho extends Model
{
    protected $table = 'guias_despacho';

    protected $fillable = [
        'clave_idempotencia', 'huella', 'user_id', 'cliente_id', 'cliente_rut', 'venta_id', 'fecha',
        'tipo_traslado', 'estado', 'datos_cliente', 'datos_resumen', 'neto', 'iva', 'total',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'datos_cliente' => 'array', 'datos_resumen' => 'array'];
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(GuiaDespachoDetalle::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id', 'id_cliente');
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id', 'id_venta');
    }
}

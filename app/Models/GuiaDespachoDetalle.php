<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuiaDespachoDetalle extends Model
{
    protected $table = 'guia_despacho_detalles';

    protected $fillable = [
        'guia_despacho_id', 'producto_id', 'descripcion', 'codigo', 'cantidad', 'precio_unitario', 'subtotal',
    ];

    public function guia(): BelongsTo
    {
        return $this->belongsTo(GuiaDespacho::class, 'guia_despacho_id');
    }
}

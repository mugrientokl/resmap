<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaCredito extends Model
{
    protected $table = 'notas_credito';

    protected $fillable = [
        'clave_idempotencia', 'huella', 'venta_id', 'user_id', 'fecha', 'motivo', 'texto', 'datos_documento', 'neto', 'iva', 'total',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'datos_documento' => 'array'];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id', 'id_venta');
    }
}

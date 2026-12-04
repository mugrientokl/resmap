<?php

namespace App\Models;

use App\Support\Rut;
use App\Support\TextoPersona;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    protected $primaryKey = 'id_cliente';

    protected $fillable = [
        'rut',
        'nombre',
        'apellido',
        'contacto',
        'cargo',
        'razon_social',
        'giro',
        'correo',
        'telefono',
        'telefono_whatsapp',
        'direccion',
        'region',
        'comuna',
        'ciudad',
        'consentimiento_whatsapp_at',
        'consentimiento_whatsapp_origen',
    ];

    protected function casts(): array
    {
        return ['consentimiento_whatsapp_at' => 'datetime'];
    }

    protected function rut(): Attribute
    {
        return Attribute::make(
            set: fn (?string $valor): ?string => Rut::normalizar($valor),
        );
    }

    protected function rutFormateado(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => Rut::formatear($this->attributes['rut'] ?? null),
        );
    }

    protected function nombre(): Attribute
    {
        return Attribute::make(set: fn (?string $valor): ?string => TextoPersona::normalizar($valor));
    }

    protected function apellido(): Attribute
    {
        return Attribute::make(set: fn (?string $valor): ?string => TextoPersona::normalizar($valor));
    }

    protected function contacto(): Attribute
    {
        return Attribute::make(set: fn (?string $valor): ?string => TextoPersona::normalizar($valor));
    }

    protected function razonSocial(): Attribute
    {
        return Attribute::make(set: fn (?string $valor): ?string => TextoPersona::normalizar($valor));
    }

    protected function giro(): Attribute
    {
        return Attribute::make(set: fn (?string $valor): ?string => TextoPersona::normalizar($valor));
    }

    protected function cargo(): Attribute
    {
        return Attribute::make(set: fn (?string $valor): ?string => TextoPersona::normalizar($valor));
    }

    /**
     * @return array<string, string|null>
     */
    public function snapshotDatos(): array
    {
        return [
            'rut' => $this->rut,
            'nombre' => $this->nombre,
            'apellido' => $this->apellido,
            'contacto' => $this->contacto,
            'cargo' => $this->cargo,
            'razon_social' => $this->razon_social,
            'giro' => $this->giro,
            'correo' => $this->correo,
            'telefono' => $this->telefono,
            'telefono_whatsapp' => $this->telefono_whatsapp,
            'direccion' => $this->direccion,
            'region' => $this->region,
            'comuna' => $this->comuna,
            'ciudad' => $this->ciudad,
        ];
    }

    public function nombreCompleto(): string
    {
        return trim(implode(' ', array_filter([
            $this->nombre,
            $this->apellido,
        ])));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public static function desdeSnapshot(array $datos): self
    {
        $cliente = new self($datos);
        if (array_key_exists('tipo_cliente', $datos)) {
            $cliente->setAttribute('tipo_cliente', $datos['tipo_cliente']);
        }

        return $cliente;
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'id_cliente', 'id_cliente');
    }

    public function solicitudesWeb(): HasMany
    {
        return $this->hasMany(SolicitudWeb::class, 'id_cliente', 'id_cliente');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnexpectedValueException;

class Categoria extends Model
{
    use HasFactory;

    public const DESTACADAS = [
        'ampolleta' => ['ampolleta', 'ampolletas', 'ampolletas led'],
        'foco' => ['foco', 'focos', 'focos led'],
        'deutsch' => ['deutsch', 'conectores electricos'],
        'relay' => ['relay', 'relays', 'rele', 'reles'],
        'interruptor' => ['interruptor', 'interruptores'],
        'terminales' => ['terminal', 'terminales', 'terminales electricos'],
        'cable' => ['cable', 'cables', 'cable electricos', 'cables electricos'],
        'baliza' => ['baliza', 'balizas'],
        'plumillas' => ['plumilla', 'plumillas'],
        'bocina' => ['bocina', 'bocinas'],
    ];

    protected $table = 'categorias';

    protected $primaryKey = 'id_categoria';

    protected $fillable = ['nombre_categoria', 'descripcion'];

    public function claveConfiguracionDestacada(): string
    {
        return 'categoria_destacada:'.$this->getKey();
    }

    public function claveDestacada(?string $guardada = null): ?string
    {
        if ($guardada !== null) {
            if (! isset(self::DESTACADAS[$guardada])) {
                throw new UnexpectedValueException('La asociación de la categoría destacada no es válida.');
            }

            return $guardada;
        }

        $nombre = Str::lower(Str::ascii(trim($this->nombre_categoria)));
        foreach (self::DESTACADAS as $clave => $nombres) {
            if (in_array($nombre, $nombres, true)) {
                return $clave;
            }
        }

        return null;
    }

    public function productos()
    {
        return $this->hasMany(Producto::class, 'id_categoria', 'id_categoria');
    }
}

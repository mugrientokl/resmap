<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ZonasAtencion
{
    /**
     * @return array<int, array{region: string, comuna: string, ciudad: string}>
     */
    public static function disponibles(): array
    {
        return DB::table('zonas_atencion')
            ->orderBy('region')->orderBy('comuna')->orderBy('ciudad')
            ->get(['region', 'comuna', 'ciudad'])
            ->map(fn (object $zona): array => (array) $zona)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array{0: string, 1: string, 2: string}  $campos
     */
    public static function validar(array $datos, array $campos): void
    {
        [$region, $comuna, $ciudad] = array_map(fn (string $campo) => $datos[$campo] ?? null, $campos);

        if ($region === null && $comuna === null && $ciudad === null) {
            return;
        }

        foreach (self::disponibles() as $zona) {
            if ($zona['region'] === $region && $zona['comuna'] === $comuna && $zona['ciudad'] === $ciudad) {
                return;
            }
        }

        throw ValidationException::withMessages([
            $campos[2] => 'Selecciona una región, comuna y ciudad dentro de las zonas de atención habilitadas.',
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\CotizacionVersion;
use App\Support\ConfiguracionSistema;
use Barryvdh\DomPDF\Facade\Pdf;
use RuntimeException;

class CotizacionPdf
{
    public function generar(CotizacionVersion $version): string
    {
        $version->loadMissing(['cotizacion.solicitud', 'detalles']);
        $logoDataUri = ConfiguracionSistema::logoDataUri();
        if ($logoDataUri === null) {
            throw new RuntimeException('No fue posible leer el logo de RESMAP para generar la cotización.');
        }

        return Pdf::loadView('cotizaciones.pdf', [
            'version' => $version,
            'cliente' => Cliente::desdeSnapshot($version->snapshotDatosCliente()),
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a4')->output();
    }

    public function nombreArchivo(CotizacionVersion $version): string
    {
        $version->loadMissing('cotizacion');

        return 'cotizacion-'.$version->cotizacion->solicitud_id.'-v'.$version->numero_version.'.pdf';
    }
}

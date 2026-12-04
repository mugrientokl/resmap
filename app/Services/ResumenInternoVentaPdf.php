<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Venta;
use App\Support\ConfiguracionSistema;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class ResumenInternoVentaPdf
{
    public function descargar(Venta $venta): Response
    {
        if ($venta->cotizacion_version_id !== null && $venta->resumen_interno_pdf === null && ! empty($venta->datos_resumen)) {
            $venta = DB::transaction(function () use ($venta): Venta {
                $venta = Venta::query()->whereKey($venta->id_venta)->lockForUpdate()->firstOrFail();
                if ($venta->resumen_interno_pdf === null) {
                    $venta->resumen_interno_pdf = base64_encode($this->generar($venta));
                    $venta->save();
                }

                return $venta;
            });
        }

        if ($venta->resumen_interno_pdf !== null) {
            $pdf = base64_decode($venta->resumen_interno_pdf, true);
            if ($pdf === false) {
                throw new RuntimeException('No fue posible leer el resumen interno guardado.');
            }

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="resumen-interno-venta-'.$venta->id_venta.'.pdf"',
            ]);
        }

        $venta->loadMissing('solicitudServicio');
        abort_if(
            ($venta->cotizacion_version_id !== null || $venta->solicitudServicio !== null)
                && empty($venta->datos_resumen),
            404,
            'El resumen interno aún no ha sido generado.'
        );

        return response($this->generar($venta), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="resumen-interno-venta-'.$venta->id_venta.'.pdf"',
        ]);
    }

    public function generar(Venta $venta): string
    {
        return Pdf::loadView($this->vistaPdf($venta), $this->datosVista($venta))
            ->setPaper($this->esBoleta($venta) ? 'a5' : 'a4')
            ->output();
    }

    public function vista(Venta $venta, bool $imprimir = false): View
    {
        return view($this->vistaPdf($venta), [...$this->datosVista($venta), 'imprimir' => $imprimir]);
    }

    private function esBoleta(Venta $venta): bool
    {
        return $venta->cotizacion_version_id === null
            && ! $venta->solicitudServicio()->exists()
            && $venta->tipo_documento === 'Boleta Electrónica';
    }

    private function vistaPdf(Venta $venta): string
    {
        return $this->esBoleta($venta) ? 'reportes.boleta-pdf' : 'reportes.venta-pdf';
    }

    /**
     * @return array{venta: Venta, cliente: ?Cliente, despacho: float|int, logoDataUri: string}
     */
    private function datosVista(Venta $venta): array
    {
        $venta->loadMissing([
            'cliente',
            'user',
            'detalles.producto',
            'cotizacionVersion.cotizacion',
            'solicitudServicio',
            'ordenesCompra',
            'creditoAutorizadoPor',
        ]);

        $logoDataUri = ConfiguracionSistema::logoDataUri();
        if ($logoDataUri === null) {
            throw new RuntimeException('No fue posible leer el logo de RESMAP para generar el resumen interno.');
        }

        $despacho = max(0, round((float) $venta->total - (float) $venta->neto - (float) $venta->iva, 2));

        return [
            'venta' => $venta,
            'cliente' => Cliente::desdeSnapshot($venta->snapshotDatosCliente()),
            'despacho' => $despacho,
            'logoDataUri' => $logoDataUri,
        ];
    }
}

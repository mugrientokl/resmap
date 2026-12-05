<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\NotaCredito;
use App\Models\OrdenCompra;
use App\Models\User;
use App\Models\Venta;
use App\Services\RegistroActividad;
use App\Services\ResumenInternoVentaPdf;
use App\Support\ConfiguracionSistema;
use App\Support\PeriodoVentas;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Table\TableStyle;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReporteController extends Controller
{
    public function index(Request $request)
    {
        $periodo = PeriodoVentas::resolver($request);
        [$desde, $hasta] = $this->limitesAplicados($request, $periodo);
        $aniosNotas = NotaCredito::selectRaw('DISTINCT SUBSTR(CAST(fecha AS CHAR(32)), 1, 4) as anio')->pluck('anio')->map(fn ($anio): int => (int) $anio);
        $aniosDisponibles = collect(PeriodoVentas::aniosDisponibles())->merge($aniosNotas)->push($periodo['anio'])->unique()->sortDesc()->values()->all();

        $ventasQuery = $this->ventasQuery($request, $desde, $hasta);

        $ventas = (clone $ventasQuery)
            ->latest('fecha')
            ->paginate(20, ['*'], 'ventas_page')
            ->withQueryString();

        $resumen = (clone $ventasQuery)
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as total, COALESCE(SUM(iva), 0) as iva')
            ->first();
        $totalNotas = (float) $this->notasQuery($request, $desde, $hasta)->sum('total');

        $ventas->getCollection()->each(function (Venta $venta): void {
            $venta->setAttribute('cliente_snapshot', Cliente::desdeSnapshot($venta->snapshotDatosCliente()));
        });

        $usuarios = User::orderBy('name')->get(['id', 'name']);
        $panel = 'ventas';

        return view('reportes.index', compact(
            'ventas',
            'resumen',
            'totalNotas',
            'usuarios',
            'desde',
            'hasta',
            'periodo',
            'aniosDisponibles',
            'panel'
        ));
    }

    public function detalleVenta(int $id)
    {
        $venta = $this->ventasCompletadasQuery()->with([
            'cliente',
            'user',
            'detalles.producto',
            'cotizacionVersion.cotizacion',
            'ordenesCompra',
            'solicitudServicio',
            'eventosFacturacion.usuario',
        ])->findOrFail($id);

        $cliente = Cliente::desdeSnapshot($venta->snapshotDatosCliente());

        return response()->json([
            'id_venta' => $venta->id_venta,
            'fecha' => $venta->fecha?->format('d/m/Y H:i'),
            'tipo_documento' => $venta->tipo_documento,
            'folio_sii' => $venta->folio_sii,
            'estado_sii' => $venta->estado_sii,
            'estado_venta' => $venta->anulada_at !== null ? 'anulada' : ($venta->estado_venta ?? 'histórica'),
            'estado_pago' => $venta->estado_pago ?? 'histórico',
            'estado_facturacion' => $venta->estado_facturacion ?? 'sin registro histórico',
            'estado_entrega' => $venta->estado_entrega ?? 'sin registro histórico',
            'medio_pago' => $venta->medioPagoVisual(),
            'cliente' => $venta->nombreClienteVisual(),
            'rut_cliente' => $cliente->rut_formateado,
            'usuario' => $venta->user?->name ?? 'Sin usuario',
            'neto' => (float) $venta->neto,
            'iva' => (float) $venta->iva,
            'total' => (float) $venta->total,
            'cotizacion_id' => $venta->cotizacionVersion?->cotizacion_id,
            'cotizacion_numero' => $venta->cotizacionVersion?->cotizacion?->solicitud_id,
            'cotizacion_version' => $venta->cotizacionVersion?->numero_version,
            'resumen_disponible' => ($venta->cotizacion_version_id === null && $venta->solicitudServicio === null)
                || ! empty($venta->datos_resumen)
                || $venta->resumen_interno_pdf !== null,
            'ordenes_compra' => $venta->ordenesCompra->map(fn (OrdenCompra $orden): array => [
                'id' => $orden->id_orden_compra,
                'numero' => $orden->numero,
                'modalidad' => $orden->modalidad,
                'archivo' => $orden->archivo_path !== null,
            ])->values(),
            'facturacion' => $venta->eventosFacturacion->map(fn ($evento): array => [
                'proveedor' => $evento->proveedor,
                'resultado' => $evento->resultado,
                'fecha' => $evento->created_at?->format('d/m/Y H:i'),
            ])->values(),
            'detalles' => $venta->detalles->map(fn ($detalle): array => [
                'producto' => $detalle->producto?->nombre ?? ($detalle->descripcion ?: 'Producto eliminado'),
                'cantidad' => $detalle->cantidad,
                'precio_unitario' => (float) $detalle->precio_unitario,
                'subtotal' => (float) $detalle->subtotal,
            ])->values(),
        ]);
    }

    public function facturaVenta(int $id, ResumenInternoVentaPdf $resumen)
    {
        return $resumen->descargar($this->ventasCompletadasQuery()->findOrFail($id));
    }

    public function descargarOrdenCompra(OrdenCompra $ordenCompra)
    {
        abort_unless($ordenCompra->archivo_path !== null, 404);
        abort_unless(Storage::disk('local')->exists($ordenCompra->archivo_path), 404);

        return Storage::disk('local')->download(
            $ordenCompra->archivo_path,
            'orden-compra-'.($ordenCompra->numero ?: $ordenCompra->id_orden_compra).'.'.$this->extensionOrden($ordenCompra->archivo_path),
        );
    }

    private function extensionOrden(string $path): string
    {
        return pathinfo($path, PATHINFO_EXTENSION) ?: 'bin';
    }

    public function exportar(Request $request, string $formato)
    {
        abort_unless(in_array($formato, ['excel', 'xlsx', 'csv', 'pdf'], true), 404);

        $periodo = PeriodoVentas::resolver($request);
        [$desde, $hasta] = $this->limitesAplicados($request, $periodo);

        app(RegistroActividad::class)->evento('exportacion', 'exportado', 'Exportó el reporte de ventas ('.strtoupper($formato).')', 'Venta', nuevos: ['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString()]);

        $ventas = $this->ventasQuery($request, $desde, $hasta)
            ->latest('fecha')
            ->get();
        $totalNotas = (float) $this->notasQuery($request, $desde, $hasta)->sum('total');

        $usuario = $request->filled('usuario')
            ? User::find($request->integer('usuario'))?->name
            : null;

        $filtros = [
            'Año' => $periodo['anio'],
            'Mes' => $periodo['mes'] === null ? 'Todos los meses' : ucfirst($periodo['desde']->copy()->locale('es')->isoFormat('MMMM')),
            'Período aplicado' => $desde->lte($hasta) ? $desde->format('d/m/Y').' - '.$hasta->format('d/m/Y') : 'Sin coincidencia entre el período y el rango de fechas',
            'Fecha desde' => $request->filled('desde') ? Carbon::parse($request->input('desde'))->format('d/m/Y') : 'Sin límite adicional',
            'Fecha hasta' => $request->filled('hasta') ? Carbon::parse($request->input('hasta'))->format('d/m/Y') : 'Sin límite adicional',
            'Número de venta' => $request->filled('venta_id')
                ? $request->input('venta_id')
                : 'Todas',
            'Cliente' => $request->filled('cliente')
                ? $request->string('cliente')->toString()
                : 'Todos',
            'Usuario' => $request->filled('usuario')
                ? ($usuario ?? 'Usuario no encontrado')
                : 'Todos',
            'Medio de pago' => $request->filled('medio_pago')
                ? $request->string('medio_pago')->toString()
                : 'Todos',
        ];

        $fechaGeneracion = now();

        if (in_array($formato, ['excel', 'xlsx'], true)) {
            return response()->streamDownload(function () use ($ventas, $filtros, $fechaGeneracion, $totalNotas): void {
                $spreadsheet = new Spreadsheet;
                $hoja = $spreadsheet->getActiveSheet();
                $hoja->setTitle('Ventas');

                $spreadsheet->getProperties()
                    ->setCreator('RESMAP')
                    ->setTitle('Reporte de ventas RESMAP')
                    ->setSubject('Reporte de ventas')
                    ->setDescription('Ventas generadas desde RESMAP.');

                $hoja->mergeCells('D1:G1');
                $hoja->setCellValue('D1', 'Reporte de ventas RESMAP');
                $hoja->getStyle('D1')->getFont()->setBold(true)->setSize(20)->getColor()->setARGB('FF8F241D');
                $hoja->getStyle('D1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $hoja->mergeCells('D2:G2');
                $hoja->setCellValue('D2', 'Fecha de generación: '.$fechaGeneracion->format('d/m/Y H:i'));
                $hoja->getStyle('D2')->getFont()->getColor()->setARGB('FF65504C');
                $hoja->getStyle('D2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $rutaLogo = ConfiguracionSistema::logoRutaFisica();
                if ($rutaLogo !== null && is_file($rutaLogo)) {
                    $tipoLogo = mime_content_type($rutaLogo) ?: '';
                    if (in_array($tipoLogo, ['image/png', 'image/jpeg'], true)) {
                        $imagen = new Drawing;
                        $imagen->setName('Logo RESMAP');
                        $imagen->setDescription('Logo RESMAP');
                        $imagen->setPath($rutaLogo);
                        $imagen->setHeight(48);
                        $imagen->setCoordinates('A1');
                        $imagen->setWorksheet($hoja);
                    }
                }

                $fila = 4;
                foreach ($filtros as $nombre => $valor) {
                    $hoja->setCellValue('A'.$fila, $nombre);
                    $hoja->setCellValue('B'.$fila, $valor);
                    $hoja->getStyle('A'.$fila)->getFont()->setBold(true)->getColor()->setARGB('FF8F241D');
                    $hoja->getStyle('A'.$fila)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF7E8E6');
                    $hoja->getStyle('A'.$fila.':B'.$fila)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9AAA3');
                    $fila++;
                }

                $hoja->setCellValue('A'.$fila, 'Cantidad de ventas');
                $hoja->setCellValue('B'.$fila, $ventas->count());
                $hoja->setCellValue('A'.($fila + 1), 'Total vendido');
                $hoja->setCellValue('B'.($fila + 1), (float) $ventas->sum('total'));
                $hoja->setCellValue('A'.($fila + 2), 'IVA total');
                $hoja->setCellValue('B'.($fila + 2), (float) $ventas->sum('iva'));
                $hoja->setCellValue('A'.($fila + 3), 'Notas de crédito del período');
                $hoja->setCellValue('B'.($fila + 3), $totalNotas);
                $hoja->setCellValue('A'.($fila + 4), 'Total neto del período');
                $hoja->setCellValue('B'.($fila + 4), (float) $ventas->sum('total') - $totalNotas);
                $hoja->getStyle('A'.$fila.':B'.($fila + 4))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9AAA3');
                $hoja->getStyle('A'.$fila.':A'.($fila + 4))->getFont()->setBold(true)->getColor()->setARGB('FF8F241D');
                $hoja->getStyle('A'.$fila.':A'.($fila + 4))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF7E8E6');
                $hoja->getStyle('B'.($fila + 1).':B'.($fila + 4))->getNumberFormat()->setFormatCode('$ #,##0');

                $filaTituloTabla = $fila + 7;
                $filaEncabezados = $filaTituloTabla + 1;
                $hoja->mergeCells('A'.$filaTituloTabla.':G'.$filaTituloTabla);
                $hoja->setCellValue('A'.$filaTituloTabla, 'Detalle de ventas');
                $hoja->getStyle('A'.$filaTituloTabla)->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF8F241D');

                $columnas = ['N.º de venta', 'Fecha', 'Cliente', 'Usuario', 'Medio de pago', 'Total', 'IVA'];
                foreach ($columnas as $indice => $columna) {
                    $hoja->setCellValue([$indice + 1, $filaEncabezados], $columna);
                }

                $hoja->getStyle('A'.$filaEncabezados.':G'.$filaEncabezados)
                    ->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
                $hoja->getStyle('A'.$filaEncabezados.':G'.$filaEncabezados)
                    ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFB52F25');
                $hoja->getStyle('A'.$filaEncabezados.':G'.$filaEncabezados)
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

                $filaDatos = $filaEncabezados + 1;
                foreach ($ventas as $venta) {
                    $hoja->setCellValue('A'.$filaDatos, $venta->id_venta);
                    $hoja->setCellValue('B'.$filaDatos, $venta->fecha?->format('d/m/Y H:i'));
                    $hoja->setCellValue('C'.$filaDatos, $this->neutralizarFormula($venta->nombreClienteVisual()));
                    $hoja->setCellValue('D'.$filaDatos, $this->neutralizarFormula($venta->user?->name ?? 'Sin usuario'));
                    $hoja->setCellValue('E'.$filaDatos, $venta->medioPagoVisual());
                    $hoja->setCellValue('F'.$filaDatos, (float) $venta->total);
                    $hoja->setCellValue('G'.$filaDatos, (float) $venta->iva);
                    $hoja->getStyle('F'.$filaDatos.':G'.$filaDatos)->getNumberFormat()->setFormatCode('$ #,##0');
                    $filaDatos++;
                }

                $ultimaFila = max($filaEncabezados, $filaDatos - 1);
                $hoja->getStyle('A'.$filaEncabezados.':G'.$ultimaFila)
                    ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9AAA3');
                $hoja->setAutoFilter('A'.$filaEncabezados.':G'.$ultimaFila);
                $hoja->freezePane('A'.$filaEncabezados);

                $tabla = new Table('A'.$filaEncabezados.':G'.$ultimaFila, 'VentasRESMAP');
                $tabla->setShowHeaderRow(true);
                $tabla->setAllowFilter(true);
                $tabla->getStyle()->setTheme(TableStyle::TABLE_STYLE_LIGHT1);
                $hoja->addTable($tabla);

                foreach (['A' => 14, 'B' => 20, 'C' => 32, 'D' => 24, 'E' => 18, 'F' => 16, 'G' => 16] as $columna => $ancho) {
                    $hoja->getColumnDimension($columna)->setWidth($ancho);
                }
                $hoja->getRowDimension($filaEncabezados)->setRowHeight(26);
                $hoja->getSheetView()->setZoomScale(90);

                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
                $spreadsheet->disconnectWorksheets();
            }, 'reporte-ventas-'.$desde->format('Y-m-d').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        if ($formato === 'csv') {
            return response()->streamDownload(function () use ($ventas, $filtros, $fechaGeneracion, $totalNotas): void {
                $handle = fopen('php://output', 'w');

                fwrite($handle, "\xEF\xBB\xBF");

                fputcsv($handle, ['REPORTE DE VENTAS'], ';');
                fputcsv($handle, ['Fecha de generación', $fechaGeneracion->format('d/m/Y H:i')], ';');

                foreach ($filtros as $nombre => $valor) {
                    fputcsv($handle, [$nombre, $valor], ';');
                }

                fputcsv($handle, ['Cantidad de ventas', $ventas->count()], ';');
                fputcsv($handle, ['Total vendido', $ventas->sum('total')], ';');
                fputcsv($handle, ['IVA total', $ventas->sum('iva')], ';');
                fputcsv($handle, ['Notas de crédito del período', $totalNotas], ';');
                fputcsv($handle, ['Total neto del período', (float) $ventas->sum('total') - $totalNotas], ';');
                fputcsv($handle, [], ';');

                fputcsv($handle, [
                    'N.º de venta',
                    'Fecha',
                    'Cliente',
                    'Usuario',
                    'Medio de pago',
                    'Total',
                    'IVA',
                ], ';');

                foreach ($ventas as $venta) {
                    fputcsv($handle, [
                        $venta->id_venta,
                        $venta->fecha?->format('d/m/Y H:i'),
                        $venta->nombreClienteVisual(),
                        $venta->user?->name ?? 'Sin usuario',
                        $venta->medioPagoVisual(),
                        $venta->total,
                        $venta->iva,
                    ], ';');
                }

                fclose($handle);
            }, 'reporte-ventas-'.$desde->format('Y-m-d').'.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $logoDataUri = $this->logoDataUri();

        return Pdf::loadView('reportes.export-pdf', compact(
            'ventas',
            'desde',
            'hasta',
            'filtros',
            'fechaGeneracion',
            'logoDataUri',
            'totalNotas'
        ))
            ->setPaper('a4', 'landscape')
            ->download('reporte-ventas-'.$desde->format('Y-m-d').'.pdf');
    }

    private function logoDataUri(): ?string
    {
        $rutaLogo = ConfiguracionSistema::logoRutaFisica();
        if ($rutaLogo === null || ! is_file($rutaLogo)) {
            return null;
        }

        $contenido = file_get_contents($rutaLogo);
        if ($contenido === false) {
            return null;
        }

        $tipo = mime_content_type($rutaLogo) ?: 'image/png';

        return 'data:'.$tipo.';base64,'.base64_encode($contenido);
    }

    private function neutralizarFormula(mixed $valor): mixed
    {
        return is_string($valor) && preg_match('/^[=+\-@\t\r]/', $valor) ? "'".$valor : $valor;
    }

    /** @param  array{desde: Carbon, hasta: Carbon}  $periodo
     * @return array{Carbon, Carbon}
     */
    private function limitesAplicados(Request $request, array $periodo): array
    {
        $desde = $request->filled('desde') ? Carbon::createFromFormat('Y-m-d', $request->input('desde'))->startOfDay() : $periodo['desde']->copy();
        $hasta = $request->filled('hasta') ? Carbon::createFromFormat('Y-m-d', $request->input('hasta'))->endOfDay() : $periodo['hasta']->copy();

        return [$desde->max($periodo['desde']), $hasta->min($periodo['hasta'])];
    }

    private function notasQuery(Request $request, Carbon $desde, Carbon $hasta): Builder
    {
        return NotaCredito::query()
            ->whereBetween('fecha', [$desde, $hasta])
            ->whereIn('venta_id', $this->ventasQuery($request, $desde, $hasta, false)->select('id_venta'));
    }

    /** @return Builder<Venta> */
    private function ventasQuery(Request $request, Carbon $desde, Carbon $hasta, bool $filtrarFecha = true): Builder
    {
        return $this->ventasCompletadasQuery()->with(['cliente', 'user'])
            ->when($filtrarFecha, fn (Builder $query) => $query->whereBetween('fecha', [$desde, $hasta]))
            ->when($request->filled('venta_id'), fn (Builder $query) => $query->where(
                'id_venta',
                $request->integer('venta_id')
            ))
            ->when($request->filled('cliente'), function (Builder $query) use ($request): void {
                $cliente = $request->string('cliente')->toString();

                $rutBuscado = preg_replace('/[^0-9kK]/', '', $cliente) ?? '';

                $query->where(function (Builder $query) use ($cliente, $rutBuscado): void {
                    $query->whereHas('cliente', function (Builder $clienteQuery) use ($cliente, $rutBuscado): void {
                        $clienteQuery->where('nombre', 'like', '%'.$cliente.'%')
                            ->orWhere('rut', 'like', '%'.$cliente.'%');

                        if (preg_match('/[0-9]/', $cliente) === 1 && $rutBuscado !== '') {
                            $clienteQuery->orWhereRaw("REPLACE(rut, '-', '') LIKE ?", ['%'.strtoupper($rutBuscado).'%']);
                        }
                    })->orWhere('datos_cliente->nombre', 'like', '%'.$cliente.'%');

                    if (preg_match('/[0-9]/', $cliente) === 1 && $rutBuscado !== '') {
                        $query->orWhere('datos_cliente->rut', 'like', '%'.strtoupper($rutBuscado).'%');
                    }
                });
            })
            ->when($request->filled('usuario'), fn (Builder $query) => $query->where(
                'user_id',
                $request->integer('usuario')
            ))
            ->when($request->filled('medio_pago'), fn (Builder $query) => $query->where(
                'medio_pago',
                $request->string('medio_pago')->toString()
            ));
    }

    /** @return Builder<Venta> */
    private function ventasCompletadasQuery(): Builder
    {
        return Venta::completadas();
    }
}

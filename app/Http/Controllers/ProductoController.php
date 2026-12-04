<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Categoria;
use App\Models\InventarioMovimiento;
use App\Models\Producto;
use App\Models\ReservaInventario;
use App\Services\RegistroActividad;
use App\Support\ConfiguracionSistema;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Table\TableStyle;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ProductoController extends Controller
{
    public function index(Request $request)
    {
        $categorias = Categoria::orderBy('nombre_categoria')->get();

        $productos = $this->consultaProductos($request)
            ->paginate(20)
            ->withQueryString();

        $productosInactivosIds = $productos->getCollection()
            ->filter(fn (Producto $producto): bool => ! $producto->activo)
            ->pluck('id_producto');

        $motivosDesactivacion = Auditoria::query()
            ->where('modelo', Producto::class)
            ->where('accion', 'producto_desactivado')
            ->whereIn('modelo_id', $productosInactivosIds)
            ->orderByDesc('id_auditoria')
            ->get(['modelo_id', 'datos_nuevos'])
            ->unique('modelo_id')
            ->mapWithKeys(fn (Auditoria $registro): array => [
                $registro->modelo_id => $registro->datos_nuevos['motivo'] ?? null,
            ]);

        $factorIva = ConfiguracionSistema::factorIva();
        $cantidadStockCritico = Producto::query()
            ->where('activo', true)
            ->whereColumn('stock', '<=', 'stock_critico')
            ->count();

        return view('productos.index', compact(
            'productos',
            'categorias',
            'motivosDesactivacion',
            'factorIva',
            'cantidadStockCritico'
        ));
    }

    public function exportarExcel(Request $request)
    {
        $productos = $this->consultaProductos($request)->get();
        $filtros = $this->filtrosInventario($request);
        $fechaGeneracion = now();

        app(RegistroActividad::class)->evento('exportacion', 'exportado', 'Exportó el inventario (Excel)', 'Producto', nuevos: ['cantidad' => $productos->count()]);

        return response()->streamDownload(function () use ($productos, $filtros, $fechaGeneracion): void {
            $spreadsheet = new Spreadsheet;
            $hoja = $spreadsheet->getActiveSheet();
            $hoja->setTitle('Inventario');

            $spreadsheet->getProperties()
                ->setCreator('RESMAP')
                ->setTitle('Inventario RESMAP')
                ->setSubject('Reporte de inventario')
                ->setDescription('Inventario generado desde RESMAP.');

            $hoja->mergeCells('D1:H1');
            $hoja->setCellValue('D1', 'Inventario RESMAP');
            $hoja->getStyle('D1')->getFont()->setBold(true)->setSize(20)->getColor()->setARGB('FF8F241D');
            $hoja->getStyle('D1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $hoja->mergeCells('D2:H2');
            $hoja->setCellValue('D2', 'Fecha de generación: '.$fechaGeneracion->format('d/m/Y H:i'));
            $hoja->getStyle('D2')->getFont()->setColor(new Color('FF65504C'));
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
            $hoja->setCellValue('A'.$fila, 'Total de productos');
            $hoja->setCellValue('B'.$fila, $productos->count());
            $hoja->getStyle('A'.$fila)->getFont()->setBold(true)->getColor()->setARGB('FF8F241D');
            $hoja->getStyle('A'.$fila)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF7E8E6');
            $hoja->getStyle('A'.$fila.':B'.$fila)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9AAA3');

            $filaTituloTabla = 9;
            $filaEncabezados = 10;
            $hoja->mergeCells('A'.$filaTituloTabla.':H'.$filaTituloTabla);
            $hoja->setCellValue('A'.$filaTituloTabla, 'Productos del inventario');
            $hoja->getStyle('A'.$filaTituloTabla)->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF8F241D');

            $columnas = ['Código', 'Nombre', 'Categoría', 'Unidad', 'Estado catálogo', 'Precio', 'Stock actual', 'Stock crítico'];
            foreach ($columnas as $indice => $columna) {
                $hoja->setCellValue([$indice + 1, $filaEncabezados], $columna);
            }

            $hoja->getStyle('A'.$filaEncabezados.':H'.$filaEncabezados)
                ->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $hoja->getStyle('A'.$filaEncabezados.':H'.$filaEncabezados)
                ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFB52F25');
            $hoja->getStyle('A'.$filaEncabezados.':H'.$filaEncabezados)
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

            $filaDatos = $filaEncabezados + 1;
            foreach ($productos as $producto) {
                $codigo = $producto->codigo_origen ?: $producto->codigo_barra;
                $hoja->setCellValue('A'.$filaDatos, $this->neutralizarFormula($codigo));
                $hoja->setCellValue('B'.$filaDatos, $this->neutralizarFormula($producto->nombre));
                $hoja->setCellValue('C'.$filaDatos, $producto->categoria?->nombre_categoria ?? 'Sin categoría');
                $hoja->setCellValue('D'.$filaDatos, ucfirst((string) $producto->unidad));
                $hoja->setCellValue('E'.$filaDatos, $producto->activo ? 'Activo' : 'Inactivo');
                $hoja->setCellValue('F'.$filaDatos, (float) $producto->precio);
                $hoja->setCellValue('G'.$filaDatos, (int) $producto->stock);
                $hoja->setCellValue('H'.$filaDatos, (int) $producto->stock_critico);
                $hoja->getStyle('F'.$filaDatos)->getNumberFormat()->setFormatCode('$ #,##0');
                $hoja->getStyle('F'.$filaDatos.':H'.$filaDatos)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $filaDatos++;
            }

            $ultimaFila = max($filaEncabezados, $filaDatos - 1);
            $hoja->getStyle('A'.$filaEncabezados.':H'.$ultimaFila)
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD9AAA3');
            $hoja->setAutoFilter('A'.$filaEncabezados.':H'.$ultimaFila);
            $hoja->freezePane('A11');

            $tabla = new Table('A'.$filaEncabezados.':H'.$ultimaFila, 'InventarioRESMAP');
            $tabla->setShowHeaderRow(true);
            $tabla->setAllowFilter(true);
            $tabla->getStyle()->setTheme(TableStyle::TABLE_STYLE_LIGHT1);
            $hoja->addTable($tabla);

            foreach ([
                'A' => 16,
                'B' => 42,
                'C' => 18,
                'D' => 12,
                'E' => 18,
                'F' => 14,
                'G' => 14,
                'H' => 14,
            ] as $columna => $ancho) {
                $hoja->getColumnDimension($columna)->setWidth($ancho);
            }
            $hoja->getRowDimension($filaEncabezados)->setRowHeight(26);
            $hoja->getSheetView()->setZoomScale(90);

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'inventario-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportarPdf(Request $request)
    {
        $productos = $this->consultaProductos($request, false)->get([
            'id_producto',
            'id_categoria',
            'codigo_barra',
            'codigo_origen',
            'nombre',
            'unidad',
            'activo',
            'precio',
            'stock',
            'stock_critico',
        ]);
        $filtros = $this->filtrosInventario($request);
        $fechaGeneracion = now();
        $logoDataUri = $this->logoDataUri();

        app(RegistroActividad::class)->evento('exportacion', 'exportado', 'Exportó el inventario (PDF)', 'Producto', nuevos: ['cantidad' => $productos->count()]);

        return Pdf::loadView('productos.export-pdf', compact(
            'productos',
            'filtros',
            'fechaGeneracion',
            'logoDataUri'
        ))
            ->setPaper('a4', 'landscape')
            ->download('inventario-'.now()->format('Y-m-d').'.pdf');
    }

    private function consultaProductos(Request $request, bool $incluirStockReservado = true)
    {
        $query = Producto::with('categoria');

        if ($incluirStockReservado) {
            $query->withSum('reservasActivas as stock_reservado', 'cantidad');
        }

        return $query
            ->when($request->filled('nombre'), function ($query) use ($request): void {
                $query->buscarCoincidencias($request->string('nombre')->trim()->toString());
            })
            ->when($request->filled('categoria'), function ($query) use ($request): void {
                $query->where('id_categoria', $request->integer('categoria'));
            })
            ->when(in_array($request->input('activo'), ['1', '0'], true), function ($query) use ($request): void {
                $query->where('activo', $request->input('activo') === '1');
            })
            ->when($request->filled('stock'), function ($query) use ($request): void {
                $tipoStock = $request->string('stock')->toString();

                if ($tipoStock === 'agotado') {
                    $query->where('stock', '<=', 0);
                } elseif ($tipoStock === 'critico') {
                    $query->whereColumn('stock', '<=', 'stock_critico');
                } elseif ($tipoStock === 'disponible') {
                    $query->whereColumn('stock', '>', 'stock_critico');
                }
            })
            ->orderBy('nombre');
    }

    private function filtrosInventario(Request $request): array
    {
        $categoria = $request->filled('categoria')
            ? Categoria::find($request->integer('categoria'))
            : null;

        return [
            'Filtro de nombre o código' => $request->filled('nombre')
                ? $request->string('nombre')->toString()
                : 'Todos',
            'Categoría' => $categoria?->nombre_categoria ?? 'Todas',
            'Estado del stock' => match ($request->string('stock')->toString()) {
                'agotado' => 'Sin stock',
                'critico' => 'Stock crítico',
                'disponible' => 'Stock disponible',
                default => 'Todos',
            },
            'Estado del catálogo' => match ($request->input('activo')) {
                '1' => 'Activo',
                '0' => 'Inactivo',
                default => 'Todos',
            },
        ];
    }

    private function estadoStock(Producto $producto): string
    {
        if ((int) $producto->stock <= 0) {
            return 'Agotado';
        }

        if ((int) $producto->stock <= (int) $producto->stock_critico) {
            return 'Crítico';
        }

        return 'Disponible';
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

    private function generarExcelInventario($productos, array $filtros, Carbon $fechaGeneracion): string
    {
        $rutaArchivo = tempnam(sys_get_temp_dir(), 'resmap-inventario-');
        if ($rutaArchivo === false) {
            throw new RuntimeException('No se pudo crear el archivo Excel temporal.');
        }

        $zip = new ZipArchive;
        if ($zip->open($rutaArchivo, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo inicializar el archivo Excel.');
        }

        $columnas = ['Código', 'Nombre', 'Categoría', 'Unidad', 'Estado catálogo', 'Precio', 'Stock actual', 'Stock crítico'];
        $headerRow = 10;
        $lastRow = $headerRow + max(1, $productos->count());
        $logo = $this->logoExcel();

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
'.($logo !== null ? '<Default Extension="'.$this->xmlExtension($logo['mime']).'" ContentType="'.$logo['mime'].'"/>' : '').'
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
<Override PartName="/xl/tables/table1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.table+xml"/>
'.($logo !== null ? '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>' : '').'
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<bookViews><workbookView/></bookViews>
<sheets><sheet name="Inventario" sheetId="1" r:id="rId1"/></sheets>
</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="3">
<font><sz val="11"/><color rgb="FF241817"/><name val="Calibri"/></font>
<font><b/><sz val="20"/><color rgb="FF8F241D"/><name val="Calibri"/></font>
<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
</fonts>
<fills count="4">
<fill><patternFill patternType="none"/></fill>
<fill><patternFill patternType="gray125"/></fill>
<fill><patternFill patternType="solid"><fgColor rgb="FFF7E8E6"/><bgColor indexed="64"/></patternFill></fill>
<fill><patternFill patternType="solid"><fgColor rgb="FFB52F25"/><bgColor indexed="64"/></patternFill></fill>
</fills>
<borders count="2">
<border><left/><right/><top/><bottom/><diagonal/></border>
<border><left style="thin"><color rgb="FFD9AAA3"/></left><right style="thin"><color rgb="FFD9AAA3"/></right><top style="thin"><color rgb="FFD9AAA3"/></top><bottom style="thin"><color rgb="FFD9AAA3"/></bottom><diagonal/></border>
</borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="7">
<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>
<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="right"/></xf>
<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>
<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>
<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>
</cellXfs>
<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>');

        $filas = [];
        $filas[] = '<row r="1" ht="24" customHeight="1"><c r="D1" s="1" t="inlineStr"><is><t>Inventario RESMAP</t></is></c></row>';
        $filas[] = '<row r="2" ht="18" customHeight="1"><c r="D2" s="2" t="inlineStr"><is><t>Fecha de generación: '.$this->xml($fechaGeneracion->format('d/m/Y H:i')).'</t></is></c></row>';
        $filas[] = '<row r="3"></row>';

        $fila = 4;
        foreach ($filtros as $nombre => $valor) {
            $filas[] = '<row r="'.$fila.'">'
                .'<c r="A'.$fila.'" s="3" t="inlineStr"><is><t>'.$this->xml($nombre).'</t></is></c>'
                .'<c r="B'.$fila.'" s="0" t="inlineStr"><is><t>'.$this->xml((string) $valor).'</t></is></c>'
                .'</row>';
            $fila++;
        }
        $filas[] = '<row r="'.$fila.'">'
            .'<c r="A'.$fila.'" s="3" t="inlineStr"><is><t>Total de productos</t></is></c>'
            .'<c r="B'.$fila.'" s="6"><v>'.$productos->count().'</v></c>'
            .'</row>';

        $filas[] = '<row r="'.($headerRow - 1).'"><c r="A'.($headerRow - 1).'" s="1" t="inlineStr"><is><t>Productos del inventario</t></is></c></row>';
        $header = '<row r="'.$headerRow.'" ht="26" customHeight="1">';
        foreach ($columnas as $indice => $columna) {
            $letra = chr(ord('A') + $indice);
            $header .= '<c r="'.$letra.$headerRow.'" s="4" t="inlineStr"><is><t>'.$this->xml($columna).'</t></is></c>';
        }
        $header .= '</row>';
        $filas[] = $header;

        $fila = $headerRow + 1;
        foreach ($productos as $producto) {
            $codigo = $producto->codigo_origen ?: $producto->codigo_barra;
            $filas[] = '<row r="'.$fila.'" ht="20" customHeight="1">'
                .'<c r="A'.$fila.'" s="5" t="inlineStr"><is><t>'.$this->xml((string) $this->neutralizarFormula($codigo)).'</t></is></c>'
                .'<c r="B'.$fila.'" s="5" t="inlineStr"><is><t>'.$this->xml((string) $this->neutralizarFormula($producto->nombre)).'</t></is></c>'
                .'<c r="C'.$fila.'" s="5" t="inlineStr"><is><t>'.$this->xml((string) ($producto->categoria?->nombre_categoria ?? 'Sin categoría')).'</t></is></c>'
                .'<c r="D'.$fila.'" s="5" t="inlineStr"><is><t>'.$this->xml(ucfirst((string) $producto->unidad)).'</t></is></c>'
                .'<c r="E'.$fila.'" s="5" t="inlineStr"><is><t>'.$this->xml($producto->activo ? 'Activo' : 'Inactivo').'</t></is></c>'
                .'<c r="F'.$fila.'" s="6"><v>'.number_format((float) $producto->precio, 2, '.', '').'</v></c>'
                .'<c r="G'.$fila.'" s="6"><v>'.$producto->stock.'</v></c>'
                .'<c r="H'.$fila.'" s="6"><v>'.$producto->stock_critico.'</v></c>'
                .'</row>';
            $fila++;
        }

        $drawing = $logo !== null
            ? '<drawing r:id="rId1"/>'
            : '';
        $sheetRels = $logo !== null
            ? '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/table" Target="../tables/table1.xml"/></Relationships>'
            : '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/table" Target="../tables/table1.xml"/></Relationships>';

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<dimension ref="A1:H'.$lastRow.'"/>
<sheetViews><sheetView workbookViewId="0"><pane ySplit="10" topLeftCell="A11" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>
<cols><col min="1" max="1" width="16" customWidth="1"/><col min="2" max="2" width="42" customWidth="1"/><col min="3" max="3" width="18" customWidth="1"/><col min="4" max="4" width="12" customWidth="1"/><col min="5" max="5" width="18" customWidth="1"/><col min="6" max="8" width="14" customWidth="1"/></cols>
<sheetData>'.implode('', $filas).'</sheetData>
<mergeCells count="1"><mergeCell ref="D1:H2"/></mergeCells>
<tableParts count="1"><tablePart r:id="rId2"/></tableParts>
'.$drawing.'
</worksheet>';

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $sheetRels);

        $zip->addFromString('xl/tables/table1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<table xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" id="1" name="InventarioRESMAP" displayName="InventarioRESMAP" ref="A'.$headerRow.':H'.$lastRow.'" totalsRowShown="0">
<autoFilter ref="A'.$headerRow.':H'.$lastRow.'"/>
<tableColumns count="8">'
            .collect($columnas)->values()->map(function (string $columna, int $indice): string {
                $id = $indice + 1;

                return '<tableColumn id="'.$id.'" name="'.$this->xml($columna).'"/>';
            })->implode('')
            .'</tableColumns>
<tableStyleInfo name="TableStyleLight1" showFirstColumn="0" showLastColumn="0" showRowStripes="1" showColumnStripes="0"/>
</table>');

        if ($logo !== null) {
            $zip->addFromString('xl/media/logo.'.$this->xmlExtension($logo['mime']), $logo['contenido']);
            $zip->addFromString('xl/drawings/drawing1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">
<xdr:oneCellAnchor><xdr:from><xdr:col>0</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:ext cx="1800000" cy="900000"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="1" name="Logo RESMAP"/><xdr:cNvPicPr/></xdr:nvPicPr><xdr:blipFill><a:blip r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="1800000" cy="900000"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor>
</xdr:wsDr>');
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/logo.'.$this->xmlExtension($logo['mime']).'"/>
</Relationships>');
        }

        $zip->close();

        return $rutaArchivo;
    }

    private function logoExcel(): ?array
    {
        $ruta = ConfiguracionSistema::logoRutaFisica();
        if ($ruta === null || ! is_file($ruta)) {
            return null;
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            return null;
        }

        $mime = mime_content_type($ruta) ?: 'image/png';
        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            return null;
        }

        return ['contenido' => $contenido, 'mime' => $mime];
    }

    private function xmlExtension(string $mime): string
    {
        return $mime === 'image/jpeg' ? 'jpeg' : 'png';
    }

    private function xml(string $valor): string
    {
        return htmlspecialchars($valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public function buscarParaPos(Request $request)
    {
        $datos = $request->validate(['buscar' => ['required', 'string', 'max:100']]);
        $buscar = trim($datos['buscar']);

        if ($buscar === '') {
            return response()->json(['message' => 'Escribe un nombre o código de producto.'], 422);
        }

        $productos = Producto::query()
            ->where('activo', true)
            ->withSum('reservasActivas as stock_reservado', 'cantidad')
            ->buscarCoincidencias($buscar)
            ->orderBy('nombre')
            ->limit(8)
            ->get();

        return response()->json($productos->map(fn (Producto $producto): array => [
            'id_producto' => $producto->id_producto,
            'nombre' => $producto->nombre,
            'codigo' => $producto->codigo_origen ?: $producto->codigo_barra,
            'precio' => $producto->precioVigente(),
            'stock' => $producto->stock_disponible,
        ]));
    }

    public function buscarPorCodigo(Request $request)
    {
        $codigo = $request->string('codigo')->trim()->toString();

        if ($codigo === '') {
            return response()->json([
                'message' => 'El código es obligatorio.',
            ], 422);
        }

        $producto = Producto::query()
            ->withSum('reservasActivas as stock_reservado', 'cantidad')
            ->where('activo', true)
            ->where(function ($query) use ($codigo): void {
                $query->where('codigo_barra', $codigo)
                    ->orWhere('codigo_origen', $codigo);
            })
            ->first();

        if (! $producto) {
            return response()->json([
                'message' => 'No se encontró un producto con ese código.',
            ], 404);
        }

        return response()->json([
            'id_producto' => $producto->id_producto,
            'nombre' => $producto->nombre,
            'codigo' => $producto->codigo_origen ?: $producto->codigo_barra,
            'precio' => $producto->precioVigente(),
            'stock' => $producto->stock_disponible,
        ]);
    }

    public function etiqueta(int $id)
    {
        $producto = Producto::with('categoria')->findOrFail($id);

        return view('productos.etiqueta', compact('producto'));
    }

    public function create()
    {
        $categorias = Categoria::orderBy('nombre_categoria')->get();
        $nombresExistentes = Producto::pluck('nombre');

        return view('productos.create', compact('categorias', 'nombresExistentes'))->with([
            'porcentajeGanancia' => ConfiguracionSistema::porcentajeGanancia(),
            'porcentajeIva' => ConfiguracionSistema::porcentajeIva(),
        ]);
    }

    public function store(Request $request)
    {
        if (is_string($request->input('nombre'))) {
            $request->merge(['nombre' => Producto::normalizarNombre($request->input('nombre'))]);
        }
        $validator = Validator::make($request->all(), [
            'codigo_barra' => ['prohibited'],
            'codigo_origen' => ['prohibited'],
            'nombre' => [
                'required',
                'string',
                'max:255',
                'not_regex:/^\d+$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && strlen(Producto::prefijoCodigo($value)) < 3) {
                        $fail('El nombre del repuesto debe contener al menos tres letras.');
                    }
                    if (is_string($value) && Producto::nombreExiste($value)) {
                        $fail('Ya existe un repuesto con ese nombre.');
                    }
                },
            ],
            'descripcion' => 'nullable|string',
            'precio' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'costo_neto_unitario' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'margen_objetivo' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'modo_precio' => ['prohibited'],
            'stock' => 'required|integer|min:0|max:2147483647',
            'stock_critico' => 'required|integer|min:0|max:2147483647',
            'unidad' => 'required|in:unidad,metro',
            'activo' => 'required|boolean',
            'id_categoria' => 'required|exists:categorias,id_categoria',
            'imagen' => 'nullable|image|max:4096',
        ], [
            'nombre.not_regex' => 'El nombre del repuesto no puede contener únicamente números; debe incluir al menos una letra.',
            'codigo_barra.prohibited' => 'El código del repuesto se genera automáticamente.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withInput()
                ->withErrors($validator)
                ->with('validation_error', $validator->errors()->first());
        }

        $datos = $validator->validated();
        $margenObjetivo = isset($datos['margen_objetivo'])
            ? (float) $datos['margen_objetivo']
            : ConfiguracionSistema::porcentajeGanancia();
        $costoNetoInicial = isset($datos['costo_neto_unitario'])
            ? (float) $datos['costo_neto_unitario']
            : null;
        unset($datos['costo_neto_unitario']);

        $datos['costo_promedio_neto'] = $costoNetoInicial;
        $datos['margen_objetivo'] = $margenObjetivo;
        $datos['modo_precio'] = 'manual';

        unset($datos['imagen']);

        $imagenNueva = $request->hasFile('imagen')
            ? $this->guardarImagenWebp($request->file('imagen'))
            : null;
        if ($imagenNueva !== null) {
            $datos['imagen'] = $imagenNueva;
        }

        try {
            $producto = Producto::crearConCodigo($datos);
        } catch (UniqueConstraintViolationException $exception) {
            if ($imagenNueva !== null) {
                Storage::disk('public')->delete($imagenNueva);
            }
            if (Producto::nombreExiste($datos['nombre'])) {
                return redirect()->back()->withInput()->withErrors(['nombre' => 'Ya existe un repuesto con ese nombre.']);
            }
            throw $exception;
        } catch (ValidationException $exception) {
            if ($imagenNueva !== null) {
                Storage::disk('public')->delete($imagenNueva);
            }
            throw $exception;
        }

        InventarioMovimiento::create([
            'id_producto' => $producto->id_producto,
            'user_id' => $request->user()->id,
            'tipo' => 'ingreso',
            'cantidad' => $producto->stock,
            'stock_anterior' => 0,
            'stock_nuevo' => $producto->stock,
            'motivo' => 'Stock inicial',
            'precio_entrada' => $costoNetoInicial !== null && $producto->stock > 0
                ? round($costoNetoInicial * $producto->stock, 2)
                : null,
            'cantidad_adquirida' => $costoNetoInicial !== null && $producto->stock > 0
                ? $producto->stock
                : null,
            'costo_unitario_neto' => $costoNetoInicial,
            'costo_total_neto' => $costoNetoInicial !== null && $producto->stock > 0
                ? round($costoNetoInicial * $producto->stock, 2)
                : null,
        ]);

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto creado con éxito.');
    }

    public function edit($id)
    {
        $producto = Producto::findOrFail($id);
        $categorias = Categoria::orderBy('nombre_categoria')->get();
        $nombresExistentes = Producto::whereKeyNot($producto->id_producto)->pluck('nombre');

        return view('productos.edit', compact('producto', 'categorias', 'nombresExistentes'))->with([
            'porcentajeGanancia' => ConfiguracionSistema::porcentajeGanancia(),
            'porcentajeIva' => ConfiguracionSistema::porcentajeIva(),
        ]);
    }

    public function estadoOferta(Request $request, int $id)
    {
        $producto = Producto::query()->findOrFail($id);
        $activoSolicitado = $request->boolean('activo');
        $ofertaSolicitada = $request->boolean('oferta_activa');
        $precioHabitual = (float) $producto->precio;

        $datos = $request->validate([
            'activo' => ['required', 'boolean'],
            'motivo_desactivacion' => [
                $producto->activo && ! $activoSolicitado ? 'required' : 'nullable',
                'string',
                'max:1000',
            ],
            'oferta_activa' => ['nullable', 'boolean'],
            'precio_oferta' => [
                $ofertaSolicitada ? 'required' : 'exclude',
                'numeric',
                'decimal:0,2',
                'gt:0',
                function (string $attribute, mixed $value, \Closure $fail) use ($precioHabitual): void {
                    if ($value !== null && (float) $value >= $precioHabitual) {
                        $fail('El precio de oferta debe ser menor que el precio habitual.');
                    }
                },
            ],
        ], [
            'motivo_desactivacion.required' => 'Indica por qué se desactiva el repuesto.',
            'precio_oferta.required' => 'Indica el precio de oferta.',
            'precio_oferta.decimal' => 'El precio de oferta admite hasta dos decimales.',
        ]);

        $precioOferta = $ofertaSolicitada
            ? (float) $datos['precio_oferta']
            : null;
        $teniaOferta = false;
        DB::transaction(function () use ($id, $activoSolicitado, $ofertaSolicitada, $precioOferta, $datos, &$teniaOferta): void {
            $producto = Producto::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $teniaOferta = $producto->oferta_activa;
            if ($ofertaSolicitada && $precioOferta >= (float) $producto->precio) {
                throw ValidationException::withMessages([
                    'precio_oferta' => 'El precio de oferta debe ser menor que el precio habitual.',
                ]);
            }
            if ($producto->activo && ! $activoSolicitado && blank($datos['motivo_desactivacion'] ?? null)) {
                throw ValidationException::withMessages([
                    'motivo_desactivacion' => 'Indica por qué se desactiva el repuesto.',
                ]);
            }
            $porcentaje = $ofertaSolicitada
                ? round((1 - $precioOferta / (float) $producto->precio) * 100, 2)
                : null;
            $seDesactiva = $producto->activo && ! $activoSolicitado;
            $producto->update([
                'activo' => $activoSolicitado,
                'oferta_activa' => $ofertaSolicitada,
                'precio_oferta' => $precioOferta,
                'porcentaje_descuento' => $porcentaje,
                'oferta_inicio_at' => null,
                'oferta_fin_at' => null,
            ]);

            if ($seDesactiva) {
                app(RegistroActividad::class)->evento(
                    categoria: 'datos',
                    accion: 'producto_desactivado',
                    descripcion: 'Desactivó el repuesto '.$producto->nombre.': '.trim((string) ($datos['motivo_desactivacion'] ?? '')),
                    modelo: Producto::class,
                    modeloId: (int) $producto->id_producto,
                    anteriores: ['activo' => true],
                    nuevos: [
                        'activo' => false,
                        'motivo' => trim((string) ($datos['motivo_desactivacion'] ?? '')),
                        'stock_conservado' => (int) $producto->stock,
                    ],
                );
            }
        });

        $mensaje = $activoSolicitado ? 'Producto activo en el catálogo.' : 'Producto inactivo en el catálogo.';
        if ($ofertaSolicitada) {
            $mensaje .= ' Oferta configurada.';
        } elseif ($teniaOferta) {
            $mensaje .= ' Oferta removida.';
        }

        return redirect()->route('productos.index')->with('success', $mensaje);
    }

    public function update(Request $request, $id)
    {
        $producto = Producto::findOrFail($id);
        $request->merge(['activo' => $producto->activo ? '1' : '0']);
        $seDesactiva = false;
        if (is_string($request->input('nombre'))) {
            $request->merge(['nombre' => Producto::normalizarNombre($request->input('nombre'))]);
        }
        $validator = Validator::make($request->all(), [
            'codigo_origen' => ['prohibited'],
            'codigo_barra' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail) use ($producto): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    if (! is_string($value) || $value !== $producto->codigo_barra) {
                        $fail('El código del repuesto se genera automáticamente y no se puede modificar.');
                    }
                },
            ],
            'nombre' => [
                'required',
                'string',
                'max:255',
                'not_regex:/^\d+$/',
                function (string $attribute, mixed $value, \Closure $fail) use ($producto): void {
                    if (is_string($value) && Producto::nombreExiste($value, $producto->id_producto)) {
                        $fail('Ya existe un repuesto con ese nombre.');
                    }
                },
            ],
            'descripcion' => 'nullable|string',
            'precio' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'costo_neto_unitario' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'margen_objetivo' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'modo_precio' => ['prohibited'],
            'stock' => 'required|integer|min:0|max:2147483647',
            'stock_critico' => 'required|integer|min:0|max:2147483647',
            'unidad' => 'required|in:unidad,metro',
            'activo' => 'required|boolean',
            'id_categoria' => 'required|exists:categorias,id_categoria',
            'imagen' => 'nullable|image|max:4096',
            'motivo_desactivacion' => [
                $seDesactiva ? 'required' : 'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'nombre.not_regex' => 'El nombre del repuesto no puede contener únicamente números; debe incluir al menos una letra.',
            'motivo_desactivacion.required' => 'Indica por qué se desactiva el repuesto.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withInput()
                ->withErrors($validator)
                ->with('validation_error', $validator->errors()->first());
        }

        $datos = $validator->validated();
        $margenObjetivo = isset($datos['margen_objetivo'])
            ? (float) $datos['margen_objetivo']
            : ConfiguracionSistema::porcentajeGanancia();
        $costoNeto = isset($datos['costo_neto_unitario'])
            ? (float) $datos['costo_neto_unitario']
            : null;
        unset($datos['codigo_barra'], $datos['costo_neto_unitario']);
        $datos['costo_promedio_neto'] = $costoNeto;
        $datos['margen_objetivo'] = $margenObjetivo;
        $datos['modo_precio'] = 'manual';
        $motivoDesactivacion = trim((string) ($datos['motivo_desactivacion'] ?? ''));
        unset($datos['imagen'], $datos['motivo_desactivacion']);

        $imagenNueva = $request->hasFile('imagen')
            ? $this->guardarImagenWebp($request->file('imagen'))
            : null;
        if ($imagenNueva !== null) {
            $datos['imagen'] = $imagenNueva;
        }

        $stockNuevo = (int) $datos['stock'];
        $productoDesactivado = false;
        $stockAnteriorAlDesactivar = 0;
        $stockConservado = 0;
        $imagenAnterior = null;

        try {
            DB::transaction(function () use ($datos, $id, $request, $stockNuevo, $motivoDesactivacion, &$productoDesactivado, &$stockAnteriorAlDesactivar, &$stockConservado, &$imagenAnterior): void {
                $producto = Producto::query()->whereKey($id)->lockForUpdate()->firstOrFail();
                $imagenAnterior = $producto->imagen;
                $stockAnterior = (int) $producto->stock;
                $stockReservado = ReservaInventario::query()
                    ->where('producto_id', $producto->id_producto)
                    ->where('estado', 'activa')
                    ->where('expira_at', '>', now())
                    ->sum('cantidad');

                if ($stockNuevo < $stockReservado) {
                    throw new RuntimeException('El stock no puede quedar por debajo de las reservas de cotizaciones vigentes.');
                }

                if ($producto->oferta_activa && (float) $datos['precio'] <= (float) $producto->precio_oferta) {
                    throw ValidationException::withMessages([
                        'precio' => 'El precio habitual debe ser mayor que el precio de oferta activo.',
                    ]);
                }
                if ($producto->oferta_activa) {
                    $datos['porcentaje_descuento'] = round((1 - (float) $producto->precio_oferta / (float) $datos['precio']) * 100, 2);
                }

                $productoDesactivado = $producto->activo && ! (bool) $datos['activo'];
                if ($productoDesactivado && $motivoDesactivacion === '') {
                    throw ValidationException::withMessages([
                        'motivo_desactivacion' => 'Indica por qué se desactiva el repuesto.',
                    ]);
                }

                $producto->update($datos);
                if ($productoDesactivado) {
                    $stockAnteriorAlDesactivar = $stockAnterior;
                    $stockConservado = (int) $producto->stock;
                }

                if ($stockAnterior !== $stockNuevo) {
                    InventarioMovimiento::create([
                        'id_producto' => $producto->id_producto,
                        'user_id' => $request->user()->id,
                        'tipo' => 'ajuste',
                        'cantidad' => $stockNuevo - $stockAnterior,
                        'stock_anterior' => $stockAnterior,
                        'stock_nuevo' => $stockNuevo,
                        'motivo' => 'Stock editado desde producto',
                    ]);
                }
            });
        } catch (ValidationException $exception) {
            if ($imagenNueva !== null) {
                Storage::disk('public')->delete($imagenNueva);
            }
            throw $exception;
        } catch (UniqueConstraintViolationException $exception) {
            if ($imagenNueva !== null) {
                Storage::disk('public')->delete($imagenNueva);
            }
            if (Producto::nombreExiste($datos['nombre'], $producto->id_producto)) {
                return redirect()->back()->withInput()->withErrors(['nombre' => 'Ya existe un repuesto con ese nombre.']);
            }
            throw $exception;
        } catch (RuntimeException $exception) {
            if ($imagenNueva !== null) {
                Storage::disk('public')->delete($imagenNueva);
            }

            return redirect()->back()->withInput()->withErrors(['stock' => $exception->getMessage()]);
        }

        if ($imagenNueva !== null && $imagenAnterior !== null && $imagenAnterior !== $imagenNueva) {
            Storage::disk('public')->delete($imagenAnterior);
        }

        if ($productoDesactivado) {
            app(RegistroActividad::class)->evento(
                categoria: 'datos',
                accion: 'producto_desactivado',
                descripcion: 'Desactivó el repuesto '.$producto->nombre.': '.$motivoDesactivacion,
                modelo: Producto::class,
                modeloId: (int) $producto->id_producto,
                anteriores: ['activo' => true, 'stock' => $stockAnteriorAlDesactivar],
                nuevos: [
                    'activo' => false,
                    'motivo' => $motivoDesactivacion,
                    'stock_conservado' => $stockConservado,
                ],
            );

            if ($stockConservado > 0) {
                return redirect()
                    ->route('productos.index')
                    ->with('warning', "El producto fue desactivado por: {$motivoDesactivacion}. Se conservaron {$stockConservado} unidades en inventario y no estará disponible en el catálogo.");
            }
        }

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto actualizado con éxito.');
    }

    private function guardarImagenWebp(UploadedFile $archivo): string
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            throw ValidationException::withMessages([
                'imagen' => 'El servidor no tiene habilitado el procesamiento WebP de imágenes.',
            ]);
        }

        $contenido = file_get_contents($archivo->getRealPath());
        $origen = @imagecreatefromstring($contenido);
        if ($origen === false) {
            throw ValidationException::withMessages([
                'imagen' => 'No se pudo leer el archivo de imagen.',
            ]);
        }

        $anchoOrigen = imagesx($origen);
        $altoOrigen = imagesy($origen);
        $factor = min(1, 1200 / max($anchoOrigen, $altoOrigen));
        $ancho = max(1, (int) round($anchoOrigen * $factor));
        $alto = max(1, (int) round($altoOrigen * $factor));

        $imagen = imagecreatetruecolor($ancho, $alto);
        imagealphablending($imagen, false);
        imagesavealpha($imagen, true);
        $colorTransparente = imagecolorallocatealpha($imagen, 0, 0, 0, 127);
        imagefill($imagen, 0, 0, $colorTransparente);
        imagecopyresampled($imagen, $origen, 0, 0, 0, 0, $ancho, $alto, $anchoOrigen, $altoOrigen);
        imagedestroy($origen);

        $muestras = [
            $this->colorRgb($imagen, 2, 2),
            $this->colorRgb($imagen, $ancho - 3, 2),
            $this->colorRgb($imagen, 2, $alto - 3),
            $this->colorRgb($imagen, $ancho - 3, $alto - 3),
        ];
        $fondos = array_values(array_filter($muestras, fn (array $color): bool => $color[0] > 0 || $color[1] > 0 || $color[2] > 0));
        if ($fondos !== []) {
            $fondo = [
                (int) round(array_sum(array_column($fondos, 0)) / count($fondos)),
                (int) round(array_sum(array_column($fondos, 1)) / count($fondos)),
                (int) round(array_sum(array_column($fondos, 2)) / count($fondos)),
            ];
            $this->eliminarFondoConectado($imagen, $fondo, $colorTransparente);
        }

        $recorte = $this->limitesContenidoVisible($imagen);
        if ($recorte !== null) {
            $recortada = imagecreatetruecolor($recorte['ancho'], $recorte['alto']);
            imagealphablending($recortada, false);
            imagesavealpha($recortada, true);
            $transparencia = imagecolorallocatealpha($recortada, 0, 0, 0, 127);
            imagefill($recortada, 0, 0, $transparencia);
            imagecopy($recortada, $imagen, 0, 0, $recorte['x'], $recorte['y'], $recorte['ancho'], $recorte['alto']);
            imagedestroy($imagen);
            $imagen = $recortada;
        }

        $temporal = tempnam(sys_get_temp_dir(), 'resmap-webp-');
        if ($temporal === false || ! imagewebp($imagen, $temporal, 86)) {
            imagedestroy($imagen);
            throw ValidationException::withMessages([
                'imagen' => 'No se pudo convertir la imagen a formato WebP.',
            ]);
        }
        imagedestroy($imagen);

        $ruta = 'productos/'.Str::uuid().'.webp';
        Storage::disk('public')->put($ruta, file_get_contents($temporal));
        @unlink($temporal);

        return $ruta;
    }

    private function colorRgb(\GdImage $imagen, int $x, int $y): array
    {
        $color = imagecolorat($imagen, $x, $y);
        $alpha = ($color >> 24) & 0x7F;
        if ($alpha >= 127) {
            return [0, 0, 0];
        }

        return [($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF];
    }

    private function eliminarFondoConectado(\GdImage $imagen, array $fondo, int $transparente): void
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $visitados = str_repeat("\0", $ancho * $alto);
        $pendientes = [];
        $semillas = [
            [0, 0], [$ancho - 1, 0], [0, $alto - 1], [$ancho - 1, $alto - 1],
        ];

        foreach ($semillas as [$x, $y]) {
            $pendientes[] = $y * $ancho + $x;
        }

        while ($pendientes !== []) {
            $indice = array_pop($pendientes);
            if ($visitados[$indice] === "\1") {
                continue;
            }
            $visitados[$indice] = "\1";

            $x = $indice % $ancho;
            $y = intdiv($indice, $ancho);
            $color = $this->colorRgb($imagen, $x, $y);
            $distancia = sqrt(
                (($color[0] - $fondo[0]) ** 2)
                + (($color[1] - $fondo[1]) ** 2)
                + (($color[2] - $fondo[2]) ** 2)
            );
            if ($distancia > 52) {
                continue;
            }

            imagesetpixel($imagen, $x, $y, $transparente);
            if ($x > 0) {
                $pendientes[] = $indice - 1;
            }
            if ($x < $ancho - 1) {
                $pendientes[] = $indice + 1;
            }
            if ($y > 0) {
                $pendientes[] = $indice - $ancho;
            }
            if ($y < $alto - 1) {
                $pendientes[] = $indice + $ancho;
            }
        }
    }

    private function limitesContenidoVisible(\GdImage $imagen): ?array
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $minX = $ancho;
        $minY = $alto;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $alto; $y++) {
            for ($x = 0; $x < $ancho; $x++) {
                $color = imagecolorat($imagen, $x, $y);
                $alpha = ($color >> 24) & 0x7F;
                if ($alpha < 120) {
                    $minX = min($minX, $x);
                    $minY = min($minY, $y);
                    $maxX = max($maxX, $x);
                    $maxY = max($maxY, $y);
                }
            }
        }

        if ($maxX < 0) {
            return null;
        }

        $margen = 12;
        $x = max(0, $minX - $margen);
        $y = max(0, $minY - $margen);
        $derecha = min($ancho - 1, $maxX + $margen);
        $abajo = min($alto - 1, $maxY + $margen);

        return ['x' => $x, 'y' => $y, 'ancho' => $derecha - $x + 1, 'alto' => $abajo - $y + 1];
    }

    public function destroy($id)
    {
        $producto = Producto::findOrFail($id);
        $producto->delete();

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto eliminado con éxito.');
    }
}

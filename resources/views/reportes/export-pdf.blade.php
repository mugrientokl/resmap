
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de ventas RESMAP</title>
    <style>
        @page { margin: 24px 28px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5px;
            color: #241817;
        }
        h1, h2 { color: #8f241d; }
        h1 { margin: 0 0 4px; font-size: 20px; }
        h2 { font-size: 13px; margin: 12px 0 7px; }
        p { margin: 5px 0; }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header { border-bottom: 3px solid #b52f25; margin-bottom: 14px; padding-bottom: 10px; }
        .header td { border: 0; }
        .logo { height: 58px; width: auto; }
        .header-right { text-align: right; }
        .muted { color: #65504c; }
        .filtros { margin: 8px 0 14px; }
        .filtros td,
        .datos th,
        .datos td { border: 1px solid #d9aaa3; padding: 5px; }
        .filtros td:first-child {
            width: 28%;
            font-weight: bold;
            color: #8f241d;
            background: #f7e8e6;
        }
        .datos th {
            background: #b52f25;
            color: #fff;
            text-align: center;
            font-size: 8px;
        }
        .datos { table-layout: fixed; }
        .datos tr:nth-child(even) td { background: #fff8f7; }
        .datos td { overflow-wrap: break-word; }
        .datos td.right { text-align: right; }
        .vacio {
            text-align: center;
            padding: 12px;
        }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                @if($logoDataUri)
                    <img class="logo" src="{{ $logoDataUri }}" alt="RESMAP">
                @endif
            </td>
            <td class="header-right">
                <h1>Reporte de ventas RESMAP</h1>
                <p class="muted"><strong>Fecha de generación:</strong> {{ $fechaGeneracion->format('d/m/Y H:i') }}</p>
            </td>
        </tr>
    </table>

    <h2>Filtros aplicados</h2>

    <table class="filtros">
        @foreach ($filtros as $nombre => $valor)
            <tr>
                <td>{{ $nombre }}</td>
                <td>{{ $valor }}</td>
            </tr>
        @endforeach
        <tr>
            <td>Cantidad de ventas</td>
            <td>{{ $ventas->count() }}</td>
        </tr>
        <tr>
            <td>Total vendido</td>
            <td>$ {{ number_format((float) $ventas->sum('total'), 0, ',', '.') }}</td>
        </tr>
        <tr><td>Notas de crédito del período</td><td>$ {{ number_format($totalNotas, 0, ',', '.') }}</td></tr>
        <tr><td>Total neto del período</td><td>$ {{ number_format((float) $ventas->sum('total') - $totalNotas, 0, ',', '.') }}</td></tr>
    </table>

    <h2>Detalle de ventas</h2>

    <table class="datos">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Cliente</th>
                <th>Usuario</th>
                <th>Medio de pago</th>
                <th>Total</th>
                <th>IVA</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ventas as $venta)
                <tr>
                    <td>{{ $venta->fecha?->format('d/m/Y H:i') }}</td>
                    <td>{{ $venta->nombreClienteVisual() }}</td>
                    <td>{{ $venta->user?->name ?? 'Sin usuario' }}</td>
                    <td>{{ $venta->medioPagoVisual() }}</td>
                    <td>$ {{ number_format((float) $venta->total, 0, ',', '.') }}</td>
                    <td>$ {{ number_format((float) $venta->iva, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="vacio">
                        No hay ventas que coincidan con los filtros seleccionados.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>


<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Inventario RESMAP</title>
    <style>
        @page { margin: 24px 28px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5px;
            color: #241817;
        }
        table { width: 100%; border-collapse: collapse; }
        .header {
            border-bottom: 3px solid #b52f25;
            margin-bottom: 14px;
            padding-bottom: 10px;
        }
        .header td { border: 0; }
        .logo { height: 58px; width: auto; }
        .header-right { text-align: right; }
        h1 {
            color: #8f241d;
            margin: 0 0 4px;
            font-size: 20px;
        }
        h2 {
            color: #8f241d;
            font-size: 13px;
            margin: 12px 0 7px;
        }
        p { margin: 5px 0; }
        .muted { color: #65504c; }
        .filtros {
            margin: 8px 0 14px;
        }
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
        .datos {
            table-layout: fixed;
        }
        .datos tr:nth-child(even) td { background: #fff8f7; }
        .datos th:nth-child(1) { width: 12%; }
        .datos th:nth-child(2) { width: 28%; }
        .datos th:nth-child(3) { width: 18%; }
        .datos th:nth-child(4) { width: 8%; }
        .datos th:nth-child(5) { width: 11%; }
        .datos th:nth-child(6) { width: 9%; }
        .datos th:nth-child(7) { width: 7%; }
        .datos th:nth-child(8) { width: 7%; }
        .datos td {
            overflow-wrap: break-word;
        }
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
                <h1>Inventario RESMAP</h1>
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
            <td>Total de productos</td>
            <td>{{ $productos->count() }}</td>
        </tr>
    </table>

    <h2>Productos del inventario</h2>

    <table class="datos">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Categoría</th>
                <th>Unidad</th>
                <th>Estado catálogo</th>
                <th>Precio</th>
                <th>Stock actual</th>
                <th>Stock crítico</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($productos as $producto)
                <tr>
                    <td>{{ $producto->codigo_origen ?: $producto->codigo_barra }}</td>
                    <td>{{ $producto->nombre }}</td>
                    <td>{{ $producto->categoria?->nombre_categoria ?? 'Sin categoría' }}</td>
                    <td>{{ ucfirst($producto->unidad) }}</td>
                    <td>{{ $producto->activo ? 'Activo' : 'Inactivo' }}</td>
                    <td class="right">$ {{ number_format($producto->precio, 0, ',', '.') }}</td>
                    <td class="right">{{ number_format($producto->stock, 0, ',', '.') }}</td>
                    <td class="right">{{ number_format($producto->stock_critico, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="vacio">
                        No hay productos que coincidan con los filtros seleccionados.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

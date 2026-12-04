<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $venta->tipo_documento === 'Boleta Electrónica' ? 'Boleta' : 'Resumen' }} RESMAP #{{ $venta->id_venta }}</title>
    <style>
        @page { margin: 16px 18px; }
        * { box-sizing: border-box; }
        body { color: #332b29; font-family: DejaVu Sans, sans-serif; font-size: 8px; line-height: 1.3; }
        table { border-collapse: collapse; width: 100%; }
        td { vertical-align: top; }
        .header { table-layout: fixed; margin-bottom: 9px; }
        .brand { width: 68%; padding-right: 10px; }
        .brand-layout { table-layout: fixed; }
        .brand-logo { width: 74px; padding-right: 9px; }
        .brand-logo img { display: block; width: 68px; max-height: 45px; object-fit: contain; }
        .brand-name { color: #721d18; font-size: 14px; font-weight: bold; }
        .brand-data { color: #65504c; font-size: 6.5px; line-height: 1.35; }
        .document-box { border: 3px solid #b52f25; color: #9f2f25; padding: 8px 5px; text-align: center; }
        .document-rut { font-size: 7px; font-weight: bold; }
        .document-type { font-size: 10px; font-weight: bold; line-height: 1.15; margin-top: 5px; text-transform: uppercase; }
        .document-number { font-size: 13px; font-weight: bold; margin: 4px 0; }
        .document-note { border-top: 1px solid #e4b8b2; padding-top: 4px; font-size: 6px; font-weight: bold; }
        .title { background: #f8e3e0; border: 1px solid #e1b7b1; color: #721d18; margin-bottom: 8px; padding: 6px; text-align: center; }
        .title strong { display: block; font-size: 16px; text-transform: uppercase; }
        .title span { font-size: 7px; font-weight: bold; }
        .sale-data { border: 1px solid #e1b7b1; margin-bottom: 9px; table-layout: fixed; }
        .sale-data td { padding: 3px 5px; }
        .sale-data td:nth-child(odd) { color: #721d18; font-weight: bold; width: 16%; }
        .items th { background: #8f241d; color: #fff; font-size: 6.5px; padding: 5px 4px; text-align: left; }
        .items td { border: 1px solid #ead8d5; padding: 5px 4px; }
        .items .quantity { width: 10%; text-align: center; }
        .items .price, .items .subtotal { width: 20%; text-align: right; }
        .items .item-name { font-weight: bold; }
        .totals { margin-top: 8px; margin-left: auto; width: 50%; }
        .totals td { border-bottom: 1px solid #ead8d5; padding: 4px 6px; }
        .totals td:first-child { font-weight: bold; }
        .totals td:last-child { text-align: right; }
        .totals .grand-total td { background: #8f241d; border-color: #8f241d; color: #fff; font-size: 11px; font-weight: bold; }
        .footer { border-top: 1px solid #b52f25; color: #78716c; font-size: 6px; margin-top: 9px; padding-top: 5px; text-align: center; }
        .action-print { margin-bottom: 10px; }
        @if($imprimir ?? false)
        @media print { .action-print { display: none; } }
        @endif
    </style>
</head>
<body>
    @if($imprimir ?? false)
        <button type="button" class="action-print" onclick="window.print()">Imprimir comprobante</button>
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
    @php
        $datosResumen = $venta->datos_resumen ?? [];
        $nombreCliente = trim(($datosResumen['nombre'] ?? $cliente?->nombre ?? '').' '.($datosResumen['apellido'] ?? $cliente?->apellido ?? ''));
        $clienteMostrado = $nombreCliente !== '' ? $nombreCliente : 'Venta simple';
    @endphp

    <table class="header">
        <tr>
            <td class="brand">
                <table class="brand-layout">
                    <tr>
                        <td class="brand-logo"><img src="{{ $logoDataUri }}" alt="RESMAP"></td>
                        <td>
                            <div class="brand-name">RESMAP SPA</div>
                            <div class="brand-data">
                                RUT 76.991.966-K<br>
                                Av. Gabriela Mistral 1255, Bodega 48<br>
                                Los Ángeles · +56 9 7647 7124<br>
                                resmap.la@gmail.com
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 32%;">
                <div class="document-box">
                    <div class="document-rut">R.U.T.: 76.991.966-K</div>
                    <div class="document-type">BOLETA ELECTRÓNICA</div>
                    <div class="document-number">N° {{ str_pad((string) $venta->id_venta, 8, '0', STR_PAD_LEFT) }}</div>
                    <div class="document-note">RESMAP SPA - LOS ÁNGELES</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="title">
        <strong>{{ $venta->tipo_documento }}</strong>
        <span>RESUMEN INTERNO NO TRIBUTARIO</span>
    </div>

    <table class="sale-data">
        <tr>
            <td>Fecha</td><td>{{ $venta->fecha?->format('d/m/Y H:i') }}</td>
            <td>Cliente</td><td>{{ $clienteMostrado }}</td>
        </tr>
        <tr>
            <td>Vendedor</td><td>{{ $venta->user?->name ?? 'No informado' }}</td>
            <td>Pago</td><td>{{ $venta->medio_pago }}</td>
        </tr>
        <tr>
            <td>Correo</td><td>{{ $datosResumen['correo'] ?? $cliente?->correo ?? 'No informado' }}</td>
            <td>Teléfono</td><td>{{ $datosResumen['telefono'] ?? $cliente?->telefono ?? 'No informado' }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Detalle</th>
                <th class="quantity">Cant.</th>
                <th class="price">Precio unit.</th>
                <th class="subtotal">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($venta->detalles as $detalle)
                <tr>
                    <td class="item-name">{{ $detalle->descripcion ?: ($detalle->producto?->nombre ?? 'Producto eliminado') }}</td>
                    <td class="quantity">{{ $detalle->cantidad }}</td>
                    <td class="price">$ {{ number_format($detalle->precio_unitario, 0, ',', '.') }}</td>
                    <td class="subtotal">$ {{ number_format($detalle->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Neto</td><td>$ {{ number_format($venta->neto, 0, ',', '.') }}</td></tr>
        <tr><td>IVA 19%</td><td>$ {{ number_format($venta->iva, 0, ',', '.') }}</td></tr>
        <tr class="grand-total"><td>Total</td><td>$ {{ number_format($venta->total, 0, ',', '.') }}</td></tr>
    </table>

    <div class="footer">Documento interno no tributario · Uso interno RESMAP · {{ $venta->fecha?->format('d/m/Y H:i') }}</div>
</body>
</html>

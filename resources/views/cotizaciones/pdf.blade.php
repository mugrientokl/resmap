<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización RESMAP #{{ $version->cotizacion->solicitud_id }}</title>
    <style>
        @page { margin: 26px 28px 28px; }
        * { box-sizing: border-box; }
        body { color: #332b29; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.35; }
        table { border-collapse: collapse; width: 100%; }
        td { vertical-align: top; }
        .issuer-layout { table-layout: fixed; }
        .issuer-layout > tbody > tr > td { padding: 0; }
        .issuer-identity { padding-right: 20px !important; }
        .issuer-brand { margin-bottom: 8px; }
        .issuer-brand .logo-cell { width: 120px; padding-right: 10px; }
        .issuer-logo { display: block; width: 110px; height: auto; }
        .issuer-name { color: #721d18; font-size: 16px; font-weight: bold; line-height: 1.1; text-transform: uppercase; }
        .issuer-tagline { color: #8f5a55; font-size: 8px; text-transform: uppercase; }
        .issuer-data { color: #493733; font-size: 9px; }
        .issuer-data td { padding: 1px 3px 1px 0; }
        .issuer-data td:first-child { color: #721d18; font-weight: bold; width: 78px; }
        .document-box { border: 3px solid #b52f25; color: #9f2f25; padding: 12px 8px 8px; text-align: center; }
        .document-rut { font-size: 10px; font-weight: bold; }
        .document-type { font-size: 14px; font-weight: bold; line-height: 1.2; margin: 8px 0 4px; text-transform: uppercase; }
        .document-number { font-size: 15px; font-weight: bold; margin-bottom: 7px; }
        .document-office { border-top: 1px solid #e4b8b2; padding-top: 5px; font-size: 8px; font-weight: bold; }
        .document-title { background: #f8e3e0; border: 1px solid #e1b7b1; margin-top: 14px; padding: 10px 8px; text-align: center; }
        .document-title strong { color: #721d18; display: block; font-size: 21px; line-height: 1.1; text-transform: uppercase; }
        .document-title span { color: #493733; display: block; font-size: 9px; font-weight: bold; margin-top: 3px; }
        .information-layout { margin-top: 14px; table-layout: fixed; }
        .information-layout > tbody > tr > td { width: 50%; padding: 0; }
        .information-layout > tbody > tr > td:first-child { padding-right: 8px; }
        .information-layout > tbody > tr > td:last-child { padding-left: 8px; }
        .information-panel { border: 1px solid #e1b7b1; min-height: 92px; padding: 0 9px 8px; }
        .panel-heading { background: #f8e3e0; color: #721d18; font-size: 9px; font-weight: bold; margin: 0 -9px 7px; padding: 5px 9px; text-transform: uppercase; }
        .information-table { table-layout: fixed; font-size: 8px; }
        .information-table td { overflow-wrap: break-word; padding: 2px 3px 2px 0; }
        .information-table td:first-child { color: #493733; font-weight: bold; width: 88px; }
        .items-title { color: #721d18; font-size: 10px; font-weight: bold; margin: 16px 0 6px; text-transform: uppercase; }
        .items { table-layout: fixed; }
        .items th { background: #8f241d; color: #fff; font-size: 8px; padding: 7px 6px; text-align: left; }
        .items td { border: 1px solid #ead8d5; padding: 7px 6px; }
        .items .number { width: 6%; text-align: center; }
        .items .description { width: 48%; }
        .items .quantity { width: 10%; text-align: center; }
        .items .unit-price, .items .subtotal { width: 18%; text-align: right; }
        .item-name { color: #241817; font-weight: bold; }
        .item-meta { color: #78716c; font-size: 7px; margin-top: 2px; }
        .summary-layout { margin-top: 11px; table-layout: fixed; }
        .summary-layout > tbody > tr > td { width: 50%; }
        .summary-layout > tbody > tr > td:first-child { padding-right: 8px; }
        .summary-layout > tbody > tr > td:last-child { padding-left: 8px; }
        .conditions { border: 1px solid #e1b7b1; min-height: 92px; padding: 8px 9px; }
        .box-heading { color: #721d18; font-size: 9px; font-weight: bold; margin-bottom: 7px; text-transform: uppercase; }
        .totals { border: 1px solid #e1b7b1; }
        .totals td { border-bottom: 1px solid #ead8d5; padding: 6px 8px; }
        .totals td:first-child { font-weight: bold; width: 55%; }
        .totals td:last-child { text-align: right; }
        .totals .grand-total td { background: #8f241d; border-color: #8f241d; color: #fff; font-size: 14px; font-weight: bold; }
        .totals-note { color: #78716c; font-size: 6.5px; margin-top: 3px; text-align: right; }
        .invalid { color: #9f2f25; font-size: 8px; font-weight: bold; }
        .footer-note { border-top: 2px solid #b52f25; color: #78716c; font-size: 7px; margin-top: 16px; padding-top: 6px; text-align: center; text-transform: uppercase; }
    </style>
</head>
<body>
    @php($versionReemplazada = $version->estado === 'reemplazada' || $version->numero_version < $version->cotizacion->ultima_version)

    <table class="issuer-layout">
        <tr>
            <td class="issuer-identity" style="width: 66%;">
                <table class="issuer-brand">
                    <tr>
                        <td class="logo-cell"><img class="issuer-logo" src="{{ $logoDataUri }}" alt="RESMAP"></td>
                        <td>
                            <div class="issuer-name">RESMAP SPA</div>
                            <div class="issuer-tagline">Repuestos y servicios para maquinaria pesada</div>
                        </td>
                    </tr>
                </table>
                <table class="issuer-data">
                    <tr><td>RUT Emisor</td><td>: 76.991.966-K</td></tr>
                    <tr><td>Razón Social</td><td>: RESMAP SPA</td></tr>
                    <tr><td>Giro</td><td>: Venta de repuestos y servicios eléctricos en terreno</td></tr>
                    <tr><td>Dirección</td><td>: Av. Gabriela Mistral 1255, Bodega 48 · Los Ángeles</td></tr>
                    <tr><td>Teléfono</td><td>: +56 9 7647 7124</td></tr>
                    <tr><td>Correo</td><td>: resmap.la@gmail.com</td></tr>
                </table>
            </td>
            <td style="width: 34%;">
                <div class="document-box">
                    <div class="document-rut">R.U.T.: 76.991.966-K</div>
                    <div class="document-type">COTIZACIÓN</div>
                    <div class="document-number">N° {{ str_pad((string) $version->cotizacion->solicitud_id, 8, '0', STR_PAD_LEFT) }}</div>
                    <div class="document-office">VERSIÓN {{ $version->numero_version }} · LOS ÁNGELES</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="document-title">
        <strong>COTIZACIÓN</strong>
        <span>{{ $versionReemplazada ? 'VERSIÓN INVALIDADA POR REEMPLAZO' : 'DOCUMENTO COMERCIAL' }}</span>
    </div>

    <table class="information-layout">
        <tr>
            <td>
                <div class="information-panel">
                    <div class="panel-heading">Información del cliente</div>
                    <table class="information-table">
                        <tr><td>Nombre / Razón Social</td><td>: {{ $cliente->razon_social ?: $cliente->nombreCompleto() }}</td></tr>
                        <tr><td>RUT</td><td>: {{ $cliente->rut_formateado ?: 'No informado' }}</td></tr>
                        <tr><td>Giro</td><td>: {{ $cliente->giro ?: 'No informado' }}</td></tr>
                        <tr><td>Contacto</td><td>: {{ $cliente->contacto ?: 'No informado' }}</td></tr>
                        <tr><td>Dirección</td><td>: {{ $cliente->direccion ?: 'No informada' }}</td></tr>
                        <tr><td>Comuna / Ciudad</td><td>: {{ $cliente->comuna ?: 'No informada' }} / {{ $cliente->ciudad ?: 'No informada' }}</td></tr>
                    </table>
                </div>
            </td>
            <td>
                <div class="information-panel">
                    <div class="panel-heading">Información de la cotización</div>
                    <table class="information-table">
                        <tr><td>Fecha de emisión</td><td>: {{ $version->created_at->format('d/m/Y H:i') }}</td></tr>
                        <tr><td>Versión</td><td>: {{ $version->numero_version }}</td></tr>
                        <tr><td>Vigente hasta</td><td>: {{ $version->vigente_hasta?->format('d/m/Y H:i') ?? 'No especificada' }}</td></tr>
                        <tr><td>Correo</td><td>: {{ $cliente->correo ?: 'No informado' }}</td></tr>
                        <tr><td>Teléfono</td><td>: {{ $cliente->telefono ?: 'No informado' }}</td></tr>
                        @if($versionReemplazada)
                            <tr><td colspan="2" class="invalid">Esta versión ya no tiene validez.</td></tr>
                        @endif
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <p class="items-title">Detalle de productos</p>
    <table class="items">
        <thead>
            <tr>
                <th class="number">N°</th>
                <th class="description">Detalle</th>
                <th class="quantity">Cantidad</th>
                <th class="unit-price">Precio unitario</th>
                <th class="subtotal">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($version->detalles as $indice => $detalle)
                <tr>
                    <td class="number">{{ $indice + 1 }}</td>
                    <td>
                        <div class="item-name">{{ $detalle->nombre_producto }}</div>
                        <div class="item-meta">Código: {{ $detalle->codigo_producto ?: 'No informado' }}</div>
                    </td>
                    <td class="quantity">{{ $detalle->cantidad }}</td>
                    <td class="unit-price">$ {{ number_format($detalle->precio_unitario, 0, ',', '.') }}</td>
                    <td class="subtotal">$ {{ number_format($detalle->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-layout">
        <tr>
            <td>
                <div class="conditions">
                    <div class="box-heading">Condiciones y observaciones</div>
                    Valores expresados en pesos chilenos.<br>
                    Comunícate con RESMAP para aceptar, rechazar o solicitar cambios.
                </div>
            </td>
            <td>
                <table class="totals">
                    <tr><td>Neto</td><td>$ {{ number_format($version->neto, 0, ',', '.') }}</td></tr>
                    <tr><td>IVA 19%</td><td>$ {{ number_format($version->iva, 0, ',', '.') }}</td></tr>
                    <tr class="grand-total"><td>Total con IVA</td><td>$ {{ number_format($version->total, 0, ',', '.') }}</td></tr>
                </table>
                <div class="totals-note">Valores en pesos chilenos.</div>
            </td>
        </tr>
    </table>

    <p>Vigente hasta: {{ $version->vigente_hasta?->format('d/m/Y H:i') ?? 'No especificada' }}. La emisión de una nueva versión de esta cotización invalida la anterior.</p>

    <div class="footer-note">
        Esperando tener una buena acogida por parte de ustedes · John Sanzana Aravena · +56 9 7647 7124
    </div>
</body>
</html>

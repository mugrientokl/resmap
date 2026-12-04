<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $venta->tipo_documento === 'Factura Electrónica' ? 'Factura electrónica' : 'Resumen interno' }} #{{ $venta->id_venta }}</title>
    <style>
        @page { margin: 26px 28px 28px; }
        * { box-sizing: border-box; }
        body { color: #332b29; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.35; }
        table { border-collapse: collapse; width: 100%; }
        td { vertical-align: top; }
        .issuer-layout { table-layout: fixed; }
        .issuer-layout > tbody > tr > td { padding: 0; }
        .issuer-identity { padding-right: 24px !important; }
        .issuer-brand { table-layout: fixed; margin-bottom: 8px; }
        .issuer-brand .logo-cell { width: 98px; padding-right: 12px; }
        .issuer-logo { display: block; height: 62px; max-width: 98px; object-fit: contain; }
        .issuer-name { color: #721d18; font-size: 16px; font-weight: bold; line-height: 1.1; text-transform: uppercase; }
        .issuer-tagline { color: #8f5a55; font-size: 8px; text-transform: uppercase; }
        .issuer-data { table-layout: fixed; color: #493733; font-size: 8px; }
        .issuer-data td { padding: 1px 4px 1px 0; }
        .issuer-data td:first-child { color: #721d18; font-weight: bold; width: 63px; }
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
        .information-panel { border: 1px solid #e1b7b1; min-height: 118px; padding: 0 9px 8px; }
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
        .items .unit-price { width: 18%; text-align: right; }
        .items .subtotal { width: 18%; text-align: right; }
        .item-name { color: #241817; font-weight: bold; }
        .item-meta { color: #78716c; font-size: 7px; margin-top: 2px; }
        .summary-layout { margin-top: 11px; table-layout: fixed; }
        .summary-layout > tbody > tr > td { width: 50%; }
        .summary-layout > tbody > tr > td:first-child { padding-right: 8px; }
        .summary-layout > tbody > tr > td:last-child { padding-left: 8px; }
        .observations { border: 1px solid #e1b7b1; min-height: 92px; padding: 8px 9px; }
        .box-heading { color: #721d18; font-size: 9px; font-weight: bold; margin-bottom: 7px; text-transform: uppercase; }
        .observation-text { white-space: pre-line; }
        .totals { border: 1px solid #e1b7b1; }
        .totals td { border-bottom: 1px solid #ead8d5; padding: 6px 8px; }
        .totals td:first-child { font-weight: bold; width: 55%; }
        .totals td:last-child { text-align: right; }
        .totals .grand-total td { background: #8f241d; border-color: #8f241d; color: #fff; font-size: 14px; font-weight: bold; }
        .totals-note { color: #78716c; font-size: 6.5px; margin-top: 3px; text-align: right; }
        .bottom-layout { margin-top: 16px; table-layout: fixed; }
        .bottom-layout > tbody > tr > td { width: 50%; }
        .bottom-layout > tbody > tr > td:first-child { padding-right: 8px; }
        .bottom-layout > tbody > tr > td:last-child { padding-left: 8px; }
        .timbre-space { height: 106px; }
        .additional-information { border: 1px solid #e1b7b1; min-height: 106px; padding: 8px 9px; }
        .additional-information p { margin: 0 0 5px; }
        .footer-note { border-top: 2px solid #b52f25; color: #78716c; font-size: 7px; margin-top: 8px; padding-top: 6px; text-align: center; text-transform: uppercase; }
        .action-print { margin-bottom: 12px; }
        @if($imprimir ?? false)
        @media print { .action-print { display: none; } }
        @endif
    </style>
</head>
<body>
    @if($imprimir ?? false)
        <button type="button" class="action-print" onclick="window.print()">Imprimir resumen</button>
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
    @php
        $version = $venta->cotizacionVersion;
        $datosResumen = $venta->datos_resumen ?? [];
        $montoPagado = (float) ($venta->monto_pagado ?? 0);
        $saldo = max(0, (float) $venta->total - $montoPagado);
        $esCredito = in_array($venta->estado_pago, ['pendiente', 'credito_autorizado', 'credito_parcial'], true);
        $nombreClienteResumen = trim(($datosResumen['nombre'] ?? $cliente?->nombreCompleto() ?? '').' '.($datosResumen['apellido'] ?? ''));
        $observaciones = $venta->solicitudServicio?->observaciones;
        $origen = $version
            ? 'Cotización #'.$version->cotizacion->solicitud_id.' · Versión '.$version->numero_version
            : ($venta->solicitudServicio
                ? 'Servicio #'.$venta->solicitudServicio->id_solicitud
                : 'Venta en punto de venta (POS)');
        $tipoDocumentoResumen = $venta->tipo_documento === 'Factura Electrónica'
            ? 'FACTURA ELECTRÓNICA'
            : 'RESUMEN INTERNO';
    @endphp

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
                    <div class="document-type">{{ $tipoDocumentoResumen }}</div>
                    <div class="document-number">N° {{ str_pad((string) $venta->id_venta, 8, '0', STR_PAD_LEFT) }}</div>
                    <div class="document-office">RESMAP SPA - LOS ÁNGELES</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="document-title">
        <strong>{{ $tipoDocumentoResumen }}</strong>
        <span>RESUMEN INTERNO NO TRIBUTARIO</span>
    </div>

    <table class="information-layout">
        <tr>
            <td>
                <div class="information-panel">
                    <div class="panel-heading">Información del cliente</div>
                    <table class="information-table">
                        <tr><td>RUT Cliente</td><td>: {{ $datosResumen['rut'] ?? $cliente?->rut_formateado ?? 'No informado' }}</td></tr>
                        <tr><td>Nombre / Razón Social</td><td>: {{ $nombreClienteResumen !== '' ? $nombreClienteResumen : 'Venta simple' }}</td></tr>
                        <tr><td>Giro</td><td>: {{ $datosResumen['giro'] ?? $cliente?->giro ?? 'No informado' }}</td></tr>
                        <tr><td>Dirección</td><td>: {{ $datosResumen['direccion'] ?? $cliente?->direccion ?? 'No informada' }}</td></tr>
                        <tr><td>Comuna / Ciudad</td><td>: {{ $datosResumen['comuna'] ?? $cliente?->comuna ?? 'No informada' }} / {{ $datosResumen['ciudad'] ?? $cliente?->ciudad ?? 'No informada' }}</td></tr>
                        <tr><td>Contacto</td><td>: {{ $datosResumen['contacto'] ?? $venta->contacto ?? $cliente?->contacto ?? 'No informado' }}</td></tr>
                    </table>
                </div>
            </td>
            <td>
                <div class="information-panel">
                    <div class="panel-heading">Información de la venta</div>
                    <table class="information-table">
                        <tr><td>Fecha</td><td>: {{ $venta->fecha?->format('d/m/Y H:i') }}</td></tr>
                        <tr><td>Forma de pago</td><td>: {{ $datosResumen['forma_pago'] ?? ($venta->estado_pago === 'pagado' ? 'Contado' : 'Crédito') }}</td></tr>
                        <tr><td>Medio de pago</td><td>: {{ $venta->estado_pago === 'pagado' ? $venta->medio_pago : 'Pendiente de pago' }}</td></tr>
                        <tr><td>Vendedor</td><td>: {{ $venta->user?->name ?? 'No informado' }}</td></tr>
                        <tr><td>Correo</td><td>: {{ $datosResumen['correo'] ?? $cliente?->correo ?? 'No informado' }}</td></tr>
                        <tr><td>Teléfono</td><td>: {{ $datosResumen['telefono'] ?? $cliente?->telefono ?? 'No informado' }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <p class="items-title">Detalle de {{ $venta->solicitudServicio ? 'servicio y repuestos' : 'productos' }}</p>
    <table class="items">
        <thead>
            <tr>
                <th class="number">N°</th>
                <th class="description">Detalle</th>
                <th class="quantity">Cantidad</th>
                <th class="unit-price">Precio unitario (CLP)</th>
                <th class="subtotal">Subtotal (CLP)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($venta->detalles as $indice => $detalle)
                <tr>
                    <td class="number">{{ $indice + 1 }}</td>
                    <td>
                        <div class="item-meta">Código: {{ $detalle->producto?->codigo_origen ?: ($detalle->producto?->codigo_barra ?? 'No informado') }}</div>
                        <div class="item-name">{{ $detalle->descripcion ?: ($detalle->producto?->nombre ?? 'Producto eliminado') }}</div>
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
                <div class="observations">
                    <div class="box-heading">Observaciones</div>
                    <div class="observation-text">{{ $observaciones ?: 'Sin observaciones.' }}</div>
                    @if(!empty($datosResumen['numero_oc']))
                        <p style="margin-top:8px;"><strong>Orden de compra:</strong> {{ $datosResumen['numero_oc'] }}</p>
                    @elseif($venta->ordenesCompra->isNotEmpty())
                        <p style="margin-top:8px;"><strong>Orden(es) de compra:</strong> {{ $venta->ordenesCompra->pluck('numero')->filter()->implode(', ') ?: 'Adjunta(s)' }}</p>
                    @endif
                </div>
            </td>
            <td>
                <table class="totals">
                    <tr><td>Neto</td><td>$ {{ number_format($venta->neto, 0, ',', '.') }}</td></tr>
                    <tr><td>IVA 19%</td><td>$ {{ number_format($venta->iva, 0, ',', '.') }}</td></tr>
                    <tr class="grand-total"><td>Total</td><td>$ {{ number_format($venta->total, 0, ',', '.') }}</td></tr>
                    @if($esCredito)
                        <tr><td>Pagado</td><td>$ {{ number_format($montoPagado, 0, ',', '.') }}</td></tr>
                        <tr><td>Saldo</td><td>$ {{ number_format($saldo, 0, ',', '.') }}</td></tr>
                    @endif
                </table>
                <div class="totals-note">Valores en pesos chilenos.</div>
            </td>
        </tr>
    </table>

    <table class="bottom-layout">
        <tr>
            <td><div class="timbre-space"></div></td>
            <td>
                <div class="additional-information">
                    <div class="box-heading">Información adicional</div>
                    <p>Origen: {{ $origen }}</p>
                    @if(!empty($datosResumen['tipo_compra']))
                        <p>Tipo de compra: Del giro</p>
                    @endif
                    @if($venta->solicitudServicio)
                        <p><strong>Servicio:</strong> {{ $venta->solicitudServicio->tipo_servicio }}</p>
                        <p>{{ \Illuminate\Support\Str::limit($venta->solicitudServicio->descripcion_servicio, 220) }}</p>
                    @endif
                    @if($esCredito && $venta->creditoAutorizadoPor)
                        <p>Crédito autorizado por {{ $venta->creditoAutorizadoPor->name }} el {{ $venta->credito_autorizado_at?->format('d/m/Y H:i') }}.</p>
                    @endif
                </div>
            </td>
        </tr>
    </table>
    <div class="footer-note">Documento interno no tributario · Uso interno RESMAP · {{ $venta->fecha?->format('d/m/Y H:i') }}</div>
</body>
</html>

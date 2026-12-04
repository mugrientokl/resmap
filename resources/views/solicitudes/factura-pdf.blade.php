<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Resumen interno de servicio #{{ $solicitud->id_solicitud }}</title>
    <style>
        @page { margin: 26px 28px 28px; }
        * { box-sizing: border-box; }
        body { color: #332b29; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.35; }
        table { border-collapse: collapse; width: 100%; }
        td { vertical-align: top; }
        .header { table-layout: fixed; }
        .issuer { padding-right: 24px !important; }
        .brand { table-layout: fixed; margin-bottom: 8px; }
        .logo-cell { width: 98px; padding-right: 12px; }
        .logo { display: block; height: 62px; max-width: 98px; object-fit: contain; }
        .issuer-name { color: #721d18; font-size: 16px; font-weight: bold; text-transform: uppercase; }
        .issuer-tagline { color: #8f5a55; font-size: 8px; text-transform: uppercase; }
        .issuer-data { table-layout: fixed; font-size: 8px; }
        .issuer-data td { padding: 1px 4px 1px 0; }
        .issuer-data td:first-child { color: #721d18; font-weight: bold; width: 63px; }
        .document-box { border: 3px solid #b52f25; color: #9f2f25; padding: 12px 8px 8px; text-align: center; }
        .document-rut { font-size: 10px; font-weight: bold; }
        .document-type { font-size: 14px; font-weight: bold; margin: 8px 0 4px; text-transform: uppercase; }
        .document-number { font-size: 15px; font-weight: bold; margin-bottom: 7px; }
        .document-office { border-top: 1px solid #e4b8b2; padding-top: 5px; font-size: 8px; font-weight: bold; }
        .title { background: #f8e3e0; border: 1px solid #e1b7b1; margin-top: 14px; padding: 10px 8px; text-align: center; }
        .title strong { color: #721d18; display: block; font-size: 21px; }
        .title span { display: block; font-size: 9px; font-weight: bold; margin-top: 3px; }
        .information { margin-top: 14px; table-layout: fixed; }
        .information > tbody > tr > td { width: 50%; }
        .information > tbody > tr > td:first-child { padding-right: 8px; }
        .information > tbody > tr > td:last-child { padding-left: 8px; }
        .panel { border: 1px solid #e1b7b1; min-height: 112px; padding: 0 9px 8px; }
        .panel-heading { background: #f8e3e0; color: #721d18; font-size: 9px; font-weight: bold; margin: 0 -9px 7px; padding: 5px 9px; text-transform: uppercase; }
        .data { table-layout: fixed; font-size: 8px; }
        .data td { overflow-wrap: break-word; padding: 2px 3px 2px 0; }
        .data td:first-child { color: #493733; font-weight: bold; width: 86px; }
        .items-title { color: #721d18; font-size: 10px; font-weight: bold; margin: 16px 0 6px; text-transform: uppercase; }
        .items { table-layout: fixed; }
        .items th { background: #8f241d; color: #fff; font-size: 8px; padding: 7px 6px; text-align: left; }
        .items td { border: 1px solid #ead8d5; padding: 8px 6px; }
        .items .number { width: 7%; text-align: center; }
        .items .detail { width: 93%; }
        .bottom { margin-top: 12px; table-layout: fixed; }
        .bottom > tbody > tr > td { width: 50%; }
        .bottom > tbody > tr > td:first-child { padding-right: 8px; }
        .bottom > tbody > tr > td:last-child { padding-left: 8px; }
        .observations { border: 1px solid #e1b7b1; min-height: 90px; padding: 8px 9px; white-space: pre-line; }
        .box-heading { color: #721d18; font-size: 9px; font-weight: bold; margin-bottom: 6px; text-transform: uppercase; }
        .additional { border: 1px solid #e1b7b1; min-height: 90px; padding: 8px 9px; }
        .timbre-space { height: 106px; }
        .footer-note { border-top: 2px solid #b52f25; color: #78716c; font-size: 7px; margin-top: 8px; padding-top: 6px; text-align: center; text-transform: uppercase; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td class="issuer" style="width:66%;">
                <table class="brand">
                    <tr>
                        <td class="logo-cell"><img class="logo" src="{{ $logoDataUri }}" alt="RESMAP"></td>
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
            <td style="width:34%;">
                <div class="document-box">
                    <div class="document-rut">R.U.T.: 76.991.966-K</div>
                    <div class="document-type">RESUMEN INTERNO</div>
                    <div class="document-number">N° {{ str_pad((string) $solicitud->id_solicitud, 8, '0', STR_PAD_LEFT) }}</div>
                    <div class="document-office">RESMAP SPA - LOS ÁNGELES</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="title"><strong>RESUMEN INTERNO</strong><span>DOCUMENTO NO TRIBUTARIO</span></div>

    <table class="information">
        <tr>
            <td>
                <div class="panel">
                    <div class="panel-heading">Información del cliente</div>
                    <table class="data">
                        <tr><td>RUT Cliente</td><td>: {{ $cliente->rut_formateado ?: 'No informado' }}</td></tr>
                        <tr><td>Nombre / Razón Social</td><td>: {{ $cliente->nombreCompleto() ?: 'Consumidor final' }}</td></tr>
                        <tr><td>Giro</td><td>: {{ $cliente->giro ?: 'No informado' }}</td></tr>
                        <tr><td>Dirección</td><td>: {{ $cliente->direccion ?: 'No informada' }}</td></tr>
                        <tr><td>Comuna / Ciudad</td><td>: {{ $cliente->comuna ?: 'No informada' }} / {{ $cliente->ciudad ?: 'No informada' }}</td></tr>
                        <tr><td>Contacto</td><td>: {{ $solicitud->contacto ?: ($cliente->contacto ?: 'No informado') }}</td></tr>
                    </table>
                </div>
            </td>
            <td>
                <div class="panel">
                    <div class="panel-heading">Información del servicio</div>
                    <table class="data">
                        <tr><td>Fecha</td><td>: {{ $solicitud->fecha?->format('d/m/Y H:i') }}</td></tr>
                        <tr><td>Tipo de servicio</td><td>: {{ $solicitud->tipo_servicio }}</td></tr>
                        <tr><td>Estado</td><td>: {{ $solicitud->estado }}</td></tr>
                        <tr><td>Correo</td><td>: {{ $cliente->correo ?: 'No informado' }}</td></tr>
                        <tr><td>Teléfono</td><td>: {{ $cliente->telefono ?: 'No informado' }}</td></tr>
                        <tr><td>Cargo / Área</td><td>: {{ $solicitud->cargo ?: 'No informado' }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <p class="items-title">Detalle del servicio</p>
    <table class="items">
        <thead><tr><th class="number">N°</th><th class="detail">Detalle</th></tr></thead>
        <tbody><tr><td class="number">1</td><td><strong>{{ strtoupper($solicitud->tipo_servicio) }}</strong><br>{{ $solicitud->descripcion_servicio }}</td></tr></tbody>
    </table>

    <table class="bottom">
        <tr>
            <td><div class="observations"><div class="box-heading">Observaciones</div>{{ $solicitud->observaciones ?: 'Sin observaciones.' }}</div></td>
            <td><div class="additional"><div class="box-heading">Información adicional</div>Servicio N° {{ $solicitud->id_solicitud }}<br>Registro interno RESMAP SPA.</div></td>
        </tr>
    </table>
    <table class="bottom"><tr><td><div class="timbre-space"></div></td><td></td></tr></table>
    <div class="footer-note">Documento interno no tributario · Uso interno RESMAP · {{ $solicitud->fecha?->format('d/m/Y H:i') }}</div>
</body>
</html>

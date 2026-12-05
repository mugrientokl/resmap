<table class="issuer-layout">
    <tr>
        <td class="issuer-identity" style="width: 66%;">
            <table class="issuer-brand">
                <tr>
                    <td class="logo-cell">@if($logoDataUri)<img class="issuer-logo" src="{{ $logoDataUri }}" alt="RESMAP">@endif</td>
                    <td><div class="issuer-name">RESMAP SPA</div><div class="issuer-tagline">Repuestos y servicios para maquinaria pesada</div></td>
                </tr>
            </table>
            <table class="issuer-data">
                <tr><td class="issuer-label">RUT Emisor</td><td>: 76.991.966-K</td></tr>
                <tr><td class="issuer-label">Razón Social</td><td>: RESMAP SPA</td></tr>
                <tr><td class="issuer-label">Giro</td><td>: Venta de repuestos y servicios eléctricos en terreno</td></tr>
                <tr><td class="issuer-label">Dirección</td><td>: Av. Gabriela Mistral 1255, Bodega 48 · Los Ángeles</td></tr>
                <tr><td class="issuer-label">Teléfono</td><td>: +56 9 7647 7124</td></tr>
                <tr><td class="issuer-label">Correo</td><td>: resmap.la@gmail.com</td></tr>
            </table>
        </td>
        <td style="width: 34%;">
            <div class="document-box">
                <div class="document-rut">R.U.T.: 76.991.966-K</div>
                <div class="document-type">{{ $tipoDocumentoResumen }}</div>
                <div class="document-number">N° {{ str_pad((string) $numeroDocumento, 8, '0', STR_PAD_LEFT) }}</div>
                <div class="document-office">RESMAP SPA - LOS ÁNGELES</div>
            </div>
        </td>
    </tr>
</table>
<div class="document-title">
    <strong>{{ $tipoDocumentoResumen }}</strong>
    <span>RESUMEN INTERNO NO TRIBUTARIO</span>
</div>

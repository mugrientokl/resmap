<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }} interna #{{ $numero }}</title>
    @include('reportes.documento-pdf-estilos')
</head>
<body>
    @include('reportes.documento-pdf-encabezado', [
        'tipoDocumentoResumen' => $titulo,
        'numeroDocumento' => $numero,
        'logoDataUri' => $logo,
    ])

    <table class="information-layout">
        <tr>
            <td>
                <div class="information-panel">
                    <div class="panel-heading">Información del cliente</div>
                    <table class="information-table">
                        <tr><td>RUT Cliente</td><td>: {{ $cliente['rut'] ?? 'No informado' }}</td></tr>
                        <tr><td>Nombre / Razón Social</td><td>: {{ $cliente['razon_social'] ?? $cliente['nombre'] ?? 'No informado' }}</td></tr>
                        <tr><td>Giro</td><td>: {{ $cliente['giro'] ?? 'No informado' }}</td></tr>
                        <tr><td>Dirección</td><td>: {{ $cliente['direccion'] ?? 'No informada' }}</td></tr>
                        <tr><td>Comuna / Ciudad</td><td>: {{ $cliente['comuna'] ?? 'No informada' }} / {{ $cliente['ciudad'] ?? 'No informada' }}</td></tr>
                        <tr><td>Contacto</td><td>: {{ $cliente['contacto'] ?? 'No informado' }}</td></tr>
                    </table>
                </div>
            </td>
            <td>
                <div class="information-panel">
                    <div class="panel-heading">Información del documento</div>
                    <table class="information-table">
                        <tr><td>Fecha</td><td>: {{ $fecha->format('d/m/Y H:i') }}</td></tr>
                        <tr><td>{{ $titulo === 'Guía de despacho' ? 'Tipo de traslado' : 'Motivo' }}</td><td>: {{ $referencia }}</td></tr>
                        @if($estado === 'anulada')<tr><td>Estado</td><td>: ANULADA</td></tr>@endif
                        @if(!empty($datosResumen['forma_pago']))<tr><td>Forma de pago</td><td>: {{ $datosResumen['forma_pago'] }}</td></tr>@endif
                        <tr><td>Correo</td><td>: {{ $cliente['correo'] ?? 'No informado' }}</td></tr>
                        <tr><td>Teléfono</td><td>: {{ $cliente['telefono'] ?? 'No informado' }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <p class="items-title">Detalle de productos</p>
    <table class="items">
        <thead><tr><th class="number">N°</th><th class="description">Detalle</th><th class="quantity">Cantidad</th><th class="unit-price">Precio unitario (CLP)</th><th class="subtotal">Subtotal (CLP)</th></tr></thead>
        <tbody>
        @foreach($detalles as $indice => $detalle)
            <tr>
                <td class="number">{{ $indice + 1 }}</td>
                <td>@if(!empty($detalle->codigo))<div class="item-meta">Código: {{ $detalle->codigo }}</div>@endif<div class="item-name">{{ $detalle->descripcion }}</div></td>
                <td class="quantity">{{ $detalle->cantidad }}</td>
                <td class="unit-price">$ {{ number_format((float) $detalle->precio_unitario, 0, ',', '.') }}</td>
                <td class="subtotal">$ {{ number_format((float) $detalle->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if($titulo === 'Nota de crédito')<p>El detalle corresponde al documento de referencia; los importes siguientes corresponden a esta nota.</p>@endif

    <table class="summary-layout">
        <tr>
            <td>
                <div class="observations">
                    <div class="box-heading">Observaciones</div>
                    @if($titulo === 'Nota de crédito')<div><strong>Folio:</strong> {{ $folioReferencia }}</div>@endif
                    @if($texto)<div class="observation-text">{{ $texto }}</div>@elseif($titulo !== 'Nota de crédito')<div class="observation-text">Sin observaciones.</div>@endif
                    @if(!empty($datosResumen['numero_oc']))<p><strong>Orden de compra:</strong> {{ $datosResumen['numero_oc'] }}</p>@endif
                </div>
            </td>
            <td>
                <table class="totals">
                    <tr><td>Neto</td><td>$ {{ number_format((float) $neto, 0, ',', '.') }}</td></tr>
                    <tr><td>IVA 19%</td><td>$ {{ number_format((float) $iva, 0, ',', '.') }}</td></tr>
                    @if(round((float) $total - (float) $neto - (float) $iva, 2) > 0)
                        <tr><td>Otros cargos</td><td>$ {{ number_format((float) $total - (float) $neto - (float) $iva, 0, ',', '.') }}</td></tr>
                    @endif
                    <tr class="grand-total"><td>Total</td><td>$ {{ number_format((float) $total, 0, ',', '.') }}</td></tr>
                </table>
                <div class="totals-note">Valores en pesos chilenos.</div>
            </td>
        </tr>
    </table>
    @if(!empty($datosResumen['giro_emisor']))
        <table class="bottom-layout"><tr><td></td><td><div class="additional-information">
            <div class="box-heading">Información adicional</div>
            <p>Actividad del emisor: {{ $datosResumen['giro_emisor'] }}</p>
            <p>Tipo de venta: Del giro · Tipo de compra: Del giro</p>
        </div></td></tr></table>
    @endif
    <div class="footer-note">Documento interno no tributario · Uso interno RESMAP · {{ $fecha->format('d/m/Y H:i') }}</div>
</body>
</html>

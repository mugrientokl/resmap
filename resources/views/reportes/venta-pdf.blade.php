<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $venta->tipo_documento === 'Factura Electrónica' ? 'Factura electrónica' : 'Resumen interno' }} #{{ $venta->id_venta }}</title>
    @include('reportes.documento-pdf-estilos')
</head>
<body>
    @if($imprimir ?? false)
        <button type="button" class="action-print" onclick="window.print()">Imprimir resumen</button>
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
    @php
        $version = $venta->cotizacionVersion;
        $datosResumen = $venta->datos_resumen ?? [];
        $esCredito = in_array($venta->estado_pago, ['pendiente', 'credito_autorizado', 'credito_parcial'], true);
        $nombreClienteResumen = trim(($datosResumen['nombre'] ?? $cliente?->nombreCompleto() ?? '').' '.($datosResumen['apellido'] ?? ''));
        $observaciones = $venta->solicitudServicio?->observaciones;
        $esFacturaGuias = !empty($datosResumen['guias_referencia']);
        $origen = $esFacturaGuias
            ? 'Facturación de guías de despacho'
            : ($version
            ? 'Cotización #'.$version->cotizacion->solicitud_id.' · Versión '.$version->numero_version
            : ($venta->solicitudServicio
                ? 'Servicio #'.$venta->solicitudServicio->id_solicitud
                : 'Venta en punto de venta (POS)'));
        $tipoDocumentoResumen = $venta->tipo_documento === 'Factura Electrónica'
            ? 'FACTURA ELECTRÓNICA'
            : 'RESUMEN INTERNO';
    @endphp

    @include('reportes.documento-pdf-encabezado', ['numeroDocumento' => $venta->id_venta])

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
                        <tr><td>Forma de pago</td><td>: {{ $esFacturaGuias ? 'Crédito' : ($datosResumen['forma_pago'] ?? ($venta->estado_pago === 'pagado' ? 'Contado' : 'Crédito')) }}</td></tr>
                        @unless($esFacturaGuias)<tr><td>Medio de pago</td><td>: {{ $venta->estado_pago === 'pagado' ? $venta->medio_pago : 'Pendiente de pago' }}</td></tr>@endunless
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
                    @foreach($datosResumen['guias_referencia'] ?? [] as $guiaReferencia)
                        <p>Ref. guía de despacho N.º {{ $guiaReferencia['numero'] }} · {{ $guiaReferencia['fecha'] }}</p>
                    @endforeach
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

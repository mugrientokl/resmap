@extends('layouts.app')

@if($errors->has('detalles_productos'))
    @push('flash-notifications')
        <div class="pointer-events-auto flex items-start gap-4 rounded-r-xl border-l-[6px] border-red-600 bg-red-50 p-5 text-red-950 shadow-xl ring-1 ring-red-200" role="alert" data-auto-dismiss>
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white text-2xl font-black shadow-sm" aria-hidden="true">!</span>
            <div class="min-w-0 flex-1">
                <p class="text-base font-black">No se pudo completar</p>
                @foreach($errors->get('detalles_productos') as $error)
                    <p class="mt-1 wrap-break-word text-sm leading-6">{{ $error }}</p>
                @endforeach
            </div>
            <button type="button" class="-mr-2 -mt-2 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xl font-bold opacity-70 transition hover:bg-black/5 hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-current" aria-label="Cerrar notificación" data-dismiss-notification>×</button>
        </div>
    @endpush
@endif

@section('content')
<style>
    .cotizacion-resumen-panel,
    .cotizacion-version-panel,
    .solicitud-detalle-panel {
        border: 1px solid rgba(192, 106, 96, .28) !important;
        background: linear-gradient(135deg, rgba(255, 255, 255, .72), rgba(255, 239, 236, .58)) !important;
        -webkit-backdrop-filter: blur(18px) saturate(125%) !important;
        backdrop-filter: blur(18px) saturate(125%) !important;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .82);
    }
    .cotizacion-resumen-panel,
    .cotizacion-version-panel {
        background: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
        box-shadow: none !important;
    }
    .cotizacion-resumen-panel input,
    .cotizacion-resumen-panel select,
    .cotizacion-resumen-panel textarea {
        background: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
        box-shadow: none;
    }
    .resumen-custom-control {
        position: relative;
    }
    .resumen-native-select {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }
    .resumen-select-trigger {
        display: flex;
        width: 100%;
        min-height: 42px;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: .25rem;
        padding: .5rem;
        border: 1px solid #d9aaa3;
        border-radius: .375rem;
        background: transparent;
        color: #241817;
        text-align: left;
    }
    .resumen-select-trigger svg {
        width: 16px;
        height: 16px;
        flex: none;
        fill: none;
        stroke: #721d18;
        stroke-width: 2;
    }
    .resumen-select-menu {
        position: absolute;
        z-index: 9999;
        top: calc(100% + 6px);
        right: 0;
        width: 100%;
        min-width: 11rem;
        max-height: 260px;
        overflow-y: auto;
        padding: 6px;
        border: 1px solid rgba(192,106,96,.32);
        border-radius: 10px;
        background: rgba(255,250,248,.94);
        box-shadow: 0 14px 34px rgba(72,28,24,.22);
        -webkit-backdrop-filter: blur(18px) saturate(125%);
        backdrop-filter: blur(18px) saturate(125%);
    }
    .resumen-select-menu[hidden] { display: none; }
    .resumen-zona-bloqueada {
        cursor: not-allowed;
        border-color: #d1d5db !important;
        background: #e5e7eb !important;
        color: #6b7280 !important;
        opacity: 1;
    }
    .resumen-select-menu button {
        display: block;
        width: 100%;
        padding: 9px 10px;
        border: 0;
        border-radius: 7px;
        background: transparent;
        text-align: left;
    }
    .resumen-select-menu button:hover,
    .resumen-select-menu button[aria-selected="true"] {
        background: rgba(181,47,37,.16);
        color: #721d18;
        font-weight: 800;
    }
</style>
@php
    $esServicio = $solicitud->tipo_solicitud === 'servicio';
    $ultimaVersion = $solicitud->cotizacion?->versiones->sortByDesc('numero_version')->first();
    $venta = $ultimaVersion?->venta ?? $solicitud->venta;
    $ventaCompleta = $venta && $venta->estado_venta === 'confirmada' && $venta->stock_descontado_at;
    $ordenesCompra = $solicitud->cotizacion?->versiones->flatMap->ordenesCompra ?? collect();
    $itemsEdicion = $ultimaVersion
        ? $ultimaVersion->detalles->map(fn ($item) => ['id_producto' => $item->producto_id, 'nombre' => $item->nombre_producto, 'cantidad' => $item->cantidad])
        : $productos->map(fn ($item) => ['id_producto' => $item['producto']?->id_producto, 'nombre' => $item['producto']?->nombre ?? 'Producto no encontrado', 'cantidad' => $item['cantidad']]);
    if (is_array(old('items'))) {
        $productosPorId = $productosDisponibles->keyBy('id_producto');
        $itemsEdicion = collect(old('items'))->map(fn ($item) => [
            'id_producto' => $item['id_producto'] ?? '',
            'nombre' => $productosPorId->get($item['id_producto'] ?? '')?->nombre ?? 'Producto no encontrado',
            'cantidad' => $item['cantidad'] ?? 1,
        ])->values();
    }
    $datosResumen = $venta?->datos_resumen ?? [];
    $tipoClienteResumen = $venta?->snapshotDatosCliente()['tipo_cliente']
        ?? $solicitud->snapshotDatosCliente()['tipo_cliente']
        ?? null;
    $zonaResumenUnica = count($zonasAtencion) === 1 ? $zonasAtencion[0] : null;
    $documentoResumen = old('tipo_documento', $tipoClienteResumen === 'Empresa'
        ? 'Factura Electrónica'
        : ($tipoClienteResumen === 'Persona' ? 'Boleta Electrónica' : ($venta?->tipo_documento ?? 'Boleta Electrónica')));
    $datosProductosCotizacion = $productosDisponibles->map(fn ($p) => ['id' => $p->id_producto, 'nombre' => $p->nombre, 'codigo' => $p->codigo_origen ?: $p->codigo_barra, 'stock' => (int) $p->stock, 'disponible' => $p->stock_disponible])->values();
    $otrosErrores = collect($errors->getMessages())->except('detalles_productos')->flatten();
    $estiloEstado = match ($solicitud->estado_comercial['estado']) {
        'completada' => 'border-green-500 bg-green-50 text-green-900',
        'cerrada' => 'border-red-500 bg-red-50 text-red-900',
        'servicio' => match ($solicitud->estado) {
            'Finalizado y pagado', 'Entregado y completado' => 'border-green-500 bg-green-50 text-green-900',
            'Finalizado pendiente de pago' => 'border-amber-500 bg-amber-50 text-amber-900',
            'Rechazado' => 'border-red-500 bg-red-50 text-red-900',
            default => 'border-amber-500 bg-amber-50 text-amber-900',
        },
        default => 'border-amber-500 bg-amber-50 text-amber-900',
    };
@endphp
<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('solicitudes.index') }}" class="rounded-md bg-[#b52f25] px-4 py-2 text-sm font-bold text-white shadow-sm hover:bg-[#8f241d]">Volver a cotizaciones / servicios</a>
        @unless($esServicio)
            <a href="{{ route('solicitudes.seguimiento', $solicitud->id_solicitud) }}" class="rounded-md border border-[#b52f25] px-5 py-3 text-sm font-bold text-[#9f2f25] shadow-sm hover:bg-[#f7e8e6]">Ver seguimiento completo</a>
        @endunless
    </div>
    @if($otrosErrores->isNotEmpty())
        <div class="mt-5 rounded-lg border-l-4 border-red-600 bg-red-50 p-4 text-sm text-red-800" role="alert">
            <p class="font-bold">No se pudo completar la acción:</p>
            <ul class="mt-1 list-disc pl-5">@foreach($otrosErrores as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(260px,0.72fr)_minmax(0,1.6fr)]">
        <section class="solicitud-detalle-panel resmap-glass rounded-xl border shadow-sm">
            <header class="rounded-t-xl border-b border-[#ead8d5]/70 p-6">
                <p class="text-xs font-black uppercase tracking-wider text-[#b52f25]">{{ $esServicio ? 'Servicio' : 'Cotización' }} #{{ $solicitud->id_solicitud }}</p>
                <h1 class="mt-2 text-3xl font-black">Detalle {{ $esServicio ? 'del servicio' : 'de la cotización' }}</h1>
                <p class="mt-2 text-sm text-gray-500">Recibida el {{ $solicitud->fecha?->format('d/m/Y H:i') }}</p>
                <div class="mt-5 rounded-lg border-l-4 {{ $estiloEstado }} p-4">
                    <p class="font-black">{{ $solicitud->estado_comercial['titulo'] }}</p>
                    <p class="mt-1 text-sm">{{ $solicitud->estado_comercial['detalle'] }}</p>
                </div>
            </header>
            @if($solicitud->snapshotDatosCliente() === [] && $solicitud->cliente)
                <p class="px-6 pt-5 text-sm text-gray-600">Esta solicitud no tiene datos históricos del cliente; se muestran sus datos actuales.</p>
            @endif
            <dl class="space-y-4 p-6 text-sm">
                @php
                    $datosSolicitud = is_array($solicitud->datos_cliente) ? $solicitud->datos_cliente : [];
                    $tipoCliente = $datosSolicitud['tipo_cliente'] ?? 'No informado';
                    $nombreCliente = $datosSolicitud['nombre'] ?? $cliente->nombre;
                    $apellidoCliente = $datosSolicitud['apellido'] ?? $cliente->apellido;
                    $direccionCliente = $datosSolicitud['direccion'] ?? $cliente->direccion;
                    $regionCliente = $datosSolicitud['region'] ?? $cliente->region;
                    $comunaCliente = $datosSolicitud['comuna'] ?? $cliente->comuna;
                    $ciudadCliente = $datosSolicitud['ciudad'] ?? $cliente->ciudad;
                    $giroCliente = $datosSolicitud['giro'] ?? $cliente->giro;
                @endphp
                <div><dt class="font-bold">Tipo de cliente</dt><dd>{{ $tipoCliente }}</dd></div>
                <div><dt class="font-bold">{{ $tipoCliente === 'Empresa' ? 'Razón social' : 'Nombre' }}</dt><dd>{{ $nombreCliente ?: 'No informado' }}</dd></div>
                @if($tipoCliente === 'Persona')
                    <div><dt class="font-bold">Apellido(s)</dt><dd>{{ $apellidoCliente ?: 'No informado' }}</dd></div>
                @endif
                @if($tipoCliente !== 'Persona')
                    <div><dt class="font-bold">Giro</dt><dd>{{ $giroCliente ?: 'No informado' }}</dd></div>
                    <div><dt class="font-bold">{{ $tipoCliente === 'Empresa' ? 'RUT' : 'RUT / RUN' }}</dt><dd>{{ $cliente->rut_formateado ?: 'No informado' }}</dd></div>
                    <div><dt class="font-bold">Contacto</dt><dd>{{ $solicitud->contacto ?: ($datosSolicitud['contacto'] ?? ($cliente->contacto ?: 'No informado')) }}</dd></div>
                    <div><dt class="font-bold">Cargo o área</dt><dd>{{ $solicitud->cargo ?: 'No informado' }}</dd></div>
                    <div><dt class="font-bold">Dirección</dt><dd>{{ $direccionCliente ?: 'No informada' }}</dd></div>
                @endif
                <div><dt class="font-bold">Correo electrónico</dt><dd>{{ $datosSolicitud['correo'] ?? ($cliente->correo ?: 'No informado') }}</dd></div>
                <div><dt class="font-bold">Teléfono</dt><dd>{{ $datosSolicitud['telefono'] ?? ($cliente->telefono ?: 'No informado') }}</dd></div>
                <div><dt class="font-bold">Comuna</dt><dd>{{ $comunaCliente ?: 'No informada' }}</dd></div>
                <div><dt class="font-bold">Ciudad</dt><dd>{{ $ciudadCliente ?: 'No informada' }}</dd></div>
                <div><dt class="font-bold">Región</dt><dd>{{ $regionCliente ?: 'No informada' }}</dd></div>
            </dl>
        </section>
        <section class="solicitud-detalle-panel resmap-glass min-w-0 rounded-xl border p-6 shadow-sm">
            @if($esServicio)
                <h2 class="text-xl font-black">{{ $solicitud->tipo_servicio }}</h2>
                <p class="mt-5 whitespace-pre-line border-l-4 border-[#b52f25] bg-[#f7e8e6] p-4">{{ $solicitud->descripcion_servicio }}</p>
                @php
                    $transicionesPermitidas = [
                        'Pendiente' => ['En proceso', 'Rechazado'],
                        'En proceso' => ['Finalizado y pagado', 'Finalizado pendiente de pago'],
                        'Pagado - pendiente de entrega' => ['Finalizado y pagado'],
                        'Entregado - pago pendiente' => ['Finalizado pendiente de pago'],
                        'Finalizado y pagado' => [],
                        'Finalizado pendiente de pago' => [],
                        'Entregado y completado' => [],
                        'Rechazado' => [],
                    ][$solicitud->estado] ?? [];
                @endphp
                @if($transicionesPermitidas && auth()->user()->tienePermiso('cotizaciones.editar'))
                    <form method="POST" action="{{ route('solicitudes.estado', $solicitud->id_solicitud) }}" class="mt-6 border-t pt-6" data-unsaved-changes data-confirm-message="¿Confirmas guardar el nuevo estado de este servicio?">
                        @csrf @method('PATCH')
                        <label class="block text-sm font-bold">Siguiente estado
                            <select name="estado" class="mt-2 w-full border p-3" data-estado-servicio>@foreach($transicionesPermitidas as $estadoPermitido)<option value="{{ $estadoPermitido }}">{{ $estadoPermitido === 'En proceso' ? 'Aceptar y comenzar proceso' : $estadoPermitido }}</option>@endforeach</select>
                        </label>
                        <label class="mt-4 block text-sm font-bold">Observaciones<textarea name="observaciones" rows="3" class="mt-2 w-full border p-3">{{ $solicitud->observaciones }}</textarea></label>
                        <button class="mt-4 rounded-md bg-[#b52f25] px-5 py-3 font-bold text-white shadow-sm hover:bg-[#8f241d]">Guardar estado</button>
                    </form>
                @endif
                @if(auth()->user()->tienePermiso('cotizaciones.editar') && auth()->user()->tienePermiso('ventas.crear') && ! $solicitud->venta_id && in_array($solicitud->estado, ['Finalizado y pagado', 'Finalizado pendiente de pago'], true))
                    <form method="POST" action="{{ route('solicitudes.registrar-servicio', $solicitud->id_solicitud) }}" class="mt-6 space-y-4 border-t pt-6" data-unsaved-changes data-confirm-message="¿Registrar el servicio como venta y descontar los repuestos seleccionados?">
                        @csrf
                        <h3 class="text-lg font-black">Registrar servicio completado</h3>
                        <p class="text-sm text-gray-600">El total será el precio del servicio más los repuestos. {{ $solicitud->estado === 'Finalizado y pagado' ? 'La venta quedará pagada.' : 'La venta quedará con pago pendiente.' }}</p>
                        <label class="block text-sm font-bold">Detalle del servicio
                            <input name="detalle_servicio" required maxlength="255" value="{{ old('detalle_servicio', $solicitud->tipo_servicio.' - '.\Illuminate\Support\Str::limit($solicitud->descripcion_servicio, 220)) }}" class="mt-1 block w-full rounded-md border p-2">
                        </label>
                        <label class="block text-sm font-bold">Precio del servicio (IVA incluido)
                            <input name="precio_servicio" type="number" min="0" max="99999999.99" step="0.01" required value="{{ old('precio_servicio') }}" class="mt-1 block w-full rounded-md border p-2">
                        </label>
                        <label class="{{ $solicitud->estado === 'Finalizado pendiente de pago' ? 'hidden ' : '' }}block text-sm font-bold">Medio de pago
                            <select name="medio_pago" @if($solicitud->estado === 'Finalizado y pagado') required @else disabled @endif class="mt-1 block w-full rounded-md border p-2">
                                <option value="">Selecciona un medio de pago</option>
                                @foreach(['Efectivo', 'Transferencia', 'Tarjeta', 'Otro'] as $medio)
                                    <option value="{{ $medio }}" @selected(old('medio_pago') === $medio)>{{ $medio }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-bold">Observaciones finales
                            <textarea name="observaciones" maxlength="2000" rows="3" class="mt-1 block w-full rounded-md border p-2">{{ old('observaciones', $solicitud->observaciones) }}</textarea>
                        </label>
                        <h4 class="font-black">Repuestos opcionales</h4>
                        <div id="repuestos-servicio" class="space-y-2">
                            @foreach(old('repuestos', []) as $indice => $repuesto)
                                @php($repuestoSeleccionado = $productosDisponibles->firstWhere('id_producto', (int) ($repuesto['id_producto'] ?? 0)))
                                <div class="flex flex-wrap items-start gap-2" data-repuesto data-index="{{ $indice }}">
                                    <div class="relative min-w-48 flex-1" data-servicio-product-picker>
                                        <input type="search" value="{{ $repuestoSeleccionado ? $repuestoSeleccionado->nombre.' · '.($repuestoSeleccionado->codigo_origen ?: $repuestoSeleccionado->codigo_barra) : '' }}" placeholder="Buscar nombre o código del repuesto" autocomplete="off" aria-autocomplete="list" aria-expanded="false" class="w-full rounded-md border border-[#d9aaa3] p-2">
                                        <input type="hidden" name="repuestos[{{ $indice }}][id_producto]" value="{{ $repuesto['id_producto'] ?? '' }}" required>
                                        <div data-servicio-product-options role="listbox" hidden class="absolute left-0 top-full z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-[#d9aaa3] bg-[#fffaf8] p-1 shadow-lg"></div>
                                    </div>
                                    <input type="number" name="repuestos[{{ $indice }}][cantidad]" value="{{ $repuesto['cantidad'] ?? 1 }}" min="1" max="99999" required class="w-24 border p-2" aria-label="Cantidad">
                                    <button type="button" data-quitar-repuesto class="inline-flex h-10 w-10 items-center justify-center rounded-md text-[#9f2f25] hover:bg-[#f7e8e6]" aria-label="Quitar repuesto" title="Quitar repuesto">
                                        <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                        <template id="nuevo-repuesto-servicio">
                            <div class="flex flex-wrap items-start gap-2" data-repuesto data-index="__INDEX__">
                                <div class="relative min-w-48 flex-1" data-servicio-product-picker>
                                    <input type="search" placeholder="Buscar nombre o código del repuesto" autocomplete="off" aria-autocomplete="list" aria-expanded="false" class="w-full rounded-md border border-[#d9aaa3] p-2">
                                    <input type="hidden" name="repuestos[__INDEX__][id_producto]" required>
                                    <div data-servicio-product-options role="listbox" hidden class="absolute left-0 top-full z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-[#d9aaa3] bg-[#fffaf8] p-1 shadow-lg"></div>
                                </div>
                                <input type="number" name="repuestos[__INDEX__][cantidad]" value="1" min="1" max="99999" required class="w-24 border p-2" aria-label="Cantidad">
                                <button type="button" data-quitar-repuesto class="inline-flex h-10 w-10 items-center justify-center rounded-md text-[#9f2f25] hover:bg-[#f7e8e6]" aria-label="Quitar repuesto" title="Quitar repuesto">
                                    <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                                </button>
                            </div>
                        </template>
                        <button type="button" id="agregar-repuesto-servicio" class="block rounded-md border border-[#b52f25] px-4 py-2 font-bold text-[#9f2f25] shadow-sm hover:bg-[#f7e8e6]">+ Agregar repuesto</button>
                        <button class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white shadow-sm hover:bg-[#8f241d]">Registrar servicio y venta</button>
                    </form>
                @endif
            @else
                <h2 class="text-xl font-black">Cotización y venta</h2>
                <p class="mt-2 text-sm text-gray-600">El stock se reserva durante la cotización y se descuenta al convertirla en venta.</p>
                @if($solicitud->cotizacion?->comentarios_cliente)
                    <p class="mt-4 whitespace-pre-line border-l-4 border-amber-500 bg-amber-50 p-3 text-sm"><strong>Última respuesta registrada:</strong> {{ $solicitud->cotizacion->comentarios_cliente }}</p>
                @endif
                @foreach($solicitud->cotizacion?->versiones->sortByDesc('numero_version') ?? [] as $version)
                    @php($versionReemplazada = $version->estado === 'reemplazada' || $version->numero_version < $solicitud->cotizacion->ultima_version)
                    <div class="cotizacion-version-panel mt-3 rounded-lg border p-3 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span>Versión {{ $version->numero_version }} · {{ $versionReemplazada ? 'Reemplazada' : ucfirst(str_replace('_', ' ', $version->estado)) }} · ${{ number_format($version->total, 0, ',', '.') }} ·
                                @if($versionReemplazada)
                                    <strong class="text-red-700">Invalidada por nueva versión</strong>
                                @else
                                    válida hasta {{ $version->vigente_hasta?->format('d/m/Y H:i') }}
                                @endif
                            </span>
                            <div class="flex flex-col gap-3">
                                @if($versionReemplazada)
                                    <a class="inline-block rounded-md border border-[#b52f25] px-4 py-2 font-bold text-[#9f2f25] shadow-sm hover:bg-[#f7e8e6]" href="{{ route('cotizaciones.pdf', $version->id_version) }}">Descargar PDF histórico</a>
                                @else
                                    <a class="inline-block rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white shadow-sm hover:bg-[#8f241d]" href="{{ route('cotizaciones.pdf', $version->id_version) }}">Descargar cotización PDF</a>
                                @endif
                                @if($version->venta && $version->venta->estado_venta === 'confirmada' && $version->venta->stock_descontado_at && ($version->venta->resumen_interno_pdf !== null || ! empty($version->venta->datos_resumen)))
                                    <a class="inline-block rounded-md {{ $versionReemplazada ? 'border border-[#b52f25] text-[#9f2f25] hover:bg-[#f7e8e6]' : 'bg-[#b52f25] text-white hover:bg-[#8f241d]' }} px-4 py-2 font-bold shadow-sm" href="{{ route('ventas.resumen-interno', $version->venta->id_venta) }}">Descargar resumen interno PDF</a>
                                @endif
                                @if(! $versionReemplazada && $version->estado === 'borrador' && auth()->user()->tienePermiso('cotizaciones.editar'))
                                    <form method="POST" action="{{ route('cotizaciones.enviar', $version->id_version) }}" data-confirm-message="¿Enviar esta cotización al cliente?">@csrf<button class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white shadow-sm hover:bg-[#8f241d]">Enviar al cliente</button></form>
                                @endif
                            </div>
                        </div>
                        <ul class="mt-2 list-disc pl-5 text-gray-600">
                            @foreach($version->detalles as $detalle)
                                <li>{{ $detalle->nombre_producto }} · {{ $detalle->cantidad }} × ${{ number_format($detalle->precio_unitario, 0, ',', '.') }}</li>
                            @endforeach
                        </ul>
                        @if($version->enviada_at)
                            @php($estadosEnvio = $version->estadosEnvio(! $versionReemplazada))
                            <div class="mt-2 text-xs text-gray-600" data-estado-envio data-envio-url="{{ route('cotizaciones.estado-envio', $version->id_version) }}" data-envio-pendiente="{{ $estadosEnvio['pendiente'] ? '1' : '0' }}">
                                <p role="status" aria-live="polite">
                                    Correo: <span data-envio-correo>{{ str_replace('_', ' ', $estadosEnvio['email_estado']) }}</span> ·
                                    WhatsApp: <span data-envio-whatsapp>{{ str_replace('_', ' ', $estadosEnvio['whatsapp_estado']) }}</span>
                                    <span data-envio-aviso>{{ $estadosEnvio['pendiente'] ? '· Consultando estado automáticamente, sin recargar la página' : '' }}</span>
                                </p>
                                <button type="button" data-envio-consultar hidden class="mt-2 font-bold text-[#9f2f25] underline">Consultar estado de envío</button>
                            </div>
                        @endif
                    </div>
                @endforeach

                @if(auth()->user()->tienePermiso('cotizaciones.crear') && (! $solicitud->cotizacion || in_array($solicitud->cotizacion->estado, ['pendiente_revision', 'borrador', 'cambios_solicitados', 'vencida'], true) || ($solicitud->cotizacion->estado === 'enviada' && in_array('fallido', [$ultimaVersion?->email_estado, $ultimaVersion?->whatsapp_estado], true))))
                    <form method="POST" action="{{ route('solicitudes.cotizacion.crear', $solicitud->id_solicitud) }}" class="mt-6 space-y-3 border-t pt-5" data-unsaved-changes data-confirm-message="Se reservarán las unidades de esta versión. ¿Continuar?">
                        @csrf
                        <input type="hidden" name="items_edicion" value="1">
                        <h3 class="font-black">Preparar cotización</h3>
                        <p class="text-sm text-gray-600">Ajusta cantidades, elimina o agrega repuestos antes de crear la versión. Si un envío falló, puedes crear y enviar una nueva versión.</p>
                        <div id="items-cotizacion" class="space-y-2">
                            @foreach($itemsEdicion as $indice => $item)
                                <div class="flex flex-wrap items-center gap-2" data-item>
                                    <input type="hidden" name="items[{{ $indice }}][id_producto]" value="{{ $item['id_producto'] }}" data-producto-id>
                                    <span class="min-w-40 flex-1 text-sm">{{ $item['nombre'] }}</span>
                                    <div class="relative">
                                        <input type="number" name="items[{{ $indice }}][cantidad]" value="{{ $item['cantidad'] }}" min="1" max="99999" required data-cantidad class="w-24 border p-2" aria-label="Cantidad de {{ $item['nombre'] }}">
                                        <p data-stock-mensaje role="status" class="absolute left-0 top-full z-20 hidden whitespace-nowrap rounded border border-amber-400 bg-amber-50 px-3 py-2 text-sm text-amber-900 shadow-lg"></p>
                                    </div>
                                    <button type="button" data-quitar class="rounded-md border border-[#d9aaa3] px-3 py-2 text-sm font-bold text-[#9f2f25] hover:bg-[#f7e8e6]">Quitar</button>
                                    <p data-stock-info class="w-full text-sm text-gray-600"></p>
                                </div>
                            @endforeach
                        </div>
                        <template id="nuevo-item">
                            <div class="flex flex-wrap items-center gap-2" data-item>
                                <div class="relative min-w-40 flex-1">
                                    <input type="search" data-buscar-producto required autocomplete="off" placeholder="Escribe el nombre o código del repuesto" aria-label="Buscar repuesto" aria-autocomplete="list" aria-expanded="false" class="w-full border p-2">
                                    <input type="hidden" name="items[__INDEX__][id_producto]" data-producto-id>
                                    <div data-opciones class="absolute z-10 hidden max-h-56 w-full overflow-y-auto rounded-lg border bg-white shadow-lg"></div>
                                </div>
                                <div class="relative">
                                    <input type="number" name="items[__INDEX__][cantidad]" value="1" min="1" max="99999" required data-cantidad class="w-24 border p-2" aria-label="Cantidad">
                                    <p data-stock-mensaje role="status" class="absolute left-0 top-full z-20 hidden whitespace-nowrap rounded border border-amber-400 bg-amber-50 px-3 py-2 text-sm text-amber-900 shadow-lg"></p>
                                </div>
                                <button type="button" data-quitar class="rounded-md border border-[#d9aaa3] px-3 py-2 text-sm font-bold text-[#9f2f25] hover:bg-[#f7e8e6]">Quitar</button>
                                <p data-stock-info class="w-full text-sm text-gray-600"></p>
                            </div>
                        </template>
                        <script type="application/json" id="productos-cotizacion">@json($datosProductosCotizacion)</script>
                        <button type="button" id="agregar-item" class="block rounded-md border border-[#b52f25] px-4 py-2 font-bold text-[#9f2f25] shadow-sm hover:bg-[#f7e8e6]">+ Agregar repuesto</button>
                        <button class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white shadow-sm hover:bg-[#8f241d]">{{ $ultimaVersion ? 'Crear nueva versión' : 'Crear cotización' }}</button>
                    </form>
                @endif

                @if(auth()->user()->tienePermiso('cotizaciones.editar') && $ultimaVersion?->estado === 'enviada' && $solicitud->cotizacion?->estado === 'enviada')
                    <form method="POST" action="{{ route('cotizaciones.respuesta-interna', $ultimaVersion->id_version) }}" class="mt-6 space-y-3 border-t pt-5" data-unsaved-changes data-confirm-message="¿Registrar esta respuesta comunicada por el cliente?">
                        @csrf
                        <h3 class="font-black">Registrar respuesta del cliente</h3>
                        <label class="block text-sm font-bold">Respuesta
                            <select name="decision" required class="mt-1 block w-full border p-2">
                                <option value="">Seleccionar</option>
                                <option value="aceptada">Aceptada</option>
                                <option value="rechazada">Rechazada o cancelada</option>
                                <option value="cambios_solicitados">Solicita cambios</option>
                            </select>
                        </label>
                        <label class="block text-sm font-bold">Comentarios<textarea name="comentarios" maxlength="2000" rows="3" class="mt-1 block w-full border p-2">{{ old('comentarios') }}</textarea></label>
                        <button class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white shadow-sm hover:bg-[#8f241d]">Registrar respuesta</button>
                    </form>
                @endif
                @if(auth()->user()->tienePermiso('cotizaciones.editar') && auth()->user()->tienePermiso('ventas.crear') && $ultimaVersion?->estado === 'aceptada' && ! $ventaCompleta)
                    <form method="POST" action="{{ route('cotizaciones.convertir-venta', $ultimaVersion->id_version) }}" class="mt-6 border-t pt-5" data-unsaved-changes data-confirm-message="¿Confirmas que se registre la venta y se descuente el stock?">
                        @csrf
                        <label class="mb-3 block text-sm font-bold">Estado del pago
                            <select id="estado-pago-venta" name="estado_pago" required @if($errors->getBag('pagoVenta')->has('estado_pago')) aria-invalid="true" aria-describedby="error-estado-pago-venta" @endif class="mt-1 block w-full border p-2">
                                <option value="">Seleccionar</option>
                                <option value="pagado" @selected(old('estado_pago') === 'pagado')>Pagada: cerrar por completo</option>
                                <option value="pendiente" @selected(old('estado_pago') === 'pendiente')>Registrar venta con pago pendiente</option>
                            </select>
                            @error('estado_pago', 'pagoVenta')<span id="error-estado-pago-venta" role="alert" class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <div id="campo-medio-pago-venta" @if(old('estado_pago') !== 'pagado') hidden @endif>
                            <label class="mb-3 block text-sm font-bold">Medio de pago
                                <select id="medio-pago-venta" name="medio_pago" @if(old('estado_pago') === 'pagado') required @else disabled @endif @if($errors->getBag('pagoVenta')->has('medio_pago')) aria-invalid="true" aria-describedby="error-medio-pago-venta" @endif class="mt-1 block w-full border p-2">
                                    <option value="">Seleccionar</option>
                                    @foreach(['Efectivo', 'Transferencia', 'Tarjeta'] as $medio)
                                        <option value="{{ $medio }}" @selected(old('medio_pago') === $medio)>{{ $medio }}</option>
                                    @endforeach
                                </select>
                                @error('medio_pago', 'pagoVenta')<span id="error-medio-pago-venta" role="alert" class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror
                            </label>
                        </div>
                        <button class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white shadow-sm hover:bg-[#8f241d]">Registrar venta</button>
                    </form>
                @endif

                @if($ordenesCompra->isNotEmpty())
                    <div class="mt-6 border-t pt-5">
                        <h3 class="font-black">Órdenes de compra anteriores</h3>
                        @foreach($ordenesCompra as $ordenCompra)
                            <p class="mt-2 text-sm">OC {{ $ordenCompra->numero ?: 'sin número' }}
                                @if($ordenCompra->archivo_path)
                                    · <a href="{{ route('cotizaciones.orden-compra.ver', $ordenCompra->id_orden_compra) }}" class="inline-block rounded-md border border-[#d9aaa3] px-3 py-1 font-bold text-[#9f2f25] hover:bg-[#f7e8e6]">Ver</a>
                                @endif
                            </p>
                        @endforeach
                    </div>
                @endif
            @endif
                @if($venta?->anulada_at)
                    <p class="mt-6 rounded border border-red-300 bg-red-50 p-3 font-bold text-red-800">Venta anulada mediante nota de crédito interna.</p>
                @endif
                @if($ventaCompleta && $venta->anulada_at === null && $venta->estado_pago !== 'pagado' && auth()->user()->tienePermiso('cotizaciones.editar') && auth()->user()->tienePermiso('ventas.crear'))
                    <form method="POST" action="{{ route('ventas.confirmar-pago', $venta->id_venta) }}" class="mt-6 space-y-3 border-t pt-5" data-unsaved-changes data-confirm-message="¿Confirmas que se recibió todo el saldo pendiente? Esta acción cerrará el pago.">
                        @csrf
                        <h3 class="font-black">Confirmar pago total</h3>
                        <p class="text-sm">Saldo pendiente: $ {{ number_format(max(0, (float) $venta->total - (float) $venta->notasCredito->sum('total') - (float) $venta->monto_pagado), 0, ',', '.') }}. No se registran abonos.</p>
                        <label class="block text-sm font-bold">Medio de pago
                            <select name="medio_pago" required @if($errors->getBag('pagoVenta')->has('medio_pago')) aria-invalid="true" aria-describedby="error-confirmar-pago" @endif class="mt-1 block w-full border p-2">
                                <option value="">Seleccionar</option>
                                @foreach(['Efectivo', 'Transferencia', 'Tarjeta'] as $medio)
                                    <option value="{{ $medio }}" @selected(old('medio_pago') === $medio)>{{ $medio }}</option>
                                @endforeach
                            </select>
                            @error('medio_pago', 'pagoVenta')<span id="error-confirmar-pago" role="alert" class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <button class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white shadow-sm hover:bg-[#8f241d]">Confirmar pago total</button>
                    </form>
                @endif
                @if(auth()->user()->tienePermiso('cotizaciones.editar') && $ventaCompleta && $venta->anulada_at === null && empty($venta->datos_resumen) && $venta->resumen_interno_pdf === null && $solicitud->estado !== 'Entregado y completado')
                    <form id="form-resumen" method="POST" action="{{ route('ventas.generar-resumen', $venta->id_venta) }}" class="mt-6 space-y-4 border-t pt-5" data-unsaved-changes @unless($esServicio) data-confirm-message="El resumen no podrá modificarse ni generarse nuevamente. ¿Confirmas que los datos son correctos?" data-confirm-title="Confirmar resumen interno" data-confirm-text="Generar resumen" @endunless>
                        @csrf
                        <h3 class="text-lg font-black">Generar resumen interno · Venta #{{ $venta->id_venta }}</h3>
                        <p class="text-sm text-amber-800">Este documento no es una factura ni un DTE tributario.</p>
                        <fieldset class="cotizacion-resumen-panel space-y-3 rounded-md border p-4">
                            <legend class="px-1 font-black">Tipo de documento</legend>
                            <label class="block text-sm font-bold">Documento *
                                <select id="tipo_documento_resumen" name="tipo_documento" required class="mt-1 block w-full rounded-md border p-2">
                                    <option value="Boleta Electrónica" @selected($documentoResumen === 'Boleta Electrónica') @disabled($tipoClienteResumen === 'Empresa')>Boleta electrónica (39)</option>
                                    <option value="Factura Electrónica" @selected($documentoResumen === 'Factura Electrónica') @disabled($tipoClienteResumen === 'Persona')>Factura electrónica (33)</option>
                                </select>
                            </label>
                            <p class="text-xs leading-5 text-gray-600">Selecciona primero el documento. Los campos del receptor cambiarán según corresponda.</p>
                        </fieldset>
                        <fieldset class="dato-emisor-resumen cotizacion-resumen-panel space-y-3 rounded-md border p-4">
                            <legend class="px-1 font-black">Datos del emisor</legend>
                            <p class="text-sm leading-6">RESMAP SPA · RUT 76.991.966-K<br>
                                Giro: venta de repuestos y servicios eléctricos en terreno de maquinaria pesada, ferretería<br>
                                Av. Gabriela Mistral 1255, Bodega 48, Los Ángeles · resmap.la@gmail.com · +56 9 76477124<br>
                                Tipo de venta: Del giro · S.I.I. Los Ángeles
                            </p>
                            <label class="block text-sm font-bold">Giro y ACTECO
                                <select name="acteco_emisor" required class="mt-1 block w-full rounded-md border p-2">
                                    <option value="">Selecciona un giro</option>
                                    @foreach(config('services.cotizaciones.actividades_emisor') as $codigo => $actividad)
                                        <option value="{{ $codigo }}" @selected((string) old('acteco_emisor', $datosResumen['acteco_emisor'] ?? '') === (string) $codigo)>{{ $actividad }} · {{ $codigo }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-sm font-bold">Tipo de venta
                                <select name="tipo_venta" required class="mt-1 block w-full rounded-md border p-2">
                                    <option value="del_giro" @selected(old('tipo_venta', $datosResumen['tipo_venta'] ?? 'del_giro') === 'del_giro')>Del giro</option>
                                </select>
                            </label>
                        </fieldset>
                        <fieldset class="cotizacion-resumen-panel rounded-md border p-4">
                            <legend class="px-1 font-black">Datos del receptor</legend>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach([
                                    'rut' => ['RUT / RUN', $cliente->rut_formateado, 20],
                                    'nombre' => [$tipoClienteResumen === 'Empresa' ? 'Razón social' : 'Nombre', $cliente->razon_social ?: $cliente->nombre, 50],
                                    'apellido' => ['Apellido(s)', $cliente->apellido, 25],
                                    'giro' => ['Giro', $cliente->giro, 100],
                                    'direccion' => ['Dirección', $cliente->direccion, 255],
                                    'region' => ['Región', $cliente->region, 100],
                                    'comuna' => ['Comuna', $cliente->comuna, 100],
                                    'ciudad' => ['Ciudad', $cliente->ciudad, 100],
                                    'contacto' => ['Contacto', $solicitud->contacto ?: $cliente->contacto, 25],
                                    'cargo' => ['Cargo o área', $solicitud->cargo, 25],
                                    'correo' => ['Correo', $cliente->correo, 255],
                                    'telefono' => ['Teléfono', $cliente->telefono, 20],
                                ] as $campo => [$etiqueta, $valor, $maximo])
                                    <label class="dato-receptor-resumen {{ in_array($campo, ['giro', 'direccion', 'region', 'comuna', 'ciudad'], true) ? 'dato-factura-resumen ' : '' }}text-sm font-bold">@if($campo === 'rut')<span id="tipo-identificacion-resumen">RUT / RUN</span>@else{{ $etiqueta }}@endif
                                        @if(in_array($campo, ['region', 'comuna', 'ciudad'], true))
                                            @if($zonaResumenUnica)
                                                <input type="hidden" name="{{ $campo }}" value="{{ $zonaResumenUnica[$campo] }}" data-zona-bloqueada="true">
                                                <select id="resumen-{{ $campo }}" data-zona-bloqueada="true" disabled aria-readonly="true" class="resumen-zona-bloqueada mt-1 block w-full rounded-md border p-2"><option selected>{{ $zonaResumenUnica[$campo] }}</option></select>
                                            @else
                                                <select id="resumen-{{ $campo }}" name="{{ $campo }}" data-requerido-factura class="mt-1 block w-full rounded-md border p-2"><option value="">Selecciona {{ $etiqueta }}</option></select>
                                            @endif
                                        @else
                                            <input name="{{ $campo }}" type="{{ $campo === 'correo' ? 'email' : 'text' }}" value="{{ old($campo, $datosResumen[$campo] ?? $valor) }}" maxlength="{{ $maximo }}" @if($campo === 'rut') data-rut autocomplete="off" @endif @if(in_array($campo, ['nombre', 'apellido', 'giro', 'contacto', 'cargo'], true)) pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras @endif @if($campo === 'correo') pattern="{{ \App\Rules\CorreoConDominio::PATRON }}" title="Ingresa un correo con dominio completo, por ejemplo nombre@ejemplo.cl" @endif class="mt-1 block w-full rounded-md border p-2">
                                        @endif
                                    </label>
                                @endforeach
                                <label class="dato-emisor-resumen text-sm font-bold">Tipo de compra
                                    <select name="tipo_compra" required class="mt-1 block w-full rounded-md border p-2">
                                        <option value="del_giro" @selected(old('tipo_compra', $datosResumen['tipo_compra'] ?? 'del_giro') === 'del_giro')>Del giro</option>
                                    </select>
                                </label>
                                @if($esServicio)
                                    <label class="text-sm font-bold">Forma de pago
                                        <input type="hidden" name="forma_pago" value="{{ $venta->estado_pago === 'pagado' ? 'Contado' : 'Crédito' }}">
                                        <span class="mt-1 block rounded-md border border-[#d9aaa3] bg-[#faf7f6] p-2 font-semibold">{{ $venta->estado_pago === 'pagado' ? 'Contado' : 'Crédito' }}</span>
                                    </label>
                                    <label class="text-sm font-bold">Medio de pago
                                        <input type="hidden" name="medio_pago" value="{{ $venta->medio_pago === 'Pendiente de pago' ? 'Crédito' : $venta->medio_pago }}">
                                        <span class="mt-1 block rounded-md border border-[#d9aaa3] bg-[#faf7f6] p-2 font-semibold">{{ $venta->medio_pago }}</span>
                                    </label>
                                @else
                                <label class="text-sm font-bold">Forma de pago
                                    <select name="forma_pago" required class="mt-1 block w-full rounded-md border p-2">
                                        <option value="Contado" @selected(old('forma_pago', $datosResumen['forma_pago'] ?? 'Contado') === 'Contado')>Contado</option>
                                        <option value="Crédito" @selected(old('forma_pago', $datosResumen['forma_pago'] ?? '') === 'Crédito')>Crédito</option>
                                    </select>
                                </label>
                                <label class="text-sm font-bold">Medio de pago
                                    <select name="medio_pago" required class="mt-1 block w-full rounded-md border p-2">
                                        @foreach(['Efectivo', 'Transferencia', 'Tarjeta', 'Crédito'] as $medio)
                                            <option value="{{ $medio }}" @selected(old('medio_pago', $venta->medio_pago) === $medio)>{{ $medio }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                @endif
                            </div>
                        </fieldset>
                        <label class="block text-sm font-bold">Número de orden de compra (opcional)
                            <input name="numero_oc" type="text" value="{{ old('numero_oc', $datosResumen['numero_oc'] ?? '') }}" maxlength="20" pattern="[A-Za-z0-9]{1,20}" inputmode="text" class="mt-1 block w-full rounded-md border p-2">
                        </label>
                        <button class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white shadow-sm hover:bg-[#8f241d]">Generar resumen interno</button>
                    </form>
                @elseif($ventaCompleta && (! empty($venta->datos_resumen) || $venta->resumen_interno_pdf !== null))
                    <p class="mt-6 border-t pt-5 text-sm">El resumen interno ya fue generado y no puede modificarse. Puedes descargarlo desde el botón debajo del PDF de cotización.</p>
                    @if($esServicio && $venta->resumen_interno_pdf !== null)
                        <a href="{{ route('ventas.resumen-interno', $venta->id_venta) }}" class="mt-3 inline-block rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white hover:bg-[#8f241d]">Descargar resumen interno</a>
                    @endif
                @endif
                @if($esServicio && $solicitud->estado === 'Entregado y completado')
                    <a href="{{ route('solicitudes.pdf', $solicitud->id_solicitud) }}" class="mt-3 inline-block rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white hover:bg-[#8f241d]">Descargar resumen interno histórico</a>
                @endif
        </section>
    </div>
</div>
<script src="{{ asset('js/rut.js') }}"></script>
<script src="{{ asset('js/chile-location.js') }}"></script>
<script src="{{ asset('js/estado-envio-cotizacion.js') }}" defer></script>
<script>
    const formEstadoServicio = document.querySelector('form[action="{{ route('solicitudes.estado', $solicitud->id_solicitud) }}"]');
    const selectorEstadoServicio = formEstadoServicio?.querySelector('[data-estado-servicio]');
    const actualizarConfirmacionEstadoServicio = () => {
        if (!formEstadoServicio || !selectorEstadoServicio) return;
        formEstadoServicio.dataset.confirmMessage = `¿Confirmas cambiar el estado del servicio a “${selectorEstadoServicio.value}”?`;
    };
    selectorEstadoServicio?.addEventListener('change', actualizarConfirmacionEstadoServicio);
    actualizarConfirmacionEstadoServicio();

    const estadoPagoVenta = document.getElementById('estado-pago-venta');
    const campoMedioPagoVenta = document.getElementById('campo-medio-pago-venta');
    const medioPagoVenta = document.getElementById('medio-pago-venta');
    if (estadoPagoVenta && campoMedioPagoVenta && medioPagoVenta) {
        const actualizarMedioPago = () => {
            const pagada = estadoPagoVenta.value === 'pagado';
            campoMedioPagoVenta.hidden = !pagada;
            medioPagoVenta.disabled = !pagada;
            medioPagoVenta.required = pagada;
        };
        estadoPagoVenta.addEventListener('change', actualizarMedioPago);
        actualizarMedioPago();
    }

    const catalogoRepuestosServicio = {{ Js::from($productosDisponibles->map(fn ($producto) => [
        'id' => $producto->id_producto,
        'nombre' => $producto->nombre,
        'codigo' => $producto->codigo_origen ?: $producto->codigo_barra,
        'precio' => $producto->precioVigente(),
    ])->values()) }};
    const repuestosServicio = document.getElementById('repuestos-servicio');
    const botonRepuestoServicio = document.getElementById('agregar-repuesto-servicio');
    if (repuestosServicio && botonRepuestoServicio) {
        let siguienteRepuesto = Math.max(-1, ...Array.from(
            repuestosServicio.querySelectorAll('[data-repuesto]'),
            linea => Number(linea.dataset.index ?? -1)
        )) + 1;
        const actualizarBotonRepuesto = () => {
            const pendiente = Array.from(repuestosServicio.querySelectorAll('[data-repuesto]'))
                .some(linea => !linea.querySelector('input[type="hidden"][name*="[id_producto]"]')?.value);
            botonRepuestoServicio.disabled = pendiente;
            botonRepuestoServicio.classList.toggle('cursor-not-allowed', pendiente);
            botonRepuestoServicio.classList.toggle('opacity-50', pendiente);
        };
        const inicializarPickerRepuesto = linea => {
            const picker = linea?.querySelector('[data-servicio-product-picker]');
            const buscador = picker?.querySelector('input[type="search"]');
            const valor = picker?.querySelector('input[type="hidden"]');
            const opciones = picker?.querySelector('[data-servicio-product-options]');
            if (!picker || !buscador || !valor || !opciones) return;

            const render = () => {
                const termino = buscador.value.trim().toLocaleLowerCase('es');
                if (!termino) {
                    opciones.hidden = true;
                    opciones.replaceChildren();
                    return;
                }
                const coincidencias = catalogoRepuestosServicio.filter(producto =>
                    `${producto.nombre} ${producto.codigo}`.toLocaleLowerCase('es').includes(termino)
                ).slice(0, 8);
                opciones.replaceChildren();
                for (const producto of coincidencias) {
                    const opcion = document.createElement('button');
                    opcion.type = 'button';
                    opcion.className = 'block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-[#f7e8e6]';
                    opcion.textContent = `${producto.nombre} · ${producto.codigo} · $${Number(producto.precio).toLocaleString('es-CL')}`;
                    opcion.addEventListener('click', () => {
                        buscador.value = `${producto.nombre} · ${producto.codigo}`;
                        valor.value = producto.id;
                        buscador.setCustomValidity('');
                        buscador.dispatchEvent(new Event('change', { bubbles: true }));
                        valor.dispatchEvent(new Event('change', { bubbles: true }));
                        actualizarBotonRepuesto();
                        opciones.hidden = true;
                    });
                    opciones.append(opcion);
                }
                if (!coincidencias.length) {
                    const vacio = document.createElement('p');
                    vacio.className = 'px-3 py-2 text-sm text-gray-500';
                    vacio.textContent = 'No hay repuestos que coincidan.';
                    opciones.append(vacio);
                }
                opciones.hidden = false;
                buscador.setAttribute('aria-expanded', 'true');
            };
            buscador.addEventListener('input', () => {
                valor.value = '';
                buscador.setCustomValidity('Selecciona un repuesto de las coincidencias.');
                render();
                actualizarBotonRepuesto();
            });
            buscador.addEventListener('focus', render);
            buscador.addEventListener('blur', () => window.setTimeout(() => {
                opciones.hidden = true;
                buscador.setAttribute('aria-expanded', 'false');
            }, 150));
        };
        repuestosServicio.querySelectorAll('[data-repuesto]').forEach(inicializarPickerRepuesto);
        botonRepuestoServicio.addEventListener('click', () => {
            if (botonRepuestoServicio.disabled) return;
            const plantilla = document.getElementById('nuevo-repuesto-servicio').innerHTML.replaceAll('__INDEX__', siguienteRepuesto++);
            repuestosServicio.insertAdjacentHTML('beforeend', plantilla);
            inicializarPickerRepuesto(repuestosServicio.lastElementChild);
            actualizarBotonRepuesto();
        });
        repuestosServicio.addEventListener('click', event => {
            if (event.target.closest('[data-quitar-repuesto]')) {
                event.target.closest('[data-repuesto]').remove();
                actualizarBotonRepuesto();
            }
        });
        actualizarBotonRepuesto();
    }

    const itemsCotizacion = document.getElementById('items-cotizacion');
    const botonAgregar = document.getElementById('agregar-item');
    if (itemsCotizacion && botonAgregar) {
        const productos = JSON.parse(document.getElementById('productos-cotizacion').textContent);
        const productosPorId = new Map(productos.map(producto => [String(producto.id), producto]));
        const normalizar = texto => texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        const temporizadoresStock = new WeakMap();
        const validarItem = item => {
            const id = item.querySelector('[data-producto-id]').value;
            const producto = productosPorId.get(id);
            const cantidad = item.querySelector('[data-cantidad]');
            const mensaje = item.querySelector('[data-stock-mensaje]');
            const info = item.querySelector('[data-stock-info]');
            const buscador = item.querySelector('[data-buscar-producto]');
            if (buscador) buscador.setCustomValidity(id ? '' : 'Selecciona un repuesto de las opciones.');
            clearTimeout(temporizadoresStock.get(item));
            mensaje.classList.add('hidden');
            mensaje.textContent = '';
            info.textContent = producto ? `Stock: ${producto.stock} · Disponible para esta cotización: ${producto.disponible}.` : '';
            cantidad.setCustomValidity('');
            if (producto) {
                cantidad.max = String(Math.max(0, producto.disponible));
                if (producto.disponible <= 0) {
                    cantidad.value = '0';
                    cantidad.setCustomValidity('No hay stock disponible para este repuesto.');
                    mensaje.textContent = 'No hay stock disponible';
                    mensaje.classList.remove('hidden');
                    temporizadoresStock.set(item, setTimeout(() => {
                        mensaje.classList.add('hidden');
                        mensaje.textContent = '';
                    }, 3000));
                } else if (cantidad.value !== '') {
                    const solicitado = Number.parseInt(cantidad.value, 10) || 1;
                    const limitado = Math.max(1, Math.min(producto.disponible, solicitado));
                    if (limitado !== solicitado) {
                        cantidad.value = String(limitado);
                        cantidad.setCustomValidity(`La cantidad máxima disponible es ${producto.disponible}.`);
                        mensaje.textContent = `Stock limitado: máximo ${producto.disponible}`;
                        mensaje.classList.remove('hidden');
                        temporizadoresStock.set(item, setTimeout(() => {
                            mensaje.classList.add('hidden');
                            mensaje.textContent = '';
                        }, 3000));
                    } else if (solicitado >= producto.disponible) {
                        mensaje.textContent = `Cantidad máxima disponible: ${producto.disponible}`;
                        mensaje.classList.remove('hidden');
                        temporizadoresStock.set(item, setTimeout(() => {
                            mensaje.classList.add('hidden');
                            mensaje.textContent = '';
                        }, 3000));
                    }
                }
            }
        };
        itemsCotizacion.querySelectorAll('[data-item]').forEach(item => validarItem(item));
        let siguienteItem = itemsCotizacion.querySelectorAll('[data-item]').length;
        const actualizarBotonAgregar = () => {
            const pendiente = Array.from(itemsCotizacion.querySelectorAll('[data-item]'))
                .some(item => !item.querySelector('[data-producto-id]')?.value);
            botonAgregar.disabled = pendiente;
            botonAgregar.classList.toggle('cursor-not-allowed', pendiente);
            botonAgregar.classList.toggle('opacity-50', pendiente);
        };
        botonAgregar.addEventListener('click', () => {
            if (botonAgregar.disabled) return;
            const plantilla = document.getElementById('nuevo-item').innerHTML.replaceAll('__INDEX__', siguienteItem++);
            itemsCotizacion.insertAdjacentHTML('beforeend', plantilla);
            actualizarBotonAgregar();
        });
        itemsCotizacion.closest('form').addEventListener('submit', event => {
            let bloqueado = false;
            itemsCotizacion.querySelectorAll('[data-item]').forEach(item => {
                validarItem(item);
                const id = item.querySelector('[data-producto-id]').value;
                const producto = productosPorId.get(id);
                const cantidad = item.querySelector('[data-cantidad]');
                const buscador = item.querySelector('[data-buscar-producto]');
                if (!producto) {
                    bloqueado = true;
                    (buscador || cantidad).reportValidity();
                } else if (producto.disponible <= 0 || Number.parseInt(cantidad.value, 10) > producto.disponible) {
                    bloqueado = true;
                    cantidad.reportValidity();
                }
            });
            if (bloqueado) event.preventDefault();
        });
        itemsCotizacion.addEventListener('click', event => {
            if (event.target.closest('[data-quitar]')) {
                event.target.closest('[data-item]').remove();
                actualizarBotonAgregar();
            }
        });
        itemsCotizacion.addEventListener('input', event => {
            const item = event.target.closest('[data-item]');
            if (!item) return;
            if (event.target.matches('[data-cantidad]')) {
                validarItem(item);
                return;
            }
            if (!event.target.matches('[data-buscar-producto]')) return;
            const buscador = event.target;
            item.querySelector('[data-producto-id]').value = '';
            validarItem(item);
            actualizarBotonAgregar();
            const opciones = item.querySelector('[data-opciones]');
            opciones.replaceChildren();
            const texto = normalizar(buscador.value.trim());
            if (!texto) {
                opciones.classList.add('hidden');
                buscador.setAttribute('aria-expanded', 'false');
                return;
            }
            const seleccionados = new Set(Array.from(itemsCotizacion.querySelectorAll('[data-producto-id]'), input => input.value));
            productos.filter(producto => normalizar(`${producto.nombre} ${producto.codigo}`).includes(texto)).slice(0, 20).forEach(producto => {
                const opcion = document.createElement('button');
                opcion.type = 'button';
                opcion.className = 'block w-full border-b p-2 text-left text-sm hover:bg-gray-100 disabled:text-gray-400';
                const yaAgregado = seleccionados.has(String(producto.id));
                const sinStock = producto.disponible <= 0;
                opcion.textContent = `${producto.nombre} · ${producto.codigo} · Stock: ${producto.stock} · Disponible: ${producto.disponible}${yaAgregado ? ' · Ya agregado' : ''}${sinStock ? ' · Sin stock' : ''}`;
                opcion.disabled = yaAgregado || sinStock;
                opcion.addEventListener('click', () => {
                    const duplicado = Array.from(itemsCotizacion.querySelectorAll('[data-producto-id]'))
                        .some(input => input !== item.querySelector('[data-producto-id]') && input.value === String(producto.id));
                    if (duplicado) {
                        item.querySelector('[data-stock-info]').textContent = 'Este repuesto ya fue agregado.';
                        opcion.disabled = true;
                        return;
                    }
                    if (producto.disponible <= 0) {
                        item.querySelector('[data-stock-mensaje]').textContent = 'No hay stock disponible';
                        item.querySelector('[data-stock-mensaje]').classList.remove('hidden');
                        return;
                    }
                    item.querySelector('[data-producto-id]').value = producto.id;
                    buscador.value = `${producto.nombre} · ${producto.codigo}`;
                    opciones.classList.add('hidden');
                    buscador.setAttribute('aria-expanded', 'false');
                    validarItem(item);
                    actualizarBotonAgregar();
                });
                opciones.append(opcion);
            });
            if (!opciones.childElementCount) opciones.textContent = 'No se encontraron repuestos.';
            opciones.classList.remove('hidden');
            buscador.setAttribute('aria-expanded', 'true');
        });
        actualizarBotonAgregar();
    }

    const inicializarSelectServicio = select => {
        if (!select || select.dataset.resumenCustom === 'true' || select.dataset.zonaBloqueada === 'true') return;
        select.dataset.resumenCustom = 'true';
        select.classList.add('resumen-native-select');
        const control = document.createElement('div');
        control.className = 'resumen-custom-control';
        select.before(control);
        control.appendChild(select);
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'resumen-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>';
        control.appendChild(trigger);
        const menu = document.createElement('div');
        menu.className = 'resumen-select-menu';
        menu.hidden = true;
        control.appendChild(menu);
        const render = () => {
            trigger.querySelector('span').textContent = select.options[select.selectedIndex]?.textContent.trim() || 'Selecciona una opción';
            menu.replaceChildren();
            Array.from(select.options).forEach(option => {
                const item = document.createElement('button');
                item.type = 'button';
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(option.value === select.value));
                item.textContent = option.textContent;
                item.addEventListener('click', () => {
                    select.value = option.value;
                    menu.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    render();
                });
                menu.appendChild(item);
            });
        };
        trigger.addEventListener('click', () => {
            const abierto = trigger.getAttribute('aria-expanded') === 'true';
            trigger.setAttribute('aria-expanded', String(!abierto));
            menu.hidden = abierto;
            if (!abierto) window.posicionarMenuSelect(trigger, menu);
        });
        select.addEventListener('change', render);
        render();
    };
    document.querySelectorAll('.solicitud-detalle-panel form select').forEach(inicializarSelectServicio);

    const formResumen = document.getElementById('form-resumen');
    if (formResumen) {
        @unless($zonaResumenUnica)
            inicializarZonaAtencion('resumen-region', 'resumen-comuna', 'resumen-ciudad', {
                region: @json(old('region', $datosResumen['region'] ?? $cliente?->region)),
                comuna: @json(old('comuna', $datosResumen['comuna'] ?? $cliente?->comuna)),
                ciudad: @json(old('ciudad', $datosResumen['ciudad'] ?? $cliente?->ciudad))
            });
        @endunless
        formResumen.querySelectorAll('select').forEach(select => {
            if (select.dataset.resumenCustom === 'true' || select.dataset.zonaBloqueada === 'true') return;
            select.dataset.resumenCustom = 'true';
            select.classList.add('resumen-native-select');
            const control = document.createElement('div');
            control.className = 'resumen-custom-control';
            select.before(control);
            control.appendChild(select);
            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'resumen-select-trigger';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>';
            control.appendChild(trigger);
            const menu = document.createElement('div');
            menu.className = 'resumen-select-menu';
            menu.setAttribute('role', 'listbox');
            menu.hidden = true;
            control.appendChild(menu);
            const render = () => {
                trigger.querySelector('span').textContent = select.options[select.selectedIndex]?.textContent.trim() || 'Selecciona una opción';
                menu.replaceChildren();
                Array.from(select.options).forEach(option => {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.setAttribute('role', 'option');
                    item.setAttribute('aria-selected', String(option.value === select.value));
                    item.textContent = option.textContent;
                    item.addEventListener('click', () => {
                        select.value = option.value;
                        trigger.querySelector('span').textContent = option.textContent;
                        trigger.setAttribute('aria-expanded', 'false');
                        menu.hidden = true;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    menu.appendChild(item);
                });
            };
            trigger.addEventListener('click', () => {
                const abierto = trigger.getAttribute('aria-expanded') === 'true';
                document.querySelectorAll('#form-resumen .resumen-select-trigger[aria-expanded="true"]').forEach(other => {
                    if (other !== trigger) {
                        other.setAttribute('aria-expanded', 'false');
                        other.closest('.resumen-custom-control')?.querySelector('.resumen-select-menu')?.setAttribute('hidden', '');
                    }
                });
                trigger.setAttribute('aria-expanded', String(!abierto));
                menu.hidden = abierto;
                if (!abierto) window.posicionarMenuSelect(trigger, menu);
            });
            select.addEventListener('change', render);
            render();
        });
        document.addEventListener('click', event => {
            if (!event.target.closest('.resumen-custom-control')) {
                document.querySelectorAll('#form-resumen .resumen-select-trigger[aria-expanded="true"]').forEach(trigger => {
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.closest('.resumen-custom-control')?.querySelector('.resumen-select-menu')?.setAttribute('hidden', '');
                });
            }
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                document.querySelectorAll('#form-resumen .resumen-select-trigger[aria-expanded="true"]').forEach(trigger => {
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.closest('.resumen-custom-control')?.querySelector('.resumen-select-menu')?.setAttribute('hidden', '');
                });
            }
        });
        const rutReceptor = formResumen.elements.rut;
        const mensajeReceptor = document.getElementById('receptor-mensaje');
        const camposReceptor = ['nombre', 'apellido', 'giro', 'direccion', 'region', 'comuna', 'ciudad', 'contacto', 'cargo', 'correo', 'telefono'];
        const tipoDocumentoResumen = document.getElementById('tipo_documento_resumen');

        function actualizarCamposDocumento() {
            const requiereFactura = tipoDocumentoResumen.value === 'Factura Electrónica';
            formResumen.querySelector('[name="nombre"]').maxLength = requiereFactura ? 50 : 25;
            document.getElementById('tipo-identificacion-resumen').textContent = requiereFactura
                ? 'RUT (empresa / factura)'
                : 'RUN (persona / boleta)';
            document.querySelectorAll('.dato-factura-resumen').forEach(campo => {
                campo.classList.toggle('hidden', !requiereFactura);
                const input = campo.querySelector('[name]');
                if (input) input.required = requiereFactura;
            });
            document.querySelectorAll('.dato-emisor-resumen').forEach(campo => {
                campo.classList.toggle('hidden', !requiereFactura);
                campo.querySelectorAll('[name]').forEach(input => input.disabled = !requiereFactura);
            });
            document.querySelectorAll('.dato-receptor-resumen').forEach(campo => {
                const nombre = campo.querySelector('[name]')?.name;
                const mostrarParaBoleta = ['nombre', 'apellido', 'correo', 'telefono', 'region', 'comuna', 'ciudad'].includes(nombre);
                const mostrarParaFactura = ['rut', 'nombre', 'giro', 'direccion', 'region', 'comuna', 'ciudad', 'contacto', 'cargo', 'correo', 'telefono'].includes(nombre);
                const activo = requiereFactura ? mostrarParaFactura : mostrarParaBoleta;
                campo.classList.toggle('hidden', !activo);
                campo.querySelectorAll('[name]').forEach(input => {
                    input.disabled = !activo && input.type !== 'hidden';
                    input.required = activo && (
                        ['nombre', 'correo', 'telefono', 'region', 'comuna', 'ciudad'].includes(input.name)
                        || (!requiereFactura && input.name === 'apellido')
                        || (requiereFactura && ['rut', 'contacto', 'giro', 'direccion'].includes(input.name))
                    );
                });
            });
        }

        tipoDocumentoResumen.addEventListener('change', actualizarCamposDocumento);
        actualizarCamposDocumento();
        let rutAnterior = window.ResmapRut.normalizar(rutReceptor.value);
        let temporizador;
        let controlador;
        const camposEditados = new Set();

        camposReceptor.forEach(campo => {
            const elemento = formResumen.elements[campo];
            if (!elemento.dataset.zonaBloqueada) {
                elemento.addEventListener('input', () => camposEditados.add(campo));
            }
        });

        async function buscarReceptor() {
            const rut = window.ResmapRut.normalizar(rutReceptor.value);
            if (!/^\d{7,8}-[\dK]$/.test(rut)) return;

            controlador?.abort();
            controlador = new AbortController();
            mensajeReceptor.textContent = 'Buscando datos del receptor...';
            try {
                const parametros = new URLSearchParams({ rut });
                const respuesta = await fetch('{{ route('pos.cliente.rut') }}?' + parametros, {
                    headers: { Accept: 'application/json' },
                    signal: controlador.signal,
                });
                if (!respuesta.ok) throw new Error('No fue posible buscar el receptor.');
                const resultado = await respuesta.json();
                if (rut !== window.ResmapRut.normalizar(rutReceptor.value)) return;

                if (resultado.encontrado) {
                    const cliente = resultado.cliente;
                    camposReceptor.forEach(campo => {
                        if (camposEditados.has(campo) || formResumen.elements[campo].dataset.zonaBloqueada) return;
                        formResumen.elements[campo].value = campo === 'nombre'
                            ? (cliente.razon_social || cliente.nombre || '')
                            : (cliente[campo] || '');
                        if (campo === 'region' || campo === 'comuna') {
                            formResumen.elements[campo].dispatchEvent(new Event('change'));
                        }
                    });
                    mensajeReceptor.textContent = 'Datos encontrados. Revísalos y modifícalos si es necesario.';
                } else {
                    mensajeReceptor.textContent = 'RUT o RUN no encontrado. Ingresa los datos del receptor.';
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    mensajeReceptor.textContent = 'No fue posible buscar el receptor. Ingresa los datos manualmente.';
                }
            }
        }

        rutReceptor.addEventListener('input', () => {
            const rut = window.ResmapRut.normalizar(rutReceptor.value);
            if (rut === rutAnterior) return;
            rutAnterior = rut;
            clearTimeout(temporizador);
            controlador?.abort();
            camposEditados.clear();
            camposReceptor.forEach(campo => {
                if (!formResumen.elements[campo].dataset.zonaBloqueada) formResumen.elements[campo].value = '';
            });
            if (!formResumen.elements.region.dataset.zonaBloqueada) {
                formResumen.elements.region.dispatchEvent(new Event('change'));
            }
            mensajeReceptor.textContent = 'Ingresa un RUT o RUN completo para buscar los datos del receptor.';
            if (/^\d{7,8}-[\dK]$/.test(rut)) temporizador = setTimeout(buscarReceptor, 600);
        });
    }
</script>
@endsection

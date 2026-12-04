@extends('layouts.app')

@section('content')
@php
    $productosRepuestoPos = $productosDisponibles->map(fn ($producto) => [
        'id_producto' => $producto->id_producto,
        'nombre' => $producto->nombre,
        'codigo' => $producto->codigo_origen ?: $producto->codigo_barra,
        'precio' => $producto->precioVigente(),
    ])->values();
@endphp
<style>
    .pos-page {
        max-width: 100%;
        width: 100%;
        margin: 0 auto;
    }

    .pos-header {
        width: 100%;
        border: 1px solid #ead8d5;
        border-radius: 1rem;
        background: var(--resmap-glass-background);
        padding: .85rem 1.25rem;
        margin-bottom: 1rem;
        box-shadow: 0 12px 30px rgba(80, 38, 31, .08), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }

    .pos-header.pos-simple-header {
        max-width: 100%;
        margin-right: auto;
        margin-left: auto;
    }

    .pos-header h2,
    .pos-header p {
        max-width: 48rem;
    }

    .pos-kicker {
        color: #9f2f25;
        font-size: .75rem;
        font-weight: 800;
        letter-spacing: .14em;
        text-transform: uppercase;
    }

    .pos-grid {
        display: grid;
        gap: 1.5rem;
        align-items: start;
    }

    .pos-panel {
        min-width: 0;
        border: 1px solid #ead8d5;
        border-radius: 1rem;
        background: transparent;
        box-shadow: 0 12px 30px rgba(80, 38, 31, .06), inset 0 1px 0 rgba(255,255,255,.55);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }

    .pos-section-heading {
        display: flex;
        align-items: flex-start;
        gap: .75rem;
    }

    .pos-section-number {
        display: none;
    }

    .pos-client-fields {
        display: grid;
        gap: 1rem;
    }

    .pos-input-row {
        display: grid;
        gap: 1rem;
    }

    @media (min-width: 640px) {
        .pos-client-fields,
        .pos-input-row {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .pos-field-wide {
            grid-column: 1 / -1;
        }
    }

    @media (min-width: 1280px) {
        .pos-grid {
            grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr);
        }

        .pos-grid.pos-simple-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .pos-grid.pos-simple-grid .pos-panel {
            max-width: 48rem;
            width: 100%;
            justify-self: center;
        }
    }

    .pos-resumen label {
        color: #382723;
        font-size: .9375rem;
        font-weight: 600;
        line-height: 1.4;
    }

    .pos-resumen input:not([type="hidden"]),
    .pos-resumen select {
        min-height: 2.75rem;
        font-size: 1rem;
        color: #241817;
    }

    .pos-resumen select:not(.sr-only) {
        border: 1px solid #d5c3bf;
    }

    .pos-panel input:focus-visible,
    .pos-panel select:focus-visible {
        outline: 2px solid #b52f25;
        outline-offset: 1px;
    }

    .pos-resumen p.text-xs {
        font-size: .875rem;
        line-height: 1.4;
    }

    .pos-page .pos-panel input,
    .pos-page .pos-panel select,
    .pos-page .pos-panel textarea {
        background: transparent !important;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }

    .pos-page .pos-panel fieldset,
    #modal-registro-servicio > div,
    #modal-registro-servicio input,
    #modal-registro-servicio select,
    #modal-registro-servicio textarea {
        background: transparent !important;
    }

    #modal-datos-cliente-servicio input,
    #modal-datos-cliente-servicio select,
    #modal-datos-cliente-servicio textarea {
        background: transparent !important;
    }

    #lector-codigo,
    #buscar-producto {
        background: transparent !important;
    }

    .pos-compact-box {
        background: transparent !important;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.45);
    }

    #pos-grid section {
        padding-top: 1.25rem;
        padding-bottom: 1.25rem;
    }

    .pos-cart-table {
        width: 100%;
        min-width: 34rem;
        border-collapse: separate;
        border-spacing: 0;
        table-layout: fixed;
    }

    .pos-cart-table th {
        padding: .45rem .5rem;
        border-bottom: 1px solid #8f241d;
        background: #b52f25 !important;
        color: #fff !important;
        font-size: .7rem;
        text-transform: uppercase;
    }

    .pos-sales-layout {
        display: grid;
        gap: 1rem;
        align-items: start;
    }

    @media (min-width: 1024px) {
        .pos-sales-layout {
            grid-template-columns: minmax(18rem, .72fr) minmax(28rem, 1.28fr);
        }
    }

    .pos-items-panel {
        min-width: 0;
    }

    .pos-cart-table td {
        padding: .55rem .5rem;
        border-bottom: 1px solid rgba(192, 106, 96, .10);
        background: transparent;
        vertical-align: middle;
    }

    .pos-cart-table tbody tr {
        background: transparent;
    }

    .pos-cart-table tbody tr:hover {
        background: rgba(181, 47, 37, .10);
    }

    .pos-modal-panel,
    #modal-datos-cliente > div,
    #modal-registro-servicio > div,
    #modal-datos-cliente-servicio > div {
        width: min(58rem, calc(100vw - 2rem));
        max-height: calc(100dvh - 2rem);
        margin: 1rem auto;
        overflow: hidden;
        border-radius: 1.25rem;
        background: var(--resmap-glass-background) !important;
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }

    #modal-datos-cliente #panel-datos-cliente {
        display: flex;
        max-height: calc(100dvh - 2rem);
        flex-direction: column;
        overflow: hidden;
        border: 0;
        background: transparent !important;
        box-shadow: none;
    }

    #modal-datos-cliente .pos-section-heading {
        flex: none;
        align-items: center;
        margin-bottom: 0;
        border-bottom: 1px solid rgba(192, 106, 96, .16);
        padding: .9rem 1.25rem;
    }

    #modal-datos-cliente .pos-client-fields {
        min-height: 0;
        flex: 1;
        overflow-y: auto;
        gap: .75rem;
        padding: 1rem 1.25rem;
        scrollbar-gutter: stable;
    }

    #modal-datos-cliente .pos-resumen-footer {
        flex: none;
        border-top: 1px solid rgba(192, 106, 96, .16);
        padding: .75rem 1.25rem;
        background: transparent;
    }

    #modal-datos-cliente .pos-resumen input,
    #modal-datos-cliente .pos-resumen select {
        min-height: 2.35rem;
        padding-top: .45rem;
        padding-bottom: .45rem;
    }

    #modal-datos-cliente fieldset {
        padding: .75rem;
    }

    #modal-registro-servicio form {
        max-height: calc(100dvh - 8.5rem);
        overflow-y: auto;
        padding: 1rem 1.25rem;
    }

    #modal-registro-servicio input,
    #modal-registro-servicio select,
    #modal-registro-servicio textarea {
        background: transparent !important;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }

    #modal-datos-cliente input,
    #modal-datos-cliente select,
    #modal-datos-cliente textarea,
    #modal-datos-cliente-servicio input,
    #modal-datos-cliente-servicio select,
    #modal-datos-cliente-servicio textarea {
        background: transparent !important;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }

    #modal-datos-cliente #prefijo_telefono_cliente {
        background: transparent !important;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
        box-shadow: none;
    }

    #modal-datos-cliente #prefijo_telefono_cliente:active,
    #modal-datos-cliente #prefijo_telefono_cliente:focus,
    #modal-datos-cliente #prefijo_telefono_cliente:focus-visible {
        background: transparent !important;
        color: #241817;
    }

    #modal-datos-cliente #prefijo_telefono_cliente option {
        background: rgba(255, 250, 248, .96);
        color: #241817;
    }

    .pos-custom-select {
        position: relative;
        min-width: 0;
    }

    .pos-custom-select > select {
        position: absolute !important;
        inset: 0 !important;
        width: 1px !important;
        height: 1px !important;
        min-width: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        overflow: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
        box-shadow: none !important;
    }

    .pos-select-trigger {
        display: inline-flex;
        width: 100%;
        min-height: 38px;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 10px;
        border: 1px solid #d1b0aa;
        border-radius: 8px;
        background: transparent !important;
        color: #241817;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }

    .pos-select-trigger > span {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .pos-select-trigger svg {
        width: 16px;
        height: 16px;
        flex: none;
        fill: none;
        stroke: #721d18;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .pos-select-trigger:hover,
    .pos-select-trigger:focus-visible,
    .pos-custom-select:has(.pos-select-trigger[aria-expanded="true"]) .pos-select-trigger {
        border-color: #b52f25;
        outline: none;
        box-shadow: 0 0 0 3px rgba(181, 47, 37, .12);
    }

    .pos-custom-select.is-disabled .pos-select-trigger {
        color: #786a67;
        cursor: not-allowed;
        opacity: .72;
    }

    .pos-select-menu {
        position: absolute;
        z-index: 9999;
        top: calc(100% + 8px);
        right: 0;
        width: max(100%, 12rem);
        max-height: 260px;
        overflow-y: auto;
        padding: 6px;
        border: 1px solid rgba(192, 106, 96, .32);
        border-radius: 10px;
        background: rgba(255, 250, 248, .94);
        box-shadow: 0 14px 34px rgba(72, 28, 24, .22);
        -webkit-backdrop-filter: blur(18px) saturate(125%);
        backdrop-filter: blur(18px) saturate(125%);
    }

    .pos-select-menu[hidden] {
        display: none;
    }

    #abrir-datos-cliente[aria-disabled="true"] {
        opacity: .5;
        cursor: not-allowed;
    }

    .pos-select-menu button {
        display: block;
        width: 100%;
        padding: 9px 10px;
        border: 0;
        border-radius: 7px;
        background: transparent;
        color: #241817;
        text-align: left;
        cursor: pointer;
    }

    .pos-select-menu button:hover,
    .pos-select-menu button[aria-selected="true"] {
        background: rgba(181, 47, 37, .16);
        color: #721d18;
        font-weight: 800;
    }

    .pos-modal-close {
        flex-shrink: 0;
        border: 0;
        background: #b52f25 !important;
        color: #fff !important;
        box-shadow: 0 4px 12px rgba(143, 36, 29, .18);
    }

    .pos-modal-close:hover,
    .pos-modal-close:focus-visible {
        background: #8f241d !important;
        color: #fff !important;
    }

    #modal-datos-cliente-servicio > div > div:first-child {
        background: transparent;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }

    @media (max-width: 639px) {
        #modal-datos-cliente {
            padding: .5rem;
        }

        #modal-datos-cliente > div,
        #modal-datos-cliente #panel-datos-cliente,
        #modal-datos-cliente-servicio > div {
            max-height: calc(100dvh - 1rem);
        }

        #modal-datos-cliente .pos-section-heading {
            padding: .75rem 1rem;
        }

        #modal-datos-cliente .pos-client-fields {
            padding: .75rem 1rem;
        }

        #modal-datos-cliente .pos-resumen-footer {
            padding: .5rem 1rem;
        }
    }

    .pos-transparent-action {
        background: transparent !important;
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.55);
    }

    .pos-transparent-action:hover,
    .pos-transparent-action:focus-visible {
        border-color: #8f241d;
        background: rgba(181, 47, 37, .24) !important;
        color: #721d18 !important;
        box-shadow: 0 8px 18px rgba(181, 47, 37, .18), 0 0 0 3px rgba(181, 47, 37, .16);
    }

    #pos-grid .pos-transparent-action {
        background: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
        box-shadow: none;
    }
</style>
<div class="pos-page">
    <header id="pos-header" class="pos-header">
        <h2 class="mt-1 text-2xl font-black text-[#241817] sm:text-3xl">Punto de Venta (POS)</h2>
        <p class="mt-2 text-sm text-gray-600">Agrega los repuestos y completa los datos para registrar la venta.</p>
    </header>

    <div id="pos-grid" class="pos-grid pos-sales-layout">
    <section class="pos-panel p-5 sm:p-6" aria-labelledby="titulo-productos-pos">
        <div class="pos-section-heading mb-5">
            <div>
                <h3 id="titulo-productos-pos" class="text-lg font-black text-[#721d18]">Productos de la venta</h3>
                <p class="mt-1 text-sm text-gray-600">Escanea un código o busca el repuesto por su nombre.</p>
            </div>
        </div>

        <div class="pos-compact-box mb-4 rounded-xl border border-[#e8c8c3] p-3">
            <label for="lector-codigo" class="block text-sm font-bold text-[#8f241d]">
                Escanear código
            </label>

            <div class="mt-2 flex gap-2">
                <input type="text" id="lector-codigo" autocomplete="off"
                    placeholder="Apunta el lector y escanea"
                    class="min-w-0 flex-1 rounded-md border border-gray-300 p-2">

                <button type="button" onclick="buscarCodigo()"
                    class="shrink-0 rounded-md bg-[#b52f25] px-4 py-2 text-sm font-bold text-white hover:bg-[#8f241d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f241d]">
                    Agregar
                </button>
            </div>

            <p id="lector-mensaje" class="mt-2 text-xs text-gray-500">
                El lector USB funciona como teclado. Pulsa Enter después de escanear.
            </p>
        </div>

        <div class="mb-6">
            <div id="selector-productos" class="relative min-w-0">
                <label for="buscar-producto" class="mb-1 block text-sm font-bold text-gray-700">Buscar producto por nombre o código</label>
                <div class="resmap-search-shell relative">
                <input type="text" id="buscar-producto" maxlength="100"
                    placeholder="Buscar por nombre o código"
                    autocomplete="off"
                    class="w-full rounded-md border-gray-300 border p-2 text-gray-900">
                <div id="lista-sugerencias" style="display: none;" role="status" aria-live="polite"
                    class="absolute left-0 top-full z-40 mt-1 w-full max-h-60 overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg">
                </div>
                </div>
            </div>
        </div>

    </section>

    <section class="pos-panel pos-items-panel p-5 sm:p-6" aria-labelledby="items-seleccionados-pos">
        <div class="pos-section-heading mb-5">
            <div>
                <h3 id="items-seleccionados-pos" class="text-lg font-black text-[#721d18]">Ítems Seleccionados</h3>
                <p class="mt-1 text-sm text-gray-600">Resumen de productos y cantidades de la venta.</p>
            </div>
        </div>
        <div>
            <div class="mb-5 max-h-64 overflow-x-auto overflow-y-auto rounded-xl border border-[#ead8d5] bg-transparent p-2">
                <table class="pos-cart-table text-sm" id="tabla-carro">
                    <thead>
                        <tr>
                            <th class="w-[14%] text-left">Código</th>
                            <th class="w-[36%] text-left">Nombre</th>
                            <th class="w-[20%] text-center">Cantidad</th>
                            <th class="w-[15%] text-right">P. unit.</th>
                            <th class="w-[15%] text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody id="carro-items"></tbody>
                </table>
                <p id="carro-vacio" class="px-3 py-6 text-center text-sm text-gray-600">Aún no hay productos. Escanea un código o usa el buscador para comenzar.</p>
            </div>

            <div class="pos-compact-box mb-5 space-y-2 rounded-xl p-3 text-sm">
                <div class="flex justify-between text-gray-700">
                    <span>Neto:</span>
                    <span id="label-neto">$ 0</span>
                </div>
                <div class="flex justify-between text-gray-700">
                    <span>IVA ({{ number_format($porcentajeIva, 2, ',', '.') }}%):</span>
                    <span id="label-iva">$ 0</span>
                </div>
                <div class="flex justify-between border-t border-[#e5cbc6] pt-3 text-xl font-black text-[#721d18]">
                    <span>Total:</span>
                    <span id="label-total">$ 0</span>
                </div>
            </div>

            @if(auth()->user()->tienePermiso('ventas.crear'))
            <div class="grid gap-3">
                <button type="button" id="registrar-venta-simple" onclick="procesarVenta(false)"
                    class="w-full rounded-md bg-[#8f241d] px-4 py-3 text-base font-bold text-white shadow-sm hover:bg-[#721d18] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f241d] disabled:opacity-50">
                    Registrar venta simple
                </button>
                <button type="button" id="abrir-datos-cliente" onclick="mostrarDatosCliente()" aria-disabled="true" aria-describedby="aviso-datos-sin-productos"
                    class="pos-transparent-action w-full rounded-md border border-[#d8aaa3] px-4 py-3 text-base font-bold text-[#721d18] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f241d] disabled:opacity-50">
                    Registrar Venta con Datos del cliente
                </button>
                <p id="aviso-datos-sin-productos" class="text-sm text-gray-600" role="status" hidden>Agrega productos a la venta para ingresar los datos del cliente.</p>
                <button type="button" id="abrir-registro-servicio" onclick="abrirRegistroServicio()"
                    class="pos-transparent-action w-full rounded-md border border-[#d8aaa3] px-4 py-3 text-base font-bold text-[#721d18] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f241d]">
                    Registrar servicio
                </button>
            </div>
            @endif

            @if (session('resumen_venta_id'))
                @if (session('resumen_venta_imprimible'))
                    <a href="{{ route('ventas.resumen-interno', ['venta' => session('resumen_venta_id'), 'imprimir' => 1]) }}" target="_blank" rel="noopener"
                        class="mt-3 block w-full rounded-md bg-[#8f241d] py-2 text-center text-sm font-bold text-white">
                        Imprimir resumen interno de la venta #{{ session('resumen_venta_id') }}
                    </a>
                @endif
                <a href="{{ route('ventas.resumen-interno', session('resumen_venta_id')) }}"
                    class="mt-3 block w-full rounded-md border border-[#8f241d] py-2 text-center text-sm font-bold text-[#8f241d] hover:bg-[#fff8f6]">
                    ↓ Descargar resumen interno de la venta #{{ session('resumen_venta_id') }}
                </a>
            @endif
        </div>
    </section>

    <section id="modal-datos-cliente" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 p-4"
        role="dialog" aria-modal="true" aria-labelledby="titulo-datos-venta">
        <div class="pos-modal-panel rounded-2xl border border-[#e1aaa2] shadow-2xl">
    <section id="panel-datos-cliente" class="pos-panel pos-resumen p-5 sm:p-6" aria-labelledby="titulo-datos-venta">
            <div class="pos-section-heading mb-5">
                <span class="pos-section-number" aria-hidden="true">2</span>
                <div class="min-w-0 flex-1">
                    <h3 id="titulo-datos-venta" class="text-lg font-black text-[#721d18]">Datos de venta y facturación</h3>
                    <p class="mt-1 text-sm text-gray-600">Estos datos también se utilizan para el resumen interno, que no es un documento tributario electrónico.</p>
                </div>
                <button type="button" onclick="ocultarDatosCliente()"
                    class="pos-modal-close flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-2xl"
                    aria-label="Cerrar datos del cliente">
                    &times;
                </button>
            </div>

            <div class="pos-client-fields">
                <div class="pos-field-wide">
                    <label for="tipo_documento" class="block text-xs font-medium text-gray-700">
                        Tipo de documento *
                    </label>
                    <select id="tipo_documento" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                        <option value="Boleta Electrónica">Boleta electrónica (39)</option>
                        <option value="Factura Electrónica">Factura electrónica (33)</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Primero selecciona el documento; luego completa los datos que corresponden.</p>
                </div>

                <fieldset class="dato-emisor-documento pos-field-wide rounded-lg border border-[#ead8d5] p-4">
                    <legend class="px-2 text-sm font-black text-[#721d18]">Datos del emisor</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <p class="text-sm leading-6 text-gray-700">
                            <strong>RESMAP SPA</strong><br>
                            RUT 76.991.966-K
                        </p>
                        <p class="text-sm leading-6 text-gray-700">
                            Av. Gabriela Mistral 1255, Bodega 48<br>
                            Los Ángeles · resmap.la@gmail.com · +56 9 76477124
                        </p>
                    </div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="acteco_emisor" class="block text-xs font-medium text-gray-700">
                                Giro del emisor y ACTECO *
                            </label>
                            <select id="acteco_emisor" required
                                class="mt-1 block w-full rounded-md border-gray-300 bg-white p-2 text-sm">
                                <option value="">Selecciona un giro</option>
                                @foreach(config('services.cotizaciones.actividades_emisor') as $codigo => $actividad)
                                    <option value="{{ $codigo }}">{{ $actividad }} · {{ $codigo }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="tipo_venta" class="block text-xs font-medium text-gray-700">Tipo de venta *</label>
                            <select id="tipo_venta" required class="mt-1 block w-full rounded-md border-gray-300 bg-white p-2 text-sm">
                                <option value="del_giro">Del giro</option>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <div class="pos-field-wide border-t border-[#ead8d5] pt-4">
                    <p class="text-sm font-black text-[#721d18]">Datos del cliente o receptor</p>
                </div>

                <div class="dato-empresa-venta">
                    <label for="rut" class="block text-xs font-medium text-gray-700">
                        RUT *
                    </label>
                    <input type="text" id="rut" placeholder="12.345.678-9" data-rut maxlength="12"
                        autocomplete="off"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                    <p id="mensaje-cliente" class="mt-1 text-xs text-gray-600" role="status">
                        Ingresa el RUT o RUN para buscar los datos del cliente.
                    </p>
                </div>

                <div>
                    <label id="nombre-cliente-venta-label" for="nombre_cliente" class="block text-xs font-medium text-gray-700">
                        Nombre *
                    </label>
                    <input type="text" id="nombre_cliente" maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras data-nombre-persona-empresa placeholder="Constructora SpA"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                </div>

                <div class="dato-persona-venta">
                    <label for="apellido_cliente" class="block text-xs font-medium text-gray-700">
                        Apellido(s) *
                    </label>
                    <input type="text" id="apellido_cliente" maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras placeholder="Uno o más apellidos"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                </div>

                <div class="pos-field-wide dato-empresa-venta">
                    <label for="giro_cliente" class="block text-xs font-medium text-gray-700">
                        <span id="etiqueta-giro-cliente">Giro del cliente (opcional para boleta)</span>
                    </label>
                    <input type="text" id="giro_cliente" maxlength="100" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras placeholder="Comercio de repuestos"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                </div>

                <div class="pos-input-row pos-field-wide dato-empresa-venta">
                    <div>
                        <label for="contacto_cliente" class="block text-xs font-medium text-gray-700">Contacto *</label>
                        <input type="text" id="contacto_cliente" maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras placeholder="Persona o responsable"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                    </div>
                    <div>
                        <label for="cargo" class="block text-xs font-medium text-gray-700">Cargo (opcional)</label>
                        <input type="text" id="cargo" maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras placeholder="OT, equipo o patente"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                    </div>
                </div>

                <div class="pos-input-row pos-field-wide">
                    <div>
                        <label for="correo_cliente" class="block text-xs font-medium text-gray-700">
                            Correo *
                        </label>
                        <input type="email" id="correo_cliente" maxlength="255" pattern="{{ \App\Rules\CorreoConDominio::PATRON }}" title="Ingresa un correo con dominio completo, por ejemplo nombre@ejemplo.cl" placeholder="contacto@empresa.cl"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                    </div>

                    <div>
                        <label for="telefono_cliente" class="block text-xs font-medium text-gray-700">
                            Teléfono para WhatsApp *
                        </label>
                        <div class="mt-1 flex">
                            <select id="prefijo_telefono_cliente" aria-label="Código de país"
                                class="min-w-0 rounded-l-md border border-gray-300 bg-white p-2 text-sm">
                            </select>
                            <input type="text" id="telefono_cliente" placeholder="912345678"
                                pattern="[2-9][0-9]{8}" maxlength="9" inputmode="numeric"
                                class="min-w-0 flex-1 rounded-r-md border border-l-0 border-gray-300 p-2 text-sm">
                        </div>
                    </div>
                </div>

                <div class="pos-field-wide dato-empresa-venta">
                    <label for="direccion_cliente" class="block text-xs font-medium text-gray-700">
                        Dirección *
                    </label>
                    <input type="text" id="direccion_cliente" required maxlength="255" placeholder="Faena / Dirección"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                </div>

                <div class="pos-input-row pos-field-wide">
                    <div>
                        <label for="region_cliente" class="block text-xs font-medium text-gray-700">
                            Región *
                        </label>
                        <select id="region_cliente" required
                            class="mt-1 block w-full rounded-md border-gray-300 bg-white p-2 text-sm">
                            <option value="">Selecciona una región</option>
                        </select>
                    </div>

                    <div>
                        <label for="comuna_cliente" class="block text-xs font-medium text-gray-700">
                            Comuna *
                        </label>
                        <select id="comuna_cliente" required disabled
                            class="mt-1 block w-full rounded-md border-gray-300 bg-white p-2 text-sm">
                            <option value="">Selecciona una comuna</option>
                        </select>
                    </div>
                </div>

                <div class="pos-field-wide">
                    <label for="ciudad_cliente" class="block text-xs font-medium text-gray-700">
                        Ciudad *
                    </label>
                    <select id="ciudad_cliente" required disabled class="mt-1 block w-full rounded-md border-gray-300 bg-white p-2 text-sm"><option value="">Selecciona una ciudad</option></select>
                </div>
                <div class="pos-field-wide">
                    <label for="numero_oc" class="block text-xs font-medium text-gray-700">
                        Número de orden de compra (opcional)
                    </label>
                    <input type="text" id="numero_oc" maxlength="20" pattern="[A-Za-z0-9]{1,20}" inputmode="text"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                </div>
                <div class="pos-input-row pos-field-wide">
                    <div>
                        <label for="forma_pago" class="block text-xs font-medium text-gray-700">
                            Forma de pago
                        </label>
                        <select id="forma_pago"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                            <option value="Contado">Contado</option>
                            <option value="Crédito">Crédito</option>
                        </select>
                    </div>

                    <div id="contenedor-medio-pago">
                        <label for="medio_pago" class="block text-xs font-medium text-gray-700">
                            Medio de Pago
                        </label>
                        <select id="medio_pago"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                            <option value="Efectivo">Efectivo</option>
                            <option value="Transferencia">Transferencia</option>
                            <option value="Tarjeta">Tarjeta</option>
                            <option value="Crédito">Crédito</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="pos-resumen-footer">
                <button type="button" id="registrar-venta" onclick="procesarVenta(true)"
                    class="w-full rounded-md border border-[#8f241d] bg-[#b52f25] px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-[#8f241d] disabled:opacity-50">
                    Registrar venta con datos del cliente
                </button>
            </div>

    </section>
        </div>
    </section>
    </div>

    <section id="modal-datos-cliente-servicio" class="fixed inset-0 z-[70] hidden overflow-y-auto bg-black/60 p-4"
        role="dialog" aria-modal="true" aria-labelledby="titulo-datos-cliente-servicio">
        <div class="pos-modal-panel mx-auto my-6 max-w-3xl overflow-hidden rounded-2xl border border-[#e1aaa2] shadow-2xl">
            <div class="flex items-center justify-between border-b border-[#ead8d5] px-6 py-4">
                <div>
                    <p class="text-xs font-black uppercase tracking-[.18em] text-[#a84a40]">Datos opcionales</p>
                    <h3 id="titulo-datos-cliente-servicio" class="text-xl font-black text-[#721d18]">Persona o empresa</h3>
                </div>
                <button type="button" id="cerrar-datos-cliente-servicio"
                    class="pos-modal-close flex h-10 w-10 items-center justify-center rounded-full text-2xl"
                    aria-label="Cerrar datos del cliente">&times;</button>
            </div>
            <div class="max-h-[70vh] overflow-y-auto p-5 sm:p-6">
                <fieldset>
                    <legend class="text-sm font-bold">Tipo de cliente <span class="text-[#b52f25]" aria-hidden="true">*</span></legend>
                    <div class="mt-2 flex flex-wrap gap-5">
                        <label class="flex items-center gap-2 font-semibold"><input type="radio" name="tipo_cliente_servicio" value="Persona" checked> Persona</label>
                        <label class="flex items-center gap-2 font-semibold"><input type="radio" name="tipo_cliente_servicio" value="Empresa"> Empresa</label>
                    </div>
                </fieldset>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div id="rut-cliente-servicio-wrapper" class="hidden">
                        <label for="rut_cliente_servicio" class="block text-xs font-bold text-gray-700">RUT *</label>
                        <input id="rut_cliente_servicio" data-rut maxlength="12" placeholder="12.345.678-5" autocomplete="off" class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5">
                    </div>
                    <div class="relative">
                        <label id="nombre-cliente-servicio-label" for="nombre_cliente_servicio" class="block text-xs font-bold text-gray-700">Nombre *</label>
                        <input id="nombre_cliente_servicio" required maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras data-nombre-persona-empresa placeholder="Escribe para buscar un cliente o ingresarlo" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="sugerencias-cliente-servicio" autocomplete="off" class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5">
                        <input id="cliente_id_servicio" type="hidden">
                        <div id="sugerencias-cliente-servicio" role="listbox" class="absolute left-0 top-full z-40 mt-1 hidden max-h-56 w-full overflow-y-auto rounded-md border border-[#d9aaa3] bg-white shadow-lg"></div>
                    </div>
                    <div id="apellido-cliente-servicio-wrapper">
                        <label for="apellido_cliente_servicio" class="block text-xs font-bold text-gray-700">Apellido(s) *</label>
                        <input id="apellido_cliente_servicio" maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5">
                    </div>
                    <div id="giro-cliente-servicio-wrapper" class="hidden sm:col-span-2">
                        <label for="giro_cliente_servicio" class="block text-xs font-bold text-gray-700">Giro *</label>
                        <input id="giro_cliente_servicio" maxlength="100" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras placeholder="Ej.: comercio de repuestos" class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5">
                    </div>
                    <div class="dato-empresa-servicio-interno">
                        <label for="contacto_cliente_servicio" class="block text-xs font-bold text-gray-700">Atención / contacto *</label>
                        <input id="contacto_cliente_servicio" maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras placeholder="Persona responsable" class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5">
                    </div>
                    <div>
                        <label for="correo_cliente_servicio" class="block text-xs font-bold text-gray-700">Correo *</label>
                        <input id="correo_cliente_servicio" type="email" required maxlength="255" pattern="{{ \App\Rules\CorreoConDominio::PATRON }}" placeholder="contacto@empresa.cl" class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5">
                    </div>
                    <div>
                        <label for="telefono_cliente_servicio" class="block text-xs font-bold text-gray-700">Teléfono *</label>
                        <div class="mt-1 flex">
                            <select id="prefijo_telefono_cliente_servicio" aria-label="Código de país" class="min-w-0 rounded-l-md border border-[#d9aaa3] p-2.5"></select>
                            <input id="telefono_cliente_servicio" required pattern="[2-9][0-9]{8}" maxlength="9" inputmode="numeric" placeholder="912345678" class="min-w-0 flex-1 rounded-r-md border border-l-0 border-[#d9aaa3] p-2.5">
                        </div>
                    </div>
                    <div class="dato-empresa-servicio-interno sm:col-span-2">
                        <label for="direccion_cliente_servicio" class="block text-xs font-bold text-gray-700">Dirección</label>
                        <input id="direccion_cliente_servicio" maxlength="255" class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5">
                    </div>
                    <div>
                        <label for="region_cliente_servicio" class="block text-xs font-bold text-gray-700">Región *</label>
                        <select id="region_cliente_servicio" class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5" required><option value="">Selecciona una región</option></select>
                    </div>
                    <div>
                        <label for="comuna_cliente_servicio" class="block text-xs font-bold text-gray-700">Comuna *</label>
                        <select id="comuna_cliente_servicio" disabled class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5" required><option value="">Selecciona una comuna</option></select>
                    </div>
                    <div>
                        <label for="ciudad_cliente_servicio" class="block text-xs font-bold text-gray-700">Ciudad *</label>
                        <select id="ciudad_cliente_servicio" disabled class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5" required><option value="">Selecciona una ciudad</option></select>
                    </div>
                    <div class="dato-empresa-servicio-interno">
                        <label for="cargo_cliente_servicio" class="block text-xs font-bold text-gray-700">Cargo (opcional)</label>
                        <input id="cargo_cliente_servicio" maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras placeholder="Cargo o área" class="mt-1 w-full rounded-md border border-[#d9aaa3] p-2.5">
                    </div>
                </div>
            </div>
            <div class="border-t border-[#ead8d5] p-4">
                <button type="button" id="guardar-datos-cliente-servicio" class="w-full rounded-md bg-[#b52f25] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#8f241d]">Guardar datos del cliente</button>
            </div>
        </div>
    </section>

    <section id="modal-registro-servicio" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 p-4"
        role="dialog" aria-modal="true" aria-labelledby="titulo-registro-servicio">
        <div class="pos-modal-panel rounded-2xl border border-[#e1aaa2] shadow-2xl">
            <div class="flex items-start justify-between border-b border-[#ead8d5] px-6 py-5">
                <div>
                    <p class="text-xs font-black uppercase tracking-[.18em] text-[#a84a40]">Venta de servicio manual</p>
                    <h3 id="titulo-registro-servicio" class="mt-1 text-2xl font-black text-[#241817]">Registrar servicio completado</h3>
                </div>
                <button type="button" onclick="cerrarRegistroServicio()"
                    class="pos-modal-close flex h-10 w-10 items-center justify-center rounded-full text-2xl"
                    aria-label="Cerrar registro de servicio">&times;</button>
            </div>

            <form id="form-registro-servicio" class="grid gap-4 p-6 sm:grid-cols-2" data-unsaved-changes onsubmit="return procesarServicio(event)">
                <label class="block text-sm font-bold">Tipo de servicio *
                    <select id="tipo_servicio_pos" required class="mt-1 block w-full rounded-md border p-2">
                        <option value="">Selecciona un tipo</option>
                        <option value="Mantención">Mantención</option>
                        <option value="Reparación">Reparación</option>
                        <option value="Soldadura">Soldadura</option>
                    </select>
                </label>
                <label class="block text-sm font-bold sm:col-span-2">Descripción *
                    <textarea id="descripcion_servicio_pos" minlength="10" maxlength="3000" rows="3"
                        placeholder="Describe brevemente el trabajo realizado"
                        class="mt-1 block w-full rounded-md border p-2"></textarea>
                </label>
                <label class="block text-sm font-bold">Precio del servicio (IVA incluido) *
                    <input id="precio_servicio_pos" type="number" min="0" max="99999999.99" step="0.01" required
                        class="mt-1 block w-full rounded-md border p-2">
                </label>
                <label class="block text-sm font-bold">Medio de pago *
                    <select id="medio_pago_servicio_pos" required class="mt-1 block w-full rounded-md border p-2">
                        <option value="">Selecciona un medio de pago</option>
                        @foreach(['Efectivo', 'Transferencia', 'Tarjeta', 'Otro'] as $medio)
                            <option value="{{ $medio }}">{{ $medio }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-bold sm:col-span-2">Observaciones finales
                    <textarea id="observaciones_servicio_pos" maxlength="2000" rows="3"
                        class="mt-1 block w-full rounded-md border p-2"></textarea>
                </label>
                <div class="sm:col-span-2 rounded-xl border border-[#ead8d5] p-4">
                    <label class="flex items-start gap-3 text-sm font-bold text-[#721d18]">
                        <input type="checkbox" id="registrar-datos-cliente-servicio" class="mt-1 rounded border-[#d9aaa3] text-[#b52f25]">
                        <span>Registrar datos del cliente <small class="block font-normal text-gray-600">Opcional. Se abrirá un formulario separado.</small></span>
                    </label>
                    <button type="button" id="abrir-datos-cliente-servicio"
                        class="pos-transparent-action mt-3 rounded-md border border-[#d8aaa3] px-4 py-2 text-sm font-bold text-[#721d18]" hidden>
                        Completar datos del cliente
                    </button>
                    <p id="resumen-datos-cliente-servicio" class="mt-2 hidden text-xs font-semibold text-[#8f241d]" role="status"></p>
                </div>
                <div class="sm:col-span-2">
                    <h4 class="font-black text-[#721d18]">Repuestos opcionales</h4>
                    <div id="repuestos-servicio-pos" class="mt-2 space-y-2"></div>
                    <button type="button" id="agregar-repuesto-servicio" onclick="agregarRepuestoServicio()"
                        class="mt-3 rounded-md border border-[#b52f25] px-4 py-2 font-bold text-[#9f2f25] hover:bg-[#f7e8e6] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-transparent">
                        + Agregar repuesto
                    </button>
                </div>
                <button type="submit" id="registrar-servicio-pos"
                    class="rounded-md bg-[#b52f25] px-5 py-3 font-bold text-white hover:bg-[#8f241d] sm:col-span-2">
                    Registrar servicio y venta
                </button>
            </form>
        </div>
    </section>
</div>

<script src="{{ asset('js/rut.js') }}"></script>
<script src="{{ asset('js/chile-location.js') }}"></script>

<script>
let carro = [];
let ventaEnProceso = false;
let borradorHabilitado = true;
let busquedaClienteEnProceso = false;
let modoDatosCliente = false;

const productosRepuestoPos = @json($productosRepuestoPos);
let datosClienteServicio = null;

inicializarZonaAtencion('region_cliente_servicio', 'comuna_cliente_servicio', 'ciudad_cliente_servicio');
inicializarSelectorTelefono('prefijo_telefono_cliente_servicio', 'telefono_cliente_servicio');

const modalesSelectPos = [
    document.getElementById('modal-datos-cliente'),
    document.getElementById('modal-datos-cliente-servicio'),
    document.getElementById('modal-registro-servicio'),
].filter(Boolean);

const cerrarMenusSelectPos = excepto => {
    document.querySelectorAll('.pos-select-trigger[aria-expanded="true"]').forEach(trigger => {
        if (trigger === excepto) return;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.closest('.pos-custom-select')?.querySelector('.pos-select-menu')?.setAttribute('hidden', '');
    });
};

const inicializarSelectPos = select => {
    if (select.id.startsWith('prefijo_telefono_')) return;
    if (select.dataset.posCustomSelect === 'true') return;
    select.dataset.posCustomSelect = 'true';

    const wrapper = document.createElement('div');
    wrapper.className = 'pos-custom-select';
    select.classList.remove('mt-1', 'block', 'w-full', 'min-w-0', 'rounded-l-md', 'rounded-r-md', 'border', 'border-gray-300', 'border-[#d9aaa3]', 'p-2', 'p-2.5');
    select.before(wrapper);
    wrapper.appendChild(select);

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'pos-select-trigger mt-1';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-label', select.getAttribute('aria-label') || document.querySelector(`label[for="${select.id}"]`)?.textContent.trim() || 'Seleccionar opción');
    trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>';
    wrapper.appendChild(trigger);

    const menu = document.createElement('div');
    menu.className = 'pos-select-menu';
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-label', trigger.getAttribute('aria-label'));
    menu.hidden = true;
    wrapper.appendChild(menu);

    const actualizar = () => {
        const seleccion = select.options[select.selectedIndex];
        trigger.querySelector('span').textContent = seleccion?.textContent.trim() || 'Selecciona una opción';
        wrapper.classList.toggle('is-disabled', select.disabled);
        trigger.disabled = select.disabled;
        menu.replaceChildren();

        Array.from(select.options).forEach(option => {
            const item = document.createElement('button');
            item.type = 'button';
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', option.value === select.value ? 'true' : 'false');
            item.textContent = option.textContent;
            item.disabled = option.disabled;
            item.addEventListener('click', () => {
                select.value = option.value;
                actualizar();
                trigger.setAttribute('aria-expanded', 'false');
                menu.hidden = true;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                trigger.focus();
            });
            menu.appendChild(item);
        });
    };

    trigger.addEventListener('click', () => {
        if (select.disabled) return;
        const abierto = trigger.getAttribute('aria-expanded') === 'true';
        cerrarMenusSelectPos(trigger);
        trigger.setAttribute('aria-expanded', abierto ? 'false' : 'true');
        menu.hidden = abierto;
        if (!abierto) window.posicionarMenuSelect(trigger, menu);
    });
    select.addEventListener('change', actualizar);
    wrapper.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            trigger.setAttribute('aria-expanded', 'false');
            menu.hidden = true;
            trigger.focus();
        }
    });

    const observador = new MutationObserver(actualizar);
    observador.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'selected'] });
    actualizar();
};

window.inicializarSelectPos = inicializarSelectPos;

modalesSelectPos.forEach(modal => {
    modal.querySelectorAll('select:not([id^="prefijo_telefono_"])').forEach(inicializarSelectPos);
    new MutationObserver(mutations => {
        mutations.forEach(mutation => {
            mutation.addedNodes.forEach(node => {
                if (node instanceof HTMLSelectElement && !node.id.startsWith('prefijo_telefono_')) inicializarSelectPos(node);
                if (node instanceof HTMLElement) node.querySelectorAll('select:not([id^="prefijo_telefono_"])').forEach(inicializarSelectPos);
            });
        });
    }).observe(modal, { childList: true, subtree: true });
});

document.addEventListener('click', event => {
    if (!event.target.closest('.pos-custom-select')) cerrarMenusSelectPos();
});

const actualizarTipoClienteServicio = () => {
    const esEmpresa = document.querySelector('input[name="tipo_cliente_servicio"]:checked')?.value === 'Empresa';
    document.getElementById('rut-cliente-servicio-wrapper').classList.toggle('hidden', !esEmpresa);
    document.getElementById('apellido-cliente-servicio-wrapper').classList.toggle('hidden', esEmpresa);
    document.getElementById('nombre-cliente-servicio-label').textContent = esEmpresa ? 'Razón social *' : 'Nombre *';
    document.getElementById('nombre_cliente_servicio').placeholder = esEmpresa ? 'Razón social' : 'Nombre';
    document.getElementById('nombre_cliente_servicio').maxLength = esEmpresa ? 50 : 25;
    document.getElementById('giro-cliente-servicio-wrapper').classList.toggle('hidden', !esEmpresa);
    document.getElementById('giro_cliente_servicio').required = esEmpresa;
    document.getElementById('giro_cliente_servicio').disabled = !esEmpresa;
    document.getElementById('rut_cliente_servicio').required = esEmpresa;
    document.getElementById('rut_cliente_servicio').disabled = !esEmpresa;
    document.getElementById('apellido_cliente_servicio').required = !esEmpresa;
    document.getElementById('apellido_cliente_servicio').disabled = esEmpresa;
    document.querySelectorAll('.dato-empresa-servicio-interno').forEach(campo => {
        campo.classList.toggle('hidden', !esEmpresa);
        campo.querySelectorAll('input, select').forEach(input => input.disabled = !esEmpresa);
    });
    document.getElementById('contacto_cliente_servicio').required = esEmpresa;
};
document.querySelectorAll('input[name="tipo_cliente_servicio"]').forEach(radio => {
    radio.addEventListener('change', actualizarTipoClienteServicio);
});
actualizarTipoClienteServicio();

(() => {
    const nombre = document.getElementById('nombre_cliente_servicio');
    const rut = document.getElementById('rut_cliente_servicio');
    const clienteId = document.getElementById('cliente_id_servicio');
    const sugerencias = document.getElementById('sugerencias-cliente-servicio');
    let temporizador;
    let controlador;
    let consulta = 0;
    let autocompletando = false;

    const cerrar = () => {
        sugerencias.classList.add('hidden');
        nombre.setAttribute('aria-expanded', 'false');
        nombre.removeAttribute('aria-activedescendant');
    };

    const aplicar = cliente => {
        autocompletando = true;
        const radio = document.querySelector(`input[name="tipo_cliente_servicio"][value="${cliente.tipo_cliente}"]`);
        if (radio) {
            radio.checked = true;
            radio.dispatchEvent(new Event('change'));
        }
        clienteId.value = cliente.id_cliente;
        nombre.value = cliente.tipo_cliente === 'Empresa'
            ? (cliente.razon_social || cliente.nombre)
            : cliente.nombre;
        rut.value = cliente.rut || '';
        document.getElementById('apellido_cliente_servicio').value = cliente.apellido || '';
        document.getElementById('contacto_cliente_servicio').value = cliente.contacto || '';
        document.getElementById('cargo_cliente_servicio').value = cliente.cargo || '';
        document.getElementById('giro_cliente_servicio').value = cliente.giro || '';
        document.getElementById('correo_cliente_servicio').value = cliente.correo || '';
        document.getElementById('telefono_cliente_servicio').value = window.telefonoNacionalChile(cliente.telefono);
        document.getElementById('direccion_cliente_servicio').value = cliente.direccion || '';

        const region = document.getElementById('region_cliente_servicio');
        const comuna = document.getElementById('comuna_cliente_servicio');
        const ciudad = document.getElementById('ciudad_cliente_servicio');
        if (!region.dataset.zonaBloqueada) {
            region.value = cliente.region || '';
            region.dispatchEvent(new Event('change'));
            comuna.value = cliente.comuna || '';
            comuna.dispatchEvent(new Event('change'));
            ciudad.value = cliente.ciudad || '';
            ciudad.dispatchEvent(new Event('change'));
        }

        autocompletando = false;
        cerrar();
        nombre.focus();
    };

    const mostrar = clientes => {
        sugerencias.replaceChildren();
        if (!clientes.length) {
            const vacio = document.createElement('p');
            vacio.className = 'px-3 py-2 text-sm text-gray-500';
            vacio.textContent = 'No hay clientes registrados con esa búsqueda.';
            sugerencias.append(vacio);
        } else {
            clientes.forEach((cliente, indice) => {
                const opcion = document.createElement('button');
                opcion.type = 'button';
                opcion.id = `cliente-servicio-opcion-${cliente.id_cliente}`;
                opcion.className = 'block w-full border-b border-[#ead8d5] px-3 py-2 text-left hover:bg-red-50 focus:bg-red-50';
                opcion.setAttribute('role', 'option');
                opcion.innerHTML = '<strong class="block text-sm text-[#241817]"></strong><span class="block text-xs text-gray-500"></span>';
                opcion.children[0].textContent = cliente.razon_social || cliente.nombre_completo;
                opcion.children[1].textContent = [
                    cliente.tipo_cliente,
                    cliente.rut,
                    cliente.correo,
                ].filter(Boolean).join(' · ');
                opcion.dataset.indice = indice;
                opcion.addEventListener('click', () => aplicar(cliente));
                sugerencias.append(opcion);
            });
        }
        sugerencias.classList.remove('hidden');
        nombre.setAttribute('aria-expanded', 'true');
    };

    const buscar = async campo => {
        const texto = campo.value.trim();
        controlador?.abort();
        const numero = ++consulta;
        if (texto.length < 2) {
            cerrar();
            return;
        }

        controlador = new AbortController();
        try {
            const respuesta = await fetch(
                '{{ route('pos.clientes.buscar') }}?' + new URLSearchParams({ buscar: texto }),
                { headers: { Accept: 'application/json' }, signal: controlador.signal }
            );
            const clientes = await respuesta.json();
            if (numero !== consulta) return;
            if (!respuesta.ok) throw new Error(clientes.message || 'No se pudieron buscar clientes.');
            mostrar(clientes);
        } catch (error) {
            if (error.name !== 'AbortError' && numero === consulta) {
                cerrar();
                console.error('No se pudieron buscar clientes:', error);
            }
        }
    };

    [nombre, rut].forEach(campo => {
        campo.addEventListener('input', () => {
            if (!autocompletando) clienteId.value = '';
            clearTimeout(temporizador);
            cerrar();
            temporizador = setTimeout(() => buscar(campo), 250);
        });
    });

    document.querySelectorAll('input[name="tipo_cliente_servicio"]').forEach(radio => {
        radio.addEventListener('change', () => {
            if (!autocompletando) clienteId.value = '';
        });
    });

    nombre.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            cerrar();
            return;
        }
        if (event.key === 'ArrowDown') {
            const primera = sugerencias.querySelector('button');
            if (primera) {
                event.preventDefault();
                primera.focus();
            }
        }
    });

    sugerencias.addEventListener('keydown', event => {
        const opciones = Array.from(sugerencias.querySelectorAll('button'));
        const indice = opciones.indexOf(document.activeElement);
        if (event.key === 'ArrowDown' && indice >= 0) {
            event.preventDefault();
            opciones[(indice + 1) % opciones.length].focus();
        } else if (event.key === 'ArrowUp' && indice >= 0) {
            event.preventDefault();
            if (indice === 0) nombre.focus();
            else opciones[indice - 1].focus();
        } else if (event.key === 'Escape') {
            cerrar();
            nombre.focus();
        }
    });

    document.addEventListener('click', event => {
        if (!nombre.closest('.relative').contains(event.target)) cerrar();
    });
})();

document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    if (!document.getElementById('modal-datos-cliente-servicio').classList.contains('hidden')) {
        document.getElementById('modal-datos-cliente-servicio').classList.add('hidden');
        document.getElementById('modal-registro-servicio').classList.remove('hidden');
        return;
    }
    if (!document.getElementById('modal-datos-cliente').classList.contains('hidden')) {
        ocultarDatosCliente();
    }
    if (!document.getElementById('modal-registro-servicio').classList.contains('hidden')) {
        cerrarRegistroServicio();
    }
});

function abrirRegistroServicio() {
    document.getElementById('modal-registro-servicio').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    document.getElementById('tipo_servicio_pos').focus();
}

function cerrarRegistroServicio() {
    document.getElementById('modal-registro-servicio').classList.add('hidden');
    document.body.style.overflow = '';
    document.getElementById('abrir-registro-servicio').focus();
}

const registroDatosClienteServicio = document.getElementById('registrar-datos-cliente-servicio');
const abrirDatosClienteServicio = document.getElementById('abrir-datos-cliente-servicio');

registroDatosClienteServicio.addEventListener('change', () => {
    abrirDatosClienteServicio.hidden = registroDatosClienteServicio.checked ? false : true;
    if (!registroDatosClienteServicio.checked) {
        datosClienteServicio = null;
        document.getElementById('resumen-datos-cliente-servicio').classList.add('hidden');
    }
});

abrirDatosClienteServicio.addEventListener('click', () => {
    document.getElementById('modal-registro-servicio').classList.add('hidden');
    document.getElementById('modal-datos-cliente-servicio').classList.remove('hidden');
    document.getElementById('nombre_cliente_servicio').focus();
});

document.getElementById('cerrar-datos-cliente-servicio').addEventListener('click', () => {
    document.getElementById('modal-datos-cliente-servicio').classList.add('hidden');
    document.getElementById('modal-registro-servicio').classList.remove('hidden');
});

document.getElementById('guardar-datos-cliente-servicio').addEventListener('click', () => {
    const tipoCliente = document.querySelector('input[name="tipo_cliente_servicio"]:checked')?.value || 'Persona';
    const rut = document.getElementById('rut_cliente_servicio').value.trim();
    const nombre = document.getElementById('nombre_cliente_servicio').value.trim();
    const apellido = document.getElementById('apellido_cliente_servicio').value.trim();
    const giro = document.getElementById('giro_cliente_servicio').value.trim();
    const contacto = document.getElementById('contacto_cliente_servicio').value.trim();
    const correo = document.getElementById('correo_cliente_servicio');
    const telefono = document.getElementById('telefono_cliente_servicio').value.trim();

    const region = document.getElementById('region_cliente_servicio').value;
    const comuna = document.getElementById('comuna_cliente_servicio').value;
    const ciudad = document.getElementById('ciudad_cliente_servicio').value;
    if (!nombre || !correo.value.trim() || !telefono || !region || !comuna || !ciudad
        || (tipoCliente === 'Persona' ? !apellido : !rut || !contacto)) {
        window.resmapAlert(tipoCliente === 'Persona'
            ? 'Completa nombre, apellido(s), correo, teléfono y ubicación.'
            : 'Completa los datos obligatorios de la empresa y su ubicación.', 'warning');
        return;
    }
    if (!correo.checkValidity()) {
        window.resmapAlert('Ingresa un correo válido.', 'warning');
        return;
    }
    if (tipoCliente === 'Empresa' && !giro) {
        window.resmapAlert('Completa el giro de la empresa.', 'warning');
        return;
    }
    if (!/^[2-9]\d{8}$/.test(telefono)) {
        window.resmapAlert('Ingresa los 9 dígitos del teléfono chileno.', 'warning');
        return;
    }

    datosClienteServicio = {
        cliente_id: document.getElementById('cliente_id_servicio').value || null,
        tipo_cliente: tipoCliente,
        rut,
        nombre_cliente: nombre,
        apellido,
        contacto,
        cargo: document.getElementById('cargo_cliente_servicio').value.trim(),
        giro_cliente: giro,
        correo_cliente: correo.value.trim(),
        telefono_cliente: document.getElementById('prefijo_telefono_cliente_servicio').value + telefono,
        direccion_cliente: document.getElementById('direccion_cliente_servicio').value.trim(),
        region_cliente: region,
        comuna_cliente: comuna,
        ciudad_cliente: ciudad
    };

    const resumen = document.getElementById('resumen-datos-cliente-servicio');
    resumen.textContent = `${tipoCliente}: ${[nombre, apellido].filter(Boolean).join(' ')}`;
    resumen.classList.remove('hidden');
    document.getElementById('modal-datos-cliente-servicio').classList.add('hidden');
    document.getElementById('modal-registro-servicio').classList.remove('hidden');
});

function actualizarBotonAgregarRepuesto() {
    const boton = document.getElementById('agregar-repuesto-servicio');
    const filas = Array.from(document.querySelectorAll('#repuestos-servicio-pos [data-repuesto]'));
    boton.disabled = filas.some(fila => !fila.querySelector('input[name$="[id_producto]"]')?.value);
}

function agregarRepuestoServicio() {
    const contenedor = document.getElementById('repuestos-servicio-pos');
    if (document.getElementById('agregar-repuesto-servicio').disabled) return;

    const indice = contenedor.children.length;
    const fila = document.createElement('div');
    fila.className = 'flex flex-wrap items-start gap-2';
    fila.dataset.repuesto = 'true';

    const buscador = document.createElement('div');
    buscador.className = 'relative min-w-56 flex-1';
    const productoId = document.createElement('input');
    productoId.type = 'hidden';
    productoId.name = `repuestos[${indice}][id_producto]`;
    const buscar = document.createElement('input');
    buscar.type = 'text';
    buscar.required = true;
    buscar.autocomplete = 'off';
    buscar.placeholder = 'Escribe nombre o código del repuesto';
    buscar.className = 'w-full rounded-md border p-2';
    buscar.setAttribute('role', 'combobox');
    buscar.setAttribute('aria-autocomplete', 'list');
    buscar.setAttribute('aria-expanded', 'false');
    const opciones = document.createElement('div');
    opciones.className = 'absolute left-0 top-full z-40 mt-1 hidden max-h-56 w-full overflow-y-auto rounded-md border border-[#d9aaa3] bg-white shadow-lg';
    opciones.setAttribute('role', 'listbox');
    buscador.append(buscar, productoId, opciones);

    const mostrarOpciones = () => {
        const termino = buscar.value.trim().toLocaleLowerCase('es');
        opciones.replaceChildren();
        productoId.value = '';
        buscar.setCustomValidity(termino ? 'Selecciona un repuesto de las recomendaciones.' : '');
        if (!termino) {
            opciones.classList.add('hidden');
            buscar.setAttribute('aria-expanded', 'false');
            return;
        }
        const coincidencias = productosRepuestoPos
            .filter(producto => `${producto.nombre} ${producto.codigo || ''}`.toLocaleLowerCase('es').includes(termino))
            .slice(0, 8);
        if (!coincidencias.length) {
            const vacio = document.createElement('p');
            vacio.className = 'px-3 py-2 text-sm text-gray-500';
            vacio.textContent = 'No se encontraron repuestos.';
            opciones.append(vacio);
        }
        coincidencias.forEach(producto => {
            const opcion = document.createElement('button');
            opcion.type = 'button';
            opcion.className = 'block w-full border-b border-[#ead8d5] px-3 py-2 text-left text-sm hover:bg-red-50 focus:bg-red-50';
            opcion.innerHTML = '<strong class="block"></strong><span class="block text-xs text-gray-500"></span>';
            opcion.children[0].textContent = producto.nombre;
            opcion.children[1].textContent =
                `${producto.codigo || 'Sin código'} · $ ${Number(producto.precio).toLocaleString('es-CL')}`;
            opcion.addEventListener('click', () => {
                productoId.value = producto.id_producto;
                buscar.value = `${producto.nombre} · ${producto.codigo || 'Sin código'}`;
                buscar.setCustomValidity('');
                opciones.classList.add('hidden');
                buscar.setAttribute('aria-expanded', 'false');
                cantidad.focus();
                actualizarBotonAgregarRepuesto();
            });
            opciones.append(opcion);
        });
        opciones.classList.remove('hidden');
        buscar.setAttribute('aria-expanded', 'true');
    };
    buscar.addEventListener('input', () => {
        mostrarOpciones();
        actualizarBotonAgregarRepuesto();
    });
    buscar.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            opciones.classList.add('hidden');
            buscar.setAttribute('aria-expanded', 'false');
        } else if (event.key === 'ArrowDown') {
            const primera = opciones.querySelector('button');
            if (primera) {
                event.preventDefault();
                primera.focus();
            }
        }
    });
    opciones.addEventListener('keydown', event => {
        const botones = Array.from(opciones.querySelectorAll('button'));
        const actual = botones.indexOf(document.activeElement);
        if (event.key === 'ArrowDown' && actual >= 0) {
            event.preventDefault();
            botones[(actual + 1) % botones.length].focus();
        } else if (event.key === 'ArrowUp' && actual >= 0) {
            event.preventDefault();
            if (actual === 0) buscar.focus();
            else botones[actual - 1].focus();
        }
    });

    const cantidad = document.createElement('input');
    cantidad.type = 'number';
    cantidad.name = `repuestos[${indice}][cantidad]`;
    cantidad.min = '1';
    cantidad.max = '99999';
    cantidad.value = '1';
    cantidad.required = true;
    cantidad.className = 'w-24 rounded-md border p-2';
    cantidad.setAttribute('aria-label', 'Cantidad');

    const quitar = document.createElement('button');
    quitar.type = 'button';
    quitar.className = 'rounded-md border border-[#d9aaa3] px-3 py-2 text-sm font-bold text-[#9f2f25]';
    quitar.textContent = 'Quitar producto';
    quitar.onclick = () => {
        fila.remove();
        actualizarBotonAgregarRepuesto();
    };

    fila.append(buscador, cantidad, quitar);
    contenedor.append(fila);
    buscar.focus();
    actualizarBotonAgregarRepuesto();
}

let temporizadorAvisoDatos;

function mostrarDatosCliente() {
    if (!carro.length) {
        const aviso = document.getElementById('aviso-datos-sin-productos');
        aviso.hidden = false;
        clearTimeout(temporizadorAvisoDatos);
        temporizadorAvisoDatos = setTimeout(() => { aviso.hidden = true; }, 3000);
        return;
    }
    modoDatosCliente = true;
    document.getElementById('contenedor-medio-pago').classList.remove('hidden');
    document.getElementById('modal-datos-cliente').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    document.getElementById('tipo_documento').focus();
}

function ocultarDatosCliente() {
    modoDatosCliente = false;
    document.getElementById('contenedor-medio-pago').classList.add('hidden');
    document.getElementById('modal-datos-cliente').classList.add('hidden');
    document.body.style.overflow = '';
    document.getElementById('abrir-datos-cliente').focus();
}

const claveBorrador = 'resmap-pos-venta-pendiente';
const claveIdempotenciaBorrador = 'resmap-pos-venta-idempotencia';

function obtenerClaveIdempotencia() {
    let clave = sessionStorage.getItem(claveIdempotenciaBorrador);
    if (!clave) {
        clave = typeof crypto.randomUUID === 'function'
            ? crypto.randomUUID()
            : '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, caracter =>
                (Number(caracter) ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> Number(caracter) / 4).toString(16)
            );
        sessionStorage.setItem(claveIdempotenciaBorrador, clave);
    }

    return clave;
}

const idsCamposCliente = [
    'rut',
    'nombre_cliente',
    'apellido_cliente',
    'contacto_cliente',
    'cargo',
    'giro_cliente',
    'correo_cliente',
    'prefijo_telefono_cliente',
    'telefono_cliente',
    'direccion_cliente',
    'region_cliente',
    'comuna_cliente',
    'ciudad_cliente',
    'acteco_emisor',
    'tipo_venta',
    'numero_oc',
    'tipo_documento',
    'forma_pago',
    'medio_pago'
];

inicializarZonaAtencion('region_cliente', 'comuna_cliente', 'ciudad_cliente');
inicializarSelectorTelefono('prefijo_telefono_cliente', 'telefono_cliente');

const comunaCliente = document.getElementById('comuna_cliente');
const ciudadCliente = document.getElementById('ciudad_cliente');
const tipoDocumentoSelect = document.getElementById('tipo_documento');
const giroClienteInput = document.getElementById('giro_cliente');
const etiquetaGiroCliente = document.getElementById('etiqueta-giro-cliente');
const campoEmisorDocumento = document.querySelector('.dato-emisor-documento');
const direccionClienteInput = document.getElementById('direccion_cliente');
const regionClienteSelect = document.getElementById('region_cliente');
const comunaClienteSelect = document.getElementById('comuna_cliente');

function actualizarRequisitoGiro() {
    const requiereGiro = tipoDocumentoSelect.value === 'Factura Electrónica';
    const persona = !requiereGiro;
    document.querySelectorAll('.dato-persona-venta').forEach(campo => {
        campo.classList.toggle('hidden', !persona);
        campo.querySelectorAll('input, select').forEach(input => input.disabled = !persona);
    });
    document.querySelectorAll('.dato-empresa-venta').forEach(campo => {
        campo.classList.toggle('hidden', !requiereGiro);
        campo.querySelectorAll('input, select').forEach(input => input.disabled = !requiereGiro);
    });
    document.getElementById('nombre-cliente-venta-label').textContent = requiereGiro
        ? 'Razón social *'
        : 'Nombre *';
    document.getElementById('nombre_cliente').maxLength = requiereGiro ? 50 : 25;
    document.getElementById('apellido_cliente').required = persona;
    giroClienteInput.required = requiereGiro;
    etiquetaGiroCliente.textContent = requiereGiro
        ? 'Giro del cliente *'
        : 'Giro del cliente (opcional para boleta)';
    direccionClienteInput.required = requiereGiro;
    regionClienteSelect.required = true;
    comunaClienteSelect.required = true;
    ciudadCliente.required = true;
    campoEmisorDocumento?.classList.toggle('hidden', !requiereGiro);
    document.getElementById('acteco_emisor').disabled = !requiereGiro;
    document.getElementById('tipo_venta').disabled = !requiereGiro;
    document.getElementById('rut').required = requiereGiro;
    document.getElementById('nombre_cliente').required = requiereGiro;
    document.getElementById('contacto_cliente').required = requiereGiro;
    document.getElementById('correo_cliente').required = true;
    document.getElementById('telefono_cliente').required = true;
}

tipoDocumentoSelect.addEventListener('change', actualizarRequisitoGiro);
actualizarRequisitoGiro();

function guardarBorrador() {
    if (!borradorHabilitado) return;

    const campos = {};

    idsCamposCliente.forEach(id => {
        campos[id] = document.getElementById(id).value;
    });

    try {
        sessionStorage.setItem(
            claveBorrador,
            JSON.stringify({ campos, carro })
        );
    } catch (error) {
        console.error('No se pudo guardar la venta pendiente:', error);
    }
}

function restaurarBorrador() {
    try {
        const contenido = sessionStorage.getItem(claveBorrador);
        if (!contenido) return;

        const borrador = JSON.parse(contenido);
        const campos = borrador.campos || {};

        idsCamposCliente.forEach(id => {
            if (id === 'region_cliente' || id === 'comuna_cliente' || id === 'ciudad_cliente') return;

            if (typeof campos[id] === 'string') {
                if (id === 'prefijo_telefono_cliente') return;
                document.getElementById(id).value = id === 'telefono_cliente' && campos.prefijo_telefono_cliente === '+569'
                    ? window.telefonoNacionalChile(campos[id])
                    : campos[id];
            }
        });

        document.getElementById('prefijo_telefono_cliente')
            .dispatchEvent(new Event('change'));

        const region = document.getElementById('region_cliente');
        const comuna = document.getElementById('comuna_cliente');

        if (!region.dataset.zonaBloqueada) {
            region.value = campos.region_cliente || '';
            region.dispatchEvent(new Event('change'));
            comuna.value = campos.comuna_cliente || '';
            comuna.dispatchEvent(new Event('change'));
            ciudadCliente.value = campos.ciudad_cliente || '';
            ciudadCliente.dispatchEvent(new Event('change'));
        }

        if (Array.isArray(borrador.carro)) {
            carro = borrador.carro.map(item => ({
                id_producto: Number(item.id_producto),
                nombre: String(item.nombre || ''),
                codigo: String(item.codigo || 'Sin código'),
                precio: Number(item.precio),
                cantidad: Number(item.cantidad),
                stockMax: Number(item.stockMax)
            })).filter(item =>
                Number.isInteger(item.id_producto) &&
                item.id_producto > 0 &&
                Number.isFinite(item.precio) &&
                item.precio >= 0 &&
                Number.isInteger(item.cantidad) &&
                item.cantidad > 0 &&
                Number.isFinite(item.stockMax)
            );
        }

        if (campos.rut || carro.length) {
            document.getElementById('mensaje-cliente').textContent =
                'Venta pendiente recuperada. Puedes seguir agregando productos.';
        }
    } catch (error) {
        console.error('No se pudo recuperar la venta pendiente:', error);
    }
}

function limpiarBorrador() {
    borradorHabilitado = false;

    try {
        sessionStorage.removeItem(claveBorrador);
        sessionStorage.removeItem(claveIdempotenciaBorrador);
    } catch (error) {
        console.error('No se pudo limpiar el borrador:', error);
    }

    carro = [];
    renderCarro();
}

const buscadorProducto = document.getElementById('buscar-producto');
const listaSugerencias = document.getElementById('lista-sugerencias');
const selectorProductos = document.getElementById('selector-productos');

let temporizadorProductos;
let controladorProductos;
let consultaProductos = 0;

function cerrarSugerencias() {
    clearTimeout(temporizadorProductos);
    controladorProductos?.abort();
    consultaProductos++;
    listaSugerencias.style.display = 'none';
}

async function mostrarSugerencias() {
    const texto = buscadorProducto.value.trim();
    listaSugerencias.replaceChildren();
    controladorProductos?.abort();
    const consulta = ++consultaProductos;
    if (!texto) {
        cerrarSugerencias();
        return;
    }

    controladorProductos = new AbortController();
    let coincidencias;
    try {
        const respuesta = await fetch('{{ route('pos.productos.buscar') }}?' + new URLSearchParams({ buscar: texto }), {
            headers: { 'Accept': 'application/json' },
            signal: controladorProductos.signal
        });
        const datos = await respuesta.json();
        if (!respuesta.ok) throw new Error(datos.message || 'No se pudieron buscar productos.');
        if (consulta !== consultaProductos) return;
        coincidencias = datos;
    } catch (error) {
        if (error.name === 'AbortError' || consulta !== consultaProductos) return;
        listaSugerencias.textContent = 'No se pudieron buscar productos. Inténtalo nuevamente.';
        listaSugerencias.style.display = 'block';
        console.error('Error al buscar productos:', error);
        return;
    }

    if (!coincidencias.length) {
        const mensaje = document.createElement('p');
        mensaje.className = 'px-3 py-3 text-sm text-gray-500';
        mensaje.textContent = 'No se encontraron productos.';
        listaSugerencias.append(mensaje);
    }

    coincidencias.forEach(producto => {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className =
            'block w-full border-b border-gray-100 px-3 py-2 text-left hover:bg-red-50 focus:bg-red-50';

        const nombre = document.createElement('span');
        nombre.className = 'block text-sm font-medium text-gray-900';
        nombre.textContent = producto.nombre;

        const codigo = document.createElement('span');
        codigo.className = 'block text-xs text-gray-500';
        codigo.textContent = `${producto.codigo || 'Sin código'} · $ ${Number(producto.precio).toLocaleString('es-CL')} · Stock: ${producto.stock}`;

        boton.append(nombre, codigo);

        boton.addEventListener('click', () => {
            agregarAlCarro(Number(producto.id_producto), producto.nombre, producto.codigo || 'Sin código', Number(producto.precio), Number(producto.stock));
            buscadorProducto.value = '';
            cerrarSugerencias();
            buscadorProducto.focus();
        });

        listaSugerencias.append(boton);
    });

    listaSugerencias.style.display = 'block';
}

buscadorProducto.addEventListener('input', () => {
    clearTimeout(temporizadorProductos);
    controladorProductos?.abort();
    consultaProductos++;
    listaSugerencias.style.display = 'none';
    temporizadorProductos = setTimeout(mostrarSugerencias, 250);
});
buscadorProducto.addEventListener('focus', mostrarSugerencias);

selectorProductos.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        buscadorProducto.focus();
        cerrarSugerencias();
        return;
    }

    if (event.key === 'ArrowDown' && event.target === buscadorProducto) {
        const primera = listaSugerencias.querySelector('button');

        if (primera) {
            event.preventDefault();
            primera.focus();
        }

        return;
    }

    if (event.key === 'Enter' && event.target === buscadorProducto && listaSugerencias.style.display !== 'none') {
        const primera = listaSugerencias.querySelector('button');
        if (primera) {
            event.preventDefault();
            primera.click();
        }
        return;
    }

    const opciones = Array.from(listaSugerencias.querySelectorAll('button'));
    const indice = opciones.indexOf(document.activeElement);

    if (indice !== -1 && event.key === 'ArrowDown') {
        event.preventDefault();
        opciones[(indice + 1) % opciones.length].focus();
    } else if (indice !== -1 && event.key === 'ArrowUp') {
        event.preventDefault();

        if (indice === 0) {
            buscadorProducto.focus();
        } else {
            opciones[indice - 1].focus();
        }
    }
});

document.addEventListener('click', event => {
    if (!selectorProductos.contains(event.target)) cerrarSugerencias();
});

selectorProductos.addEventListener('focusout', event => {
    if (!selectorProductos.contains(event.relatedTarget)) cerrarSugerencias();
});

function agregarAlCarro(id_producto, nombre, codigo, precio, stockMax) {
    if (stockMax <= 0) {
        window.resmapAlert('El producto no tiene stock disponible.', 'warning');
        return;
    }

    const existente = carro.find(item => item.id_producto === id_producto);

    if (existente) {
        existente.stockMax = stockMax;
        existente.precio = precio;
        existente.codigo = codigo;

        if (existente.cantidad < stockMax) {
            existente.cantidad++;
        } else {
            window.resmapAlert('Stock máximo alcanzado.', 'warning');
        }
    } else {
        carro.push({
            id_producto,
            nombre,
            codigo,
            precio,
            cantidad: 1,
            stockMax
        });
    }

    renderCarro();
}

function cambiarCantidad(id_producto, delta) {
    const item = carro.find(producto => producto.id_producto === id_producto);
    if (!item) return;

    const nuevaCantidad = item.cantidad + delta;

    if (nuevaCantidad <= 0) {
        carro = carro.filter(producto => producto.id_producto !== id_producto);
    } else if (delta > 0 && nuevaCantidad > item.stockMax) {
        window.resmapAlert('Stock máximo alcanzado.', 'warning');
        return;
    } else {
        item.cantidad = nuevaCantidad;
    }

    renderCarro();
}

function renderCarro() {
    const tbody = document.getElementById('carro-items');
    tbody.replaceChildren();
    document.getElementById('carro-vacio').hidden = carro.length > 0;
    const botonDatosCliente = document.getElementById('abrir-datos-cliente');
    if (botonDatosCliente) botonDatosCliente.setAttribute('aria-disabled', String(carro.length === 0));
    const avisoDatos = document.getElementById('aviso-datos-sin-productos');
    if (avisoDatos && carro.length > 0) {
        clearTimeout(temporizadorAvisoDatos);
        avisoDatos.hidden = true;
    }

    let total = 0;

    carro.forEach(item => {
        const subtotal = item.precio * item.cantidad;
        total += subtotal;

        const fila = document.createElement('tr');
        fila.innerHTML =
            '<td class="text-xs font-bold text-[#721d18]"></td>' +
            '<td class="text-sm font-bold leading-tight text-[#241817]"></td>' +
            '<td></td>' +
            '<td class="text-right text-sm"></td>' +
            '<td class="text-right text-sm font-bold text-[#721d18]"></td>';

        fila.children[0].textContent = item.codigo || 'Sin código';
        fila.children[1].textContent = item.nombre;
        fila.children[3].textContent = '$ ' + item.precio.toLocaleString('es-CL');
        fila.children[4].textContent = '$ ' + subtotal.toLocaleString('es-CL');

        const menos = document.createElement('button');
        menos.type = 'button';
        menos.className = 'pos-transparent-action h-9 w-9 rounded-md border border-[#d9aaa3] text-lg font-bold text-[#8f241d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f241d]';
        menos.textContent = '-';
        menos.setAttribute('aria-label', `Disminuir cantidad de ${item.nombre}`);
        menos.onclick = () => cambiarCantidad(item.id_producto, -1);

        const cantidad = document.createElement('span');
        cantidad.className = 'min-w-6 text-center text-base font-bold text-[#241817]';
        cantidad.textContent = item.cantidad;

        const mas = document.createElement('button');
        mas.type = 'button';
        mas.className = 'pos-transparent-action h-9 w-9 rounded-md border border-[#d9aaa3] text-lg font-bold text-[#8f241d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f241d]';
        mas.textContent = '+';
        mas.setAttribute('aria-label', `Aumentar cantidad de ${item.nombre}`);
        mas.onclick = () => cambiarCantidad(item.id_producto, 1);

        fila.children[2].className = 'flex items-center justify-center gap-1';
        fila.children[2].append(menos, cantidad, mas);

        const quitar = document.createElement('button');
        quitar.type = 'button';
        quitar.className = 'inline-flex h-9 w-9 items-center justify-center rounded-md text-[#a12b24] hover:bg-[#f7e8e6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f241d]';
        quitar.innerHTML = '<svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>';
        quitar.setAttribute('aria-label', `Eliminar ${item.nombre} de la venta`);
        quitar.onclick = () => cambiarCantidad(
            item.id_producto,
            -item.cantidad
        );

        fila.children[2].append(quitar);
        tbody.append(fila);
    });

    const factorIvaPos = 1 + {{ json_encode((float) $porcentajeIva) }} / 100;
    const neto = Math.round(total / factorIvaPos);
    const iva = total - neto;

    document.getElementById('label-neto').textContent =
        '$ ' + neto.toLocaleString('es-CL');
    document.getElementById('label-iva').textContent =
        '$ ' + iva.toLocaleString('es-CL');
    document.getElementById('label-total').textContent =
        '$ ' + total.toLocaleString('es-CL');

    guardarBorrador();
}

async function procesarServicio(event) {
    event.preventDefault();
    if (ventaEnProceso) return;

    if (registroDatosClienteServicio.checked && !datosClienteServicio) {
        window.resmapAlert('Completa y guarda los datos opcionales del cliente.', 'warning');
        abrirDatosClienteServicio.click();
        return;
    }

    const repuestos = [...document.querySelectorAll('#repuestos-servicio-pos [data-repuesto], #repuestos-servicio-pos > div')].map(fila => {
        const idProducto = fila.querySelector('input[name$="[id_producto]"]')?.value;
        const cantidad = fila.querySelector('input[type="number"]')?.value;
        return idProducto ? { id_producto: Number(idProducto), cantidad: Number(cantidad) } : null;
    }).filter(Boolean);

    const datos = {
        con_datos_cliente: registroDatosClienteServicio.checked && datosClienteServicio !== null,
        tipo_servicio: document.getElementById('tipo_servicio_pos').value,
        detalle_servicio: document.getElementById('descripcion_servicio_pos').value.trim(),
        descripcion_servicio: document.getElementById('descripcion_servicio_pos').value.trim(),
        precio_servicio: document.getElementById('precio_servicio_pos').value,
        medio_pago: document.getElementById('medio_pago_servicio_pos').value,
        observaciones: document.getElementById('observaciones_servicio_pos').value.trim(),
        repuestos
    };

    if (datosClienteServicio) {
        Object.assign(datos, {
            cliente_id: datosClienteServicio.cliente_id,
            tipo_cliente: datosClienteServicio.tipo_cliente,
            rut: datosClienteServicio.rut,
            nombre_cliente: datosClienteServicio.nombre_cliente,
            apellido: datosClienteServicio.apellido,
            contacto: datosClienteServicio.contacto,
            cargo: datosClienteServicio.cargo,
            giro_cliente: datosClienteServicio.giro_cliente,
            correo_cliente: datosClienteServicio.correo_cliente,
            telefono_cliente: datosClienteServicio.telefono_cliente,
            direccion_cliente: datosClienteServicio.direccion_cliente,
            region_cliente: datosClienteServicio.region_cliente,
            comuna_cliente: datosClienteServicio.comuna_cliente,
            ciudad_cliente: datosClienteServicio.ciudad_cliente
        });
    }

    if (!datos.tipo_servicio || !datos.descripcion_servicio || !datos.precio_servicio || !datos.medio_pago) {
        window.resmapAlert('Completa el tipo, descripción, precio y medio de pago del servicio.', 'warning');
        return;
    }

    const confirmacion = await window.resmapConfirm(
        `Tipo: ${datos.tipo_servicio}\nDescripción: ${datos.descripcion_servicio}\nPrecio: $ ${Number(datos.precio_servicio).toLocaleString('es-CL')}\nMedio de pago: ${datos.medio_pago}\nRepuestos: ${repuestos.length ? repuestos.length : 'ninguno'}\n\n¿Registrar el servicio como venta pagada?`,
        { title: 'Confirmar servicio', confirmText: 'Registrar servicio' }
    );
    if (!confirmacion) return;

    const boton = document.getElementById('registrar-servicio-pos');
    ventaEnProceso = true;
    boton.disabled = true;
    window.resmapLoading?.iniciar(boton, 'Registrando servicio…');

    try {
        const respuesta = await fetch('{{ route('pos.servicios.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Idempotency-Key': obtenerClaveIdempotencia()
            },
            body: JSON.stringify(datos)
        });
        if (respuesta.status === 201) {
            document.getElementById('form-registro-servicio')
                .dispatchEvent(new CustomEvent('resmap:form-saved'));
            limpiarBorrador();
            window.location.reload();
            return;
        }
        const resultado = await respuesta.json();
        window.resmapAlert(
            Object.values(resultado.errors || {}).flat().join('\n') ||
            resultado.error || resultado.message || 'No se pudo registrar el servicio.',
            'error'
        );
    } catch (error) {
        console.error('No se pudo registrar el servicio manual.', error);
        window.resmapAlert('No se pudo registrar el servicio. Revisa si quedó registrado antes de intentarlo nuevamente.', 'error');
    } finally {
        if (!document.body.classList.contains('pagina-redireccionando')) {
            ventaEnProceso = false;
            boton.disabled = false;
            window.resmapLoading?.detener(boton);
        }
    }
}

async function procesarVenta(conDatosCliente = modoDatosCliente) {
    if (ventaEnProceso) return;

    if (busquedaClienteEnProceso) {
        window.resmapAlert('Espera a que termine la búsqueda del cliente.', 'warning');
        return;
    }

    if (!carro.length) {
        window.resmapAlert('El carrito está vacío.', 'warning');
        return;
    }

    if (!conDatosCliente) {
        const datosComprobante = await window.resmapPromptWithSelect(
            'Asocia esta venta simple con el comprobante y registra cómo se pagó.',
            {
                title: 'Número de folio',
                inputLabel: 'Folio del comprobante *',
                placeholder: 'Ej. 125438',
                inputMode: 'numeric',
                inputMaxLength: 10,
                numericOnly: true,
                confirmText: 'Continuar',
                selectLabel: 'Tipo de pago *',
                selectOptions: [
                    { value: 'Efectivo', label: 'Efectivo' },
                    { value: 'Transferencia', label: 'Transferencia' },
                    { value: 'Tarjeta', label: 'Tarjeta' },
                    { value: 'Crédito', label: 'Crédito' },
                ],
                requiredSelectValues: ['Tarjeta'],
                validateInput: (valor, tipoPago) => {
                    if (!valor) {
                        return tipoPago === 'Tarjeta'
                            ? 'Ingresa el folio obligatorio para pagos con tarjeta.'
                            : null;
                    }

                    return /^\d{1,10}$/.test(valor)
                        ? null
                        : 'El folio debe contener solo caracteres numéricos, con un límite de 10.';
                },
            }
        );

        if (!datosComprobante) return;

        const folio = datosComprobante.input;
        const medioPagoSimple = datosComprobante.select;

        const datosSimple = {
            con_datos_cliente: false,
            folio_sii: folio ? Number(folio) : null,
            medio_pago: medioPagoSimple,
            detalles: carro.map(item => ({
                id_producto: item.id_producto,
                cantidad: item.cantidad
            }))
        };

        if (carro.some(item => item.cantidad > item.stockMax)) {
            window.resmapAlert(
                'Hay productos cuya cantidad supera el stock disponible. Ajusta el carrito.',
                'warning'
            );
            return;
        }

        const identificacionVenta = folio
            ? `Venta simple · Folio ${folio}`
            : 'Venta simple';

        return confirmarYEnviarVenta(datosSimple, identificacionVenta, medioPagoSimple);
    }

    modoDatosCliente = true;
    const rut = document.getElementById('rut').value.trim();
    const nombre = document.getElementById('nombre_cliente').value.trim();
    const apellido = document.getElementById('apellido_cliente').value.trim();
    const contacto = document.getElementById('contacto_cliente').value.trim();
    const telefono = document.getElementById('telefono_cliente').value;
    const region = document.getElementById('region_cliente').value;
    const comuna = document.getElementById('comuna_cliente').value;
    const ciudad = document.getElementById('ciudad_cliente').value.trim();
    const tipoDocumento = tipoDocumentoSelect.value;
    const requiereGiro = tipoDocumento === 'Factura Electrónica';

    if (!nombre || (requiereGiro ? !rut : !apellido)) {
        window.resmapAlert(requiereGiro
            ? 'Ingresa el RUT y la razón social de la empresa.'
            : 'Ingresa el nombre y apellido(s) de la persona.', 'warning');
        return;
    }

    if (requiereGiro && !contacto) {
        window.resmapAlert('Ingresa la persona de contacto.', 'warning');
        return;
    }

    const giro = giroClienteInput.value.trim();
    const correo = document.getElementById('correo_cliente');
    const direccion = document.getElementById('direccion_cliente').value.trim();
    const actecoEmisor = document.getElementById('acteco_emisor').value;
    const datosFaltantes = [];

    if (requiereGiro && !giro) {
        datosFaltantes.push('giro del cliente');
    }

    if (!correo.value.trim()) {
        datosFaltantes.push('correo del cliente');
    } else if (correo.value.trim() && !correo.checkValidity()) {
        datosFaltantes.push('un correo válido');
    }

    if (requiereGiro && !direccion) {
        datosFaltantes.push('dirección del cliente');
    }

    if (requiereGiro && !actecoEmisor) {
        datosFaltantes.push('actividad del emisor');
    }

    if (datosFaltantes.length > 0) {
        window.resmapAlert(`Completa: ${datosFaltantes.join(', ')}.`, 'warning');
        return;
    }

    if (!/^[2-9]\d{8}$/.test(telefono)) {
        window.resmapAlert(
            'Ingresa los 9 dígitos de un teléfono chileno.',
            'warning'
        );
        return;
    }

    if (!region || !comuna || !ciudad) {
        window.resmapAlert('Completa la región, comuna y ciudad del cliente.', 'warning');
        return;
    }

    if (carro.some(item => item.cantidad > item.stockMax)) {
        window.resmapAlert(
            'Hay productos cuya cantidad supera el stock disponible. Ajusta el carrito.',
            'warning'
        );
        return;
    }

    const medioPago = document.getElementById('medio_pago').value;
    const datos = {
        con_datos_cliente: true,
        tipo_cliente: requiereGiro ? 'Empresa' : 'Persona',
        tipo_documento: tipoDocumento,
        medio_pago: medioPago,
        rut,
        nombre_cliente: nombre,
        apellido,
        contacto,
        cargo: document.getElementById('cargo').value.trim(),
        razon_social_cliente: nombre,
        giro_cliente: giro,
        correo_cliente: correo.value.trim(),
        telefono_cliente: telefono
            ? document.getElementById('prefijo_telefono_cliente').value + telefono
            : null,
        direccion_cliente: direccion,
        region_cliente: region,
        comuna_cliente: comuna,
        ciudad_cliente: ciudad,
        acteco_emisor: requiereGiro ? document.getElementById('acteco_emisor').value : null,
        tipo_venta: requiereGiro ? 'del_giro' : null,
        tipo_compra: requiereGiro ? 'del_giro' : null,
        numero_oc: document.getElementById('numero_oc').value.trim(),
        forma_pago: document.getElementById('forma_pago').value,
        detalles: carro.map(item => ({
            id_producto: item.id_producto,
            cantidad: item.cantidad
        }))
    };

    await confirmarYEnviarVenta(datos, nombre, medioPago);
}

async function confirmarYEnviarVenta(datos, identificacionCliente, medioPago) {
    guardarBorrador();

    const boton = modoDatosCliente
        ? document.getElementById('registrar-venta')
        : document.getElementById('registrar-venta-simple');
    ventaEnProceso = true;
    boton.disabled = true;
    let solicitudIniciada = false;
    let redireccionando = false;

    try {
        const detalleProductos = carro.map(item => {
            const subtotal = new Intl.NumberFormat('es-CL', {
                maximumFractionDigits: 0,
            }).format(item.precio * item.cantidad);

            return `• ${item.nombre}: ${item.cantidad} × $ ${subtotal}`;
        }).join('\n');
        const totalVenta = document.getElementById('label-total').textContent.trim();
        const resumenPago = medioPago
            ? `\nMedio de pago: ${medioPago}`
            : '';
        const confirmado = await window.resmapConfirm(
            `Revisa la venta antes de registrarla:\n${detalleProductos}\n\nCliente: ${identificacionCliente}${resumenPago}\nTotal: ${totalVenta}\n\nAl continuar, se registrará la venta y se descontará el stock.`,
            { title: 'Confirmar venta', confirmText: 'Registrar venta' }
        );

        if (!confirmado) {
            return;
        }

        solicitudIniciada = true;
        window.resmapLoading?.iniciar(boton, 'Registrando venta…');
        const respuesta = await fetch('{{ url('/ventas') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Idempotency-Key': obtenerClaveIdempotencia()
            },
            body: JSON.stringify(datos)
        });

        if (respuesta.status === 201) {
            limpiarBorrador();
            window.location.reload();
            redireccionando = true;
            return;
        }

        const resultado = await respuesta.json();
        const errores = Object.values(resultado.errors || {}).flat().join('\n');

        window.resmapAlert(
            resultado.error || errores || resultado.message ||
            'No se pudo registrar la venta.',
            'error'
        );
    } catch (error) {
        console.error(
            solicitudIniciada ? 'No se pudo confirmar el resultado de la venta.' : 'No se pudo mostrar la confirmación de venta.',
            error
        );

        window.resmapAlert(
            solicitudIniciada
                ? 'No se pudo confirmar el resultado. Revisa si la venta quedó registrada antes de intentarlo nuevamente.'
                : 'No se pudo abrir la confirmación. La venta no fue enviada; vuelve a intentarlo.',
            'error'
        );
    } finally {
        if (!redireccionando) {
            ventaEnProceso = false;
            boton.disabled = false;
            window.resmapLoading?.detener(boton);
        }
    }
}

window.addEventListener('pageshow', event => {
    if (!event.persisted) return;
    ventaEnProceso = false;
    document.getElementById('registrar-venta-simple')?.removeAttribute('disabled');
    document.getElementById('registrar-venta')?.removeAttribute('disabled');
});

const lectorCodigo = document.getElementById('lector-codigo');

lectorCodigo.addEventListener('keydown', event => {
    if (event.key === 'Enter') {
        event.preventDefault();
        buscarCodigo();
    }
});

async function buscarCodigo() {
    const input = document.getElementById('lector-codigo');
    const mensaje = document.getElementById('lector-mensaje');
    const codigo = input.value.trim();

    if (!codigo) return;

    try {
        const respuesta = await fetch(
            '{{ route('pos.producto.codigo') }}?codigo=' +
            encodeURIComponent(codigo),
            { headers: { 'Accept': 'application/json' } }
        );

        const producto = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(producto.message || 'No se encontró el producto.');
        }

        if (Number(producto.stock) <= 0) {
            throw new Error('El producto no tiene stock disponible.');
        }

        agregarAlCarro(
            Number(producto.id_producto),
            producto.nombre,
            producto.codigo || 'Sin código',
            Number(producto.precio),
            Number(producto.stock)
        );

        mensaje.textContent = 'Agregado: ' + producto.nombre;
        mensaje.className = 'mt-2 text-xs text-green-700';
        input.value = '';
    } catch (error) {
        mensaje.textContent = error.message;
        mensaje.className = 'mt-2 text-xs text-red-700';
    }

    input.focus();
}

restaurarBorrador();
actualizarRequisitoGiro();
document.getElementById('contenedor-medio-pago').classList.add('hidden');
renderCarro();

window.addEventListener('beforeunload', event => {
    if (!carro.length) return;
    event.preventDefault();
    event.returnValue = '';
});
window.addEventListener('pagehide', () => {
    if (!carro.length) return;
    limpiarBorrador();
});

(() => {
    const rut = document.getElementById('rut');
    const mensaje = document.getElementById('mensaje-cliente');

    const campos = {
        nombre: document.getElementById('nombre_cliente'),
        contacto: document.getElementById('contacto_cliente'),
        giro: document.getElementById('giro_cliente'),
        correo: document.getElementById('correo_cliente'),
        direccion: document.getElementById('direccion_cliente'),
        ciudad: document.getElementById('ciudad_cliente')
    };

    const telefono = document.getElementById('telefono_cliente');
    const region = document.getElementById('region_cliente');
    const comuna = document.getElementById('comuna_cliente');

    let temporizador;
    let controlador;
    let numeroConsulta = 0;

    const normalizarRut = valor =>
        valor.replace(/[^0-9kK]/g, '').toUpperCase();

    let ultimoRutConsultado = normalizarRut(rut.value);

    function mostrarMensaje(texto, estado = 'info') {
        mensaje.textContent = texto;
        mensaje.className = estado === 'error'
            ? 'mt-1 text-xs font-medium text-red-700'
            : estado === 'success'
                ? 'mt-1 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-xs font-semibold text-green-800'
                : 'mt-1 text-xs text-gray-600';
    }

    function limpiarDatosCliente() {
        Object.values(campos).forEach(campo => {
            if (!campo.dataset.zonaBloqueada) campo.value = '';
        });
        telefono.value = '';
        if (!region.dataset.zonaBloqueada) {
            region.value = '';
            region.dispatchEvent(new Event('change'));
            comuna.value = '';
        }
    }

    async function buscarCliente() {
        clearTimeout(temporizador);

        const valor = normalizarRut(rut.value);

        if (valor.length < 8 || valor.length > 9) {
            mostrarMensaje('Ingresa el RUT o RUN completo.');
            return;
        }

        if (valor === ultimoRutConsultado) return;

        controlador?.abort();
        controlador = new AbortController();

        const consulta = ++numeroConsulta;
        busquedaClienteEnProceso = true;
        mostrarMensaje('Buscando cliente...');

        try {
            const parametros = new URLSearchParams({
                rut: rut.value.trim()
            });

            const respuesta = await fetch(
                '{{ route('pos.cliente.rut') }}?' + parametros.toString(),
                {
                    headers: { 'Accept': 'application/json' },
                    signal: controlador.signal
                }
            );

            const datos = await respuesta.json();
            if (consulta !== numeroConsulta) return;

            if (!respuesta.ok) {
                const errores = Object.values(datos.errors || {}).flat().join(' ');
                throw new Error(errores || 'No se pudo consultar el cliente.');
            }

            ultimoRutConsultado = valor;

            if (!datos.encontrado) {
                mostrarMensaje(
                    'Cliente nuevo. Completa sus datos; se guardarán al registrar la venta.'
                );
                guardarBorrador();
                return;
            }

            const cliente = datos.cliente;

            Object.entries(campos).forEach(([nombre, campo]) => {
                if (campo.dataset.zonaBloqueada) return;
                const valor = nombre === 'nombre'
                    ? (cliente.razon_social || cliente.nombre)
                    : cliente[nombre];
                campo.value = valor || '';
            });

            telefono.value = window.telefonoNacionalChile(cliente.telefono);

            if (!region.dataset.zonaBloqueada) {
                region.value = cliente.region || '';
                region.dispatchEvent(new Event('change'));
                comuna.value = cliente.comuna || '';
                comuna.dispatchEvent(new Event('change'));
                campos.ciudad.value = cliente.ciudad || '';
                campos.ciudad.dispatchEvent(new Event('change'));
            }

            mostrarMensaje(
                'RUT o RUN ya registrado. Se autocompletaron los datos del cliente.',
                'success'
            );
            guardarBorrador();
        } catch (error) {
            if (error.name === 'AbortError' || consulta !== numeroConsulta) return;

            ultimoRutConsultado = '';
            mostrarMensaje(error.message, 'error');
        } finally {
            if (consulta === numeroConsulta) {
                busquedaClienteEnProceso = false;
            }
        }
    }

    rut.addEventListener('input', () => {
        clearTimeout(temporizador);
        controlador?.abort();

        numeroConsulta++;
        busquedaClienteEnProceso = false;
        ultimoRutConsultado = '';

        limpiarDatosCliente();
        mostrarMensaje('');
        guardarBorrador();

        const valor = normalizarRut(rut.value);

        if (valor.length >= 8 && valor.length <= 9) {
            temporizador = setTimeout(buscarCliente, 600);
        }
    });

    rut.addEventListener('blur', buscarCliente);

    rut.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            buscarCliente();
        }
    });
})();

idsCamposCliente.forEach(id => {
    const campo = document.getElementById(id);
    campo.addEventListener('input', guardarBorrador);
    campo.addEventListener('change', guardarBorrador);
});

window.addEventListener('pagehide', guardarBorrador);

lectorCodigo.focus();
</script>
@endsection
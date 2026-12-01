@extends('layouts.app')

@section('content')
<div class="space-y-6">
    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-4 text-red-700" role="alert">{{ $errors->first() }}</div>
    @endif
    @php
        $parametrosExportacion = array_merge(request()->query(), ['anio' => $periodo['anio'], 'mes' => $periodo['mes']]);
        $hayFiltrosAplicados = request()->filled('mes')
            || request()->filled('desde')
            || request()->filled('hasta')
            || request()->filled('venta_id')
            || request()->filled('cliente')
            || request()->filled('usuario')
            || request()->filled('medio_pago')
            || (request()->filled('anio') && (string) request('anio') !== (string) now()->year);
    @endphp
    <header class="report-sales-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-gray-900">Reporte de ventas</h1>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reportes.exportar', array_merge($parametrosExportacion, ['formato' => 'excel'])) }}" class="rounded-md border border-[#b52f25] px-4 py-2 font-bold text-[#9f2f25]">Reporte de ventas Excel</a>
            <a href="{{ route('reportes.exportar', array_merge($parametrosExportacion, ['formato' => 'pdf'])) }}" class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white">Reporte de ventas PDF</a>
        </div>
    </header>
        <form method="GET" action="{{ route('reportes.index') }}" id="report-filter-form" class="report-filters resmap-glass" data-current-year="{{ now()->year }}" data-current-month="{{ now()->month }}">
            <details id="report-filter-panel" class="report-filter-panel">
                <summary class="report-filter-toggle">
                    <span class="report-filters-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h16M7 12h10M10 19h4" stroke-linecap="round"/></svg>
                    </span>
                    <span>Filtros de búsqueda</span>
                    @if($hayFiltrosAplicados)
                        <a href="{{ route('reportes.index') }}" class="report-clear-filters" role="button" onclick="event.stopPropagation()">Limpiar filtros <span aria-hidden="true">×</span></a>
                    @endif
                    <svg class="report-filter-chevron" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </summary>
            <div class="report-filter-section">
                <div class="report-section-heading">
                    <div><h3>Período</h3></div>
                    <div class="report-quick-periods" aria-label="Selección rápida de período" hidden>
                        <button type="button" data-report-period="year">Este año</button>
                        <button type="button" data-report-period="month">Este mes</button>
                    </div>
                </div>
                <div class="report-filter-grid">
                    <label class="report-field"><span>Año</span><select name="anio">@foreach($aniosDisponibles as $anio)<option value="{{ $anio }}" @selected($anio === $periodo['anio'])>{{ $anio }}</option>@endforeach</select></label>
                    <label class="report-field"><span>Mes</span><select name="mes"><option value="">Todos los meses</option>@foreach(range(1, 12) as $mes)<option value="{{ $mes }}" @selected($mes === $periodo['mes'])>{{ ucfirst(\Carbon\Carbon::create(2000, $mes, 1)->locale('es')->isoFormat('MMMM')) }}</option>@endforeach</select></label>
                    <label class="report-field"><span>Desde <small>Opcional</small></span><input type="date" name="desde" value="{{ request('desde') }}"></label>
                    <label class="report-field"><span>Hasta <small>Opcional</small></span><input type="date" name="hasta" value="{{ request('hasta') }}"></label>
                </div>
            </div>

            <div class="report-filter-section report-filter-section-details">
                <div class="report-section-heading"><div><h3>Detalles de la venta</h3></div></div>
                <div class="report-filter-grid">
                    <label class="report-field"><span>N.º de venta</span><input type="number" name="venta_id" value="{{ request('venta_id') }}" placeholder="Ej. 123"></label>
                    <label class="report-field"><span>Cliente, RUT o RUN</span><input type="search" name="cliente" value="{{ request('cliente') }}" placeholder="Nombre, RUT o RUN"></label>
                    <label class="report-field"><span>Vendedor</span><select name="usuario"><option value="">Todos los vendedores</option>@foreach($usuarios as $usuario)<option value="{{ $usuario->id }}" @selected((string) request('usuario') === (string) $usuario->id)>{{ $usuario->name }}</option>@endforeach</select></label>
                    <label class="report-field"><span>Medio de pago</span><select name="medio_pago"><option value="">Todos los medios de pago</option>@foreach(['Efectivo','Transferencia','Tarjeta','Otro'] as $medio)<option value="{{ $medio }}" @selected(request('medio_pago') === $medio)>{{ $medio }}</option>@endforeach</select></label>
                </div>
            </div>
            </details>

        </form>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2"><div class="report-summary-card p-5"><p class="text-sm text-gray-500">Ventas completadas</p><p class="mt-2 text-3xl font-black text-[#9f2f25]">{{ $resumen->cantidad }}</p></div><div class="report-summary-card p-5"><p class="text-sm text-gray-500">Total vendido</p><p class="mt-2 text-3xl font-black text-[#9f2f25]">$ {{ number_format($resumen->total, 0, ',', '.') }}</p></div></div>
        <section class="report-sales-table-shell overflow-x-auto"><table class="min-w-full text-left text-sm"><thead><tr><th class="px-5 py-3">Venta</th><th class="px-5 py-3">Fecha</th><th class="px-5 py-3">Cliente</th><th class="px-5 py-3">Vendedor</th><th class="px-5 py-3">Pago</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">Acciones</th></tr></thead><tbody class="divide-y">@forelse($ventas as $venta)<tr><td class="px-5 py-3 font-bold">#{{ $venta->id_venta }}</td><td class="whitespace-nowrap px-5 py-3">{{ $venta->fecha->format('d/m/Y H:i') }}</td><td class="px-5 py-3">{{ $venta->cliente_snapshot->nombre ?: 'Sin cliente' }}</td><td class="px-5 py-3">{{ $venta->user?->name ?? 'Sin usuario' }}</td><td class="px-5 py-3">{{ $venta->medio_pago }}</td><td class="px-5 py-3 font-bold">$ {{ number_format($venta->total, 0, ',', '.') }}</td><td class="px-5 py-3"><button type="button" data-sale-detail="{{ route('reportes.ventas.detalle', $venta->id_venta) }}" data-sale-invoice="{{ route('reportes.ventas.resumen', $venta->id_venta) }}" class="rounded-md bg-[#b52f25] px-3 py-2 text-xs font-bold text-white">Ver resumen</button></td></tr>@empty<tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">No hay ventas para los filtros seleccionados.</td></tr>@endforelse</tbody></table>
        @if($ventas->total() > 0)
            <div class="report-sales-pagination p-5">
                <p class="report-sales-resultados" role="status" aria-live="polite">
                    Mostrando <span>{{ $ventas->firstItem() }}</span> a <span>{{ $ventas->lastItem() }}</span>
                    de <span>{{ $ventas->total() }}</span> ventas
                </p>
                {{ $ventas->onEachSide(1)->links('vendor.pagination.report-sales') }}
            </div>
        @endif
        </section>
</div>

<div id="sale-modal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="sale-modal-title">
    <div class="sale-modal-panel mx-auto mt-8 max-w-3xl overflow-hidden rounded-xl border shadow-2xl">
        <div class="sale-modal-header flex items-center justify-between border-b p-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#9f2f25]">Resumen interno de venta</p>
                <h2 id="sale-modal-title" class="text-xl font-black">Detalle</h2>
            </div>
            <button type="button" id="close-sale-modal" class="categorias-modal-close" aria-label="Cerrar">&times;</button>
        </div>
        <div id="sale-modal-content" class="p-5"><p class="text-gray-500">Cargando detalle...</p></div>
        <div class="sale-modal-footer flex justify-end gap-2 border-t p-5">
            <a id="sale-invoice-link" href="#" class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white">Descargar resumen interno</a>
            <button type="button" id="cancel-sale-modal" class="sale-modal-close rounded-md border border-[#b52f25] bg-[#b52f25] px-4 py-2 font-bold text-white shadow-sm hover:bg-[#8f241d]">Cerrar</button>
        </div>
    </div>
</div>
<style>
    .report-sales-header {
        padding: 1.25rem 1.5rem;
        border: 1px solid rgba(192, 106, 96, .28);
        border-radius: 1.25rem;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100, 40, 35, .12), inset 0 1px 0 rgba(255, 255, 255, .82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .report-summary-card,
    .report-sales-table-shell {
        border: 1px solid rgba(192, 106, 96, .18);
        border-radius: 1rem;
        background: var(--resmap-glass-background) !important;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .report-summary-card {
        box-shadow: 0 10px 28px rgba(100, 40, 35, .08), inset 0 1px 0 rgba(255, 255, 255, .88);
    }
    .report-sales-table-shell thead,
    .report-sales-table-shell thead tr,
    .report-sales-table-shell thead th {
        background: #b52f25 !important;
        color: #fff !important;
    }
    .report-sales-table-shell thead th {
        font-weight: 800;
        border-bottom: 1px solid #8f241d;
        text-transform: uppercase;
        font-size: .75rem;
    }
    .report-sales-table-shell tbody {
        background: transparent;
    }
    .report-sales-table-shell tbody tr {
        background: rgba(255, 255, 255, .08);
    }
    .report-sales-table-shell tbody tr:hover {
        background: rgba(181, 47, 37, .18) !important;
    }
    .report-sales-pagination {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: 1rem;
        border-top: 1px solid rgba(192, 106, 96, .12);
    }
    .report-sales-pagination nav { grid-column: 2; grid-row: 1; justify-self: end; }
    .report-sales-pagination nav > div.hidden > div:first-child { display: none; }
    .report-sales-pagination nav [aria-current="page"] > span,
    .report-sales-pagination nav a,
    .report-sales-pagination nav [aria-disabled="true"] > span {
        border-color: #d9aaa3;
        background: transparent !important;
        color: #8f241d;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .report-sales-pagination nav span,
    .report-sales-pagination nav a,
    .report-sales-pagination nav svg {
        background-color: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .report-sales-pagination nav [aria-current="page"] > span,
    .report-sales-pagination nav [aria-current="page"] > span > span,
    .report-sales-pagination nav [aria-current="page"] > span span {
        background: #b52f25 !important;
        color: #fff !important;
    }
    .report-sales-paginator-pages {
        display: flex;
        align-items: center;
        gap: .35rem;
    }
    .report-sales-page {
        display: inline-grid;
        min-width: 2.5rem;
        height: 2.5rem;
        place-items: center;
        border: 1px solid #d9aaa3;
        border-radius: .5rem;
        background: transparent !important;
        color: #8f241d !important;
        font-weight: 700;
        line-height: 1;
        text-decoration: none;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .report-sales-page:not(.report-sales-page-disabled):not(.report-sales-page-current):hover {
        background: rgba(181, 47, 37, .18) !important;
    }
    .report-sales-page-current {
        border-color: #b52f25;
        background: #b52f25 !important;
        color: #fff !important;
    }
    .report-sales-page-disabled {
        cursor: default;
        opacity: .72;
    }
    .report-sales-pagination nav a:hover,
    .report-sales-pagination nav a:active,
    .report-sales-pagination nav a:focus {
        background: rgba(181, 47, 37, .18) !important;
    }
    .report-sales-pagination nav [aria-current="page"] > span {
        border-color: #b52f25;
        background: #b52f25 !important;
        color: #fff;
    }
    .report-sales-resultados {
        grid-column: 1;
        grid-row: 1;
        margin: 0;
        color: #493733;
        font-size: .875rem;
        font-weight: 600;
    }
    .report-sales-resultados span { color: #8f241d; font-weight: 800; }
    .sale-modal-panel {
        border-color: rgba(192, 106, 96, .28);
        background: var(--resmap-glass-background) !important;
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .sale-modal-header,
    .sale-modal-footer {
        background: transparent !important;
        border-color: rgba(192, 106, 96, .18);
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }
    .sale-modal-close:focus-visible {
        outline: 3px solid rgba(181, 47, 37, .28);
        outline-offset: 3px;
    }
    .sale-modal-table tbody tr {
        background: rgba(255, 255, 255, .08);
    }
    .sale-modal-table tbody tr:hover {
        background: rgba(247, 232, 230, .70) !important;
    }
    .sale-modal-table thead,
    .sale-modal-table thead tr,
    .sale-modal-table thead th {
        background: #b52f25 !important;
        color: #fff !important;
    }
    @media (max-width: 639px) {
        .report-sales-header { padding: 1rem; }
        .report-sales-pagination { grid-template-columns: minmax(0, 1fr); }
        .report-sales-pagination nav,
        .report-sales-resultados { grid-column: 1; justify-self: center; }
        .report-sales-pagination nav { grid-row: 1; }
        .report-sales-resultados { grid-row: 2; text-align: center; }
    }
    .report-filters {
        position: relative;
        z-index: 10;
        overflow: visible;
        border: 1px solid rgba(214, 107, 96, .28);
        border-radius: 16px;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100, 40, 35, .12), inset 0 1px 0 rgba(255,255,255,.9);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .report-filter-panel > summary { list-style: none; }
    .report-filter-panel > summary::-webkit-details-marker { display: none; }
    .report-filter-toggle {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 64px;
        padding: 12px 24px;
        cursor: pointer;
        color: #30211f;
        font-size: 1rem;
        font-weight: 800;
        background: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .report-filter-chevron { width: 20px; height: 20px; margin-left: auto; transition: transform .15s ease; }
    .report-clear-filters {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-left: auto;
        padding: 7px 10px;
        border: 1px solid rgba(181, 47, 37, .35);
        border-radius: 8px;
        background: transparent;
        color: #9f2f25;
        font-size: .8rem;
        font-weight: 800;
        text-decoration: none;
    }
    .report-clear-filters:hover {
        background: rgba(181, 47, 37, .12);
    }
    .report-filter-toggle .report-filter-chevron { margin-left: 0; }
    .report-filter-panel[open] .report-filter-chevron { transform: rotate(180deg); }
    .report-filters-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 22px 24px;
        border-bottom: 1px solid #f1e8e6;
        background: linear-gradient(110deg, #fff8f6, #fff 70%);
    }
    .report-filters-heading { display: flex; align-items: center; gap: 13px; }
    .report-filters-icon {
        display: grid;
        flex: 0 0 44px;
        width: 44px;
        height: 44px;
        place-items: center;
        border-radius: 12px;
        background: #b52f25;
        color: #fff;
    }
    .report-filters-icon svg, .report-applied-period svg { width: 22px; height: 22px; flex: none; }
    .report-filters-heading h2 { margin: 0; color: #30211f; font-size: 1.05rem; font-weight: 800; }
    .report-filters-heading p, .report-section-heading p { margin: 3px 0 0; color: #786f6d; font-size: .8rem; }
    .report-reset { color: #9f2f25; font-size: .8rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
    .report-reset:hover { text-decoration: underline; }
    .report-filter-section {
        padding: 20px 24px;
        background: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .report-filter-section-details { border-top: 1px solid #f3edeb; }
    .report-section-heading { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 15px; }
    .report-section-heading h3 { margin: 0; color: #382b29; font-size: .9rem; font-weight: 800; }
    .report-quick-periods { display: flex; flex-wrap: wrap; gap: 6px; }
    .report-quick-periods[hidden], .report-filter-pending[hidden] { display: none; }
    .report-quick-periods button {
        padding: 6px 11px;
        border: 1px solid #edd5d0;
        background: #fff8f6;
        color: #9f2f25;
        font-size: .75rem;
        font-weight: 700;
        cursor: pointer;
    }
    .report-quick-periods button:hover { border-color: #cf8c82; background: #fae9e5; }
    .report-filter-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .report-field { display: flex; flex-direction: column; min-width: 0; gap: 7px; color: #514644; font-size: .8rem; font-weight: 700; }
    .report-field small { margin-left: 4px; color: #9b908e; font-size: .7rem; font-weight: 500; }
    .report-field input, .report-field select,
    .report-custom-trigger {
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
        min-height: 44px;
        padding: 9px 12px;
        border: 1px solid rgba(214, 107, 96, .38);
        border-radius: 8px;
        background: transparent !important;
        color: #111827;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
        font-size: .875rem;
        font-weight: 400;
        transition: border-color .15s, box-shadow .15s;
    }
    .report-field input::placeholder { color: #a49b99; }
    .report-field input:hover,
    .report-custom-trigger:hover { border-color: #c9aaa4; }
    .report-field input:focus,
    .report-custom-trigger:focus-visible,
    .report-custom-trigger[aria-expanded="true"] { outline: none; border-color: #b52f25; box-shadow: 0 0 0 3px rgba(181, 47, 37, .12) !important; }
    .report-custom-control {
        position: relative;
        min-width: 0;
        z-index: 20;
    }
    .report-custom-control:has(.report-custom-trigger[aria-expanded="true"]) { z-index: 1000; }
    .report-custom-control > select,
    .report-custom-control > input[type="hidden"] {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        overflow: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }
    .report-custom-trigger {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }
    .report-custom-trigger > span {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .report-custom-trigger svg {
        width: 16px;
        height: 16px;
        flex: none;
        fill: none;
        stroke: #721d18;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }
    .report-custom-menu {
        position: absolute;
        z-index: 9999;
        top: calc(100% + 8px);
        right: 0;
        width: 100%;
        min-width: 11rem;
        max-height: 280px;
        overflow-y: auto;
        padding: 6px;
        border: 1px solid rgba(192, 106, 96, .32);
        border-radius: 10px;
        background: rgba(255, 250, 248, .94);
        box-shadow: 0 14px 34px rgba(72, 28, 24, .22);
        -webkit-backdrop-filter: blur(18px) saturate(125%);
        backdrop-filter: blur(18px) saturate(125%);
    }
    .report-custom-menu[hidden] { display: none; }
    .report-custom-menu button {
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
    .report-custom-menu button:hover,
    .report-custom-menu button[aria-selected="true"] {
        background: rgba(181, 47, 37, .16);
        color: #721d18;
        font-weight: 800;
    }
    .report-date-menu { width: 280px; padding: 10px; }
    .report-date-header {
        display: grid;
        grid-template-columns: 36px 1fr 36px;
        align-items: center;
        margin-bottom: 6px;
        text-align: center;
    }
    .report-date-header strong { text-transform: capitalize; }
    .report-date-header button {
        height: 36px;
        padding: 0;
        color: #721d18;
        font-size: 20px;
        font-weight: 800;
    }
    .report-date-weekdays,
    .report-date-grid { display: grid; grid-template-columns: repeat(7, 1fr); }
    .report-date-weekdays span,
    .report-date-grid button {
        height: 34px;
        padding: 0;
        text-align: center;
        line-height: 34px;
    }
    .report-date-weekdays span { color: #8f241d; font-size: 11px; font-weight: 800; }
    .report-date-grid button { font-size: 13px; }
    .report-date-grid button[aria-selected="true"] { background: #b52f25; color: #fff; }
    .report-date-grid button.report-date-outside { color: #9a8c88; }
    .report-filters-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 17px 24px;
        border-top: 1px solid rgba(214, 107, 96, .18);
        background: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .report-applied-period { display: flex; align-items: center; gap: 10px; min-width: 0; color: #a33a2f; }
    .report-applied-period span { display: block; color: #887a77; font-size: .7rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .report-applied-period strong { display: block; color: #473936; font-size: .85rem; overflow-wrap: anywhere; }
    .report-apply {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 22px;
        min-height: 44px;
        padding: 10px 20px;
        border: 0;
        background: #b52f25;
        color: #fff;
        font-size: .85rem;
        font-weight: 800;
        cursor: pointer;
        transition: background .15s, box-shadow .15s;
    }
    .report-apply:hover { background: #8f241d; box-shadow: 0 4px 12px rgba(143, 36, 29, .2); }
    .report-apply:focus-visible, .report-reset:focus-visible, .report-quick-periods button:focus-visible { outline: 3px solid #d88a7f; outline-offset: 3px; }
    .report-filter-pending { margin: 0; padding: 10px 24px; background: #fff4dc; color: #79500e; font-size: .8rem; }
    @media (max-width: 900px) { .report-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) {
        .report-filters-header { align-items: flex-start; flex-direction: column; }
        .report-filters-header, .report-filter-section, .report-filters-footer { padding-left: 16px; padding-right: 16px; }
        .report-filter-grid { grid-template-columns: minmax(0, 1fr); }
        .report-apply { width: 100%; }
    }
</style>
<script>
const reportFilterForm = document.getElementById('report-filter-form');
let reportFilterSubmitTimer;
const submitReportFilters = () => reportFilterForm.requestSubmit();

const cerrarMenusReportes = excepto => {
    reportFilterForm.querySelectorAll('.report-custom-trigger[aria-expanded="true"]').forEach(trigger => {
        if (trigger === excepto) return;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.closest('.report-custom-control')?.querySelector('.report-custom-menu')?.setAttribute('hidden', '');
    });
};

reportFilterForm.querySelectorAll('.report-field select').forEach(select => {
    const wrapper = document.createElement('div');
    wrapper.className = 'report-custom-control';
    select.before(wrapper);
    wrapper.appendChild(select);
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'report-custom-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>';
    wrapper.appendChild(trigger);
    const menu = document.createElement('div');
    menu.className = 'report-custom-menu';
    menu.setAttribute('role', 'listbox');
    menu.hidden = true;
    wrapper.appendChild(menu);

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
                render();
                trigger.setAttribute('aria-expanded', 'false');
                menu.hidden = true;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            });
            menu.appendChild(item);
        });
    };

    trigger.addEventListener('click', () => {
        const abierto = trigger.getAttribute('aria-expanded') === 'true';
        cerrarMenusReportes(trigger);
        trigger.setAttribute('aria-expanded', String(!abierto));
        menu.hidden = abierto;
    });
    select.closest('.report-field').addEventListener('click', event => {
        event.preventDefault();
        if (event.target.closest('.report-custom-menu')) return;
        if (!event.target.closest('.report-custom-trigger')) trigger.click();
    });
    select.addEventListener('change', render);
    render();
});

const mesesReporte = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const diasReporte = ['Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa', 'Do'];
const parsearFechaReporte = valor => {
    if (!valor) return null;
    const partes = valor.split('-').map(Number);
    return partes.length === 3 ? new Date(partes[0], partes[1] - 1, partes[2]) : null;
};
const formatoFechaReporte = fecha => fecha ? `${String(fecha.getDate()).padStart(2, '0')}/${String(fecha.getMonth() + 1).padStart(2, '0')}/${fecha.getFullYear()}` : 'dd-mm-aaaa';
const valorFechaReporte = fecha => `${fecha.getFullYear()}-${String(fecha.getMonth() + 1).padStart(2, '0')}-${String(fecha.getDate()).padStart(2, '0')}`;

reportFilterForm.querySelectorAll('input[type="date"]').forEach(input => {
    const wrapper = document.createElement('div');
    wrapper.className = 'report-custom-control';
    input.before(wrapper);
    wrapper.appendChild(input);
    input.type = 'hidden';
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'report-custom-trigger';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 2.5v3M15 2.5v3M2.5 7h15M4 4h12v13H4z"/></svg>';
    wrapper.appendChild(trigger);
    const menu = document.createElement('div');
    menu.className = 'report-custom-menu report-date-menu';
    menu.setAttribute('role', 'group');
    menu.hidden = true;
    wrapper.appendChild(menu);
    let mesVisible = parsearFechaReporte(input.value) || new Date();
    mesVisible = new Date(mesVisible.getFullYear(), mesVisible.getMonth(), 1);

    const render = () => {
        const year = mesVisible.getFullYear();
        const month = mesVisible.getMonth();
        const primerDia = new Date(year, month, 1);
        const inicio = new Date(year, month, 1 - ((primerDia.getDay() + 6) % 7));
        trigger.querySelector('span').textContent = formatoFechaReporte(parsearFechaReporte(input.value));
        menu.innerHTML = `
            <div class="report-date-header">
                <button type="button" data-report-month="-1" aria-label="Mes anterior">‹</button>
                <strong>${mesesReporte[month]} de ${year}</strong>
                <button type="button" data-report-month="1" aria-label="Mes siguiente">›</button>
            </div>
            <div class="report-date-weekdays">${diasReporte.map(dia => `<span>${dia}</span>`).join('')}</div>
            <div class="report-date-grid"></div>
        `;
        const grid = menu.querySelector('.report-date-grid');
        for (let indice = 0; indice < 42; indice += 1) {
            const fecha = new Date(inicio);
            fecha.setDate(inicio.getDate() + indice);
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.reportDate = valorFechaReporte(fecha);
            button.textContent = fecha.getDate();
            button.classList.toggle('report-date-outside', fecha.getMonth() !== month);
            button.setAttribute('aria-selected', String(input.value === button.dataset.reportDate));
            button.addEventListener('click', () => {
                input.value = button.dataset.reportDate;
                render();
                trigger.setAttribute('aria-expanded', 'false');
                menu.hidden = true;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
            grid.appendChild(button);
        }
        menu.querySelectorAll('[data-report-month]').forEach(button => button.addEventListener('click', () => {
            mesVisible = new Date(year, month + Number(button.dataset.reportMonth), 1);
            render();
        }));
    };

    trigger.addEventListener('click', () => {
        const abierto = trigger.getAttribute('aria-expanded') === 'true';
        cerrarMenusReportes(trigger);
        trigger.setAttribute('aria-expanded', String(!abierto));
        menu.hidden = abierto;
        if (!abierto) render();
    });
    input.closest('.report-field').addEventListener('click', event => {
        event.preventDefault();
        if (event.target.closest('.report-custom-menu')) return;
        if (!event.target.closest('.report-custom-trigger')) trigger.click();
    });
    render();
});

document.addEventListener('click', event => {
    if (!event.target.closest('.report-custom-control')) cerrarMenusReportes();
});

reportFilterForm.querySelectorAll('select, .report-custom-control > input[type="hidden"]').forEach(control => {
    control.addEventListener('change', submitReportFilters);
});
reportFilterForm.querySelectorAll('input[type="number"], input[type="search"]').forEach(control => {
    control.addEventListener('change', submitReportFilters);
});
reportFilterForm.querySelectorAll('input[type="search"], input[type="number"]').forEach(control => {
    control.addEventListener('input', () => {
        window.clearTimeout(reportFilterSubmitTimer);
        reportFilterSubmitTimer = window.setTimeout(submitReportFilters, 400);
    });
});
reportFilterForm.querySelector('.report-quick-periods').hidden = false;
reportFilterForm.querySelectorAll('[data-report-period]').forEach(button => button.addEventListener('click', () => {
    reportFilterForm.elements.anio.value = reportFilterForm.dataset.currentYear;
    reportFilterForm.elements.mes.value = button.dataset.reportPeriod === 'month' ? reportFilterForm.dataset.currentMonth : '';
    submitReportFilters();
}));

const saleModal = document.getElementById('sale-modal');
const saleContent = document.getElementById('sale-modal-content');
const invoiceLink = document.getElementById('sale-invoice-link');
const money = value => '$ ' + new Intl.NumberFormat('es-CL', { maximumFractionDigits: 0 }).format(value);
const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
}[character]));
const closeSaleModal = () => saleModal?.classList.add('hidden');
document.querySelectorAll('[data-sale-detail]').forEach(button => button.addEventListener('click', async () => {
    saleModal.classList.remove('hidden');
    saleContent.innerHTML = '<p class="text-gray-500">Cargando detalle...</p>';
    invoiceLink.classList.add('hidden');
    invoiceLink.href = button.dataset.saleInvoice;
    try {
        const response = await fetch(button.dataset.saleDetail, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            throw new Error(`El servidor respondió ${response.status}.`);
        }
        const sale = await response.json();
        invoiceLink.classList.toggle('hidden', !sale.resumen_disponible);
        saleContent.innerHTML = `<div class="grid gap-4 text-sm md:grid-cols-3"><div><span class="text-gray-500">Venta</span><strong class="block">#${escapeHtml(sale.id_venta)}</strong></div><div><span class="text-gray-500">Fecha</span><strong class="block">${escapeHtml(sale.fecha)}</strong></div><div><span class="text-gray-500">Cliente</span><strong class="block">${escapeHtml(sale.cliente)}</strong></div><div><span class="text-gray-500">Vendedor</span><strong class="block">${escapeHtml(sale.usuario)}</strong></div><div><span class="text-gray-500">Pago</span><strong class="block">${escapeHtml(sale.medio_pago)}</strong></div><div><span class="text-gray-500">Venta</span><strong class="block">${escapeHtml(sale.estado_venta)}</strong></div><div><span class="text-gray-500">Facturación</span><strong class="block">${escapeHtml(sale.estado_facturacion)}</strong></div></div><div class="sale-modal-table mt-6 overflow-x-auto"><table class="min-w-full text-left text-sm"><thead class="text-xs uppercase"><tr><th class="px-3 py-2">Producto</th><th class="px-3 py-2">Cantidad</th><th class="px-3 py-2">Subtotal</th></tr></thead><tbody class="divide-y">${sale.detalles.map(item => `<tr><td class="px-3 py-2">${escapeHtml(item.producto)}</td><td class="px-3 py-2">${escapeHtml(item.cantidad)}</td><td class="px-3 py-2 font-bold">${money(item.subtotal)}</td></tr>`).join('')}</tbody></table></div><div class="mt-5 ml-auto max-w-xs space-y-2 text-right text-sm"><p>Neto: <strong>${money(sale.neto)}</strong></p><p>IVA: <strong>${money(sale.iva)}</strong></p><p class="border-t pt-2 text-lg">Total: <strong class="text-[#b52f25]">${money(sale.total)}</strong></p></div>`;
        if (sale.cotizacion_id) {
            const quote = document.createElement('p');
            quote.className = 'mt-4 text-sm';
            quote.textContent = `Cotización de origen: #${sale.cotizacion_numero}, versión ${sale.cotizacion_version}.`;
            saleContent.append(quote);
        }
        sale.ordenes_compra.forEach(order => {
            const purchaseOrder = document.createElement('p');
            purchaseOrder.className = 'mt-2 text-sm';
            purchaseOrder.textContent = `Orden de compra: ${order.numero || 'sin número'} (${order.modalidad})`;
            saleContent.append(purchaseOrder);
        });
    } catch (error) {
        console.error('Error al cargar el resumen de venta:', error);
        saleContent.innerHTML = `<p class="text-red-700">No fue posible cargar el resumen. ${escapeHtml(error.message)}</p>`;
    }
}));
document.getElementById('close-sale-modal')?.addEventListener('click', closeSaleModal);
document.getElementById('cancel-sale-modal')?.addEventListener('click', closeSaleModal);
saleModal?.addEventListener('click', event => { if (event.target === saleModal) closeSaleModal(); });
</script>
@endsection

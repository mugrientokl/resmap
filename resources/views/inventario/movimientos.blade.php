@extends('layouts.app')

@section('content')
<style>
    .movement-filter-field,
    .movement-modal-field {
        min-width: 0;
    }
    #movement-filter-form .movement-filter-control,
    #movement-modal .movement-modal-control {
        position: relative;
    }
    .movement-native-select {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        overflow: hidden;
        opacity: 0;
        pointer-events: none;
    }
    .movement-select-trigger,
    #movement-filter-form .product-picker [role="combobox"],
    #movement-modal input,
    #movement-modal textarea,
    #movement-filter-form input,
    #movement-provider-modal input {
        background: transparent !important;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    #movement-filter-form .product-picker [role="combobox"] {
        min-height: 42px;
    }
    .movement-select-trigger {
        display: inline-flex;
        width: 100%;
        min-height: 42px;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 10px;
        border: 1px solid #d9aaa3;
        border-radius: 8px;
        color: #241817;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }
    .movement-select-trigger span {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .movement-select-trigger svg {
        width: 16px;
        height: 16px;
        flex: none;
        fill: none;
        stroke: #721d18;
        stroke-width: 2;
    }
    .movement-select-trigger:hover,
    .movement-select-trigger:focus-visible,
    .movement-select-control:has(.movement-select-trigger[aria-expanded="true"]) .movement-select-trigger {
        border-color: #b52f25;
        outline: none;
        box-shadow: 0 0 0 3px rgba(181,47,37,.12) !important;
    }
    .movement-select-trigger:disabled {
        background: #e5e7eb;
        color: #6b7280;
        cursor: not-allowed;
        box-shadow: none !important;
    }
    .movement-select-control {
        position: relative;
        z-index: 20;
    }
    .movement-select-control:has(.movement-select-trigger[aria-expanded="true"]) {
        z-index: 1000;
    }
    .movement-select-menu,
    .movement-date-menu {
        position: absolute;
        z-index: 9999;
        top: calc(100% + 8px);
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
    .movement-select-menu[hidden],
    .movement-date-menu[hidden] { display: none; }
    .movement-select-menu button {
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
    .movement-select-menu button:hover,
    .movement-select-menu button[aria-selected="true"] {
        background: rgba(181,47,37,.16);
        color: #721d18;
        font-weight: 800;
    }
    .movement-date-control {
        position: relative;
        z-index: 20;
    }
    .movement-date-control:has(.movement-select-trigger[aria-expanded="true"]) { z-index: 1000; }
    .movement-date-menu { width: 280px; max-height: none; overflow: visible; }
    .movement-date-header,
    .movement-date-weekdays,
    .movement-date-grid { display: grid; }
    .movement-date-header {
        grid-template-columns: 36px 1fr 36px;
        align-items: center;
        margin-bottom: 6px;
        text-align: center;
    }
    .movement-date-header strong { text-transform: capitalize; }
    .movement-date-header button,
    .movement-date-grid button {
        border: 0;
        background: transparent;
        color: #241817;
        cursor: pointer;
    }
    .movement-date-header button { height: 36px; color: #721d18; font-size: 20px; }
    .movement-date-weekdays,
    .movement-date-grid { grid-template-columns: repeat(7,1fr); }
    .movement-date-weekdays span,
    .movement-date-grid button { height: 34px; padding: 0; text-align: center; line-height: 34px; }
    .movement-date-weekdays span { color: #8f241d; font-size: 11px; font-weight: 800; }
    .movement-date-grid button { font-size: 13px; border-radius: 7px; }
    .movement-date-grid button:hover { background: rgba(181,47,37,.16); }
    .movement-date-grid button[aria-selected="true"] { background: #b52f25; color: #fff; }
    .movement-date-grid button.movement-date-outside { color: #9a8c88; }
    .movement-date-grid button:disabled {
        background: #e5e7eb;
        color: #9a8c88;
        cursor: not-allowed;
    }
    #movement-modal > div,
    #movement-provider-modal > div,
    #movement-detail-modal > div {
        background: var(--resmap-glass-background) !important;
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    #movement-provider-modal .movement-provider-panel-footer,
    #movement-provider-modal #movement-provider-errors {
        background: transparent !important;
    }
    #movement-provider-field > div > .movement-select-control {
        min-width: 0;
        flex: 1;
    }
    #movement-filter-form .product-picker [role="listbox"],
    #movement-modal .product-picker [role="listbox"] {
        border-color: rgba(192,106,96,.32);
        background: rgba(255,250,248,.94);
        -webkit-backdrop-filter: blur(18px) saturate(125%);
        backdrop-filter: blur(18px) saturate(125%);
    }
</style>
<div class="resmap-table-shell rounded-2xl p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-2xl font-bold text-gray-800">Movimientos de Inventario</h2>
        <button type="button" id="open-movement-modal" @unless(auth()->user()->tienePermiso('movimientos.crear')) hidden @endunless class="rounded-md bg-[#b52f25] px-4 py-2 font-medium text-white hover:bg-[#8f241d]">
            Registrar Movimiento
        </button>
    </div>

    @if($errors->any() && old('_form_context') !== 'movement')
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="movement-filter-form" method="GET" action="{{ route('inventario.movimientos') }}" class="mb-6 p-4">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="product-picker relative" data-picker-required="false">
                <label for="movement-filter-product-search" class="mb-1 block text-sm font-medium text-gray-700">Producto</label>
                <div class="resmap-search-shell relative">
                <input id="movement-filter-product-search" type="text" name="buscar_producto" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="movement-filter-product-options" autocomplete="off" placeholder="Nombre o código del producto" value="{{ request('buscar_producto') ?: ($productoFiltrado ? $productoFiltrado->nombre.' | Cat: '.($productoFiltrado->categoria->nombre_categoria ?? 'Sin Categoría').' | Stock: '.$productoFiltrado->stock : '') }}" class="w-full rounded-md border border-gray-300 p-2 text-sm focus:border-[#b52f25] focus:outline-none">
                </div>
                <input type="hidden" id="movement-filter-product-value" name="producto" value="{{ request('producto') }}">
                <div id="movement-filter-product-options" role="listbox" class="absolute left-0 top-full z-30 mt-1 hidden max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg">
                    <p class="picker-no-results hidden px-3 py-2 text-sm text-gray-500">No hay repuestos que coincidan con la búsqueda.</p>
                </div>
            </div>
            <div class="movement-filter-field movement-select-control">
                <label for="movement-filter-reason" class="mb-1 block text-sm font-medium text-gray-700">Movimiento</label>
                <select id="movement-filter-reason" name="motivo" class="movement-native-select w-full">
                    <option value="">Todos los movimientos</option>
                    @foreach($motivos as $valor => $motivo)
                        <option value="{{ $valor }}" @selected(request('motivo') === $valor)>{{ $motivo }}</option>
                    @endforeach
                    @if(request('motivo') && ! array_key_exists(request('motivo'), $motivos))
                        <option value="{{ request('motivo') }}" selected>{{ request('motivo') }}</option>
                    @endif
                </select>
            </div>
            <div class="movement-filter-field movement-date-control">
                <label for="movement-filter-from" class="mb-1 block text-sm font-medium text-gray-700">Fecha del evento desde</label>
                <input id="movement-filter-from" type="date" name="fecha_desde" value="{{ request('fecha_desde') }}" class="movement-native-select w-full">
            </div>
            <div class="movement-filter-field movement-date-control">
                <label for="movement-filter-to" class="mb-1 block text-sm font-medium text-gray-700">Fecha del evento hasta</label>
                <input id="movement-filter-to" type="date" name="fecha_hasta" value="{{ request('fecha_hasta') }}" class="movement-native-select w-full">
            </div>
        </div>
        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <a href="{{ route('inventario.movimientos') }}" class="rounded-md border border-[#d9aaa3] px-4 py-2 text-sm font-medium text-[#721d18] hover:bg-[rgba(181,47,37,.12)]">Limpiar filtros</a>
            <button type="submit" class="rounded-md bg-[#8f241d] px-4 py-2 text-sm font-medium text-white hover:bg-[#721d18]">Filtrar movimientos</button>
        </div>
    </form>

    <!-- Tabla de movimientos -->
    <div class="movement-table-shell overflow-hidden overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-center text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-xs font-medium uppercase text-gray-500">Fecha Registro</th>
                    <th class="px-4 py-3 text-xs font-medium uppercase text-gray-500">Fecha Evento</th>
                    <th class="px-4 py-3 text-xs font-medium uppercase text-gray-500">Producto</th>
                    <th class="px-4 py-3 text-xs font-medium uppercase text-gray-500">Tipo</th>
                    <th class="px-4 py-3 text-xs font-medium uppercase text-gray-500">Cantidad</th>
                    <th class="px-4 py-3 text-xs font-medium uppercase text-gray-500">Stock Resultante</th>
                    <th class="px-4 py-3 text-xs font-medium uppercase text-gray-500">Movimiento</th>
                    <th class="px-4 py-3 text-xs font-medium uppercase text-gray-500">Proveedor</th>
                    <th class="px-4 py-3 text-xs font-medium uppercase text-gray-500">Usuario</th>
                    <th class="px-4 py-3 text-xs font-medium uppercase text-gray-500">Detalle</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($movimientos as $mov)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-gray-500">
                            {{ $mov->created_at ? $mov->created_at->format('d/m/Y H:i') : '-' }}
                        </td>
                        <td class="px-4 py-3 font-medium text-gray-800">
                            {{ $mov->fecha_evento?->format('d/m/Y') ?? '-' }}
                        </td>
                        <td class="px-4 py-3 font-medium text-gray-900">
                            {{ $mov->producto->nombre ?? 'Producto no encontrado' }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs rounded-full {{ in_array($mov->tipo, ['ingreso', 'entrada', 'adquisicion']) ? 'bg-green-100 text-green-800' : (in_array($mov->tipo, ['egreso', 'merma', 'venta']) ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ ucfirst($mov->tipo) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-bold">{{ $mov->cantidad > 0 ? '+' : '' }}{{ $mov->cantidad }}</td>
                        <td class="px-4 py-3">{{ $mov->stock_nuevo }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $mov->motivo }}</td>
                        <td class="px-4 py-3 text-gray-700">
                            {{ $mov->proveedor ?: '—' }}
                            @if($mov->contacto_proveedor)<div class="text-xs text-gray-500">{{ $mov->contacto_proveedor }}</div>@endif
                        </td>
                        <td class="px-4 py-3 text-gray-500">{{ $mov->usuario->name ?? 'Sistema' }}</td>
                        <td class="px-4 py-3"><button type="button" class="movement-detail-button inline-flex min-h-9 items-center justify-center rounded-md bg-[#b52f25] px-3 py-2 text-sm font-bold text-white shadow-sm hover:bg-[#8f241d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#b52f25]" data-url="{{ route('inventario.movimientos.show', $mov) }}">Ver detalle</button></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-4 py-8 text-center text-gray-500">
                            No hay movimientos de inventario registrados aún.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="inventario-pagination mt-4">
        @if($movimientos->total() > 0)
            <p class="inventario-resultados" role="status" aria-live="polite">
                Mostrando <span>{{ $movimientos->firstItem() }}</span> a <span>{{ $movimientos->lastItem() }}</span>
                de <span>{{ $movimientos->total() }}</span> movimientos
            </p>
        @else
            <p class="inventario-resultados">No se encontraron movimientos.</p>
        @endif
        {{ $movimientos->onEachSide(1)->links('vendor.pagination.report-sales') }}
    </div>
</div>
<div id="movement-detail-modal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 p-4" role="dialog" aria-modal="true" aria-labelledby="movement-detail-title">
    <div class="mx-auto my-6 w-full max-w-2xl rounded-lg bg-white p-5 shadow-2xl">
        <div class="flex items-center justify-between border-b pb-3">
            <h3 id="movement-detail-title" class="text-xl font-bold text-[#8f241d]">Detalle del movimiento</h3>
            <button type="button" id="close-movement-detail" class="categorias-modal-close" aria-label="Cerrar detalle">&times;</button>
        </div>
        <dl id="movement-detail-content" class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2" aria-live="polite"></dl>
    </div>
</div>
<div id="movement-modal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 p-4" role="dialog" aria-modal="true" aria-labelledby="movement-modal-title" @if($errors->any() && old('_form_context') === 'movement') data-open-on-load="true" @endif>
    <div class="mx-auto my-6 w-full max-w-4xl rounded-lg bg-white shadow-2xl sm:my-10">
        <div class="flex items-center justify-between border-b border-[#e8c8c3] p-5">
            <h3 id="movement-modal-title" class="text-xl font-bold text-[#8f241d]">Registrar Movimiento</h3>
            <button type="button" id="close-movement-modal" class="categorias-modal-close" aria-label="Cerrar formulario">&times;</button>
        </div>
        @if($errors->any() && old('_form_context') === 'movement')
            <div class="mx-5 mt-5 rounded border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form id="movement-form" action="{{ route('inventario.movimientos.store') }}" method="POST" class="grid grid-cols-1 gap-4 p-5 md:grid-cols-2" data-unsaved-changes data-confirm-title="Confirmar movimiento de inventario" data-confirm-text="Registrar movimiento">
            @csrf
            <input type="hidden" name="_form_context" value="movement">

            <div class="movement-modal-field movement-select-control">
                <label for="movement-type" class="mb-1 block text-sm font-medium text-gray-700">Tipo de movimiento</label>
                <select id="movement-type" name="tipo" class="movement-native-select w-full" required>
                    <option value="" @selected(!old('tipo'))>Selecciona primero el tipo</option>
                    <option value="ingreso" @selected(old('tipo') === 'ingreso')>Ingreso (+)</option>
                    <option value="egreso" @selected(old('tipo') === 'egreso')>Egreso (-)</option>
                </select>
            </div>
            <div class="movement-modal-field movement-select-control">
                <label for="movement-reason" class="mb-1 block text-sm font-medium text-gray-700">Movimiento</label>
                <select id="movement-reason" name="motivo" class="movement-native-select w-full" required @disabled(!old('tipo'))>
                    <option value="">Selecciona un movimiento</option>
                    <option data-types="ingreso" value="Compra / Adquisición" @selected(old('motivo') === 'Compra / Adquisición')>Compra / Adquisición</option>
                    <option data-types="egreso" value="Merma / Daño" @selected(old('motivo') === 'Merma / Daño')>Merma / Daño</option>
                    <option data-types="egreso" value="Devolución" @selected(old('motivo') === 'Devolución')>Devolución al proveedor</option>
                    <option data-types="egreso" value="Uso interno" @selected(old('motivo') === 'Uso interno')>Uso interno</option>
                </select>
            </div>
            <div id="movement-provider-field" class="movement-modal-field movement-select-control hidden">
                <label for="movement-provider" class="mb-1 block text-sm font-medium text-gray-700">Proveedor</label>
                <div class="flex flex-wrap gap-2">
                    <select id="movement-provider" name="proveedor_id" disabled class="min-w-0 flex-1 rounded-md border border-gray-300 p-2 text-sm">
                        <option value="">Seleccione un proveedor</option>
                        @foreach($proveedores as $proveedor)
                            <option value="{{ $proveedor->id }}" @selected((string) old('proveedor_id') === (string) $proveedor->id)>{{ $proveedor->nombre }} · {{ $proveedor->contacto }}</option>
                        @endforeach
                    </select>
                    <button id="movement-new-provider" type="button" @unless(auth()->user()->tienePermiso('proveedores.crear')) hidden @endunless class="hidden rounded-md border border-[#d9aaa3] px-3 py-2 text-sm font-bold text-[#9f2f25] hover:bg-[#f7e8e6]">Nuevo proveedor</button>
                </div>
                <p id="movement-provider-success" class="mt-1 text-sm text-green-700" role="status"></p>
            </div>
            <div>
                <label for="movement-event-date" class="mb-1 block text-sm font-medium text-gray-700">Fecha del evento</label>
                <input id="movement-event-date" type="date" name="fecha_evento" value="{{ old('fecha_evento', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="w-full rounded-md border border-gray-300 p-2 text-sm" required>
            </div>
            <div id="movement-document-field" class="hidden">
                <label for="movement-document" class="mb-1 block text-sm font-medium text-gray-700">Número de folio / documento</label>
                <input id="movement-document" name="documento_proveedor" type="text" inputmode="numeric" pattern="[0-9]{1,10}" maxlength="10" value="{{ old('documento_proveedor') }}" class="w-full rounded-md border border-gray-300 p-2 text-sm">
            </div>
            <div class="md:col-span-1">
                <label for="movement-observations" class="mb-1 block text-sm font-medium text-gray-700">Observaciones</label>
                <textarea id="movement-observations" name="observaciones" maxlength="2000" rows="2" class="w-full rounded-md border border-gray-300 p-2 text-sm">{{ old('observaciones') }}</textarea>
            </div>
            <div id="movement-lines" class="space-y-4 md:col-span-2">
                @foreach(old('productos', [['id_producto' => '', 'cantidad' => '', 'precio_entrada' => '']]) as $index => $linea)
                    <div class="movement-line grid grid-cols-1 gap-3 border-t pt-4 sm:grid-cols-2" data-index="{{ $index }}">
                        <div class="product-picker relative sm:col-span-2" data-picker-required="true">
                            <label for="movement-product-{{ $index }}-search" class="mb-1 block text-sm font-medium text-gray-700">Buscar / Seleccionar Producto</label>
                            <input id="movement-product-{{ $index }}-search" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="movement-product-{{ $index }}-options" autocomplete="off" placeholder="Escribe el nombre o código del repuesto..." class="w-full rounded-md border border-gray-300 p-2 text-sm focus:border-[#b52f25] focus:outline-none">
                            <input type="hidden" name="productos[{{ $index }}][id_producto]" value="{{ $linea['id_producto'] ?? '' }}">
                            <div id="movement-product-{{ $index }}-options" role="listbox" class="absolute left-0 top-full z-30 mt-1 hidden max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg">
                                <p class="picker-no-results hidden px-3 py-2 text-sm text-gray-500">No hay repuestos que coincidan con la búsqueda.</p>
                            </div>
                        </div>
                        <div>
                            <label for="movement-product-{{ $index }}-quantity" class="movement-quantity-label mb-1 block text-sm font-medium text-gray-700">Cantidad</label>
                            <input id="movement-product-{{ $index }}-quantity" type="text" inputmode="numeric" maxlength="5" pattern="[0-9]{1,5}" name="productos[{{ $index }}][cantidad]" value="{{ $linea['cantidad'] ?? '' }}" class="movement-quantity w-full rounded-md border border-gray-300 p-2 text-sm">
                        </div>
                        <div class="movement-price-field hidden">
                            <label for="movement-product-{{ $index }}-price" class="mb-1 block text-sm font-medium text-gray-700">Costo neto unitario de adquisición</label>
                            <input id="movement-product-{{ $index }}-price" type="number" name="productos[{{ $index }}][precio_entrada]" value="{{ $linea['precio_entrada'] ?? '' }}" min="0" max="99999999.99" step="0.01" class="movement-price w-full rounded-md border border-gray-300 p-2 text-sm">
                            <p class="movement-cost-preview mt-1 text-xs text-gray-600"></p>
                            <p class="movement-last-purchase mt-1 text-xs text-gray-600" aria-live="polite"></p>
                            <input type="hidden" name="productos[{{ $index }}][aplicar_precio_venta]" value="0" class="movement-apply-price">
                            <input type="hidden" name="productos[{{ $index }}][precio_venta_manual]" value="" class="movement-sale-price">
                        </div>
                        <button type="button" class="remove-movement-line inline-flex h-9 w-9 items-center justify-center justify-self-start rounded-md text-red-700 hover:bg-red-50" aria-label="Quitar producto" title="Quitar producto">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                        </button>
                    </div>
                @endforeach
            </div>
            <div class="md:col-span-2">
                <button type="button" id="add-movement-line" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50">+ Agregar otro producto</button>
            </div>
            <div class="flex items-end justify-end gap-2 md:col-span-2">
                <button type="button" id="cancel-movement-modal" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">Cancelar</button>
                <button type="submit" class="rounded-md bg-[#b52f25] px-4 py-2 text-sm font-medium text-white hover:bg-[#8f241d]">Registrar Movimiento</button>
            </div>
        </form>
    </div>
</div>
<div id="movement-provider-modal" class="fixed inset-0 z-60 hidden overflow-y-auto bg-black/60 p-4" role="dialog" aria-modal="true" aria-labelledby="movement-provider-modal-title">
    <div class="mx-auto my-6 w-full max-w-md rounded-lg bg-white shadow-2xl">
        <form id="movement-provider-form" action="{{ route('proveedores.store') }}" method="POST" data-unsaved-changes>
            @csrf
            <div class="flex items-center justify-between border-b px-6 py-4">
                <h3 id="movement-provider-modal-title" class="text-lg font-bold text-gray-800">Nuevo proveedor</h3>
                <button type="button" data-close-movement-provider class="categorias-modal-close" aria-label="Cerrar formulario">&times;</button>
            </div>
            <div id="movement-provider-errors" class="mx-6 mt-4 hidden rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert"></div>
            <div class="space-y-4 p-6">
                @include('proveedores.campos', ['prefix' => 'movement-new-provider', 'useOld' => false])
            </div>
            <div class="movement-provider-panel-footer flex justify-end gap-2 px-6 py-3">
                <button type="button" data-close-movement-provider class="rounded-md border border-gray-300 px-4 py-2 text-sm">Cancelar</button>
                <button type="submit" class="rounded-md bg-[#b52f25] px-4 py-2 text-sm font-bold text-white hover:bg-[#8f241d] disabled:opacity-50">Guardar</button>
            </div>
        </form>
    </div>
</div>
<script type="application/json" id="movement-products-data">@json($catalogoProductos)</script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const movementFilterForm = document.getElementById('movement-filter-form');
        let movementFilterTimer = null;
        const submitMovementFilters = () => movementFilterForm?.requestSubmit();

        const closeMovementMenus = exceptTrigger => {
            document.querySelectorAll('.movement-select-trigger[aria-expanded="true"]').forEach(trigger => {
                if (trigger === exceptTrigger) return;
                trigger.setAttribute('aria-expanded', 'false');
                trigger.closest('.movement-select-control')?.querySelector('.movement-select-menu')?.setAttribute('hidden', '');
            });
            document.querySelectorAll('.movement-date-control .movement-select-trigger[aria-expanded="true"]').forEach(trigger => {
                if (trigger === exceptTrigger) return;
                trigger.setAttribute('aria-expanded', 'false');
                trigger.closest('.movement-date-control')?.querySelector('.movement-date-menu')?.setAttribute('hidden', '');
            });
        };

        const inicializarMovimientoSelect = select => {
            if (select.dataset.movementCustom === 'true') return;
            select.dataset.movementCustom = 'true';
            const control = document.createElement('div');
            control.className = 'movement-select-control';
            select.before(control);
            control.appendChild(select);
            select.classList.add('movement-native-select');

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'movement-select-trigger';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>';
            control.appendChild(trigger);

            const menu = document.createElement('div');
            menu.className = 'movement-select-menu';
            menu.setAttribute('role', 'listbox');
            menu.hidden = true;
            control.appendChild(menu);

            const render = () => {
                trigger.disabled = select.disabled;
                trigger.querySelector('span').textContent = select.options[select.selectedIndex]?.textContent.trim() || 'Selecciona una opción';
                menu.replaceChildren();
                Array.from(select.options).forEach(option => {
                    if (option.hidden || option.disabled) return;
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.setAttribute('role', 'option');
                    item.setAttribute('aria-selected', String(option.value === select.value));
                    item.textContent = option.textContent;
                    item.disabled = option.disabled;
                    item.addEventListener('click', () => {
                        select.value = option.value;
                        render();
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
                closeMovementMenus(trigger);
                trigger.setAttribute('aria-expanded', String(!abierto));
                menu.hidden = abierto;
            });
            select.addEventListener('change', render);
            new MutationObserver(render).observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'selected', 'hidden'] });
            render();
        };

        const inicializarMovimientoFecha = input => {
            if (input.dataset.movementDate === 'true') return;
            input.dataset.movementDate = 'true';
            const control = document.createElement('div');
            control.className = 'movement-date-control';
            input.before(control);
            control.appendChild(input);
            input.classList.add('movement-native-select');
            input.type = 'hidden';

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'movement-select-trigger';
            trigger.setAttribute('aria-haspopup', 'dialog');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 2.5v3M15 2.5v3M2.5 7h15M4 4h12v13H4z"/></svg>';
            control.appendChild(trigger);

            const menu = document.createElement('div');
            menu.className = 'movement-date-menu';
            menu.hidden = true;
            control.appendChild(menu);

            const nombresMeses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
            const nombresDias = ['Lu','Ma','Mi','Ju','Vi','Sa','Do'];
            const parsear = valor => {
                if (!valor) return null;
                const partes = valor.split('-').map(Number);
                return partes.length === 3 ? new Date(partes[0], partes[1] - 1, partes[2]) : null;
            };
            const iso = fecha => `${fecha.getFullYear()}-${String(fecha.getMonth()+1).padStart(2,'0')}-${String(fecha.getDate()).padStart(2,'0')}`;
            const visible = fecha => fecha ? `${String(fecha.getDate()).padStart(2,'0')}/${String(fecha.getMonth()+1).padStart(2,'0')}/${fecha.getFullYear()}` : 'dd-mm-aaaa';
            let mes = parsear(input.value) || new Date();
            mes = new Date(mes.getFullYear(), mes.getMonth(), 1);

            const render = () => {
                const year = mes.getFullYear();
                const month = mes.getMonth();
                const primer = new Date(year, month, 1);
                const inicio = new Date(year, month, 1 - ((primer.getDay()+6)%7));
                trigger.querySelector('span').textContent = visible(parsear(input.value));
                menu.innerHTML = `<div class="movement-date-header"><button type="button" data-movement-month="-1" aria-label="Mes anterior">‹</button><strong>${nombresMeses[month]} de ${year}</strong><button type="button" data-movement-month="1" aria-label="Mes siguiente">›</button></div><div class="movement-date-weekdays">${nombresDias.map(dia => `<span>${dia}</span>`).join('')}</div><div class="movement-date-grid"></div>`;
                const grid = menu.querySelector('.movement-date-grid');
                for (let i=0;i<42;i++) {
                    const fecha = new Date(inicio);
                    fecha.setDate(inicio.getDate()+i);
                    const boton = document.createElement('button');
                    boton.type = 'button';
                    boton.textContent = fecha.getDate();
                    boton.dataset.movementDate = iso(fecha);
                    boton.disabled = Boolean(input.max && boton.dataset.movementDate > input.max);
                    boton.classList.toggle('movement-date-outside', fecha.getMonth() !== month);
                    boton.setAttribute('aria-selected', String(input.value === boton.dataset.movementDate));
                    boton.addEventListener('click', () => {
                        input.value = boton.dataset.movementDate;
                        render();
                        trigger.setAttribute('aria-expanded','false');
                        menu.hidden = true;
                        input.dispatchEvent(new Event('change',{bubbles:true}));
                    });
                    grid.appendChild(boton);
                }
                menu.querySelectorAll('[data-movement-month]').forEach(boton => boton.addEventListener('click', () => {
                    mes = new Date(year, month + Number(boton.dataset.movementMonth), 1);
                    render();
                }));
            };
            trigger.addEventListener('click', () => {
                const abierto = trigger.getAttribute('aria-expanded') === 'true';
                closeMovementMenus(trigger);
                trigger.setAttribute('aria-expanded', String(!abierto));
                menu.hidden = abierto;
                if (!abierto) render();
            });
            render();
        };

        document.querySelectorAll('#movement-filter-form select, #movement-modal select').forEach(inicializarMovimientoSelect);
        document.querySelectorAll('#movement-filter-form input[type="date"], #movement-modal input[type="date"]').forEach(inicializarMovimientoFecha);

        document.querySelectorAll('#movement-filter-form select, #movement-filter-form input[type="hidden"][name="producto"], #movement-filter-form input[type="hidden"][name="fecha_desde"], #movement-filter-form input[type="hidden"][name="fecha_hasta"]').forEach(control => {
            control.addEventListener('change', () => {
                window.clearTimeout(movementFilterTimer);
                movementFilterTimer = window.setTimeout(submitMovementFilters, 80);
            });
        });

        const detailModal = document.getElementById('movement-detail-modal');
        const detailContent = document.getElementById('movement-detail-content');
        const closeDetail = () => {
            detailModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        };
        document.getElementById('close-movement-detail').addEventListener('click', closeDetail);
        detailModal.addEventListener('click', (event) => { if (event.target === detailModal) closeDetail(); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !detailModal.classList.contains('hidden')) closeDetail(); });
        document.querySelectorAll('.movement-detail-button').forEach((button) => button.addEventListener('click', async () => {
            detailModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            detailContent.textContent = 'Cargando detalle...';
            try {
                const response = await fetch(button.dataset.url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('No se pudo cargar el detalle.');
                const detail = await response.json();
                detailContent.replaceChildren();
                const fields = {
                    'Producto': detail.producto, 'Tipo': detail.tipo, 'Movimiento': detail.motivo,
                    'Fecha del evento': detail.fecha_evento, 'Fecha de registro': detail.fecha,
                    'Cantidad': detail.cantidad, 'Stock anterior': detail.stock_anterior, 'Stock resultante': detail.stock_nuevo,
                    'Usuario': detail.usuario, 'Proveedor': detail.proveedor, 'Contacto': detail.contacto_proveedor,
                    'Folio / documento': detail.documento_proveedor, 'Precio total de adquisición': detail.precio_entrada,
                    'Cantidad adquirida': detail.cantidad_adquirida, 'Precio unitario neto': detail.precio_unitario_adquisicion,
                    'Precio unitario con IVA': detail.precio_venta_recomendado, 'Observaciones': detail.observaciones,
                    'Venta': detail.venta ? `#${detail.venta.id_venta} - ${detail.venta.cliente} - ${detail.venta.tipo_documento}` : null,
                    'Total de venta': detail.venta?.total,
                    'Productos de la venta': detail.venta?.detalles.map((item) => `${item.producto}: ${item.cantidad} x subtotal ${item.subtotal}`).join('; '),
                };
                Object.entries(fields).forEach(([label, value]) => {
                    if (value === null || value === undefined || value === '') return;
                    const item = document.createElement('div');
                    const term = document.createElement('dt');
                    const description = document.createElement('dd');
                    term.className = 'font-medium text-gray-500';
                    term.textContent = label;
                    description.className = 'text-gray-900';
                    description.textContent = value;
                    item.append(term, description);
                    detailContent.appendChild(item);
                });
            } catch (error) {
                detailContent.textContent = 'No se pudo cargar el detalle del movimiento.';
            }
        }));
        const normalize = (value) => value
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLocaleLowerCase('es')
            .trim();

        const productCatalog = JSON.parse(document.getElementById('movement-products-data').textContent);

        // Las opciones se generan una sola vez desde el JSON para no duplicar ~1.000 botones por selector en el HTML.
        const buildProductOptions = (suggestions) => {
            const prefix = suggestions.id.replace(/-options$/, '-option-');
            const fragment = document.createDocumentFragment();

            productCatalog.forEach((product) => {
                const option = document.createElement('button');
                option.id = prefix + product.id;
                option.type = 'button';
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                option.dataset.productId = product.id;
                option.dataset.categoryId = product.categoria ?? '';
                option.dataset.currentStock = product.stock;
                option.dataset.search = product.busqueda;
                option.dataset.label = product.etiqueta;
                option.className = 'hidden w-full px-3 py-2 text-left text-sm hover:bg-[#f7e8e6] focus:bg-[#f7e8e6] focus:outline-none';
                option.textContent = product.etiqueta;
                fragment.appendChild(option);
            });

            suggestions.prepend(fragment);
        };

        const initializePicker = (picker) => {
            const searchInput = picker.querySelector('[role="combobox"]');
            const selectedProductInput = picker.querySelector('input[type="hidden"]');
            const suggestions = picker.querySelector('[role="listbox"]');
            const noResults = picker.querySelector('.picker-no-results');
            if (!searchInput || !selectedProductInput || !suggestions || !noResults) {
                return;
            }

            buildProductOptions(suggestions);
            const productOptions = Array.from(suggestions.querySelectorAll('[data-product-id]'));
            let visibleOptions = [];
            let highlightedIndex = -1;
            let selectedLabel = '';

            const setSuggestionsOpen = (isOpen) => {
                suggestions.classList.toggle('hidden', !isOpen);
                searchInput.setAttribute('aria-expanded', String(isOpen));
            };

            const updateHighlight = () => {
                productOptions.forEach((option) => {
                    option.setAttribute('aria-selected', 'false');
                    option.classList.remove('bg-[#f7e8e6]');
                });

                const highlightedOption = visibleOptions[highlightedIndex];
                if (highlightedOption) {
                    highlightedOption.setAttribute('aria-selected', 'true');
                    highlightedOption.classList.add('bg-[#f7e8e6]');
                    searchInput.setAttribute('aria-activedescendant', highlightedOption.id);
                } else {
                    searchInput.removeAttribute('aria-activedescendant');
                }
            };

            const filterProducts = () => {
                const searchTerms = normalize(searchInput.value).split(/\s+/).filter(Boolean);

                visibleOptions = productOptions.filter((option) => {
                    const searchableText = normalize(option.dataset.search || option.textContent);
                    const matchesSearch = searchTerms.every((term) => searchableText.includes(term));

                    option.classList.toggle('hidden', !matchesSearch);

                    return matchesSearch;
                });

                noResults.classList.toggle('hidden', visibleOptions.length > 0);
                highlightedIndex = -1;
                updateHighlight();
            };

            const selectProduct = (option) => {
                selectedProductInput.value = option.dataset.productId;
                selectedLabel = option.dataset.label;
                searchInput.value = selectedLabel;
                searchInput.setCustomValidity('');
                setSuggestionsOpen(false);
                picker.dispatchEvent(new Event('productchange'));
            };

            const initiallySelectedProduct = productOptions.find((option) => option.dataset.productId === selectedProductInput.value);
            const initialProductMatchesCategory = initiallySelectedProduct;

            if (initialProductMatchesCategory) {
                selectedLabel = initiallySelectedProduct.dataset.label;
                searchInput.value = selectedLabel;
                searchInput.setCustomValidity('');
            } else if (searchInput.required) {
                selectedProductInput.value = '';
                searchInput.setCustomValidity('Selecciona un repuesto de la lista de sugerencias.');
            }

            filterProducts();

            searchInput.addEventListener('focus', () => {
                filterProducts();
                setSuggestionsOpen(true);
            });

            searchInput.addEventListener('input', () => {
                if (searchInput.value !== selectedLabel) {
                    selectedProductInput.value = '';
                    selectedLabel = '';
                    if (searchInput.required || searchInput.value.trim()) {
                        searchInput.setCustomValidity('Selecciona un repuesto de la lista de sugerencias.');
                    } else {
                        searchInput.setCustomValidity('');
                    }
                    picker.dispatchEvent(new Event('productchange'));
                }

                filterProducts();
                setSuggestionsOpen(true);
            });

            searchInput.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    setSuggestionsOpen(true);
                    if (visibleOptions.length === 0) {
                        return;
                    }

                    if (highlightedIndex === -1) {
                        highlightedIndex = event.key === 'ArrowDown' ? 0 : visibleOptions.length - 1;
                    } else {
                        const direction = event.key === 'ArrowDown' ? 1 : -1;
                        highlightedIndex = (highlightedIndex + direction + visibleOptions.length) % visibleOptions.length;
                    }
                    updateHighlight();
                } else if (event.key === 'Enter' && !suggestions.classList.contains('hidden')) {
                    const highlightedOption = visibleOptions[highlightedIndex]
                        || (visibleOptions.length === 1 ? visibleOptions[0] : null);
                    if (highlightedOption) {
                        event.preventDefault();
                        selectProduct(highlightedOption);
                    }
                } else if (event.key === 'Escape') {
                    event.stopPropagation();
                    setSuggestionsOpen(false);
                }
            });

            productOptions.forEach((option) => {
                option.addEventListener('click', () => selectProduct(option));
            });

            document.addEventListener('click', (event) => {
                if (!picker.contains(event.target)) {
                    setSuggestionsOpen(false);
                }
            });
        };

        const movementModal = document.getElementById('movement-modal');
        const movementForm = document.getElementById('movement-form');
        const movementType = document.getElementById('movement-type');
        const movementReason = document.getElementById('movement-reason');
        const movementOptions = Array.from(movementReason.options).filter(option => option.value).map(option => option.cloneNode(true));
        const porcentajeGanancia = {{ json_encode((float) $porcentajeGanancia) }};
        const porcentajeIva = {{ json_encode((float) $porcentajeIva) }};
        const providerField = document.getElementById('movement-provider-field');
        const providerSelect = document.getElementById('movement-provider');
        const newProviderButton = document.getElementById('movement-new-provider');
        const providerModal = document.getElementById('movement-provider-modal');
        const providerForm = document.getElementById('movement-provider-form');
        const providerErrors = document.getElementById('movement-provider-errors');
        const providerSuccess = document.getElementById('movement-provider-success');
        const providerSubmit = providerForm.querySelector('button[type="submit"]');
        const movementLines = document.getElementById('movement-lines');
        const addMovementLineButton = document.getElementById('add-movement-line');
        let nextLineIndex = Math.max(...Array.from(movementLines.querySelectorAll('.movement-line'), (line) => Number(line.dataset.index)), -1) + 1;
        const openModalButton = document.getElementById('open-movement-modal');
        const closeModalButtons = [
            document.getElementById('close-movement-modal'),
            document.getElementById('cancel-movement-modal'),
        ];
        let previousFocus = null;

        const updateMovementLines = () => {
            const lines = Array.from(movementLines.querySelectorAll('.movement-line'));
            const isPurchase = movementReason.value === 'Compra / Adquisición';
            lines.forEach((line, index) => {
                const search = line.querySelector('[role="combobox"]');
                const product = line.querySelector('input[type="hidden"]');
                const quantity = line.querySelector('.movement-quantity');
                const price = line.querySelector('.movement-price');
                const selected = Boolean(product.value);
                search.disabled = !movementType.value || !movementReason.value;
                search.required = !search.disabled;
                if (!selected) search.setCustomValidity(search.required || search.value.trim() ? 'Selecciona un repuesto de la lista de sugerencias.' : '');
                product.disabled = !selected;
                quantity.disabled = !selected || search.disabled;
                quantity.required = !quantity.disabled;
                quantity.setCustomValidity(movementType.value !== 'ajuste' && quantity.value !== '' && Number(quantity.value) < 1
                    ? 'La cantidad debe ser mayor que cero.' : '');
                line.querySelector('.movement-quantity-label').textContent = movementType.value === 'ajuste' ? 'Nuevo stock' : 'Cantidad';
                line.querySelector('.movement-price-field').classList.toggle('hidden', !isPurchase || !selected);
                price.disabled = !selected || !isPurchase;
                price.required = selected && isPurchase;
                const lastPurchase = productCatalog.find((item) => String(item.id) === product.value)?.ultima_adquisicion;
                const lastPurchaseMessage = line.querySelector('.movement-last-purchase');
                if (!selected) {
                    lastPurchaseMessage.textContent = '';
                } else if (lastPurchase?.costo_unitario_neto == null) {
                    lastPurchaseMessage.textContent = 'Último costo neto unitario adquirido: sin registrar.';
                } else {
                    const money = (amount) => `$${new Intl.NumberFormat('es-CL', { maximumFractionDigits: 2 }).format(amount)}`;
                    lastPurchaseMessage.textContent = `Último costo neto unitario adquirido: ${money(lastPurchase.costo_unitario_neto)}`;
                }
                const catalogItem = productCatalog.find((item) => String(item.id) === product.value);
                const applyPrice = line.querySelector('.movement-apply-price');
                const salePrice = line.querySelector('.movement-sale-price');
                const costPreview = line.querySelector('.movement-cost-preview');
                if (selected && catalogItem && isPurchase) {
                    const quantity = Number(line.querySelector('.movement-quantity').value || 0);
                    const unitCost = Number(price.value || 0);
                    const money = (amount) => `$${new Intl.NumberFormat('es-CL', { maximumFractionDigits: 2 }).format(amount)}`;
                    costPreview.textContent = `Precio de venta actual: ${money(catalogItem.precio)}`;
                    const recommended = unitCost > 0
                        ? Math.round(unitCost * (1 + porcentajeGanancia / 100) * (1 + porcentajeIva / 100) * 100) / 100
                        : 0;
                    if (recommended > 0) {
                        salePrice.dataset.recommended = recommended.toFixed(2);
                    }
                } else {
                    costPreview.textContent = '';
                    salePrice.dataset.recommended = '';
                }
                line.querySelector('.remove-movement-line').classList.toggle('hidden', lines.length === 1);
            });
            addMovementLineButton.disabled = !movementType.value || !movementReason.value || lines.length >= 100 || lines.some((line) => !line.querySelector('input[type="hidden"]').value);
        };

        const addMovementLine = () => {
            const source = movementLines.querySelector('.movement-line');
            const oldIndex = source.dataset.index;
            const newIndex = nextLineIndex++;
            const line = source.cloneNode(true);
            line.dataset.index = newIndex;
            line.querySelectorAll('[data-product-id]').forEach((option) => option.remove());
            line.querySelectorAll('[id], [for], [aria-controls], [name]').forEach((element) => {
                ['id', 'for', 'aria-controls', 'name'].forEach((attribute) => {
                    if (element.hasAttribute(attribute)) {
                        element.setAttribute(attribute, element.getAttribute(attribute)
                            .replace(`movement-product-${oldIndex}-`, `movement-product-${newIndex}-`)
                            .replace(`productos[${oldIndex}]`, `productos[${newIndex}]`));
                    }
                });
            });
            line.querySelectorAll('input').forEach((input) => {
                input.value = '';
                input.checked = false;
                input.setCustomValidity('');
            });
            line.querySelector('.movement-apply-price').value = '0';
            line.querySelector('.movement-sale-price').value = '';
            line.querySelector('.movement-sale-price').dataset.recommended = '';
            const lineSelect = line.querySelector('select');
            if (lineSelect) {
                lineSelect.value = '';
            }
            line.querySelector('[role="listbox"]').classList.add('hidden');
            line.querySelector('[role="combobox"]').setAttribute('aria-expanded', 'false');
            line.querySelector('[role="combobox"]').removeAttribute('aria-activedescendant');
            movementLines.appendChild(line);
            setupMovementLine(line);
            updateMovementLines();
            line.querySelector('[role="combobox"]').focus();
        };

        const setupMovementLine = (line) => {
            const picker = line.querySelector('.product-picker');
            picker.addEventListener('productchange', updateMovementLines);
            line.querySelector('.movement-quantity').addEventListener('input', (event) => {
                event.currentTarget.value = event.currentTarget.value.replace(/[^0-9]/g, '').slice(0, 5);
                updateMovementLines();
            });
            line.querySelector('.movement-price').addEventListener('input', updateMovementLines);
            line.querySelector('.remove-movement-line').addEventListener('click', () => {
                line.remove();
                updateMovementLines();
            });
            initializePicker(picker);
        };

        const updateProviderField = () => {
            const isPurchase = movementReason.value === 'Compra / Adquisición';
            const isReturn = movementReason.value === 'Devolución';
            const required = isPurchase || isReturn;
            providerField.classList.toggle('hidden', !required);
            newProviderButton.classList.toggle('hidden', !isPurchase);
            providerSelect.disabled = !required;
            providerSelect.required = required;
            const documentField = document.getElementById('movement-document-field');
            documentField.classList.toggle('hidden', !required);
            document.getElementById('movement-document').disabled = !required;
            updateMovementLines();
        };

        const updateReasons = () => {
            const selected = movementReason.value;
            const allowed = movementOptions.filter(option => option.dataset.types === movementType.value);
            movementReason.replaceChildren(new Option('Selecciona un movimiento', ''), ...allowed.map(option => option.cloneNode(true)));
            movementReason.value = allowed.some(option => option.value === selected) ? selected : '';
            movementReason.disabled = !movementType.value;
            movementReason.dispatchEvent(new Event('change', { bubbles: true }));
            updateProviderField();
        };


        const openMovementModal = () => {
            if (!movementModal) {
                return;
            }

            previousFocus = document.activeElement;
            movementModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            movementType.closest('.movement-select-control').querySelector('.movement-select-trigger')?.focus();
        };

        const closeProviderModal = () => {
            if (providerSubmit.disabled) return;
            providerForm.reset();
            providerForm.dispatchEvent(new CustomEvent('resmap:form-reset'));
            providerModal.classList.add('hidden');
            newProviderButton.focus();
        };
        newProviderButton.addEventListener('click', () => {
            providerModal.classList.remove('hidden');
            providerForm.elements.nombre.focus();
        });
        providerModal.querySelectorAll('[data-close-movement-provider]').forEach((button) => button.addEventListener('click', closeProviderModal));
        providerModal.addEventListener('click', (event) => {
            if (event.target === providerModal) closeProviderModal();
        });
        providerForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            providerSubmit.disabled = true;
            window.resmapLoading?.iniciar(providerSubmit, 'Registrando proveedor…');
            providerErrors.classList.add('hidden');
            providerErrors.replaceChildren();
            try {
                const response = await fetch(providerForm.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(providerForm),
                });
                const data = await response.json();
                if (!response.ok) {
                    const messages = data.errors ? Object.values(data.errors).flat() : [data.message || 'No se pudo registrar el proveedor.'];
                    providerErrors.textContent = messages.join(' ');
                    providerErrors.classList.remove('hidden');
                    return;
                }
                const option = new Option(`${data.nombre} · ${data.contacto}`, data.id, true, true);
                providerSelect.add(option);
                providerSuccess.textContent = data.message;
                providerForm.reset();
                providerForm.dispatchEvent(new CustomEvent('resmap:form-saved'));
                providerSubmit.disabled = false;
                closeProviderModal();
            } catch (error) {
                providerErrors.textContent = 'No se pudo registrar el proveedor. Verifica la conexión e inténtalo nuevamente.';
                providerErrors.classList.remove('hidden');
            } finally {
                providerSubmit.disabled = false;
                window.resmapLoading?.detener(providerSubmit);
            }
        });

        const closeMovementModal = () => {
            if (!movementModal) {
                return;
            }

            movementModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            if (movementForm) {
                movementForm.reset();
                updateReasons();
                movementForm.dispatchEvent(new CustomEvent('resmap:form-reset'));
            }
            previousFocus?.focus();
        };

        openModalButton?.addEventListener('click', openMovementModal);
        addMovementLineButton.addEventListener('click', addMovementLine);
        closeModalButtons.forEach((button) => button?.addEventListener('click', closeMovementModal));
        movementType?.addEventListener('change', () => {
            updateReasons();
        });
        movementReason?.addEventListener('change', updateProviderField);
        movementForm?.addEventListener('submit', (event) => {
            if (event.submitter && event.submitter.type === 'submit') {
                event.preventDefault();
                const summary = Array.from(movementLines.querySelectorAll('.movement-line'))
                    .filter((line) => line.querySelector('input[type="hidden"]').value)
                    .map((line) => {
                        const productId = line.querySelector('input[type="hidden"]').value;
                        const product = productCatalog.find((item) => String(item.id) === productId);
                        const quantity = Number(line.querySelector('.movement-quantity').value);
                        const result = movementType.value === 'ajuste'
                            ? quantity
                            : product.stock + (movementType.value === 'egreso' ? -quantity : quantity);

                        return `${product.etiqueta} → ${result}`;
                    })
                    .join('\n');

                window.resmapConfirm(
                    `Tipo: ${movementType.selectedOptions[0].textContent.trim()}\nMovimiento: ${movementReason.selectedOptions[0].textContent.trim()}\n\n${summary}\n\n¿Deseas registrar estos cambios?`,
                    {
                        title: 'Confirmar movimiento de inventario',
                        confirmText: 'Registrar movimiento',
                    },
                ).then((confirmed) => {
                    if (confirmed) {
                        (async () => {
                            try {
                                if (movementReason.value === 'Compra / Adquisición' && typeof window.resmapPriceDecision === 'function') {
                                    for (const line of Array.from(movementLines.querySelectorAll('.movement-line'))) {
                                        const productId = line.querySelector('input[name$="[id_producto]"][type="hidden"]')?.value;
                                        const product = productCatalog.find((item) => String(item.id) === productId);
                                        const unitCost = Number(line.querySelector('.movement-price')?.value || 0);
                                        if (!product || unitCost <= 0) continue;
                                        const recommended = Math.round(unitCost * (1 + porcentajeGanancia / 100) * (1 + porcentajeIva / 100) * 100) / 100;
                                        const money = (amount) => `$${new Intl.NumberFormat('es-CL', { maximumFractionDigits: 2 }).format(amount)}`;
                                        const decision = await window.resmapPriceDecision(
                                            `${product.etiqueta}\n\nPrecio de venta anterior: ${money(product.precio)}\nPrecio recomendado nuevo: ${money(recommended)}\n\nGanancia configurada: ${porcentajeGanancia}% · IVA configurado: ${porcentajeIva}%`,
                                            {
                                                title: 'Confirmar precio de venta',
                                                confirmText: 'Confirmar decisión',
                                                recommendedPrice: recommended,
                                            },
                                        );
                                        const applyPrice = line.querySelector('.movement-apply-price');
                                        const manualPrice = line.querySelector('.movement-sale-price');
                                        applyPrice.value = decision?.accion === 'cambiar' ? '1' : '0';
                                        manualPrice.value = decision?.accion === 'cambiar' ? String(decision.precio) : '';
                                    }
                                }
                            } catch (error) {
                                console.error('No se pudo completar la confirmación del precio.', error);
                            } finally {
                                window.resmapLoading?.iniciarFormulario(movementForm, event.submitter);
                                movementForm.dispatchEvent(new CustomEvent('resmap:submitting'));
                                movementForm.submit();
                            }
                        })();
                    }
                });
            }
        });
        movementModal?.addEventListener('click', (event) => {
            if (event.target === movementModal) {
                closeMovementModal();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !providerModal.classList.contains('hidden')) {
                closeProviderModal();
                return;
            }
            if (event.key === 'Escape' && movementModal && !movementModal.classList.contains('hidden')) {
                closeMovementModal();
            }
        });

        if (movementModal?.dataset.openOnLoad === 'true') {
            openMovementModal();
        }
        const movementFilterSearch = document.getElementById('movement-filter-product-search');
        const movementFilterPicker = movementFilterSearch?.closest('.product-picker');
        movementFilterPicker?.querySelector('[role="listbox"]')?.classList.add('hidden');
        movementFilterSearch?.addEventListener('input', () => {
            window.clearTimeout(movementFilterTimer);
            const hiddenProduct = document.getElementById('movement-filter-product-value');
            if (hiddenProduct) hiddenProduct.value = '';
            const termino = movementFilterSearch.value.trim();
            movementFilterTimer = window.setTimeout(() => {
                if (movementFilterSearch.value.trim() !== termino) return;
                const params = new URLSearchParams(new FormData(movementFilterForm));
                window.location.assign(`${movementFilterForm.action}?${params.toString()}`);
            }, 1000);
        });
        document.addEventListener('click', event => {
            if (!event.target.closest('.movement-select-control') && !event.target.closest('.movement-date-control')) {
                closeMovementMenus();
            }
        });
        const movementDocument = document.getElementById('movement-document');
        movementDocument?.addEventListener('input', event => {
            event.currentTarget.value = event.currentTarget.value.replace(/[^0-9]/g, '').slice(0, 10);
        });
        movementLines.querySelectorAll('.movement-line').forEach(setupMovementLine);
        updateReasons();
    });
</script>
@endsection
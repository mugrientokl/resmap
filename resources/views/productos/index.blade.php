@extends('layouts.app')

@section('content')

<style>
    .inventario-search-shell::after {
        content: none;
        display: none;
    }
    .inventario-search-shell {
        position: relative;
        height: 42px;
        width: 100%;
    }
    .inventario-search-shell input {
        height: 42px;
        width: 100%;
        padding-right: 2.5rem;
        padding-left: .75rem;
        background: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .inventario-search-shell > svg {
        position: absolute;
        right: 11px;
        left: auto;
        top: 50%;
        transform: translateY(-50%);
    }
    .inventario-shell {
        border: 1px solid rgba(192, 106, 96, .28);
        border-radius: 1.25rem;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100, 40, 35, .12), inset 0 1px 0 rgba(255, 255, 255, .92);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }

    .inventario-filtros input,
    .inventario-filtros select {
        min-height: 42px;
        border: 1px solid #d9aaa3;
        border-radius: 8px;
        background: transparent !important;
        color: #241817;
        box-shadow: none;
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }

    .inventario-filtros input:hover,
    .inventario-filtros input:focus,
    .inventario-filtros select:hover,
    .inventario-filtros select:focus {
        border-color: #b52f25;
        outline: none;
        box-shadow: 0 0 0 3px rgba(181, 47, 47, .12);
    }

    .inventario-filtros select {
        cursor: pointer;
    }

    .inventario-filtros select option {
        background: rgba(255, 250, 248, .96);
        color: #241817;
    }

    .inventario-filtros select option:checked,
    .inventario-filtros select option:hover {
        background: rgba(181, 47, 37, .16);
        color: #721d18;
    }

    .inventario-custom-select {
        position: relative;
        z-index: 20;
    }

    .inventario-native-select {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        overflow: hidden;
        opacity: 0;
        pointer-events: none;
    }

    .inventario-select-trigger {
        display: inline-flex;
        width: 100%;
        min-height: 42px;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 10px;
        border: 1px solid #d9aaa3;
        border-radius: 8px;
        background: transparent !important;
        color: #241817;
        font: inherit;
        cursor: pointer;
    }

    .inventario-select-trigger svg {
        width: 16px;
        height: 16px;
        flex: none;
        fill: none;
        stroke: #721d18;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .inventario-select-trigger:hover,
    .inventario-select-trigger:focus-visible,
    .inventario-custom-select:has(.inventario-select-trigger[aria-expanded="true"]) .inventario-select-trigger {
        border-color: #b52f25;
        outline: none;
        box-shadow: 0 0 0 3px rgba(181, 47, 37, .12);
    }

    .inventario-select-menu {
        position: absolute;
        z-index: 9999;
        top: calc(100% + 8px);
        right: 0;
        width: 100%;
        min-width: 11rem;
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

    .inventario-select-menu[hidden] { display: none; }

    .inventario-select-menu button {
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

    .inventario-select-menu button:hover,
    .inventario-select-menu button[aria-selected="true"] {
        background: rgba(181, 47, 37, .16);
        color: #721d18;
        font-weight: 800;
    }

    .inventario-table-shell {
        overflow: hidden;
        border: 1px solid rgba(192, 106, 96, .18);
        border-radius: 1rem;
        background: transparent !important;
        box-shadow: none;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }

    .inventario-table-shell table,
    .inventario-table-shell tbody,
    .inventario-table-shell tbody tr,
    .inventario-table-shell tbody td {
        background: transparent !important;
    }

    .inventario-table-shell thead,
    .inventario-table-shell thead tr,
    .inventario-table-shell thead th {
        background: #b52f25 !important;
    }

    .inventario-table-shell thead th {
        color: #fff !important;
        font-weight: 800;
        border-bottom: 1px solid #8f241d;
        text-transform: uppercase;
        font-size: .75rem;
    }

    .inventario-table-shell tbody {
        background: transparent !important;
    }

    .inventario-table-shell tbody tr {
        background: transparent !important;
    }

    .inventario-table-shell tbody tr:hover {
        background: rgba(181, 47, 37, .18) !important;
    }

    .inventario-resultados {
        color: #493733;
        font-size: .875rem;
        font-weight: 600;
    }

    .inventario-resultados span {
        color: #8f241d;
        font-weight: 800;
        background: transparent;
    }

    .inventario-pagination nav > div.hidden > div:first-child {
        display: none;
    }

    .inventario-pagination nav [aria-current="page"] > span,
    .inventario-pagination nav a,
    .inventario-pagination nav [aria-disabled="true"] > span {
        border-color: #d9aaa3;
        background: transparent !important;
        color: #8f241d;
    }

    .inventario-pagination nav [aria-current="page"] > span {
        border-color: #b52f25;
        background: #b52f25;
        color: #fff;
    }

    .inventario-pagination .report-sales-paginator-pages {
        display: flex;
        align-items: center;
        gap: .35rem;
    }

    .inventario-pagination .report-sales-page {
        display: inline-grid;
        min-width: 2.5rem;
        height: 2.5rem;
        place-items: center;
        border: 1px solid #d9aaa3;
        border-radius: .5rem;
        background: transparent !important;
        color: #8f241d;
        font-weight: 700;
        line-height: 1;
        text-decoration: none;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
        box-shadow: none;
    }

    .inventario-pagination .report-sales-page:not(.report-sales-page-disabled):not(.report-sales-page-current):hover {
        background: rgba(181, 47, 37, .18) !important;
    }

    .inventario-pagination .report-sales-page-current {
        border-color: #b52f25;
        background: #b52f25;
        color: #fff;
    }

    .inventario-pagination .report-sales-page-disabled {
        cursor: default;
        opacity: .72;
    }

    .inventario-pagination {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: 1rem;
    }

    .inventario-pagination nav {
        grid-column: 2;
        grid-row: 1;
        justify-self: end;
    }

    .inventario-pagination nav > div.hidden {
        justify-content: flex-end;
    }

    .inventario-pagination nav > div.hidden > div:last-child {
        justify-content: flex-end;
    }

    .inventario-pagination .inventario-resultados {
        grid-column: 1;
        grid-row: 1;
        justify-self: start;
        margin-top: 0;
        text-align: left;
    }

    @media (max-width: 639px) {
        .inventario-pagination {
            grid-template-columns: minmax(0, 1fr);
        }

        .inventario-pagination nav,
        .inventario-pagination .inventario-resultados {
            grid-column: 1;
            justify-self: center;
        }

        .inventario-pagination nav { grid-row: 1; }
        .inventario-pagination .inventario-resultados {
            grid-row: 2;
            text-align: center;
        }
    }

    dialog.estado-oferta-dialog {
        position: fixed;
        inset: 0;
        margin: auto;
        width: min(calc(100% - 2rem), 32rem);
        max-height: calc(100dvh - 2rem);
        overflow-y: auto;
    }

    dialog.estado-oferta-dialog::backdrop {
        background: rgba(36, 24, 23, .62);
        backdrop-filter: blur(3px);
    }

    .inventario-stock-alert {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.5rem;
        padding: 1rem 1.25rem;
        border: 1px solid #f1dda5;
        border-left: 5px solid #e8a900;
        border-radius: 12px;
        background: #fff3cd;
        color: #000;
    }

    .inventario-stock-alert h3,
    .inventario-stock-alert p {
        margin: 0;
        color: #000;
    }

    .inventario-stock-alert h3 {
        font-size: .9rem;
        font-weight: 700;
    }

    .inventario-stock-alert p {
        margin-top: .2rem;
        font-size: .8rem;
    }

    .inventario-stock-alert .btn-alert {
        display: inline-flex;
        flex: none;
        padding: 7px 14px;
        border-radius: 6px;
        background: #ffc107;
        color: #000;
        font-weight: 600;
        text-decoration: none;
    }

    .inventario-stock-alert .btn-alert:hover {
        background: #ffb300;
    }

    @media (max-width: 639px) {
        .inventario-stock-alert {
            align-items: stretch;
            flex-direction: column;
        }
    }
</style>

<div class="inventario-shell overflow-hidden p-6">
    @if($cantidadStockCritico > 0)
        <div class="inventario-stock-alert" role="status">
            <div>
                <h3>Stock crítico actual</h3>
                <p>{{ number_format($cantidadStockCritico, 0, ',', '.') }} {{ $cantidadStockCritico === 1 ? 'producto con stock bajo' : 'productos con stock bajo' }}</p>
            </div>
            <a href="{{ route('productos.index', ['stock' => 'critico']) }}" class="btn-alert">Ver stock crítico</a>
        </div>
    @endif

    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800">
            Inventario de Repuestos y Maquinaria
        </h2>

        <div class="flex flex-wrap gap-2">

            @if(auth()->user()->tienePermiso('movimientos.ver'))
                <a href="{{ route('inventario.movimientos') }}"
                   class="rounded-md border border-[#b52f25] px-4 py-2 font-medium text-[#9f2f25] hover:bg-[#f7e8e6]">
                    Movimientos de Inventario
                </a>
            @endif
            @if(auth()->user()->tienePermiso('productos.crear'))
                <a href="{{ route('productos.create') }}"
                   class="bg-[#b52f25] text-white px-4 py-2 rounded-md hover:bg-[#8f241d] font-medium">
                    + Nuevo Repuesto
                </a>

            @endif

            <a href="{{ route('productos.exportar.excel', request()->query()) }}"
               data-inventario-exportar
               class="rounded-md border border-[#b52f25] px-4 py-2 font-medium text-[#9f2f25] hover:bg-[#f7e8e6]">
                Excel
            </a>

            <a href="{{ route('productos.exportar.pdf', request()->query()) }}"
               data-inventario-exportar
               target="_blank"
               class="rounded-md bg-[#b52f25] px-4 py-2 font-medium text-white hover:bg-[#8f241d]">
                PDF
            </a>

        </div>
    </div>

    <form method="GET"
          action="{{ route('productos.index') }}"
          id="inventario-filtros"
          class="inventario-filtros mb-6 grid grid-cols-1 gap-3 md:grid-cols-4 lg:grid-cols-5">

        <div class="inventario-search-shell relative">
            <input
                type="text"
                name="nombre"
                value="{{ request('nombre') }}"
                placeholder="Buscar por nombre, código de barras u origen"
                class="inventario-search-input border-gray-300 rounded-md shadow-sm border p-2 pr-10"
            >
            <svg class="pointer-events-none h-5 w-5 text-[#b52f25]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="6"/>
                <path stroke-linecap="round" d="m16 16 4 4"/>
            </svg>
        </div>

        <div class="inventario-custom-select">
            <select name="categoria" id="inventario-categoria" class="inventario-native-select" aria-label="Categoría">
                <option value="">Todas las categorías</option>
                @foreach($categorias as $categoria)
                    <option value="{{ $categoria->id_categoria }}" @selected(request('categoria') == $categoria->id_categoria)>{{ $categoria->nombre_categoria }}</option>
                @endforeach
            </select>
            <button type="button" class="inventario-select-trigger" data-inventario-select="inventario-categoria" aria-haspopup="listbox" aria-expanded="false">
                <span>{{ request('categoria') ? ($categorias->firstWhere('id_categoria', (int) request('categoria'))?->nombre_categoria ?? 'Todas las categorías') : 'Todas las categorías' }}</span>
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
            </button>
            <div class="inventario-select-menu" role="listbox" aria-label="Categoría" hidden>
                <button type="button" role="option" data-value="" aria-selected="{{ ! request('categoria') ? 'true' : 'false' }}">Todas las categorías</button>
                @foreach($categorias as $categoria)
                    <button type="button" role="option" data-value="{{ $categoria->id_categoria }}" aria-selected="{{ (string) request('categoria') === (string) $categoria->id_categoria ? 'true' : 'false' }}">{{ $categoria->nombre_categoria }}</button>
                @endforeach
            </div>
        </div>

        <div class="inventario-custom-select">
            <select name="activo" id="inventario-activo" class="inventario-native-select" aria-label="Estado del catálogo">
                <option value="">Todos los estados</option>
                <option value="1" @selected(request('activo') === '1')>Activo</option>
                <option value="0" @selected(request('activo') === '0')>Inactivo</option>
            </select>
            <button type="button" class="inventario-select-trigger" data-inventario-select="inventario-activo" aria-haspopup="listbox" aria-expanded="false">
                <span>{{ request('activo') === '1' ? 'Activo' : (request('activo') === '0' ? 'Inactivo' : 'Todos los estados') }}</span>
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
            </button>
            <div class="inventario-select-menu" role="listbox" aria-label="Estado del catálogo" hidden>
                <button type="button" role="option" data-value="" aria-selected="{{ ! request('activo') ? 'true' : 'false' }}">Todos los estados</button>
                <button type="button" role="option" data-value="1" aria-selected="{{ request('activo') === '1' ? 'true' : 'false' }}">Activo</button>
                <button type="button" role="option" data-value="0" aria-selected="{{ request('activo') === '0' ? 'true' : 'false' }}">Inactivo</button>
            </div>
        </div>

        <div class="inventario-custom-select">
            <select name="stock" id="inventario-stock" class="inventario-native-select" aria-label="Stock">
                <option value="">Todo el stock</option>
                <option value="disponible" @selected(request('stock') === 'disponible')>Con stock</option>
                <option value="critico" @selected(request('stock') === 'critico')>Stock crítico</option>
                <option value="agotado" @selected(request('stock') === 'agotado')>Sin stock</option>
            </select>
            <button type="button" class="inventario-select-trigger" data-inventario-select="inventario-stock" aria-haspopup="listbox" aria-expanded="false">
                <span>{{ match(request('stock')) { 'disponible' => 'Con stock', 'critico' => 'Stock crítico', 'agotado' => 'Sin stock', default => 'Todo el stock' } }}</span>
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
            </button>
            <div class="inventario-select-menu" role="listbox" aria-label="Stock" hidden>
                <button type="button" role="option" data-value="" aria-selected="{{ ! request('stock') ? 'true' : 'false' }}">Todo el stock</button>
                <button type="button" role="option" data-value="disponible" aria-selected="{{ request('stock') === 'disponible' ? 'true' : 'false' }}">Con stock</button>
                <button type="button" role="option" data-value="critico" aria-selected="{{ request('stock') === 'critico' ? 'true' : 'false' }}">Stock crítico</button>
                <button type="button" role="option" data-value="agotado" aria-selected="{{ request('stock') === 'agotado' ? 'true' : 'false' }}">Sin stock</button>
            </div>
        </div>

        <div class="flex gap-2">

            <button
                type="submit"
                class="bg-[#b52f25] text-white px-4 py-2 rounded-md hover:bg-[#8f241d]"
            >
                Filtrar
            </button>

            <a
                href="{{ route('productos.index') }}"
                class="border border-[#d9aaa3] text-[#9f2f25] px-4 py-2 rounded-md hover:bg-[#f7e8e6]"
            >
                Limpiar
            </a>

        </div>

    </form>

    <p id="inventario-filtros-estado" class="mb-3 text-sm text-[#9f2f25]" role="status" aria-live="polite"></p>

    <div id="inventario-resultados">
    <div class="inventario-table-shell mx-auto max-w-6xl overflow-x-auto">
        <table class="inventario-table min-w-full divide-y divide-gray-200 text-center">
            <thead class="bg-gray-50">

                <tr>
                    <th class="px-6 py-3 text-xs font-medium uppercase tracking-wider text-gray-500">Código</th>
                    <th class="px-6 py-3 text-xs font-medium uppercase tracking-wider text-gray-500">Nombre</th>
                    <th class="px-6 py-3 text-xs font-medium uppercase tracking-wider text-gray-500">Categoría</th>
                    <th class="px-6 py-3 text-xs font-medium uppercase tracking-wider text-gray-500">Unidad</th>
                    <th class="px-6 py-3 text-xs font-medium uppercase tracking-wider text-gray-500">Estado catálogo</th>
                    <th class="px-6 py-3 text-xs font-medium uppercase tracking-wider text-gray-500">Precio</th>
                    <th class="px-6 py-3 text-xs font-medium uppercase tracking-wider text-gray-500">Stock</th>
                    <th class="px-6 py-3 text-xs font-medium uppercase tracking-wider text-gray-500">Acciones</th>
                </tr>

            </thead>

            <tbody class="divide-y divide-gray-200">

                @foreach($productos as $producto)

                    <tr class="transition-colors">

                        <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-600">
                            {{ $producto->codigo_origen ?: $producto->codigo_barra }}
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            <button type="button" data-producto-detalle data-abrir-producto-detalle
                                data-producto-nombre="{{ $producto->nombre }}"
                                data-producto-imagen="{{ $producto->imagen ? asset('storage/'.$producto->imagen) : '' }}"
                                data-producto-stock="{{ $producto->stock_disponible }}"
                                data-producto-stock-critico="{{ $producto->stock_critico }}"
                                data-producto-precio-venta="{{ number_format($producto->precioVigente(), 2, ',', '.') }}"
                                data-producto-precio-neto="{{ number_format($producto->precioVigente() / $factorIva, 2, ',', '.') }}"
                                class="text-left hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f241d]">
                                {{ $producto->nombre }}
                            </button>
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $producto->categoria->nombre_categoria ?? 'Sin Categoría' }}
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ ucfirst($producto->unidad) }}
                        </td>

                        <td class="px-6 py-4 text-sm">
                            @if(auth()->user()->tienePermiso('productos.editar'))
                                <button type="button"
                                    onclick="document.getElementById('estado-oferta-{{ $producto->id_producto }}').showModal()"
                                    class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $producto->activo ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                                    title="Configurar estado y oferta">
                                    {{ $producto->activo ? 'Activo' : 'Inactivo' }}
                                    @if($producto->estaEnOferta()) · En oferta @endif
                                </button>
                            @else
                                <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $producto->activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                    {{ $producto->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            @endif
                            @if(!$producto->activo)
                                <p class="mt-1 max-w-xs whitespace-normal break-words text-xs text-gray-500">
                                    Motivo: {{ $motivosDesactivacion[$producto->id_producto] ?? 'Sin motivo registrado' }}
                                </p>
                            @endif
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            @if($producto->estaEnOferta())
                                <span class="mr-1 text-xs text-gray-400 line-through">$ {{ number_format($producto->precio, 0, ',', '.') }}</span>
                                <span class="font-black text-[#b52f25]">$ {{ number_format($producto->precioVigente(), 0, ',', '.') }}</span>
                            @else
                                $ {{ number_format($producto->precio, 0, ',', '.') }}
                            @endif
                            @if($producto->unidad === 'metro') / metro @endif
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm">

                            @if($producto->stock <= 0 || $producto->stock <= $producto->stock_critico)

                                <span
                                    title="Stock actual: {{ $producto->stock }} / Stock crítico: {{ $producto->stock_critico }}"
                                    class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800 cursor-help"
                                >
                                    {{ $producto->stock }}
                                </span>

                            @else

                                <span
                                    title="Stock actual: {{ $producto->stock }} / Stock crítico: {{ $producto->stock_critico }}"
                                    class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 cursor-help"
                                >
                                    {{ $producto->stock }}
                                </span>

                            @endif

                        </td>

                        <td class="space-x-2 whitespace-nowrap px-6 py-4 text-center text-sm font-medium">

                            @if(auth()->user()->tienePermiso('productos.editar'))

                                <a
                                    href="{{ route('productos.edit', $producto->id_producto) }}"
                                    title="Editar producto"
                                    aria-label="Editar producto"
                                    class="inline-flex rounded-md p-2 text-[#9f2f25] hover:bg-[#f7e8e6] hover:text-[#721d18]"
                                >

                                    <svg
                                        class="h-5 w-5"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="m16.862 3.487 3.651 3.651M4 20h4l10.862-10.862a2.587 2.587 0 0 0-3.651-3.651L4.349 16.349A2 2 0 0 0 4 17.763V20Z"
                                        />
                                    </svg>

                                </a>

                            @endif
                            @if(auth()->user()->tienePermiso('productos.eliminar'))
                                <form
                                    action="{{ route('productos.destroy', $producto->id_producto, absolute: false) }}"
                                    method="POST"
                                    class="inline-block"
                                    data-confirm-message="¿Estás seguro de eliminar este producto? Esta acción no se puede deshacer."
                                >

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        title="Eliminar producto"
                                        aria-label="Eliminar producto"
                                        class="inline-flex rounded-md p-2 text-red-600 hover:bg-red-50 hover:text-red-900"
                                    >

                                        <svg
                                            class="h-5 w-5"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="m6 6 12 12M18 6 6 18"
                                            />
                                        </svg>

                                    </button>

                                </form>

                            @endif

                            <a
                                href="{{ route('productos.etiqueta', $producto->id_producto) }}"
                                target="_blank"
                                title="Ver etiqueta y código de barras"
                                aria-label="Ver etiqueta y código de barras"
                                class="inline-flex rounded-md p-2 text-[#9f2f25] hover:bg-[#f7e8e6] hover:text-[#721d18]"
                            >

                                <svg
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M3 5v4m0 6v4m4-14v14m4-14v4m0 6v4m4-14v14m4-14v4m0 6v4"
                                    />
                                </svg>

                            </a>

                        </td>

                    </tr>

                @endforeach

            </tbody>

        </table>

    </div>

    @foreach($productos as $producto)
        <dialog id="estado-oferta-{{ $producto->id_producto }}" class="estado-oferta-dialog rounded-2xl border-0 p-0 shadow-2xl">
            <form method="POST" action="{{ route('productos.estado-oferta', $producto->id_producto) }}" class="bg-white" data-unsaved-changes>
                @csrf
                @method('PUT')
                <input type="hidden" name="_dialog_id" value="estado-oferta-{{ $producto->id_producto }}">
                <header class="flex items-center justify-between bg-[#8f241d] px-6 py-4 text-white">
                    <h3 class="text-lg font-black">Estado y oferta</h3>
                    <button type="button" onclick="this.closest('dialog').close()" class="text-2xl leading-none" aria-label="Cerrar">&times;</button>
                </header>
                <div class="space-y-5 px-6 py-5">
                    <div class="oferta-validation-error hidden items-start gap-3 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-red-800" role="alert" aria-live="polite">
                        <span class="text-red-600" aria-hidden="true">!</span>
                        <div>
                            <p class="font-bold">Revisa los datos de la oferta</p>
                            <p class="oferta-validation-message mt-1 text-sm"></p>
                        </div>
                    </div>
                    <div>
                        <p class="mb-2 text-sm font-bold text-gray-800">{{ $producto->nombre }}</p>
                        <label class="block text-sm font-medium text-gray-700">Estado en el catálogo</label>
                        <select name="activo" class="estado-producto mt-1 w-full rounded-md border border-gray-300 p-2" data-activo-original="{{ $producto->activo ? '1' : '0' }}" data-dialog-id="estado-oferta-{{ $producto->id_producto }}">
                            <option value="1" @selected($producto->activo)>Activo</option>
                            <option value="0" @selected(!$producto->activo)>Inactivo</option>
                        </select>
                        <div class="motivo-desactivacion mt-3 hidden">
                            <label class="block text-sm font-medium text-gray-700">Motivo de desactivación</label>
                            <textarea name="motivo_desactivacion" maxlength="1000" rows="3" class="mt-1 w-full rounded-md border border-gray-300 p-2"></textarea>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm font-bold text-gray-800">
                        <input type="checkbox" name="oferta_activa" value="1" class="oferta-activa rounded border-gray-300 text-[#b52f25]"
                            @checked($producto->oferta_activa)>
                        Colocar producto en oferta
                    </label>

                    <div class="campos-oferta {{ $producto->oferta_activa ? '' : 'hidden' }}">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Precio de oferta</label>
                            <input type="number" name="precio_oferta" min="0" max="{{ $producto->precio - 0.01 }}" step="0.01"
                                value="{{ $producto->precio_oferta }}"
                                class="precio-oferta mt-1 w-full rounded-md border border-gray-300 p-2"
                                data-precio-habitual="{{ $producto->precio }}">
                            <p class="mt-1 text-xs text-gray-500">Precio habitual: ${{ number_format($producto->precio, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
                <footer class="flex justify-end gap-3 border-t px-6 py-4">
                    <button type="button" onclick="this.closest('dialog').close()" class="rounded-md border border-gray-300 px-4 py-2 font-bold text-gray-700">Cancelar</button>
                    <button type="submit" class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white hover:bg-[#8f241d]">Guardar</button>
                </footer>
            </form>
        </dialog>
    @endforeach

    <div class="inventario-pagination mt-6">
        @if($productos->total() > 0)
            <p class="inventario-resultados" role="status" aria-live="polite">
                Mostrando <span>{{ $productos->firstItem() }}</span> a <span>{{ $productos->lastItem() }}</span>
                de <span>{{ $productos->total() }}</span> productos
            </p>
        @else
            <p class="inventario-resultados">No se encontraron productos.</p>
        @endif
        {{ $productos->onEachSide(1)->links('vendor.pagination.report-sales') }}
    </div>
    </div>

</div>

<x-producto-detalle :inventario="true" />

<script>
    (function () {
        const formulario = document.getElementById('inventario-filtros');
        if (!formulario) return;

        let temporizador = null;
        let controlador = null;
        const resultados = document.getElementById('inventario-resultados');
        const estado = document.getElementById('inventario-filtros-estado');

        document.querySelectorAll('.inventario-custom-select').forEach(control => {
            const trigger = control.querySelector('.inventario-select-trigger');
            const menu = control.querySelector('.inventario-select-menu');
            if (!trigger || !menu) return;

            trigger.addEventListener('click', () => {
                const abierto = trigger.getAttribute('aria-expanded') === 'true';
                document.querySelectorAll('.inventario-select-trigger[aria-expanded="true"]').forEach(other => {
                    if (other !== trigger) {
                        other.setAttribute('aria-expanded', 'false');
                        other.closest('.inventario-custom-select')?.querySelector('.inventario-select-menu')?.setAttribute('hidden', '');
                    }
                });
                trigger.setAttribute('aria-expanded', abierto ? 'false' : 'true');
                menu.toggleAttribute('hidden', abierto);
            });

            menu.querySelectorAll('[role="option"]').forEach(option => {
                option.addEventListener('click', () => {
                    const select = document.getElementById(trigger.dataset.inventarioSelect);
                    if (!select) return;
                    select.value = option.dataset.value;
                    trigger.querySelector('span').textContent = option.textContent;
                    menu.querySelectorAll('[role="option"]').forEach(item => item.setAttribute('aria-selected', 'false'));
                    option.setAttribute('aria-selected', 'true');
                    trigger.setAttribute('aria-expanded', 'false');
                    menu.setAttribute('hidden', '');
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
        });

        document.addEventListener('click', event => {
            if (!event.target.closest('.inventario-custom-select')) {
                document.querySelectorAll('.inventario-select-trigger[aria-expanded="true"]').forEach(trigger => {
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.closest('.inventario-custom-select')?.querySelector('.inventario-select-menu')?.setAttribute('hidden', '');
                });
            }
        });

        const actualizarResultados = async (url) => {
            controlador?.abort();
            controlador = new AbortController();
            const actual = controlador;
            estado.textContent = 'Actualizando productos…';
            resultados.setAttribute('aria-busy', 'true');

            try {
                const respuesta = await fetch(url, {
                    headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: actual.signal,
                });
                if (!respuesta.ok || respuesta.redirected) {
                    throw new Error(`No se pudo consultar el inventario (${respuesta.status}).`);
                }
                const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
                if (actual !== controlador || actual.signal.aborted) return;
                const nuevoListado = pagina.getElementById('inventario-resultados');
                if (!nuevoListado) throw new Error('La respuesta no contiene el listado de inventario.');

                resultados.replaceChildren(...nuevoListado.childNodes);
                inicializarOfertas(resultados);
                window.history.replaceState(null, '', url);
                document.querySelectorAll('[data-inventario-exportar]').forEach(enlace => {
                    const destino = new URL(enlace.href);
                    destino.search = new URL(url).search;
                    enlace.href = destino.toString();
                });
                estado.textContent = '';
            } catch (error) {
                if (actual === controlador && !actual.signal.aborted) {
                    console.error('Error al filtrar el inventario:', error);
                    estado.textContent = 'No se pudo actualizar la lista de productos. Inténtalo nuevamente con Filtrar.';
                }
            } finally {
                if (actual === controlador) resultados.removeAttribute('aria-busy');
            }
        };

        const aplicarFiltros = () => {
            if (temporizador) window.clearTimeout(temporizador);
            const parametros = new URLSearchParams(new FormData(formulario));
            const url = `${formulario.action}?${parametros.toString()}`;
            actualizarResultados(url);
        };

        formulario.querySelectorAll('select').forEach(select => {
            select.addEventListener('change', aplicarFiltros);
        });

        const buscador = formulario.querySelector('input[name="nombre"]');
        buscador?.addEventListener('input', () => {
            if (temporizador) window.clearTimeout(temporizador);
            controlador?.abort();
            resultados.removeAttribute('aria-busy');
            estado.textContent = '';
            const termino = buscador.value.trim();
            temporizador = window.setTimeout(() => {
                if (buscador.value.trim() !== termino) return;
                aplicarFiltros();
            }, 1000);
        });

        formulario.addEventListener('submit', event => {
            event.preventDefault();
            aplicarFiltros();
        });

        resultados.addEventListener('click', event => {
            const enlace = event.target.closest('.inventario-pagination a');
            if (!enlace || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (temporizador) window.clearTimeout(temporizador);
            actualizarResultados(enlace.href);
        });
    })();

    function inicializarOfertas(contenedor) {
    contenedor.querySelectorAll('dialog[id^="estado-oferta-"]').forEach((dialog) => {
        const form = dialog.querySelector('form');
        const oferta = dialog.querySelector('.oferta-activa');
        const campos = dialog.querySelector('.campos-oferta');
        const precio = dialog.querySelector('.precio-oferta');
        const activo = dialog.querySelector('.estado-producto');
        const motivo = dialog.querySelector('.motivo-desactivacion');
        const motivoTextarea = dialog.querySelector('[name="motivo_desactivacion"]');
        const errorBox = dialog.querySelector('.oferta-validation-error');
        const errorMessage = dialog.querySelector('.oferta-validation-message');

        const actualizarOferta = () => {
            campos.classList.toggle('hidden', !oferta.checked);
            precio.disabled = !oferta.checked;
        };
        const actualizarMotivo = () => motivo.classList.toggle('hidden', activo.dataset.activoOriginal !== '1' || activo.value === '1');
        const mostrarError = (mensaje) => {
            errorMessage.textContent = mensaje;
            errorBox.classList.remove('hidden');
            errorBox.classList.add('flex');
        };
        const limpiarError = () => {
            errorBox.classList.add('hidden');
            errorBox.classList.remove('flex');
            errorMessage.textContent = '';
        };

        oferta.addEventListener('change', actualizarOferta);
        activo.addEventListener('change', actualizarMotivo);

        form.addEventListener('submit', (event) => {
            limpiarError();

            if (activo.dataset.activoOriginal === '1' && activo.value === '0' && !motivoTextarea.value.trim()) {
                event.preventDefault();
                mostrarError('Indica el motivo por el que se desactiva el producto.');
                motivoTextarea.focus();
                return;
            }

            if (!oferta.checked) {
                return;
            }

            const precioOferta = Number(precio?.value || 0);
            const habitual = Number(precio?.dataset.precioHabitual || 0);

            if (!precio.value) {
                event.preventDefault();
                mostrarError('Indica el precio de oferta.');
                precio.focus();
                return;
            }

            if (precioOferta <= 0 || precioOferta >= habitual) {
                event.preventDefault();
                mostrarError('El precio de oferta debe ser mayor que cero y menor que el precio habitual.');
                precio.focus();
                return;
            }
        });

        actualizarOferta();
        actualizarMotivo();
    });
    }

    inicializarOfertas(document.getElementById('inventario-resultados'));

    @if($errors->any() && old('_dialog_id'))
        const dialogConErrores = document.getElementById(@json(old('_dialog_id')));
        if (dialogConErrores) {
            dialogConErrores.showModal();
            const mensajeServidor = @json($errors->first());
            const errorBox = dialogConErrores.querySelector('.oferta-validation-error');
            const errorMessage = dialogConErrores.querySelector('.oferta-validation-message');
            errorMessage.textContent = mensajeServidor;
            errorBox.classList.remove('hidden');
            errorBox.classList.add('flex');
        }
    @endif
</script>

@endsection
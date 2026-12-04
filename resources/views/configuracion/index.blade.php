@extends('layouts.app')

@section('content')
<style>
    [data-estilo-option] {
        transition: border-color .2s ease, background-color .2s ease, color .2s ease, box-shadow .2s ease, transform .2s ease;
    }
    [data-estilo-option]:hover,
    [data-estilo-option]:focus-within {
        transform: translateY(-1px);
    }
    [data-configuracion-cabecera] {
        border: 1px solid rgba(214, 107, 96, .28);
        border-radius: 1.25rem;
        background: rgba(255, 250, 248, .38);
        box-shadow: 0 18px 45px rgba(100, 40, 35, .10), inset 0 1px 0 rgba(255, 255, 255, .78);
        -webkit-backdrop-filter: blur(18px) saturate(125%);
        backdrop-filter: blur(18px) saturate(125%);
    }
    [data-configuracion-secciones] {
        border: 0;
        border-radius: 1rem;
        background: transparent;
        box-shadow: none;
    }
    [data-configuracion-secciones] a.is-selected,
    [data-configuracion-secciones] a[aria-current="page"] {
        border-color: #b52f25 !important;
        background: #b52f25 !important;
        color: #fff !important;
    }
    [data-configuracion-secciones] a:not(.is-selected):not([aria-current="page"]) {
        transition: border-color .2s ease, background-color .2s ease, color .2s ease, box-shadow .2s ease, transform .2s ease;
    }
    [data-configuracion-secciones] a:not(.is-selected):not([aria-current="page"]):hover,
    [data-configuracion-secciones] a:not(.is-selected):not([aria-current="page"]):focus-visible {
        border-color: #b52f25 !important;
        background: #b52f25 !important;
        color: #fff !important;
        box-shadow: 0 8px 24px rgba(143,36,29,.18);
        transform: translateY(-2px);
    }
    [data-eliminar-fondo],
    [data-eliminar-logo] {
        transition: background-color .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
    }
    [data-eliminar-fondo]:hover,
    [data-eliminar-fondo]:focus-visible,
    [data-eliminar-logo]:hover,
    [data-eliminar-logo]:focus-visible {
        border-color: #b52f25 !important;
        background: #b52f25 !important;
        color: #fff !important;
        transform: scale(1.05);
    }
    [data-fondo-option].is-selected,
    [data-logo-option].is-selected {
        border-color: #b52f25 !important;
        background: #b52f25 !important;
        color: #fff !important;
        box-shadow: 0 8px 24px rgba(143, 36, 29, .18) !important;
    }
    [data-fondo-option].is-selected :is(span, div),
    [data-logo-option].is-selected :is(span, div) {
        color: #fff !important;
    }
    [data-fuente-option].is-selected {
        border-color: #b52f25 !important;
        background: #b52f25 !important;
        color: #fff !important;
        box-shadow: 0 8px 24px rgba(143,36,29,.18) !important;
    }
    [data-fuente-option]:not(.is-selected) {
        transition: border-color .2s ease, background-color .2s ease, color .2s ease, box-shadow .2s ease;
    }
    [data-fuente-option]:not(.is-selected):hover,
    [data-fuente-option]:not(.is-selected):focus-visible {
        border-color: #b52f25 !important;
        background: rgba(181,47,37,.10) !important;
    }
    details[data-ajuste-desplegable] > summary {
        display: flex;
        cursor: pointer;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        list-style: none;
    }
    details[data-ajuste-desplegable] > summary::-webkit-details-marker {
        display: none;
    }
    details[data-ajuste-desplegable] > summary::after {
        content: '⌄';
        color: #b52f25;
        font-size: 1.5rem;
        font-weight: 900;
        line-height: 1;
        transition: transform .15s ease;
    }
    details[data-ajuste-desplegable][open] > summary::after {
        transform: rotate(180deg);
    }
    [data-notificacion-option].is-selected {
        border-color: rgba(214, 107, 96, .28) !important;
        background: transparent !important;
        color: #111827 !important;
    }
    [data-notificacion-option]:not(.is-selected) {
        background: transparent !important;
    }
</style>
<div class="mx-auto max-w-6xl space-y-6">
    <header data-configuracion-cabecera class="p-4">
        <div>
            <h1 class="text-3xl font-black text-gray-900">Configuración</h1>
        </div>

        <nav data-configuracion-secciones class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-label="Submódulos de configuración">
            <a href="{{ route('configuracion.index', ['seccion' => 'ajustes-visuales']) }}"
                class="{{ $seccion === 'ajustes-visuales' ? 'is-selected ' : '' }}rounded-xl border px-5 py-4 text-center font-bold {{ $seccion === 'ajustes-visuales' ? 'border-[#b52f25] text-white' : 'border-[#ead8d5] text-gray-700 hover:bg-white/40' }}" {{ $seccion === 'ajustes-visuales' ? 'aria-current="page"' : '' }}>
                Ajustes visuales
            </a>
            <a href="{{ route('configuracion.index', ['seccion' => 'notificaciones']) }}"
                class="{{ $seccion === 'notificaciones' ? 'is-selected ' : '' }}rounded-xl border px-5 py-4 text-center font-bold {{ $seccion === 'notificaciones' ? 'border-[#b52f25] text-white' : 'border-[#ead8d5] text-gray-700 hover:bg-white/40' }}" {{ $seccion === 'notificaciones' ? 'aria-current="page"' : '' }}>
                Correos internos
            </a>
            <a href="{{ route('configuracion.index', ['seccion' => 'zonas']) }}"
                class="{{ $seccion === 'zonas' ? 'is-selected ' : '' }}rounded-xl border px-5 py-4 text-center font-bold {{ $seccion === 'zonas' ? 'border-[#b52f25] text-white' : 'border-[#ead8d5] text-gray-700 hover:bg-white/40' }}" {{ $seccion === 'zonas' ? 'aria-current="page"' : '' }}>
                Zonas de atención
            </a>
            <a href="{{ route('configuracion.index', ['seccion' => 'precios']) }}"
                class="{{ $seccion === 'precios' ? 'is-selected ' : '' }}rounded-xl border px-5 py-4 text-center font-bold {{ $seccion === 'precios' ? 'border-[#b52f25] text-white' : 'border-[#ead8d5] text-gray-700 hover:bg-white/40' }}" {{ $seccion === 'precios' ? 'aria-current="page"' : '' }}>
                Precios y impuestos
            </a>
        </nav>
    </header>

    @if (session('success'))
        <div class="rounded-lg border-l-4 border-green-600 bg-green-50 p-4 text-sm font-semibold text-green-900" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border-l-4 border-red-600 bg-red-50 p-4 text-sm text-red-900" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    @if ($seccion === 'ajustes-visuales')
        <details data-ajuste-desplegable open class="resmap-theme-surface rounded-2xl border border-[#e1c3bd] bg-white/80 p-5 shadow-lg backdrop-blur-md">
            <summary>
                <span>
                    <span class="block text-xl font-black text-gray-900">Estilo del sistema</span>
                    <span class="mt-1 block text-sm font-normal text-gray-600">Elige el estilo visual y los fondos que estarán disponibles.</span>
                </span>
            </summary>
            <form method="POST" action="{{ route('configuracion.estilo.actualizar') }}" class="mt-5" data-unsaved-changes>
                @csrf
                @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2">
                    <label data-estilo-option class="cursor-pointer rounded-xl border-2 p-4 transition {{ $estiloActivo === 'moderno' ? 'is-selected border-[#b52f25] bg-[#b52f25] text-white shadow-[0_8px_24px_rgba(143,36,29,.18)]' : 'border-[#ead8d5] bg-white hover:border-[#d9aaa3]' }}">
                        <span class="flex items-center gap-3">
                            <input type="radio" name="estilo" value="moderno" @checked($estiloActivo === 'moderno') class="accent-[#b52f25]">
                            <span>
                                <span class="block font-bold {{ $estiloActivo === 'moderno' ? 'text-white' : 'text-gray-900' }}">Moderno</span>
                                <span class="mt-1 block text-sm {{ $estiloActivo === 'moderno' ? 'text-white/90' : 'text-gray-600' }}">Contenedores transparentes y fondos personalizables.</span>
                            </span>
                        </span>
                    </label>
                    <label data-estilo-option class="cursor-pointer rounded-xl border-2 p-4 transition {{ $estiloActivo === 'clasico' ? 'is-selected border-[#b52f25] bg-[#b52f25] text-white shadow-[0_8px_24px_rgba(143,36,29,.18)]' : 'border-[#ead8d5] bg-white hover:border-[#d9aaa3]' }}">
                        <span class="flex items-center gap-3">
                            <input type="radio" name="estilo" value="clasico" @checked($estiloActivo === 'clasico') class="accent-[#b52f25]">
                            <span>
                                <span class="block font-bold {{ $estiloActivo === 'clasico' ? 'text-white' : 'text-gray-900' }}">Clásico</span>
                                <span class="mt-1 block text-sm {{ $estiloActivo === 'clasico' ? 'text-white/90' : 'text-gray-600' }}">Fondo blanco, sin transparencias ni difuminados.</span>
                            </span>
                        </span>
                    </label>
                </div>
                <button type="submit" class="resmap-button resmap-button--primary mt-5 rounded-lg bg-[#b52f25] px-5 py-3 font-bold text-white hover:bg-[#8f241d]">Aplicar estilo</button>
            </form>
        </details>

        @if ($estiloActivo === 'moderno')
        <section class="resmap-theme-surface rounded-2xl border border-[#e1c3bd] bg-white/80 p-5 shadow-lg backdrop-blur-md">
            <h2 class="text-xl font-black text-gray-900">Fondo del sistema</h2>
            <form method="POST" action="{{ route('configuracion.fondo.actualizar') }}" class="mt-5" data-unsaved-changes>
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach ($fondos as $fondo)
                        <div data-fondo-option data-fondo-activo="{{ $fondoActivo === $fondo['id'] ? '1' : '0' }}" class="relative rounded-xl border-2 p-2 transition {{ $fondoActivo === $fondo['id'] ? 'is-selected border-[#b52f25]' : 'border-[#ead8d5] hover:border-[#d9aaa3]' }}">
                            <label class="cursor-pointer">
                                <input type="radio" name="fondo" value="{{ $fondo['id'] }}" class="sr-only" @checked($fondoActivo === $fondo['id'])>
                                <div class="relative">
                                    <img src="{{ $fondo['url'] }}" alt="{{ $fondo['nombre'] }}" class="aspect-video w-full rounded-lg object-cover">
                                </div>
                                <div class="mt-2 flex items-center justify-between gap-2 px-1">
                                    <span class="font-bold text-gray-900">{{ $fondo['nombre'] }}</span>
                                    <span data-fondo-badge class="rounded-full px-2 py-1 text-xs font-bold {{ $fondoActivo === $fondo['id'] ? 'bg-[#721d18] text-white' : 'hidden' }}">{{ $fondoActivo === $fondo['id'] ? 'Activo' : '' }}</span>
                                </div>
                            </label>
                            <button type="button"
                                data-eliminar-fondo="{{ $fondo['id'] }}"
                                data-confirm-message="¿Eliminar este fondo del sistema? Esta acción no se puede deshacer."
                                class="absolute flex items-center justify-center rounded-lg border border-[#b52f25] bg-white/90 text-[#b52f25] shadow-sm transition hover:bg-[#b52f25] hover:text-white"
                                style="right:8px; top:8px; z-index:30; width:36px; height:36px; padding:0;"
                                aria-label="Eliminar fondo {{ $fondo['nombre'] }}">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 10v6m4-6v6"/>
                                </svg>
                            </button>
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="resmap-button resmap-button--primary mt-5 rounded-lg bg-[#b52f25] px-5 py-3 font-bold text-white hover:bg-[#8f241d]">Aplicar fondo</button>
            </form>
            <form id="subir-fondo-form" method="POST" action="{{ route('configuracion.fondos.subir') }}" enctype="multipart/form-data" class="mt-6 border-t border-[#ead8d5] pt-5" data-unsaved-changes>
                @csrf
                <label for="fondo" class="block text-sm font-bold text-gray-800">Agregar fondo personalizado</label>
                <input id="fondo" name="fondo" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full rounded-lg border border-[#d9aaa3] bg-white p-3 text-sm">
                <button id="subir-fondo-boton" type="submit" disabled class="mt-3 rounded-lg border border-[#b52f25] px-5 py-2.5 font-bold text-[#8f241d] disabled:cursor-not-allowed disabled:opacity-50">Subir fondo</button>
            </form>
        </section>

        @endif

        <details data-ajuste-desplegable class="resmap-theme-surface rounded-2xl border border-[#e1c3bd] bg-white/80 p-5 shadow-lg backdrop-blur-md">
            <summary>
                <span>
                    <span class="block text-xl font-black text-gray-900">Logo del sistema</span>
                    <span class="mt-1 block text-sm font-normal text-gray-600">El logo seleccionado se usa en el panel, la navegación, correos y documentos.</span>
                </span>
            </summary>
            <form method="POST" action="{{ route('configuracion.logo.actualizar') }}" class="mt-5" data-unsaved-changes>
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($logos as $logo)
                        <div data-logo-option data-logo-activo="{{ $logoActivo === $logo['id'] ? '1' : '0' }}" class="relative rounded-xl border-2 p-4 transition {{ $logoActivo === $logo['id'] ? 'is-selected border-[#b52f25]' : 'border-[#ead8d5]' }}">
                            <label class="block cursor-pointer">
                                <input type="radio" name="logo" value="{{ $logo['id'] }}" class="sr-only" @checked($logoActivo === $logo['id'])>
                                <div class="flex h-28 items-center justify-center rounded-lg bg-gray-50 p-3">
                                    <img src="{{ $logo['url'] }}" alt="{{ $logo['nombre'] }}" class="max-h-full max-w-full object-contain">
                                </div>
                                <div class="mt-3 flex items-center justify-center gap-2">
                                    <span class="text-center font-bold text-gray-900">{{ $logo['nombre'] }}</span>
                                    <span data-logo-badge class="rounded-full px-2 py-1 text-xs font-bold {{ $logoActivo === $logo['id'] ? 'bg-[#721d18] text-white' : 'hidden' }}">{{ $logoActivo === $logo['id'] ? 'Activo' : '' }}</span>
                                </div>
                            </label>
                            <button type="button"
                                data-eliminar-logo="{{ $logo['id'] }}"
                                data-confirm-message="¿Eliminar este logo del sistema? Esta acción no se puede deshacer."
                                class="absolute flex items-center justify-center rounded-lg border border-[#b52f25] bg-white/90 text-[#b52f25] shadow-sm transition hover:bg-[#b52f25] hover:text-white"
                                style="right:8px; top:8px; z-index:30; width:36px; height:36px; padding:0;"
                                aria-label="Eliminar logo {{ $logo['nombre'] }}">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 10v6m4-6v6"/>
                                </svg>
                            </button>
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="resmap-button resmap-button--primary mt-5 rounded-lg bg-[#b52f25] px-5 py-3 font-bold text-white hover:bg-[#8f241d]">Aplicar logo</button>
            </form>
            <form id="subir-logo-form" method="POST" action="{{ route('configuracion.logos.subir') }}" enctype="multipart/form-data" class="mt-6 border-t border-[#ead8d5] pt-5" data-unsaved-changes>
                @csrf
                <label for="logo" class="block text-sm font-bold text-gray-800">Agregar logo personalizado</label>
                <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full rounded-lg border border-[#d9aaa3] bg-white p-3 text-sm">
                <button id="subir-logo-boton" type="submit" disabled class="mt-3 rounded-lg border border-[#b52f25] px-5 py-2.5 font-bold text-[#8f241d] disabled:cursor-not-allowed disabled:opacity-50">Subir y activar logo</button>
            </form>
        </details>

        <details data-ajuste-desplegable class="resmap-theme-surface rounded-2xl border border-[#e1c3bd] bg-white/80 p-5 shadow-lg backdrop-blur-md">
            <summary>
                <span>
                    <span class="block text-xl font-black text-gray-900">Tamaño de fuente</span>
                    <span class="mt-1 block text-sm font-normal text-gray-600">Esta preferencia solo afecta tu vista dentro del acceso interno. Los visitantes externos mantienen el tamaño normal.</span>
                </span>
            </summary>
            <form method="POST" action="{{ route('configuracion.fuente.actualizar') }}" class="mt-4" data-unsaved-changes>
                @csrf
                @method('PUT')
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach (['pequena' => 'Pequeña', 'mediana' => 'Mediana', 'grande' => 'Grande'] as $valor => $nombre)
                        <label data-fuente-option class="cursor-pointer rounded-xl border p-4 text-center font-bold {{ $tamanoFuente === $valor ? 'is-selected border-[#b52f25] text-white' : 'border-[#ead8d5] text-gray-700' }}">
                            <input type="radio" name="tamano_fuente" value="{{ $valor }}" class="mr-2" @checked($tamanoFuente === $valor)>
                            {{ $nombre }}
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="resmap-button resmap-button--primary mt-5 rounded-lg bg-[#b52f25] px-5 py-3 font-bold text-white hover:bg-[#8f241d]">Aplicar tamaño</button>
            </form>
        </details>
    @elseif ($seccion === 'precios')
        <section class="resmap-theme-surface rounded-2xl border border-[#e1c3bd] bg-white/80 p-5 shadow-lg backdrop-blur-md">
            <h2 class="text-xl font-black text-gray-900">Ganancia e IVA</h2>
            <p class="mt-1 text-sm text-gray-600">Estos porcentajes se usan para recomendar el precio unitario final en productos nuevos y adquisiciones.</p>
            <form id="form-configuracion-precios" method="POST" action="{{ route('configuracion.precios.actualizar') }}" class="mt-5 grid gap-4 sm:grid-cols-2" data-unsaved-changes data-autorizar-url="{{ route('configuracion.precios.autorizar') }}">
                @csrf
                @method('PUT')
                <label class="font-bold text-gray-800">Porcentaje de ganancia sobre costo (%)
                    <input type="number" name="porcentaje_ganancia" value="{{ old('porcentaje_ganancia', number_format($porcentajeGanancia, 2, '.', '')) }}" min="0" max="999.99" step="0.01" required class="mt-1 w-full rounded-md border border-[#d9aaa3] p-3">
                </label>
                <label class="font-bold text-gray-800">Porcentaje de IVA (%)
                    <input type="number" name="porcentaje_iva" value="{{ old('porcentaje_iva', number_format($porcentajeIva, 2, '.', '')) }}" min="0" max="100" step="0.01" required class="mt-1 w-full rounded-md border border-[#d9aaa3] p-3">
                </label>
                <div class="sm:col-span-2">
                    <button id="guardar-configuracion-precios" type="submit" class="resmap-button resmap-button--primary rounded-lg bg-[#b52f25] px-5 py-3 font-bold text-white hover:bg-[#8f241d]">Guardar configuración</button>
                </div>
            </form>
        </section>
    @elseif ($seccion === 'notificaciones')
        <section class="resmap-theme-surface rounded-2xl border border-[#e1c3bd] bg-white/80 p-5 shadow-lg backdrop-blur-md">
            <h2 class="text-xl font-black text-gray-900">Correos operativos internos</h2>
            <p class="mt-1 text-sm text-gray-600">Activa o desactiva los correos operativos del sistema.</p>
            <form method="POST" action="{{ route('configuracion.notificaciones.actualizar') }}" class="mt-5 space-y-3" data-unsaved-changes>
                @csrf
                @method('PUT')
                @foreach ($notificaciones as $tipo => $configuracion)
                    <label data-notificacion-option class="flex items-center justify-between gap-4 rounded-xl border border-[#ead8d5] p-4 {{ $configuracion['activo'] ? '' : '' }}">
                        <span class="font-bold text-gray-900">{{ $configuracion['nombre'] }}</span>
                        <input type="checkbox" name="notificaciones[]" value="{{ $tipo }}" @checked($configuracion['activo']) class="h-5 w-10 accent-[#b52f25]">
                    </label>
                @endforeach
                <button type="submit" class="resmap-button resmap-button--primary mt-3 rounded-lg bg-[#b52f25] px-5 py-3 font-bold text-white hover:bg-[#8f241d]">Guardar correos</button>
            </form>
        </section>
    @else
        <section class="resmap-theme-surface rounded-2xl border border-[#e1c3bd] bg-white/80 p-5 shadow-lg">
            <h2 class="text-xl font-black text-gray-900">Zonas de atención</h2>
            <p class="mt-1 text-sm text-gray-600">Solo se aceptarán las ciudades habilitadas para su región y comuna.</p>
            <form method="POST" action="{{ route('configuracion.zonas.agregar') }}" class="mt-5 grid gap-4 sm:grid-cols-3" data-unsaved-changes>
                @csrf
                <label class="font-bold">Región
                    <select id="zona-region" name="region" required class="mt-1 w-full rounded-md border p-2"><option value="">Selecciona una región</option></select>
                </label>
                <label class="font-bold">Comuna
                    <select id="zona-comuna" name="comuna" required disabled class="mt-1 w-full rounded-md border p-2"><option value="">Selecciona una comuna</option></select>
                </label>
                <label class="font-bold">Ciudad o localidad
                    <input name="ciudad" value="{{ old('ciudad') }}" required maxlength="100" class="mt-1 w-full rounded-md border p-2">
                </label>
                <button class="resmap-button resmap-button--primary rounded-lg bg-[#b52f25] px-5 py-3 font-bold text-white" type="submit">Agregar zona</button>
            </form>
            <ul class="mt-6 space-y-3">
                @forelse ($zonas as $zona)
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3">
                        <span>{{ $zona['ciudad'] }}, {{ $zona['comuna'] }}, {{ $zona['region'] }}</span>
                        <form method="POST" action="{{ route('configuracion.zonas.eliminar') }}">
                            @csrf
                            @method('DELETE')
                            @foreach ($zona as $campo => $valor)<input type="hidden" name="{{ $campo }}" value="{{ $valor }}">@endforeach
                            <button type="submit" class="font-bold text-[#b52f25]">Eliminar</button>
                        </form>
                    </li>
                @empty
                    <li>No hay zonas habilitadas.</li>
                @endforelse
            </ul>
        </section>
        <script src="{{ asset('js/chile-location.js') }}"></script>
        <script>inicializarUbicacionChile('zona-region', 'zona-comuna', @json(old('region')), @json(old('comuna')));</script>
    @endif
</div>

<script>
    const subirFondoInput = document.getElementById('fondo');
    const subirFondoBoton = document.getElementById('subir-fondo-boton');
    if (subirFondoInput && subirFondoBoton) {
        const actualizarBotonFondo = () => {
            subirFondoBoton.disabled = subirFondoInput.files.length === 0;
        };
        subirFondoInput.addEventListener('change', actualizarBotonFondo);
        actualizarBotonFondo();
    }

    const subirLogoInput = document.getElementById('logo');
    const subirLogoBoton = document.getElementById('subir-logo-boton');
    if (subirLogoInput && subirLogoBoton) {
        const actualizarBotonLogo = () => {
            subirLogoBoton.disabled = subirLogoInput.files.length === 0;
        };
        subirLogoInput.addEventListener('change', actualizarBotonLogo);
        actualizarBotonLogo();
    }

    document.querySelectorAll('[data-fuente-option]').forEach((option) => {
        const radio = option.querySelector('input[type="radio"]');
        radio.addEventListener('change', () => {
            document.querySelectorAll('[data-fuente-option]').forEach((other) => {
                other.classList.remove('is-selected');
                other.classList.remove('text-white');
                other.style.backgroundColor = '';
                other.style.borderColor = '';
                other.style.color = '';
            });
            option.classList.add('is-selected', 'text-white');
        });
    });

    document.querySelectorAll('[data-notificacion-option]').forEach((option) => {
        const checkbox = option.querySelector('input[type="checkbox"]');
        const actualizar = () => {
            option.classList.toggle('is-selected', checkbox.checked);
            option.classList.remove('text-white');
        };
        checkbox.addEventListener('change', actualizar);
        actualizar();
    });

    const formPrecios = document.getElementById('form-configuracion-precios');
    const botonPrecios = document.getElementById('guardar-configuracion-precios');
    if (formPrecios && botonPrecios) {
        let claveConfirmada = '';
        formPrecios.querySelectorAll('input').forEach(input => {
            input.addEventListener('input', () => {
                claveConfirmada = '';
                botonPrecios.textContent = 'Guardar configuración';
            });
        });
        formPrecios.addEventListener('submit', async event => {
            event.preventDefault();
            const valores = new FormData(formPrecios);
            const firma = `${valores.get('porcentaje_ganancia')}|${valores.get('porcentaje_iva')}`;

            if (claveConfirmada !== firma) {
                const password = await window.resmapPrompt(
                    'Para cambiar el margen de ganancia o el IVA, confirma tu clave de administrador.',
                    {
                        title: 'Confirmar clave',
                        confirmText: 'Confirmar clave',
                        label: 'Clave actual',
                        inputType: 'password',
                        inputMode: 'text',
                    }
                );
                if (!password) return;

                botonPrecios.disabled = true;
                try {
                    const respuesta = await fetch(formPrecios.dataset.autorizarUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': formPrecios.querySelector('input[name="_token"]').value,
                        },
                        body: JSON.stringify({
                            password,
                            porcentaje_ganancia: valores.get('porcentaje_ganancia'),
                            porcentaje_iva: valores.get('porcentaje_iva'),
                        }),
                    });
                    const resultado = await respuesta.json();
                    if (!respuesta.ok) {
                        const mensaje = Object.values(resultado.errors || {}).flat().join(' ') || resultado.message;
                        window.resmapAlert(mensaje || 'No se pudo confirmar la clave.', 'error');
                        return;
                    }

                    claveConfirmada = firma;
                    botonPrecios.textContent = 'Confirmar cambio';
                    window.resmapAlert('Clave confirmada. Pulsa nuevamente el botón para confirmar el cambio.', 'success');
                } catch {
                    window.resmapAlert('No se pudo confirmar la clave. Inténtalo nuevamente.', 'error');
                } finally {
                    botonPrecios.disabled = false;
                }
                return;
            }

            if (!await window.resmapConfirm(
                '¿Estás seguro de cambiar el margen de ganancia y/o el IVA? Esta configuración afecta nuevas recomendaciones de precio.',
                {
                    title: 'Confirmar cambio de configuración',
                    confirmText: 'Sí, estoy seguro',
                }
            )) return;

            formPrecios.submit();
        });
    }

    const confirmarEliminacion = async (mensaje) => {
        if (!window.resmapConfirm) return window.confirm(mensaje);
        return window.resmapConfirm(mensaje, {
            title: 'Eliminar elemento',
            confirmText: 'Sí, eliminar',
        });
    };

    document.querySelectorAll('[data-eliminar-fondo]').forEach((button) => {
        button.addEventListener('click', async (event) => {
            event.preventDefault();
            event.stopPropagation();
            if (!await confirmarEliminacion(button.dataset.confirmMessage)) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = @json(route('configuracion.fondos.eliminar', ['id' => '__ID__']));
            form.action = form.action.replace('__ID__', encodeURIComponent(button.dataset.eliminarFondo));
            form.innerHTML = '@csrf<div></div>';
            form.querySelector('div').insertAdjacentHTML('beforebegin', '@method("DELETE")');
            document.body.appendChild(form);
            form.submit();
        });
    });

    document.querySelectorAll('[data-eliminar-logo]').forEach((button) => {
        button.addEventListener('click', async (event) => {
            event.preventDefault();
            event.stopPropagation();
            if (!await confirmarEliminacion(button.dataset.confirmMessage)) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = @json(route('configuracion.logos.eliminar', ['id' => '__ID__']));
            form.action = form.action.replace('__ID__', encodeURIComponent(button.dataset.eliminarLogo));
            form.innerHTML = '@csrf @method("DELETE")';
            document.body.appendChild(form);
            form.submit();
        });
    });

    document.querySelectorAll('[data-fondo-option]').forEach((option) => {
        const radio = option.querySelector('input[type="radio"]');
        const badge = option.querySelector('[data-fondo-badge]');

        radio.addEventListener('change', () => {
            document.querySelectorAll('[data-fondo-option]').forEach((other) => {
                const otherBadge = other.querySelector('[data-fondo-badge]');
                other.classList.remove('is-selected');
                otherBadge.textContent = other.dataset.fondoActivo === '1' ? 'Activo' : '';
                otherBadge.className = other.dataset.fondoActivo === '1'
                    ? 'rounded-full bg-[#b52f25] px-2 py-1 text-xs font-bold text-white'
                    : 'hidden';
            });
            option.classList.add('is-selected');
            badge.textContent = 'Seleccionado';
            badge.className = 'rounded-full bg-[#721d18] px-2 py-1 text-xs font-bold text-white';
        });
    });

    document.querySelectorAll('[data-logo-option]').forEach((option) => {
        const radio = option.querySelector('input[type="radio"]');
        const badge = option.querySelector('[data-logo-badge]');

        radio.addEventListener('change', () => {
            document.querySelectorAll('[data-logo-option]').forEach((other) => {
                const otherBadge = other.querySelector('[data-logo-badge]');
                other.classList.remove('is-selected');
                otherBadge.textContent = other.dataset.logoActivo === '1' ? 'Activo' : '';
                otherBadge.className = other.dataset.logoActivo === '1'
                    ? 'rounded-full bg-[#b52f25] px-2 py-1 text-xs font-bold text-white'
                    : 'hidden';
            });
            option.classList.add('is-selected');
            badge.textContent = 'Seleccionado';
            badge.className = 'rounded-full bg-[#721d18] px-2 py-1 text-xs font-bold text-white';
        });
    });
</script>
@endsection

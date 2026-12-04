@extends('layouts.app')

@section('content')
<style>
    .catalogo-card input[type="number"] {
        background: var(--resmap-glass-background);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .catalogo-filters select {
        color-scheme: light;
    }
    .catalogo-filters input,
    .catalogo-filters select {
        background: transparent !important;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .catalogo-orden-native {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }
    .catalogo-orden-control {
        position: relative;
        min-width: 11rem;
        z-index: 20;
    }
    .catalogo-orden-trigger {
        display: flex;
        width: 100%;
        min-height: 44px;
        height: 44px;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 12px;
        border: 1px solid #d9aaa3;
        border-radius: 8px;
        background: transparent;
        color: #241817;
    }
    .catalogo-orden-trigger svg {
        width: 16px;
        height: 16px;
        fill: none;
        stroke: #721d18;
        stroke-width: 2;
    }
    .catalogo-orden-menu {
        position: absolute;
        z-index: 9999;
        top: calc(100% + 8px);
        right: 0;
        width: 100%;
        min-width: 12rem;
        padding: 6px;
        border: 1px solid rgba(192,106,96,.32);
        border-radius: 10px;
        background: rgba(255,250,248,.94);
        box-shadow: 0 14px 34px rgba(72,28,24,.22);
        -webkit-backdrop-filter: blur(18px) saturate(125%);
        backdrop-filter: blur(18px) saturate(125%);
    }
    .catalogo-orden-menu[hidden] { display: none; }
    .catalogo-orden-menu button {
        display: block;
        width: 100%;
        padding: 9px 10px;
        border: 0;
        border-radius: 7px;
        background: transparent;
        text-align: left;
    }
    .catalogo-orden-menu button:hover,
    .catalogo-orden-menu button[aria-selected="true"] {
        background: rgba(181,47,37,.16);
        color: #721d18;
        font-weight: 800;
    }
    .catalogo-filters input,
    .catalogo-filters select,
    .catalogo-filters textarea {
        background: transparent !important;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .catalogo-filters input[type="checkbox"],
    .catalogo-filters input[type="radio"] {
        accent-color: #b52f25;
    }
    .catalogo-master-shell {
        overflow: hidden;
        border: 1px solid rgba(192, 106, 96, .28);
        border-radius: 1.25rem;
        padding: 1.25rem;
    }
    .catalogo-master-shell .catalogo-heading {
        max-width: 48rem;
    }
    .catalogo-master-shell .catalogo-card {
        transition:
            transform 160ms ease,
            border-color 160ms ease,
            box-shadow 180ms ease,
            background-color 120ms ease,
            -webkit-backdrop-filter 120ms ease,
            backdrop-filter 120ms ease;
        will-change: transform, box-shadow;
    }
    body.estilo-moderno .catalogo-master-shell .catalogo-card {
        background: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    body.estilo-moderno .catalogo-master-shell .catalogo-card:hover {
        background: linear-gradient(135deg, rgba(255,255,255,.86), rgba(255,239,236,.70)) !important;
        -webkit-backdrop-filter: blur(10px) saturate(115%) !important;
        backdrop-filter: blur(10px) saturate(115%) !important;
    }
    .catalogo-results-toolbar,
    .catalogo-results-toolbar input,
    .catalogo-orden-trigger {
        min-height: 44px;
    }
    body.estilo-moderno .catalogo-master-shell aside,
    body.estilo-moderno .catalogo-master-shell #catalogo-sugerencias,
    body.estilo-moderno .catalogo-master-shell #catalogo-selector,
    body.estilo-moderno .catalogo-master-shell .catalogo-results-toolbar {
        background: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    body.estilo-moderno .catalogo-master-shell #catalogo-sugerencias {
        background: rgba(255,250,248,.82) !important;
        -webkit-backdrop-filter: blur(18px) saturate(125%) !important;
        backdrop-filter: blur(18px) saturate(125%) !important;
    }
    .catalogo-pagination nav > div {
        flex-wrap: wrap;
    }
    .catalogo-pagination nav > div:nth-child(2) > div:nth-child(2) > span {
        display: flex;
        flex-wrap: wrap;
        gap: .3rem;
    }
    .catalogo-pagination nav p {
        color: #493733;
    }
    .catalogo-pagination nav a,
    .catalogo-pagination nav [aria-current="page"] > span,
    .catalogo-pagination nav [aria-disabled="true"] > span,
    .catalogo-pagination nav > div:first-child > span {
        margin-left: 0;
        border-color: #d9aaa3;
        border-radius: .5rem;
        background: var(--resmap-glass-background);
        color: #8f241d;
    }
    .catalogo-pagination nav a:hover {
        background-color: #f7e8e6;
        color: #721d18;
    }
    .catalogo-pagination nav a:focus-visible {
        outline: 2px solid #8f241d;
        outline-offset: 2px;
    }
    .catalogo-pagination nav [aria-current="page"] > span {
        border-color: #d04438;
        background-color: #b52f25;
        color: #fff;
    }
    .catalogo-pagination nav [aria-disabled="true"] > span,
    .catalogo-pagination nav > div:first-child > span {
        color: #786a67;
    }
</style>
<main class="mx-auto max-w-7xl pb-16 pt-1">
    @if(session('success'))
        <div id="success-toast"
            class="fixed inset-x-4 top-4 z-60 mx-auto flex max-w-2xl items-start gap-4 rounded-2xl border border-green-300 bg-green-50 p-5 text-green-950 shadow-[0_20px_60px_rgba(36,24,23,0.25)] sm:top-8 sm:gap-5 sm:p-7"
            role="status" aria-live="polite" data-auto-dismiss>
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#e5f5e9] text-[#21713e] sm:h-14 sm:w-14" aria-hidden="true">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/></svg>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-xl font-black leading-tight text-green-950 sm:text-2xl">¡Tu solicitud ha sido enviada con éxito!</p>
                <p class="mt-2 text-base leading-relaxed text-green-900">{{ session('success') }}</p>
            </div>
            <button type="button" class="-mr-2 -mt-2 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-2xl text-green-800 hover:bg-green-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-800" aria-label="Cerrar confirmación" data-dismiss-notification>&times;</button>
        </div>
    @endif

    @if($errors->any() && old('_formulario') !== 'servicio')
        <div id="error-toast"
            class="fixed right-5 top-24 z-60 max-w-sm border-l-4 border-red-700 bg-red-50 p-5 text-red-800 shadow-xl"
            role="alert" data-auto-dismiss>
            <p class="font-black">No se pudo enviar la cotización</p>
            <p class="mt-1 text-sm">{{ $errors->first() }}</p>
        </div>
    @endif

    <form id="catalogo-filtros" method="GET" action="{{ route('catalogo.index') }}"
        class="catalogo-filters catalogo-master-shell resmap-glass mt-2">
        <div class="catalogo-heading">
            <p class="text-sm font-bold uppercase tracking-[.2em] text-[#8f241d]">
                Catálogo de repuestos
            </p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-[#241817]">
                Explora nuestro catalogo y solicita tu cotización.
            </h1>
        </div>
        <div class="mt-6 grid items-start gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="resmap-glass rounded-2xl border p-5">
            <h2 class="text-xl font-black text-[#241817]">Filtros</h2>
            <fieldset class="mt-5">
                <legend class="font-bold text-[#8f241d]">Categorías</legend>
                <div class="mt-3 max-h-64 space-y-3 overflow-y-auto">
                    @foreach($categorias as $categoria)
                        <label class="flex items-center gap-2 text-sm font-semibold text-[#241817]">
                            <input type="checkbox" name="categorias[]" value="{{ $categoria->id_categoria }}" @checked(in_array($categoria->id_categoria, $categoriasSeleccionadas))>
                            {{ $categoria->nombre_categoria }} <span class="text-[#65504c]">({{ $categoria->productos_count }})</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset class="mt-6 border-t border-[#e8c8c3] pt-5">
                <legend class="font-bold text-[#8f241d]">Precio vigente</legend>
                <label class="mt-3 block text-sm font-semibold">Desde
                    <input type="number" name="precio_min" min="0" step="1" value="{{ request('precio_min') }}" placeholder="$ mínimo" class="mt-1 w-full rounded-lg border border-[#d9aaa3] bg-transparent p-2">
                </label>
                <label class="mt-3 block text-sm font-semibold">Hasta
                    <input type="number" name="precio_max" min="0" step="1" value="{{ request('precio_max') }}" placeholder="$ máximo" class="mt-1 w-full rounded-lg border border-[#d9aaa3] bg-transparent p-2">
                </label>
            </fieldset>
            <fieldset class="mt-6 border-t border-[#e8c8c3] pt-5">
                <legend class="font-bold text-[#8f241d]">Tipo de precio</legend>
                @foreach(['' => 'Todos', 'oferta' => 'En oferta', 'normal' => 'Precio normal'] as $valor => $etiqueta)
                    <label class="mt-3 flex items-center gap-2 text-sm font-semibold"><input type="radio" name="tipo_precio" value="{{ $valor }}" @checked(request('tipo_precio', '') === $valor)> {{ $etiqueta }}</label>
                @endforeach
            </fieldset>
            @php($hayFiltrosCatalogo = request()->filled('nombre')
                || request()->filled('precio_min')
                || request()->filled('precio_max')
                || request()->filled('tipo_precio')
                || !empty($categoriasSeleccionadas)
                || (request()->filled('orden') && request('orden') !== 'populares'))
            <a href="{{ route('catalogo.index') }}" id="catalogo-limpiar" @unless($hayFiltrosCatalogo) hidden @endunless class="mt-6 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border border-[#b52f25] bg-[#b52f25] px-4 py-3 font-bold text-white shadow-sm transition hover:bg-[#8f241d] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f241d]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M5 9a8 8 0 1 1-1 6"/></svg>
                Limpiar filtros
            </a>
        </aside>
        <div class="min-w-0">
        <div class="catalogo-results-toolbar resmap-glass relative z-10 grid gap-3 rounded-2xl border p-4 sm:grid-cols-[minmax(0,1fr)_auto]">
            <div id="catalogo-selector" class="relative min-w-0">
                <label for="catalogo-buscar" class="sr-only">Buscar producto</label>
                <div class="resmap-search-shell">
                <input type="text" id="catalogo-buscar" name="nombre"
                    value="{{ request('nombre') }}"
                    placeholder="Buscar por nombre o palabra"
                    autocomplete="off"
                    class="w-full border border-[#d9aaa3] bg-transparent px-3 py-2 pr-10 text-[#241817] placeholder:text-[#786a67] focus:border-[#b52f25] focus:outline-2 focus:outline-offset-2 focus:outline-[#8f241d]">
                </div>
                <div id="catalogo-sugerencias" style="display: none;"
                    class="absolute left-0 top-full z-50 mt-1 max-h-40 w-full overflow-y-auto rounded-md border border-[#d9aaa3] shadow-lg">
                </div>
                @php($datosBuscador = $productosBuscador->map(fn ($p) => [$p->nombre, $p->codigo_origen ?: $p->codigo_barra, $p->id_categoria, $p->id_producto, $p->stock_disponible])->values())
                <script type="application/json" id="catalogo-datos">@json($datosBuscador)</script>
            </div>
            <select id="catalogo-orden" name="orden" aria-label="Ordenar productos"
                class="rounded-lg border border-[#d9aaa3] bg-transparent px-3 py-2 text-[#241817] focus:border-[#b52f25] focus:outline-2 focus:outline-offset-2 focus:outline-[#8f241d]">
                <option value="populares" @selected(request('orden', 'populares') === 'populares')>Más vendidos</option>
                <option value="nombre_asc" @selected(request('orden') === 'nombre_asc')>Nombre: A a Z</option>
                <option value="nombre_desc" @selected(request('orden') === 'nombre_desc')>Nombre: Z a A</option>
                <option value="precio_asc" @selected(request('orden') === 'precio_asc')>Precio: menor a mayor</option>
                <option value="precio_desc" @selected(request('orden') === 'precio_desc')>Precio: mayor a menor</option>
            </select>
            <button type="submit" class="sr-only">Buscar</button>
        </div>
        <p class="mt-3 text-sm text-[#65504c]"></p>
        <p id="catalogo-estado" class="mt-0 text-sm font-semibold text-[#8f241d]" role="status" aria-live="polite"></p>
        <div id="catalogo-resultados" aria-live="polite">
            @include('catalogo.resultados', ['productos' => $productos])
        </div>
        </div>
        </div>
    </form>
</main>

<x-producto-detalle />

<script>
(() => {
    const buscador = document.getElementById('catalogo-buscar');
    const orden = document.getElementById('catalogo-orden');
    if (orden) {
        orden.classList.add('catalogo-orden-native');
        const control = document.createElement('div');
        control.className = 'catalogo-orden-control';
        orden.before(control);
        control.appendChild(orden);
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'catalogo-orden-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>';
        control.appendChild(trigger);
        const menu = document.createElement('div');
        menu.className = 'catalogo-orden-menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;
        control.appendChild(menu);
        const render = () => {
            trigger.querySelector('span').textContent = orden.options[orden.selectedIndex]?.textContent.trim() || 'Ordenar';
            menu.replaceChildren();
            Array.from(orden.options).forEach(option => {
                const item = document.createElement('button');
                item.type = 'button';
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(option.value === orden.value));
                item.textContent = option.textContent;
                item.addEventListener('click', () => {
                    orden.value = option.value;
                    render();
                    trigger.setAttribute('aria-expanded', 'false');
                    menu.hidden = true;
                    orden.dispatchEvent(new Event('change', { bubbles: true }));
                });
                menu.appendChild(item);
            });
        };
        trigger.addEventListener('click', () => {
            const abierto = trigger.getAttribute('aria-expanded') === 'true';
            trigger.setAttribute('aria-expanded', String(!abierto));
            menu.hidden = abierto;
        });
        document.addEventListener('click', event => {
            if (!control.contains(event.target)) {
                trigger.setAttribute('aria-expanded', 'false');
                menu.hidden = true;
            }
        });
        orden.addEventListener('change', render);
        render();
    }
    const lista = document.getElementById('catalogo-sugerencias');
    const contenedor = document.getElementById('catalogo-selector');
    const formulario = document.getElementById('catalogo-filtros');
    const resultados = document.getElementById('catalogo-resultados');
    const estado = document.getElementById('catalogo-estado');
    const limpiarFiltros = document.getElementById('catalogo-limpiar');
    let solicitud;
    let temporizador;

    function actualizarBotonLimpiar() {
        const datos = new FormData(formulario);
        const hayFiltros = Array.from(datos.entries()).some(([clave, valor]) => {
            if (clave === 'orden') return valor !== '' && valor !== 'populares';
            if (clave === 'tipo_precio') return valor !== '';
            return String(valor).trim() !== '';
        });
        limpiarFiltros.hidden = !hayFiltros;
    }

    async function actualizarResultados(url, guardarHistorial = true, enfocarResultados = false) {
        if (solicitud) solicitud.abort();
        solicitud = new AbortController();
        const actual = solicitud;
        estado.textContent = 'Actualizando productos…';
        resultados.setAttribute('aria-busy', 'true');
        try {
            const respuesta = await fetch(url, {
                headers: { 'X-Catalogo-Resultados': '1' },
                signal: actual.signal,
            });
            if (!respuesta.ok) throw new Error(`Error ${respuesta.status}`);
            const html = await respuesta.text();
            if (actual !== solicitud) return;
            resultados.innerHTML = html;
            renderCarrito();
            estado.textContent = '';
            if (guardarHistorial) history.pushState(null, '', url);
            if (enfocarResultados) {
                requestAnimationFrame(() => {
                    formulario.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                estado.textContent = 'No se pudieron actualizar los productos. Inténtalo nuevamente.';
            }
        } finally {
            if (actual === solicitud) resultados.removeAttribute('aria-busy');
        }
    }

    function aplicarFiltros() {
        clearTimeout(temporizador);
        if (solicitud) solicitud.abort();
        if (!formulario.reportValidity()) return;
        const minimo = formulario.elements.precio_min.value;
        const maximo = formulario.elements.precio_max.value;
        if (minimo !== '' && maximo !== '' && Number(minimo) > Number(maximo)) {
            estado.textContent = 'El precio máximo debe ser mayor o igual al mínimo.';
            return;
        }
        const url = new URL(formulario.action);
        const datos = new FormData(formulario);
        for (const [clave, valor] of datos) {
            if (valor !== '') url.searchParams.append(clave, valor);
        }
        actualizarResultados(url);
    }

    formulario.addEventListener('submit', event => {
        event.preventDefault();
        aplicarFiltros();
    });
    formulario.addEventListener('change', event => {
        actualizarBotonLimpiar();
        if (event.target !== buscador) aplicarFiltros();
    });
    buscador.addEventListener('input', () => {
        clearTimeout(temporizador);
        actualizarBotonLimpiar();
        temporizador = setTimeout(aplicarFiltros, 350);
    });
    formulario.querySelectorAll('input[type="number"][name^="precio_"]').forEach(input => {
        input.addEventListener('input', () => {
            clearTimeout(temporizador);
            temporizador = setTimeout(aplicarFiltros, 350);
        });
    });
    resultados.addEventListener('click', event => {
        const enlace = event.target.closest('.inventario-pagination a');
        if (!enlace || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        actualizarResultados(enlace.href, true, true);
    });
    limpiarFiltros.addEventListener('click', event => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        formulario.reset();
        formulario.querySelectorAll('input[name="categorias[]"]').forEach(input => input.checked = false);
        formulario.querySelectorAll('input[type="number"]').forEach(input => input.value = '');
        formulario.querySelector('input[name="tipo_precio"][value=""]').checked = true;
        buscador.value = '';
        document.getElementById('catalogo-orden').value = 'populares';
        actualizarBotonLimpiar();
        aplicarFiltros();
    });
    actualizarBotonLimpiar();
    window.addEventListener('popstate', () => {
        clearTimeout(temporizador);
        const parametros = new URLSearchParams(location.search);
        buscador.value = parametros.get('nombre') || '';
        formulario.querySelectorAll('input[name="categorias[]"]').forEach(input => {
            input.checked = parametros.getAll('categorias[]').includes(input.value) || parametros.get('categoria') === input.value;
        });
        ['precio_min', 'precio_max'].forEach(nombre => formulario.elements[nombre].value = parametros.get(nombre) || '');
        const tipo = parametros.get('tipo_precio') || '';
        formulario.querySelectorAll('input[name="tipo_precio"]').forEach(input => input.checked = input.value === tipo);
        document.getElementById('catalogo-orden').value = parametros.get('orden') || 'populares';
        actualizarResultados(location.href, false);
    });

    const normalizar = texto => texto
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();

    const separarPalabras = texto => normalizar(texto)
        .split(/[^a-z0-9]+/)
        .filter(Boolean);

    const productos = JSON.parse(
        document.getElementById('catalogo-datos').textContent
    ).map(([nombre, codigo, categoria]) => ({
        nombre,
        codigo: codigo || '',
        categoria: String(categoria),
        texto: separarPalabras(`${nombre} ${codigo || ''}`)
    }));

    function cerrar() {
        lista.style.display = 'none';
    }

    function mostrar() {
        const palabrasBuscadas = separarPalabras(buscador.value);
        lista.replaceChildren();

        if (!palabrasBuscadas.length) {
            cerrar();
            return;
        }

        const coincidencias = productos.filter(producto => {
            const categorias = Array.from(formulario.querySelectorAll('input[name="categorias[]"]:checked'), input => input.value);
            const coincideCategoria = !categorias.length || categorias.includes(producto.categoria);

            const coincideNombre = palabrasBuscadas.every(textoBuscado =>
                producto.texto.some(palabra => palabra.includes(textoBuscado))
            );

            return coincideCategoria && coincideNombre;
        }).slice(0, 30);

        if (!coincidencias.length) {
            const mensaje = document.createElement('p');
            mensaje.className = 'px-4 py-3 text-sm text-gray-500';
            mensaje.textContent = 'No se encontraron productos.';
            lista.append(mensaje);
        }

        coincidencias.forEach(producto => {
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.className =
                'block w-full border-b border-gray-100 px-4 py-3 text-left text-sm font-semibold text-[#241817] hover:bg-red-50 focus:bg-red-50';

            const nombre = document.createElement('span');
            nombre.className = 'block';
            nombre.textContent = producto.nombre;
            boton.append(nombre);

            if (producto.codigo) {
                const codigo = document.createElement('span');
                codigo.className = 'block text-xs font-normal text-gray-500';
                codigo.textContent = producto.codigo;
                boton.append(codigo);
            }

            boton.addEventListener('click', () => {
                buscador.value = producto.nombre;
                cerrar();
                buscador.form.requestSubmit();
            });

            lista.append(boton);
        });

        lista.style.display = 'block';
    }

    buscador.addEventListener('input', mostrar);
    buscador.addEventListener('focus', mostrar);
    formulario.querySelectorAll('input[name="categorias[]"]').forEach(input => input.addEventListener('change', cerrar));

    contenedor.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            buscador.focus();
            cerrar();
            return;
        }

        if (event.key === 'ArrowDown' && event.target === buscador) {
            mostrar();
            const primeraOpcion = lista.querySelector('button');

            if (primeraOpcion) {
                event.preventDefault();
                primeraOpcion.focus();
            }

            return;
        }

        const opciones = Array.from(lista.querySelectorAll('button'));
        const indice = opciones.indexOf(document.activeElement);

        if (indice !== -1 && event.key === 'ArrowDown') {
            event.preventDefault();
            opciones[(indice + 1) % opciones.length].focus();
        }

        if (indice !== -1 && event.key === 'ArrowUp') {
            event.preventDefault();

            if (indice === 0) {
                buscador.focus();
            } else {
                opciones[indice - 1].focus();
            }
        }
    });

    document.addEventListener('click', event => {
        if (!contenedor.contains(event.target)) cerrar();
    });

    contenedor.addEventListener('focusout', event => {
        if (!contenedor.contains(event.relatedTarget)) cerrar();
    });
})();

</script>

@include('catalogo.seleccion')
@endsection

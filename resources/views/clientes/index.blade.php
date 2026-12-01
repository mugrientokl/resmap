@extends('layouts.app')

@section('content')
<style>
    .clientes-panel {
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100,40,35,.12), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    #clientes-buscar {
        min-height: 44px;
        padding-right: 2.25rem;
        background: transparent !important;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    #clientes-sugerencias {
        background: rgba(255,250,248,.94);
        -webkit-backdrop-filter: blur(18px) saturate(125%);
        backdrop-filter: blur(18px) saturate(125%);
    }
    .clientes-table-shell {
        overflow: hidden;
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: transparent;
    }
    .clientes-table-shell table,
    .clientes-table-shell tbody,
    .clientes-table-shell tbody tr,
    .clientes-table-shell tbody td {
        background: transparent !important;
    }
    .clientes-table-shell thead,
    .clientes-table-shell thead tr,
    .clientes-table-shell thead th {
        background: #b52f25 !important;
        color: #fff !important;
    }
    .clientes-table-shell thead th {
        border-bottom: 1px solid #8f241d;
        font-size: .75rem;
        font-weight: 800;
        text-transform: uppercase;
    }
    .clientes-table-shell tbody tr:hover {
        background: rgba(181,47,37,.18) !important;
    }
    .clientes-table-shell table,
    .clientes-table-shell thead,
    .clientes-table-shell tbody,
    .clientes-table-shell tr,
    .clientes-table-shell td {
        background: transparent !important;
    }
    .clientes-table-shell tbody tr {
        background: transparent !important;
    }
    .clientes-table-shell tbody tr:hover {
        background: rgba(181,47,37,.18) !important;
    }
    .cliente-create-modal {
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 24px 70px rgba(36,24,23,.28), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    #cliente-create-modal {
        position: fixed !important;
        inset: 0 !important;
        z-index: 9999 !important;
        display: none;
        top: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        left: 0 !important;
        width: 100vw !important;
        height: 100dvh !important;
        margin: 0 !important;
        padding: 1rem;
        place-items: center;
        background: rgba(36,24,23,.58);
        backdrop-filter: blur(6px);
    }
    #cliente-create-modal.is-open {
        display: grid;
    }
    #cliente-edit-modal {
        position: fixed !important;
        inset: 0 !important;
        z-index: 9999 !important;
        display: none;
        width: 100vw !important;
        height: 100dvh !important;
        margin: 0 !important;
        padding: 1rem;
        place-items: center;
        background: rgba(36,24,23,.58);
        backdrop-filter: blur(6px);
    }
    #cliente-edit-modal.is-open {
        display: grid;
    }
    #cliente-create-modal > .cliente-create-modal {
        margin: auto;
        max-height: calc(100dvh - 2rem);
    }
    .cliente-create-modal input,
    .cliente-create-modal textarea,
    .cliente-create-modal select {
        background: transparent !important;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .cliente-create-modal input:-webkit-autofill,
    .cliente-create-modal input:-webkit-autofill:hover,
    .cliente-create-modal input:-webkit-autofill:focus {
        -webkit-text-fill-color: #241817;
        -webkit-box-shadow: 0 0 0 1000px transparent inset !important;
        transition: background-color 9999s ease-out;
    }
</style>
<style>
    .clientes-header-panel {
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100,40,35,.12), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
</style>
<div class="p-6">
    <section class="clientes-header-panel mb-6 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-2xl font-bold text-gray-800">Listado de Clientes</h2>
            @if(auth()->user()->tienePermiso('clientes.crear'))
                <button type="button" id="open-cliente-create" class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white shadow-sm hover:bg-[#8f241d]">+ Nuevo cliente</button>
            @endif
        </div>
        <form method="GET" action="{{ route('clientes.index') }}" class="mt-5 flex flex-wrap items-center gap-3">

        <div id="clientes-buscador" class="resmap-search-shell relative w-full sm:w-1/2">
            <input
                type="search"
                id="clientes-buscar"
                name="buscar"
                value="{{ request('buscar') }}"
                placeholder="Buscar por RUT, RUN, nombre, correo o teléfono"
                aria-label="Buscar clientes"
                autocomplete="off"
                aria-controls="clientes-sugerencias"
                aria-expanded="false"
                class="w-full rounded-md border border-gray-300 p-2 shadow-sm"
            >
            <div
                id="clientes-sugerencias"
                class="absolute left-0 top-full z-40 mt-1 hidden max-h-60 w-full overflow-y-auto rounded-md border border-gray-200 bg-white shadow-lg"
                role="listbox"
            ></div>
            <p id="clientes-sugerencias-error" class="sr-only" role="status" aria-live="polite"></p>
        </div>


        </form>
    </section>

    <div id="cliente-create-modal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 p-4">
        <div class="cliente-create-modal mx-auto my-6 w-full max-w-2xl overflow-y-auto rounded-lg shadow-lg">
            <form action="{{ route('clientes.store') }}" method="POST" class="space-y-0">
                @csrf
                <div class="flex items-center justify-between border-b px-6 py-4">
                    <h2 class="text-lg font-bold text-gray-800">Nuevo cliente</h2>
                    <button type="button" data-close-cliente-create class="categorias-modal-close" aria-label="Cerrar formulario">&times;</button>
                </div>
                <div class="grid gap-4 p-6 sm:grid-cols-2">
                    <div><label for="cliente-create-rut" class="block text-sm font-medium text-gray-700">RUT / RUN *</label><input id="cliente-create-rut" name="rut" data-rut required maxlength="12" placeholder="12.345.678-9" class="mt-1 w-full rounded-md border border-gray-300 p-2"></div>
                    <div><label for="cliente-create-nombre" class="block text-sm font-medium text-gray-700">Razón social / Nombre *</label><input id="cliente-create-nombre" name="nombre" required maxlength="255" class="mt-1 w-full rounded-md border border-gray-300 p-2"></div>
                    <div><label for="cliente-create-contacto" class="block text-sm font-medium text-gray-700">Contacto</label><input id="cliente-create-contacto" name="contacto" maxlength="255" class="mt-1 w-full rounded-md border border-gray-300 p-2"></div>
                    <div><label for="cliente-create-correo" class="block text-sm font-medium text-gray-700">Correo electrónico</label><input id="cliente-create-correo" name="correo" type="email" maxlength="255" pattern="{{ \App\Rules\CorreoConDominio::PATRON }}" class="mt-1 w-full rounded-md border border-gray-300 p-2"></div>
                    <div class="sm:col-span-2"><label for="cliente-create-telefono" class="block text-sm font-medium text-gray-700">Teléfono</label><div class="mt-1 flex"><select id="cliente-create-phone-prefix" aria-label="Código de país"></select><input id="cliente-create-telefono" name="telefono" type="tel" pattern="[2-9][0-9]{8}" maxlength="9" inputmode="numeric" placeholder="912345678" class="min-w-0 flex-1 rounded-r-md border border-l-0 border-gray-300 p-2"></div></div>
                    <div class="sm:col-span-2"><label for="cliente-create-direccion" class="block text-sm font-medium text-gray-700">Dirección / Faena</label><input id="cliente-create-direccion" name="direccion" maxlength="255" class="mt-1 w-full rounded-md border border-gray-300 p-2"></div>
                </div>
                <div class="flex justify-end gap-2 border-t px-6 py-4">
                    <button type="button" data-close-cliente-create class="rounded-md border border-[#d9aaa3] px-4 py-2 font-bold text-[#9f2f25]">Cancelar</button>
                    <button type="submit" class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white hover:bg-[#8f241d]">Guardar cliente</button>
                </div>
            </form>
        </div>
    </div>

    <div id="cliente-edit-modal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 p-4">
        <div class="cliente-create-modal mx-auto my-6 w-full max-w-2xl overflow-y-auto rounded-lg shadow-lg">
            <form id="cliente-edit-form" method="POST" class="space-y-0">
                @csrf
                @method('PUT')
                <div class="flex items-center justify-between border-b px-6 py-4">
                    <h2 class="text-lg font-bold text-gray-800">Editar cliente</h2>
                    <button type="button" data-close-cliente-edit class="categorias-modal-close" aria-label="Cerrar formulario">&times;</button>
                </div>
                <div class="grid gap-4 p-6 sm:grid-cols-2">
                    <div><label for="cliente-edit-rut" class="block text-sm font-medium text-gray-700">RUT / RUN *</label><input id="cliente-edit-rut" name="rut" data-rut required maxlength="12" class="mt-1 w-full rounded-md border border-gray-300 p-2"></div>
                    <div><label for="cliente-edit-nombre" class="block text-sm font-medium text-gray-700">Razón social / Nombre *</label><input id="cliente-edit-nombre" name="nombre" required maxlength="255" class="mt-1 w-full rounded-md border border-gray-300 p-2"></div>
                    <div><label for="cliente-edit-contacto" class="block text-sm font-medium text-gray-700">Contacto</label><input id="cliente-edit-contacto" name="contacto" maxlength="255" class="mt-1 w-full rounded-md border border-gray-300 p-2"></div>
                    <div><label for="cliente-edit-correo" class="block text-sm font-medium text-gray-700">Correo electrónico</label><input id="cliente-edit-correo" name="correo" type="email" maxlength="255" pattern="{{ \App\Rules\CorreoConDominio::PATRON }}" class="mt-1 w-full rounded-md border border-gray-300 p-2"></div>
                    <div class="sm:col-span-2"><label for="cliente-edit-telefono" class="block text-sm font-medium text-gray-700">Teléfono</label><div class="mt-1 flex"><select id="cliente-edit-phone-prefix" aria-label="Código de país"></select><input id="cliente-edit-telefono" name="telefono" type="tel" pattern="[2-9][0-9]{8}" maxlength="9" inputmode="numeric" class="min-w-0 flex-1 rounded-r-md border border-l-0 border-gray-300 p-2"></div></div>
                    <div class="sm:col-span-2"><label for="cliente-edit-direccion" class="block text-sm font-medium text-gray-700">Dirección / Faena</label><input id="cliente-edit-direccion" name="direccion" maxlength="255" class="mt-1 w-full rounded-md border border-gray-300 p-2"></div>
                </div>
                <div class="flex justify-end gap-2 border-t px-6 py-4">
                    <button type="button" data-close-cliente-edit class="rounded-md border border-[#d9aaa3] px-4 py-2 font-bold text-[#9f2f25]">Cancelar</button>
                    <button type="submit" class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white hover:bg-[#8f241d]">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    <div id="clientes-listado-fragmento" class="clientes-listado-fragmento">
    <div class="clientes-table-shell resmap-table-shell resmap-glass mx-auto mt-6 max-w-7xl overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-center">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">
                        RUT
                    </th>

                    <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">
                        Razón Social / Nombre
                    </th>

                    <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">
                        Correo
                    </th>

                    <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">
                        Teléfono
                    </th>

                    <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">
                        Dirección
                    </th>

                    <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">
                        Acciones
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200">
                @forelse($clientes as $cliente)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-mono font-bold text-gray-700">
                            {{ $cliente->rut_formateado }}
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <span class="font-bold text-gray-800">
                                {{ $cliente->nombre }}
                            </span>
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $cliente->correo ?? 'N/A' }}
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $cliente->telefono ?? 'N/A' }}
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $cliente->direccion ?? 'N/A' }}
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                            <div class="flex items-center justify-center gap-2">
                                <a
                                    href="{{ route('clientes.historial', $cliente->id_cliente) }}"
                                    class="inline-flex rounded-md bg-[#b52f25] px-3 py-2 text-white hover:bg-[#8f241d]"
                                >
                                    Ver historial
                                </a>

                                @if(auth()->user()->tienePermiso('clientes.editar'))
                                    <button
                                        type="button"
                                        data-edit-cliente
                                        data-id="{{ $cliente->id_cliente }}"
                                        data-rut="{{ $cliente->rut_formateado }}"
                                        data-nombre="{{ $cliente->nombre }}"
                                        data-contacto="{{ $cliente->contacto }}"
                                        data-correo="{{ $cliente->correo }}"
                                        data-telefono="{{ $cliente->telefono }}"
                                        data-direccion="{{ $cliente->direccion }}"
                                        title="Editar cliente"
                                        aria-label="Editar cliente"
                                        class="inline-flex rounded-md p-2 text-[#9f2f25] hover:bg-[#f7e8e6] hover:text-[#721d18]"
                                    >
                                        <svg
                                            class="h-5 w-5"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="m16.862 3.487 3.651 3.651M4 20h4l10.862-10.862a2.587 2.587 0 0 0-3.651-3.651L4.349 16.349A2 2 0 0 0 4 17.763V20Z"
                                            />
                                        </svg>
                                    </button>

                                @endif
                                @if(auth()->user()->tienePermiso('clientes.eliminar'))
                                    <form
                                        action="{{ route('clientes.destroy', $cliente->id_cliente) }}"
                                        method="POST"
                                        class="inline-block"
                                        data-confirm-message="¿Seguro que deseas eliminar este cliente? Esta acción no se puede deshacer."
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            title="Eliminar cliente"
                                            aria-label="Eliminar cliente"
                                            class="inline-flex rounded-md p-2 text-red-600 hover:bg-red-50 hover:text-red-900"
                                        >
                                            <svg
                                                class="h-5 w-5"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                aria-hidden="true"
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
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-sm text-gray-500">
                            No se encontraron clientes.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="inventario-pagination mt-6">
        @if($clientes->total() > 0)
            <p class="inventario-resultados" role="status" aria-live="polite">
                Mostrando <span>{{ $clientes->firstItem() }}</span> a <span>{{ $clientes->lastItem() }}</span>
                de <span>{{ $clientes->total() }}</span> clientes
            </p>
        @else
            <p class="inventario-resultados">No se encontraron clientes.</p>
        @endif
        {{ $clientes->onEachSide(1)->links('vendor.pagination.report-sales') }}
    </div>
    </div>
</div>

<script src="{{ asset('js/rut.js') }}"></script>
<script src="{{ asset('js/chile-location.js') }}"></script>
<script>
(() => {
    const modal = document.getElementById('cliente-create-modal');
    const openButton = document.getElementById('open-cliente-create');
    if (!modal) return;

    let previousFocus = null;
    const openModal = () => {
        previousFocus = document.activeElement;
        if (modal.parentElement !== document.body) document.body.appendChild(modal);
        modal.classList.remove('hidden');
        modal.classList.add('is-open');
        document.body.classList.add('overflow-hidden');
        document.getElementById('cliente-create-rut')?.focus();
    };
    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('is-open');
        document.body.classList.remove('overflow-hidden');
        previousFocus?.focus();
    };

    openButton?.addEventListener('click', openModal);
    modal.querySelectorAll('[data-close-cliente-create]').forEach(button => button.addEventListener('click', closeModal));
    modal.addEventListener('click', event => {
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    inicializarSelectorTelefono('cliente-create-phone-prefix', 'cliente-create-telefono');
    const editModal = document.getElementById('cliente-edit-modal');
    const editForm = document.getElementById('cliente-edit-form');
    const openEditModal = button => {
        if (!editModal || !editForm) return;
        const rut = document.getElementById('cliente-edit-rut');
        const nombre = document.getElementById('cliente-edit-nombre');
        const contacto = document.getElementById('cliente-edit-contacto');
        const correo = document.getElementById('cliente-edit-correo');
        const telefono = document.getElementById('cliente-edit-telefono');
        const direccion = document.getElementById('cliente-edit-direccion');
        editForm.action = @json(route('clientes.update', ['id' => '__ID__'])).replace('__ID__', encodeURIComponent(button.dataset.id));
        rut.value = button.dataset.rut || '';
        nombre.value = button.dataset.nombre || '';
        contacto.value = button.dataset.contacto || '';
        correo.value = button.dataset.correo || '';
        direccion.value = button.dataset.direccion || '';
        telefono.value = window.telefonoNacionalChile(button.dataset.telefono || '');
        inicializarSelectorTelefono('cliente-edit-phone-prefix', 'cliente-edit-telefono');
        if (editModal.parentElement !== document.body) document.body.appendChild(editModal);
        editModal.classList.remove('hidden');
        editModal.classList.add('is-open');
        document.body.classList.add('overflow-hidden');
        nombre.focus();
    };
    const closeEditModal = () => {
        editModal?.classList.add('hidden');
        editModal?.classList.remove('is-open');
        document.body.classList.remove('overflow-hidden');
    };
    document.querySelectorAll('[data-edit-cliente]').forEach(button => {
        button.addEventListener('click', () => openEditModal(button));
    });
    editModal?.querySelectorAll('[data-close-cliente-edit]').forEach(button => button.addEventListener('click', closeEditModal));
    editModal?.addEventListener('click', event => {
        if (event.target === editModal) closeEditModal();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && editModal && !editModal.classList.contains('hidden')) closeEditModal();
    });
    @if($errors->any())
        openModal();
    @endif
})();
</script>
<script>
(() => {
    const buscador = document.getElementById('clientes-buscar');
    const contenedor = document.getElementById('clientes-buscador');
    const lista = document.getElementById('clientes-sugerencias');
    const estado = document.getElementById('clientes-sugerencias-error');
    let temporizador;
    let controlador;
    let controladorLista;

    async function filtrarListaClientes() {
        const termino = buscador.value.trim();
        const url = new URL(@json(route('clientes.index')), window.location.origin);
        if (termino !== '') url.searchParams.set('buscar', termino);

        controladorLista?.abort();
        controladorLista = new AbortController();

        try {
            const respuesta = await fetch(url, {
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controladorLista.signal,
            });
            if (!respuesta.ok) throw new Error('No fue posible filtrar clientes.');

            const html = await respuesta.text();
            const pagina = new DOMParser().parseFromString(html, 'text/html');
            const nuevoFragmento = pagina.querySelector('#clientes-listado-fragmento');
            const fragmentoActual = document.getElementById('clientes-listado-fragmento');

            if (nuevoFragmento && fragmentoActual) {
                fragmentoActual.replaceWith(nuevoFragmento);
                window.history.replaceState({}, '', url);
                buscador.focus();
                const longitud = buscador.value.length;
                buscador.setSelectionRange(longitud, longitud);
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                estado.textContent = 'No se pudo actualizar la lista. Puedes usar Filtrar.';
            }
        }
    }

    function cerrarSugerencias() {
        lista.replaceChildren();
        lista.classList.add('hidden');
        buscador.setAttribute('aria-expanded', 'false');
    }

    async function buscarSugerencias() {
        const termino = buscador.value.trim();

        if (termino.length < 2) {
            cerrarSugerencias();
            estado.textContent = '';
            return;
        }

        controlador?.abort();
        controlador = new AbortController();
        estado.textContent = '';

        try {
            const url = new URL(@json(route('clientes.sugerencias')), window.location.origin);
            url.searchParams.set('buscar', termino);

            const respuesta = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: controlador.signal
            });

            if (!respuesta.ok) {
                throw new Error('No fue posible obtener las sugerencias.');
            }

            const clientes = await respuesta.json();
            lista.replaceChildren();

            clientes.forEach(cliente => {
                const opcion = document.createElement('button');
                opcion.type = 'button';
                opcion.setAttribute('role', 'option');
                opcion.className =
                    'block w-full border-b border-gray-100 px-4 py-3 text-left hover:bg-red-50 focus:bg-red-50';

                const nombre = document.createElement('span');
                nombre.className = 'block text-sm font-semibold text-gray-900';
                nombre.textContent = cliente.nombre;

                const identificadores = document.createElement('span');
                identificadores.className = 'block text-xs text-gray-600';
                identificadores.textContent =
                    `${cliente.rut}${cliente.correo ? ` · ${cliente.correo}` : ''}`;

                opcion.append(nombre, identificadores);
                opcion.addEventListener('click', () => {
                    buscador.value = cliente.rut;
                    cerrarSugerencias();
                    filtrarListaClientes();
                });
                lista.append(opcion);
            });

            if (clientes.length === 0) {
                const mensaje = document.createElement('p');
                mensaje.className = 'px-4 py-3 text-sm text-gray-500';
                mensaje.textContent = 'No se encontraron clientes.';
                lista.append(mensaje);
            }

            lista.classList.remove('hidden');
            buscador.setAttribute('aria-expanded', 'true');
        } catch (error) {
            if (error.name !== 'AbortError') {
                cerrarSugerencias();
                estado.textContent = 'No se pudieron cargar las sugerencias. Puedes usar Filtrar.';
            }
        }
    }

    buscador.addEventListener('input', () => {
        window.clearTimeout(temporizador);
        temporizador = window.setTimeout(() => {
            buscarSugerencias();
            filtrarListaClientes();
        }, 250);
    });

    buscador.addEventListener('focus', buscarSugerencias);

    buscador.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            cerrarSugerencias();
        } else if (event.key === 'ArrowDown') {
            const primeraOpcion = lista.querySelector('button');

            if (primeraOpcion) {
                event.preventDefault();
                primeraOpcion.focus();
            }
        }
    });

    lista.addEventListener('keydown', event => {
        const opciones = Array.from(lista.querySelectorAll('button'));
        const indice = opciones.indexOf(document.activeElement);

        if (indice === -1) {
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            opciones[(indice + 1) % opciones.length].focus();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();

            if (indice === 0) {
                buscador.focus();
            } else {
                opciones[indice - 1].focus();
            }
        } else if (event.key === 'Escape') {
            cerrarSugerencias();
            buscador.focus();
        }
    });

    document.addEventListener('click', event => {
        if (!contenedor.contains(event.target)) {
            cerrarSugerencias();
        }
    });
})();
</script>
@endsection
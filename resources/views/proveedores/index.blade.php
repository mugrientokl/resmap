@extends('layouts.app')

@section('content')
<style>
    .proveedores-panel,
    .provider-modal-panel {
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100,40,35,.12), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    #provider-modal form input,
    #provider-modal form textarea,
    #provider-modal form select {
        background: transparent !important;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    #provider-modal form input:-webkit-autofill,
    #provider-modal form input:-webkit-autofill:hover,
    #provider-modal form input:-webkit-autofill:focus {
        -webkit-text-fill-color: #241817;
        -webkit-box-shadow: 0 0 0 1000px transparent inset !important;
        transition: background-color 9999s ease-out;
    }
    .proveedores-table-shell {
        overflow: hidden;
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: transparent;
    }
    .proveedores-table-shell table,
    .proveedores-table-shell tbody,
    .proveedores-table-shell tbody tr,
    .proveedores-table-shell tbody td {
        background: transparent !important;
    }
    .proveedores-table-shell thead,
    .proveedores-table-shell thead tr,
    .proveedores-table-shell thead th {
        background: #b52f25 !important;
        color: #fff !important;
    }
    .proveedores-table-shell thead th {
        border-bottom: 1px solid #8f241d;
        font-size: .75rem;
        font-weight: 800;
        text-transform: uppercase;
    }
    .proveedores-table-shell tbody tr:hover {
        background: rgba(181,47,37,.18) !important;
    }
    .proveedores-table-shell table,
    .proveedores-table-shell thead,
    .proveedores-table-shell tbody,
    .proveedores-table-shell tr,
    .proveedores-table-shell td {
        background: transparent !important;
    }
    .proveedores-table-shell tbody tr {
        background: transparent !important;
    }
    .proveedores-table-shell tbody tr:hover {
        background: rgba(181,47,37,.18) !important;
    }
    #provider-modal form .provider-modal-footer {
        background: transparent;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }
</style>
<style>
    .proveedores-header-panel {
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100,40,35,.12), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
</style>
<div class="p-6">
    <div class="proveedores-header-panel mb-6 flex flex-wrap items-center justify-between gap-4 p-5">
        <h1 class="text-2xl font-bold text-gray-800">Proveedores</h1>
        @if(auth()->user()->tienePermiso('proveedores.crear'))
            <button type="button" id="create-provider" class="rounded-md bg-[#b52f25] px-4 py-2 font-medium text-white hover:bg-[#8f241d]">+ Nuevo proveedor</button>
        @endif
    </div>
    <div class="proveedores-table-shell resmap-table-shell resmap-glass mx-auto max-w-7xl overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-center text-sm">
            <thead class="bg-gray-50"><tr>
                <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">Marca o proveedor</th>
                <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">Vendedor o contacto</th>
                <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">Teléfono</th>
                <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">Correo electrónico</th>
                <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">Página web</th>
                <th class="px-6 py-3 text-xs font-medium uppercase text-gray-500">Acciones</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($proveedores as $proveedor)
                    <tr>
                        <td class="px-6 py-4 font-medium">{{ $proveedor->nombre }}</td>
                        <td class="px-6 py-4">{{ $proveedor->contacto }}</td>
                        <td class="px-6 py-4">{{ $proveedor->telefono ?: '—' }}</td>
                        <td class="px-6 py-4">{{ $proveedor->correo ?: '—' }}</td>
                        <td class="px-6 py-4">{{ $proveedor->pagina_web ?: '—' }}</td>
                        <td class="px-6 py-4">
                            @if(auth()->user()->tienePermiso('proveedores.editar'))
                                <button type="button" data-edit-provider data-id="{{ $proveedor->id }}" data-nombre="{{ $proveedor->nombre }}" data-contacto="{{ $proveedor->contacto }}" data-telefono="{{ $proveedor->telefono }}" data-correo="{{ $proveedor->correo }}" data-pagina-web="{{ $proveedor->pagina_web }}" class="rounded-md border border-[#d9aaa3] px-3 py-2 font-bold text-[#9f2f25] hover:bg-[#f7e8e6]">Editar</button>
                            @endif
                            @if(auth()->user()->tienePermiso('proveedores.eliminar'))
                                <form action="{{ route('proveedores.destroy', $proveedor) }}" method="POST" class="inline-block" data-confirm-message="¿Seguro que deseas eliminar este proveedor?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md bg-red-700 px-3 py-2 font-bold text-white hover:bg-red-800">Eliminar</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-gray-500">No hay proveedores registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="inventario-pagination mt-6">
        @if($proveedores->total() > 0)
            <p class="inventario-resultados" role="status" aria-live="polite">
                Mostrando <span>{{ $proveedores->firstItem() }}</span> a <span>{{ $proveedores->lastItem() }}</span>
                de <span>{{ $proveedores->total() }}</span> proveedores
            </p>
        @else
            <p class="inventario-resultados">No se encontraron proveedores.</p>
        @endif
        {{ $proveedores->onEachSide(1)->links('vendor.pagination.report-sales') }}
    </div>
</div>

<div id="provider-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto bg-black/60 p-4">
    <div role="dialog" aria-modal="true" aria-labelledby="provider-modal-title" class="provider-modal-panel max-h-full w-full max-w-md overflow-y-auto rounded-lg shadow-lg">
        <form id="provider-form" method="POST" action="{{ route('proveedores.store') }}" data-unsaved-changes data-store-url="{{ route('proveedores.store') }}" data-update-url="{{ route('proveedores.update', ['proveedor' => '__ID__']) }}">
            @csrf
            <input id="provider-method" type="hidden" name="_method" value="PUT" disabled>
            <input id="provider-form-type" type="hidden" name="form_type" value="{{ old('form_type', 'create') }}">
            <input id="provider-id" type="hidden" name="proveedor_id" value="{{ old('proveedor_id') }}">
            <div class="flex items-center justify-between border-b px-6 py-4">
                <h2 id="provider-modal-title" class="text-lg font-bold text-gray-800">Nuevo proveedor</h2>
                <button type="button" data-close-provider class="categorias-modal-close" aria-label="Cerrar formulario">&times;</button>
            </div>
            @if($errors->any())
                <div class="mx-6 mt-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <div class="space-y-4 p-6">
                @include('proveedores.campos', ['prefix' => 'provider', 'useOld' => true])
            </div>
            <div class="provider-modal-footer flex justify-end gap-2 px-6 py-3">
                <button type="button" data-close-provider class="rounded-md border border-gray-300 px-4 py-2 text-sm">Cancelar</button>
                <button class="rounded-md bg-[#b52f25] px-4 py-2 text-sm font-bold text-white hover:bg-[#8f241d]">Guardar</button>
            </div>
        </form>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('provider-modal');
        const form = document.getElementById('provider-form');
        const name = document.getElementById('provider-name');
        const contact = document.getElementById('provider-contact');
        const phone = document.getElementById('provider-phone');
        const legacyPhone = document.getElementById('provider-legacy-phone');
        const email = document.getElementById('provider-email');
        const website = document.getElementById('provider-website');
        const type = document.getElementById('provider-form-type');
        const idField = document.getElementById('provider-id');
        const method = document.getElementById('provider-method');
        const title = document.getElementById('provider-modal-title');
        let previousFocus;
        const open = (id, providerName, providerContact, providerPhone = '', providerEmail = '', providerWebsite = '') => {
            previousFocus = document.activeElement;
            type.value = id ? 'edit' : 'create';
            idField.value = id || '';
            form.action = id ? form.dataset.updateUrl.replace('__ID__', encodeURIComponent(id)) : form.dataset.storeUrl;
            method.disabled = !id;
            title.textContent = id ? 'Editar proveedor' : 'Nuevo proveedor';
            name.value = providerName;
            contact.value = providerContact;
            phone.value = window.telefonoNacionalChile(providerPhone);
            legacyPhone.classList.add('hidden');
            email.value = providerEmail;
            website.value = providerWebsite;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            if (modal.parentElement !== document.body) document.body.appendChild(modal);
            name.focus();
        };
        const close = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            previousFocus?.focus();
        };
        document.getElementById('create-provider')?.addEventListener('click', () => {
            open('', '', '');
            window.resmapUnsavedChanges?.reset(form);
        });
        document.querySelectorAll('[data-edit-provider]').forEach(button => {
            button.addEventListener('click', () => {
                open(button.dataset.id, button.dataset.nombre, button.dataset.contacto, button.dataset.telefono, button.dataset.correo, button.dataset.paginaWeb);
                window.resmapUnsavedChanges?.reset(form);
            });
        });
        modal.querySelectorAll('[data-close-provider]').forEach(button => button.addEventListener('click', close));
        modal.addEventListener('click', event => { if (event.target === modal) close(); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !modal.classList.contains('hidden')) close(); });
        @if($errors->any())
            open(type.value === 'edit' ? idField.value : '', name.value, contact.value, phone.value, email.value, website.value);
        @endif
    });
</script>
@endsection

@extends('layouts.app')

@section('content')
<style>
    .cliente-edit-panel {
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100,40,35,.12), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .cliente-edit-panel input,
    .cliente-edit-panel textarea {
        background: transparent !important;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .cliente-edit-panel input:-webkit-autofill,
    .cliente-edit-panel input:-webkit-autofill:hover,
    .cliente-edit-panel input:-webkit-autofill:focus {
        -webkit-text-fill-color: #241817;
        -webkit-box-shadow: 0 0 0 1000px transparent inset !important;
        transition: background-color 9999s ease-out;
    }
</style>
<div class="cliente-edit-panel max-w-2xl mx-auto shadow-md rounded-lg p-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Editar Cliente: {{ $cliente->nombreCompleto() }}</h2>

    <form action="{{ route('clientes.update', $cliente->id_cliente) }}" method="POST" class="space-y-4" data-unsaved-changes>
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm font-medium text-gray-700">RUT (empresa) / RUN (persona, opcional)</label>
            <input type="text" name="rut" data-rut maxlength="12" placeholder="12.345.678-9" value="{{ old('rut', $cliente->rut_formateado) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Razón Social / Nombre</label>
            <input type="text" name="nombre" value="{{ old('nombre', $cliente->nombre) }}" required maxlength="{{ filled($cliente->rut) ? 50 : 25 }}" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Apellido(s)</label>
            <input type="text" name="apellido" value="{{ old('apellido', $cliente->apellido) }}" maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
        </div>

        <div>
            <label for="contacto_cliente" class="block text-sm font-medium text-gray-700">Contacto</label>
            <input id="contacto_cliente" type="text" name="contacto" maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras value="{{ old('contacto', $cliente->contacto) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Correo Electrónico</label>
                <input type="email" name="correo" value="{{ old('correo', $cliente->correo) }}" pattern="{{ \App\Rules\CorreoConDominio::PATRON }}" title="Ingresa un correo con dominio completo, por ejemplo nombre@ejemplo.cl" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
            </div>
            <div>
                <label for="telefono_cliente" class="block text-sm font-medium text-gray-700">Teléfono</label>
                <div class="mt-1 flex">
                    <select id="prefijo_telefono_cliente" aria-label="Código de país"></select>
                    <input id="telefono_cliente" type="tel" name="telefono" value="{{ old('telefono', $cliente->telefono) }}" pattern="[2-9][0-9]{8}" maxlength="9" inputmode="numeric" placeholder="912345678" class="min-w-0 flex-1 rounded-r-md border border-gray-300 p-2 shadow-sm">
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Dirección / Faena</label>
            <input type="text" name="direccion" value="{{ old('direccion', $cliente->direccion) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
        </div>

        <div class="flex justify-end space-x-3 pt-4">
            <a href="{{ route('clientes.index') }}" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400">Cancelar</a>
            <button type="submit" class="bg-[#b52f25] text-white px-4 py-2 rounded-md hover:bg-[#8f241d]">Guardar Cambios</button>
        </div>
    </form>
</div>
<script src="{{ asset('js/rut.js') }}"></script>
<script src="{{ asset('js/chile-location.js') }}"></script>
<script>
    const telefonoCliente = document.getElementById('telefono_cliente');
    telefonoCliente.value = window.telefonoNacionalChile(telefonoCliente.value);
    inicializarSelectorTelefono('prefijo_telefono_cliente', 'telefono_cliente');
</script>
@endsection
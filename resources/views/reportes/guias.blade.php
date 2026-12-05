@extends('layouts.app')

@section('content')
@include('reportes.documentos-estilos')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div class="space-y-5">
    <header class="documentos-cabecera flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-3xl font-black">Guías de despacho</h1><p>Documentos internos no tributarios.</p></div>
        <div class="flex flex-wrap gap-2">@if(auth()->user()->tienePermiso('ventas.crear'))<button type="button" id="abrir-guia" class="documento-btn">Emitir guía de despacho</button>@endif<button type="button" id="abrir-facturar" class="documento-btn">Facturar guías</button></div>
    </header>
    @if($errors->any())<div class="documento-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="get" class="documentos-filtros flex flex-wrap items-end gap-3">
        <div><label for="filtro-desde">Desde</label><input id="filtro-desde" name="desde" type="date" value="{{ request('desde') }}"></div>
        <div><label for="filtro-hasta">Hasta</label><input id="filtro-hasta" name="hasta" type="date" value="{{ request('hasta') }}"></div>
        <div><label for="filtro-rut">RUT</label><input id="filtro-rut" name="rut" value="{{ request('rut') }}"></div>
        <div><label for="filtro-estado">Estado</label><select id="filtro-estado" name="estado"><option value="">Todos</option>@foreach(['pendiente' => 'Pendiente', 'facturada' => 'Facturada', 'anulada' => 'Anulada', 'no_facturable' => 'No facturable'] as $valor => $label)<option value="{{ $valor }}" @selected(request('estado') === $valor)>{{ $label }}</option>@endforeach</select></div>
        <button class="documento-btn">Filtrar</button><a href="{{ route('reportes.guias.index') }}" class="documento-btn">Limpiar</a>
    </form>
    <div class="documentos-tabla"><div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <thead><tr><th class="p-3">Guía</th><th class="p-3">Fecha</th><th class="p-3">Cliente</th><th class="p-3">Traslado</th><th class="p-3">Estado</th><th class="p-3">Total</th><th class="p-3">Documento</th></tr></thead>
            <tbody>
            @forelse($guias as $guia)
                <tr class="border-b"><td class="p-3">#{{ $guia->id }}</td><td class="p-3">{{ $guia->fecha->format('d/m/Y H:i') }}</td><td class="p-3">{{ $guia->datos_cliente['nombre'] }} · {{ $guia->datos_cliente['rut'] }}</td><td class="p-3">{{ $traslados[$guia->tipo_traslado] }}</td><td class="p-3">{{ str_replace('_', ' ', ucfirst($guia->estado)) }} @if($guia->venta_id) · Venta #{{ $guia->venta_id }} @endif</td><td class="p-3">$ {{ number_format((float) $guia->total, 2, ',', '.') }}</td><td class="p-3"><a class="documento-btn" href="{{ route('guias.pdf', $guia) }}">Descargar PDF</a></td></tr>
            @empty
                <tr><td class="p-5" colspan="7">No hay guías para los filtros seleccionados.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        <div class="p-4">{{ $guias->links() }}</div>
    </div>
    <p id="guia-aviso" class="documentos-filtros" role="status" hidden>Guía emitida. <a class="underline" href="{{ route('reportes.guias.index') }}">Actualizar listado</a>.</p>
    <p id="facturar-aviso" class="documentos-filtros" role="status" hidden>Factura interna generada. <a class="underline" href="{{ route('reportes.guias.index') }}">Actualizar listado</a>.</p>
</div>
<dialog id="facturar-modal" class="documento-modal" aria-labelledby="facturar-titulo">
    <form id="facturar-form" class="documento-form">
        <div class="documento-modal-heading"><h2 id="facturar-titulo">Facturar guías</h2><button type="button" data-facturar-cerrar class="documento-cerrar" aria-label="Cerrar">×</button></div>
        <p>Se generará un resumen interno no tributario. Solo se permiten guías del mismo mes hasta el día 10 del mes siguiente.</p>
        <div id="facturar-error" role="alert" class="documento-error" hidden></div>
        <div><label for="facturar-rut">RUT de empresa *</label><input id="facturar-rut" name="rut" data-rut required maxlength="12" placeholder="12.345.678-5"></div>
        <div><button type="button" id="buscar-guias" class="documento-btn">Buscar guías pendientes</button></div>
        <p id="facturar-cliente" aria-live="polite"></p>
        <div><label for="facturar-mes">Mes a facturar</label><select id="facturar-mes"><option value="">Seleccionar</option></select></div>
        <label class="block"><input type="checkbox" id="seleccionar-guias"> Seleccionar todas las guías habilitadas del mes</label>
        <div id="facturar-lista" class="max-h-64 space-y-2 overflow-y-auto"></div>
        <div class="documento-acciones"><button type="button" data-facturar-cerrar class="documento-btn">Cancelar</button><button type="submit" class="documento-btn">Generar factura interna</button></div>
    </form>
</dialog>
<script src="{{ asset('js/documentos-internos.js') }}"></script>
@if(auth()->user()->tienePermiso('ventas.crear'))
    @include('reportes.guia-modal')
@else
    <script src="{{ asset('js/rut.js') }}"></script>
@endif
<script>
(() => {
    const dialog = document.getElementById('facturar-modal'), form = document.getElementById('facturar-form');
    const error = document.getElementById('facturar-error'), lista = document.getElementById('facturar-lista');
    const cliente = document.getElementById('facturar-cliente'), mes = document.getElementById('facturar-mes'), todos = document.getElementById('seleccionar-guias');
    let clave = resmapDocumentoUuid(), rutBuscado = '', guias = [], secuencia = 0;
    document.getElementById('abrir-facturar').addEventListener('click', () => dialog.showModal());
    dialog.querySelectorAll('[data-facturar-cerrar]').forEach(b => b.addEventListener('click', () => dialog.close()));
    form.elements.rut.addEventListener('input', () => { ++secuencia; rutBuscado = ''; cliente.textContent = ''; lista.replaceChildren(); mes.replaceChildren(new Option('Seleccionar', '')); todos.checked = false; guias = []; });
    const dibujar = () => {
        lista.replaceChildren(); todos.checked = false;
        guias.filter(g => g.fecha.startsWith(mes.value) && mes.value).forEach(g => {
            const label = document.createElement('label'); label.className = 'block rounded border p-2';
            const checkbox = document.createElement('input'); checkbox.type = 'checkbox'; checkbox.value = g.id; checkbox.disabled = g.vencida;
            label.append(checkbox, document.createTextNode(` Guía #${g.id} · ${g.fecha} · $${g.total}${g.vencida ? ' · Plazo vencido' : ''}`)); lista.append(label);
        });
    };
    mes.addEventListener('change', dibujar);
    todos.addEventListener('change', () => lista.querySelectorAll('input:not(:disabled)').forEach(c => { c.checked = todos.checked; }));
    document.getElementById('buscar-guias').addEventListener('click', async () => {
        error.hidden = true; rutBuscado = ''; lista.replaceChildren(); cliente.textContent = ''; guias = []; todos.checked = false;
        const actual = ++secuencia;
        try {
            const rut = form.elements.rut.value;
            const url = new URL(@json(route('reportes.guias.pendientes')), location.href); url.searchParams.set('rut', rut);
            const datos = await resmapDocumentoFetch(url);
            if (actual !== secuencia) return;
            rutBuscado = rut; guias = datos.guias;
            cliente.textContent = `${datos.cliente.razon_social || datos.cliente.nombre} · ${datos.cliente.rut} · ${guias.length} guías pendientes`;
            mes.replaceChildren(new Option('Seleccionar', ''));
            [...new Set(guias.map(g => g.fecha.slice(0, 7)))].forEach(m => mes.add(new Option(m, m)));
            if (mes.options.length > 1) mes.selectedIndex = 1;
            dibujar();
        } catch (e) { if (actual === secuencia) { error.textContent = e.message; error.hidden = false; } }
    });
    form.addEventListener('submit', async event => {
        event.preventDefault(); error.hidden = true;
        const seleccion = [...lista.querySelectorAll('input:checked:not(:disabled)')].map(c => Number(c.value));
        if (!rutBuscado || !seleccion.length) { error.textContent = 'Busca un cliente y selecciona sus guías pendientes.'; error.hidden = false; return; }
        const boton = form.querySelector('[type=submit]'); boton.disabled = true;
        try {
            const respuesta = await resmapDocumentoFetch(@json(route('reportes.guias.facturar')), {rut: rutBuscado, guias: seleccion, clave_idempotencia: clave});
            dialog.close(); window.location.assign(respuesta.pdf); form.reset(); lista.replaceChildren(); cliente.textContent = ''; mes.replaceChildren(new Option('Seleccionar', '')); todos.checked = false; guias = []; rutBuscado = ''; ++secuencia; clave = resmapDocumentoUuid();
            document.getElementById('facturar-aviso').hidden = false;
        } catch (e) { error.textContent = e.message; error.hidden = false; } finally { boton.disabled = false; }
    });
})();
</script>
@endsection

@extends('layouts.app')

@section('content')
@include('reportes.documentos-estilos')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div class="space-y-5">
    <header class="documentos-cabecera flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-3xl font-black">Notas de crédito</h1><p>Notas de crédito internas, sin validez tributaria.</p></div>
        <div class="flex flex-wrap gap-2"><button type="button" id="abrir-nota" class="documento-btn">Emitir nota</button></div>
    </header>
    <div class="documentos-tabla"><div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <thead><tr><th class="p-3">Nota interna</th><th class="p-3">Fecha</th><th class="p-3">Venta</th><th class="p-3">Motivo</th><th class="p-3">Total</th><th class="p-3">Documento</th></tr></thead>
            <tbody>
            @forelse($notas as $nota)
                <tr class="border-b"><td class="p-3">#{{ $nota->id }}</td><td class="p-3">{{ $nota->fecha->format('d/m/Y H:i') }}</td><td class="p-3">#{{ $nota->venta_id }}</td><td class="p-3">{{ $motivos[$nota->motivo] }}</td><td class="p-3">$ {{ number_format((float) $nota->total, 2, ',', '.') }}</td><td class="p-3"><a class="documento-btn" href="{{ route('reportes.notas.pdf', $nota) }}">Descargar PDF</a></td></tr>
            @empty
                <tr><td class="p-5" colspan="6">No hay notas emitidas.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        <div class="p-4">{{ $notas->links() }}</div>
    </div>
</div>
<dialog id="nota-modal" class="documento-modal" aria-labelledby="nota-titulo">
    <form id="nota-form" class="documento-form">
        <div class="documento-modal-heading"><h2 id="nota-titulo">Emitir nota de crédito interna</h2><button type="button" data-nota-cerrar class="documento-cerrar" aria-label="Cerrar">×</button></div>
        <p>Solo una anulación total reintegra los productos al stock. El documento no tiene validez tributaria.</p>
        <div id="nota-error" role="alert" class="documento-error" hidden></div>
        <div class="documento-grid">
            <div><label for="nota-busqueda">Buscar por</label><select id="nota-busqueda" name="busqueda"><option value="venta">N.º interno de venta</option><option value="folio">Folio registrado</option></select></div>
            <div><label for="nota-numero">Número *</label><input id="nota-numero" name="numero" type="number" min="1" step="1" required></div>
        </div>
        <div><button type="button" id="buscar-venta-nota" class="documento-btn">Buscar venta</button></div>
        <p id="nota-venta" aria-live="polite"></p>
        <div><label for="nota-motivo">Motivo *</label><select id="nota-motivo" name="motivo" required><option value="">Seleccionar</option>@foreach($motivos as $codigo => $motivo)<option value="{{ $codigo }}">{{ $motivo }}</option>@endforeach</select></div>
        <div id="nota-texto-campo" hidden><label for="nota-texto">Texto corregido *</label><textarea id="nota-texto" name="texto" maxlength="2000"></textarea></div>
        <div id="nota-monto-campo" hidden><label for="nota-monto">Monto a rebajar *</label><input id="nota-monto" name="monto" type="number" min="0.01" step="0.01"></div>
        <div class="documento-acciones"><button type="button" data-nota-cerrar class="documento-btn">Cancelar</button><button type="submit" class="documento-btn">Emitir y descargar</button></div>
    </form>
</dialog>
<script src="{{ asset('js/documentos-internos.js') }}"></script>
<script>
(() => {
    const dialog = document.getElementById('nota-modal'), form = document.getElementById('nota-form');
    const error = document.getElementById('nota-error'), resultado = document.getElementById('nota-venta');
    let venta = null, clave = resmapDocumentoUuid(), secuencia = 0;
    document.getElementById('abrir-nota').addEventListener('click', () => dialog.showModal());
    dialog.querySelectorAll('[data-nota-cerrar]').forEach(b => b.addEventListener('click', () => dialog.close()));
    ['busqueda', 'numero'].forEach(campo => form.elements[campo].addEventListener('input', () => { ++secuencia; venta = null; resultado.textContent = ''; }));
    form.elements.motivo.addEventListener('change', () => {
        const motivo = form.elements.motivo.value;
        document.getElementById('nota-texto-campo').hidden = motivo !== '2';
        document.getElementById('nota-monto-campo').hidden = motivo !== '3';
        form.elements.texto.required = motivo === '2'; form.elements.monto.required = motivo === '3';
    });
    document.getElementById('buscar-venta-nota').addEventListener('click', async () => {
        error.hidden = true; venta = null; resultado.textContent = '';
        const actual = ++secuencia;
        try {
            const url = new URL(@json(route('reportes.notas.buscar')), location.href);
            ['busqueda', 'numero'].forEach(campo => url.searchParams.set(campo, form.elements[campo].value));
            const datos = await resmapDocumentoFetch(url);
            if (actual !== secuencia) return;
            if (datos.anulada) throw new Error('Esta venta ya fue anulada.');
            venta = datos.id; resultado.textContent = `Venta #${datos.id} · ${datos.tipo_documento} · ${datos.cliente} · Saldo: $${datos.saldo}`;
        } catch (e) { error.textContent = e.message; error.hidden = false; }
    });
    form.addEventListener('submit', async event => {
        event.preventDefault(); error.hidden = true;
        if (!venta) { error.textContent = 'Busca y selecciona una venta primero.'; error.hidden = false; return; }
        const boton = form.querySelector('[type=submit]'); boton.disabled = true;
        try {
            const motivo = form.elements.motivo.value;
            const datos = {clave_idempotencia: clave, venta_id: venta, motivo, texto: motivo === '2' ? form.elements.texto.value : null, monto: motivo === '3' ? form.elements.monto.value : null};
            const respuesta = await resmapDocumentoFetch(@json(route('reportes.notas.emitir')), datos);
            dialog.close(); window.location.assign(respuesta.pdf); form.reset(); form.elements.motivo.dispatchEvent(new Event('change')); venta = null; resultado.textContent = ''; clave = resmapDocumentoUuid();
            document.getElementById('nota-aviso').hidden = false;
        } catch (e) { error.textContent = e.message; error.hidden = false; } finally { boton.disabled = false; }
    });
})();
</script>
<p id="nota-aviso" class="documentos-filtros mt-4" role="status" hidden>Nota emitida. <a class="underline" href="{{ route('reportes.notas.index') }}">Actualizar listado</a>.</p>
@endsection

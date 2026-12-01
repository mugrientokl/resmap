@extends('layouts.app')

@section('content')
<style>
    .cliente-historial-panel,
    .cliente-historial-table-shell {
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100,40,35,.12), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .cliente-historial-table-shell table,
    .cliente-historial-table-shell tbody,
    .cliente-historial-table-shell tbody tr,
    .cliente-historial-table-shell tbody td {
        background: transparent !important;
    }
    .cliente-historial-table-shell thead,
    .cliente-historial-table-shell thead tr,
    .cliente-historial-table-shell thead th {
        background: #b52f25 !important;
        color: #fff !important;
    }
    .cliente-historial-table-shell thead th {
        border-bottom: 1px solid #8f241d;
        font-size: .75rem;
        font-weight: 800;
        text-transform: uppercase;
    }
    .cliente-historial-table-shell tbody tr:hover {
        background: rgba(181,47,37,.18) !important;
    }
    .cliente-historial-table-shell {
        overflow: hidden;
    }
    .cliente-historial-pagination {
        display: grid;
        grid-template-columns: minmax(0,1fr) auto;
        align-items: center;
        gap: 1rem;
    }
    .cliente-historial-pagination nav {
        grid-column: 2;
        grid-row: 1;
        justify-self: end;
    }
    .cliente-historial-pagination nav p { display: none; }
    .cliente-historial-pagination nav > div.hidden {
        justify-content: flex-end;
    }
    .cliente-historial-pagination nav [aria-current="page"] > span,
    .cliente-historial-pagination nav a,
    .cliente-historial-pagination nav [aria-disabled="true"] > span {
        border-color: #d9aaa3;
        background: transparent !important;
        color: #8f241d;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .cliente-historial-pagination nav [aria-current="page"] > span {
        border-color: #b52f25;
        background: #b52f25 !important;
        color: #fff;
    }
    .cliente-historial-pagination .report-sales-paginator-pages {
        display: flex;
        align-items: center;
        gap: .35rem;
    }
    .cliente-historial-pagination .report-sales-page {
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
    }
    .cliente-historial-pagination .report-sales-page:not(.report-sales-page-disabled):not(.report-sales-page-current):hover {
        background: rgba(181,47,37,.18) !important;
    }
    .cliente-historial-pagination .report-sales-page-current {
        border-color: #b52f25;
        background: #b52f25 !important;
        color: #fff;
    }
    .cliente-historial-pagination .cliente-historial-resultados {
        grid-column: 1;
        grid-row: 1;
        justify-self: start;
        margin: 0;
        color: #493733;
        font-size: .875rem;
        font-weight: 600;
    }
    .cliente-historial-pagination .cliente-historial-resultados span {
        color: #8f241d;
        font-weight: 800;
    }
    @media (max-width: 639px) {
        .cliente-historial-pagination {
            grid-template-columns: minmax(0,1fr);
        }
        .cliente-historial-pagination nav,
        .cliente-historial-pagination .cliente-historial-resultados {
            grid-column: 1;
            justify-self: center;
        }
        .cliente-historial-pagination nav { grid-row: 1; }
        .cliente-historial-pagination .cliente-historial-resultados {
            grid-row: 2;
            text-align: center;
        }
    }
    .cliente-venta-dialog {
        border: 1px solid rgba(192,106,96,.28);
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 24px 70px rgba(36,24,23,.28), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .cliente-venta-dialog-header,
    .cliente-venta-dialog-footer {
        background: transparent !important;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }
    .cliente-venta-detail-table {
        overflow: hidden;
        border: 1px solid rgba(192,106,96,.18);
        border-radius: 12px;
        background: transparent;
    }
    .cliente-venta-detail-table table,
    .cliente-venta-detail-table tbody,
    .cliente-venta-detail-table tbody tr,
    .cliente-venta-detail-table tbody td {
        background: transparent !important;
    }
    .cliente-venta-detail-table thead,
    .cliente-venta-detail-table thead tr,
    .cliente-venta-detail-table thead th {
        background: #b52f25 !important;
        color: #fff !important;
    }
    dialog::backdrop { background: rgba(36,24,23,.58); backdrop-filter: blur(6px); }
</style>
<div class="space-y-6">
    <div class="cliente-historial-panel rounded-lg p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">
                    Historial del cliente
                </h2>

                <p class="mt-1 text-lg font-semibold text-[#9f2f25]">
                    {{ $cliente->nombre }}
                </p>

                <p class="text-sm text-gray-500">
                    RUT: {{ $cliente->rut_formateado }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a
                    href="{{ route('clientes.ventas.pdf', $cliente->id_cliente) }}"
                    class="rounded-md bg-[#b52f25] px-4 py-2 font-medium text-white hover:bg-[#8f241d]"
                >
                    PDF de todas las ventas
                </a>

                <a
                    href="{{ route('clientes.index') }}"
                    class="rounded-md border border-[#d9aaa3] px-4 py-2 text-[#9f2f25] hover:bg-[#f7e8e6]"
                >
                    Volver a clientes
                </a>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-3 text-sm md:grid-cols-3">
            <div>
                <span class="font-semibold">Contacto actual:</span>
                {{ $cliente->contacto ?: 'Sin registro' }}
            </div>
            <div>
                <span class="font-semibold">Correo:</span>
                {{ $cliente->correo ?: 'Sin registro' }}
            </div>

            <div>
                <span class="font-semibold">Teléfono:</span>
                {{ $cliente->telefono ?: 'Sin registro' }}
            </div>

            <div>
                <span class="font-semibold">Dirección:</span>
                {{ $cliente->direccion ?: 'Sin registro' }}
            </div>
        </div>
    </div>

    <div class="cliente-historial-table-shell overflow-hidden rounded-2xl">
        <h3 class="px-5 pt-5 pb-4 text-lg font-bold text-gray-800">
            Ventas asociadas: {{ $ventas->total() }}
        </h3>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left">Venta</th>
                        <th class="px-4 py-3 text-left">Fecha</th>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3 text-left">Pago</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-center">Acciones</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200">
                    @forelse($ventas as $venta)
                        <tr>
                            <td class="px-4 py-3 font-semibold">
                                #{{ $venta->id_venta }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                {{ $venta->fecha?->format('d/m/Y H:i') ?? 'Sin fecha' }}
                            </td>

                            <td class="px-4 py-3">
                                {{ str_replace('_', ' ', $venta->estado_venta ?? 'Histórica') }}
                            </td>

                            <td class="px-4 py-3">
                                {{ str_replace('_', ' ', $venta->estado_pago ?? 'Sin registro') }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                $ {{ number_format($venta->total, 0, ',', '.') }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                <button
                                    type="button"
                                    data-modal="venta-modal-{{ $venta->id_venta }}"
                                    onclick="abrirDetalleVenta(this)"
                                    class="rounded-md bg-[#b52f25] px-3 py-2 text-white hover:bg-[#8f241d]"
                                >
                                    Ver detalle
                                </button>

                                <a
                                    href="{{ route('clientes.ventas.resumen', [
                                        'id' => $cliente->id_cliente,
                                        'ventaId' => $venta->id_venta
                                    ]) }}"
                                    class="inline-block rounded-md border border-[#d9aaa3] px-3 py-2 text-[#9f2f25] hover:bg-[#f7e8e6]"
                                >
                                    Descargar resumen
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                Este cliente todavía no tiene ventas registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="cliente-historial-pagination border-t border-[#ead8d5] p-5">
            @if($ventas->total() > 0)
                <p class="cliente-historial-resultados" role="status" aria-live="polite">
                    Mostrando <span>{{ $ventas->firstItem() }}</span> a <span>{{ $ventas->lastItem() }}</span>
                    de <span>{{ $ventas->total() }}</span> ventas
                </p>
            @else
                <p class="cliente-historial-resultados">No se encontraron ventas.</p>
            @endif
            {{ $ventas->onEachSide(1)->links('vendor.pagination.report-sales') }}
        </div>
    </div>
</div>

@foreach($ventas as $venta)
    <dialog
        id="venta-modal-{{ $venta->id_venta }}"
        aria-labelledby="venta-titulo-{{ $venta->id_venta }}"
        class="cliente-venta-dialog m-auto w-full max-w-3xl rounded-xl p-0 shadow-xl"
        style="max-height: 90vh; width: min(95vw, 48rem);"
    >
        <div class="cliente-venta-dialog-header flex items-center justify-between gap-3 px-6 py-4">
            <h3
                id="venta-titulo-{{ $venta->id_venta }}"
                class="text-lg font-bold"
            >
                Detalle de venta #{{ $venta->id_venta }}
            </h3>

            <button
                type="button"
                onclick="this.closest('dialog').close()"
                aria-label="Cerrar detalle"
                class="categorias-modal-close"
            >
                &times;
            </button>
        </div>

        <div class="space-y-5 p-6">
            <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                <p>
                    <strong>Cliente:</strong>
                    {{ $cliente->nombre }}
                </p>

                <p>
                    <strong>RUT:</strong>
                    {{ $cliente->rut_formateado }}
                </p>

                <p>
                    <strong>Fecha:</strong>
                    {{ $venta->fecha?->format('d/m/Y H:i') ?? 'Sin fecha' }}
                </p>

                <p>
                    <strong>Responsable:</strong>
                    {{ $venta->user?->name ?? 'Sin registro' }}
                </p>

                <p>
                    <strong>Documento seleccionado:</strong>
                    {{ $venta->tipo_documento ?? 'Sin registro' }}
                </p>

                <p>
                    <strong>Medio de pago:</strong>
                    {{ $venta->medio_pago ?? 'Sin registro' }}
                </p>

                <p>
                    <strong>Estado de venta:</strong>
                    {{ str_replace('_', ' ', $venta->estado_venta ?? 'Histórica') }}
                </p>

                <p>
                    <strong>Estado de pago:</strong>
                    {{ str_replace('_', ' ', $venta->estado_pago ?? 'Sin registro') }}
                </p>

                <p>
                    <strong>Facturación:</strong>
                    {{ str_replace('_', ' ', $venta->estado_facturacion ?? 'Sin registro') }}
                </p>

                <p>
                    <strong>Entrega:</strong>
                    {{ str_replace('_', ' ', $venta->estado_entrega ?? 'Sin registro') }}
                </p>
            </div>

            <div class="cliente-venta-detail-table overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left">Producto / Servicio</th>
                            <th class="px-3 py-2 text-center">Cantidad</th>
                            <th class="px-3 py-2 text-right">Precio unitario</th>
                            <th class="px-3 py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">
                        @forelse($venta->detalles as $detalle)
                            <tr>
                                <td class="px-3 py-2">
                                    {{ $detalle->descripcion ?: ($detalle->producto?->nombre ?? 'Producto eliminado') }}
                                </td>

                                <td class="px-3 py-2 text-center">
                                    {{ $detalle->cantidad }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-2 text-right">
                                    $ {{ number_format($detalle->precio_unitario, 0, ',', '.') }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-2 text-right">
                                    $ {{ number_format($detalle->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-4 text-center text-gray-500">
                                    No hay ítems registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="ml-auto max-w-xs space-y-2 border-t pt-3 text-sm">
                <div class="flex justify-between">
                    <span>Neto:</span>
                    <span>$ {{ number_format($venta->neto, 0, ',', '.') }}</span>
                </div>

                <div class="flex justify-between">
                    <span>IVA:</span>
                    <span>$ {{ number_format($venta->iva, 0, ',', '.') }}</span>
                </div>

                <div class="flex justify-between text-base font-bold">
                    <span>Total:</span>
                    <span>$ {{ number_format($venta->total, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="cliente-venta-dialog-footer flex flex-wrap justify-end gap-2 border-t pt-4">
                <button
                    type="button"
                    onclick="this.closest('dialog').close()"
                    class="rounded-md border border-[#b52f25] bg-[#b52f25] px-4 py-2 font-bold text-white hover:bg-[#8f241d]"
                >
                    Cerrar
                </button>

                <a
                    href="{{ route('clientes.ventas.resumen', [
                        'id' => $cliente->id_cliente,
                        'ventaId' => $venta->id_venta
                    ]) }}"
                    class="rounded-md bg-[#b52f25] px-4 py-2 text-white hover:bg-[#8f241d]"
                >
                    Descargar resumen PDF
                </a>
            </div>
        </div>
    </dialog>
@endforeach

<script>
    function abrirDetalleVenta(boton) {
        const modal = document.getElementById(boton.dataset.modal);

        if (modal) {
            modal.showModal();
        }
    }
</script>
@endsection
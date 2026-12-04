@props(['inventario' => false])

<style>
    dialog.producto-detalle-dialog {
        position: fixed;
        inset: 0;
        margin: auto;
        width: min(calc(100% - 2rem), 32rem);
        max-height: calc(100dvh - 2rem);
        overflow-y: auto;
    }
    dialog.producto-detalle-dialog::backdrop {
        background: rgba(36, 24, 23, .62);
        backdrop-filter: blur(3px);
    }
    .producto-modal-close {
        display: inline-flex;
        width: 2.5rem;
        height: 2.5rem;
        flex: none;
        align-items: center;
        justify-content: center;
        border: 0;
        border-radius: .5rem;
        background: #b52f25;
        color: #fff;
        font-size: 1.5rem;
        font-weight: 800;
        line-height: 1;
        transition: background-color .15s ease, box-shadow .15s ease;
    }
    .producto-modal-close:hover,
    .producto-modal-close:focus-visible {
        background: #8f241d;
        box-shadow: 0 0 0 3px rgba(181, 47, 37, .18);
        outline: none;
    }
</style>

<dialog id="producto-detalle" class="producto-detalle-dialog rounded-2xl border-0 bg-white p-0 text-[#241817] shadow-2xl" aria-labelledby="producto-detalle-nombre">
    <div class="p-5 sm:p-6">
        <div class="flex items-start justify-between gap-4">
            <h2 id="producto-detalle-nombre" class="text-xl font-black"></h2>
            <button type="button" data-cerrar-producto-detalle class="producto-modal-close" aria-label="Cerrar detalle">&times;</button>
        </div>
        <div class="mt-4 flex aspect-[4/3] items-center justify-center overflow-hidden rounded-xl bg-gray-50">
            <img id="producto-detalle-imagen" class="h-full w-full object-contain" alt="">
            <span id="producto-detalle-sin-imagen" class="hidden text-sm font-semibold text-gray-500">Sin imagen disponible</span>
        </div>
        @if($inventario)
            <div class="mt-4 space-y-1 text-sm">
                <p>Precio de venta unitario (IVA incluido): <strong id="producto-detalle-precio-venta"></strong></p>
                <p>Neto unitario (sin IVA): <strong id="producto-detalle-precio-neto"></strong></p>
                <p>Stock disponible: <strong id="producto-detalle-stock"></strong></p>
                <p>Stock crítico: <strong id="producto-detalle-stock-critico"></strong></p>
            </div>
        @else
            <button type="button" data-agregar-producto data-producto-detalle-agregar class="mt-5 w-full rounded-md bg-[#b52f25] px-4 py-3 font-bold text-white enabled:hover:bg-[#8f241d] disabled:cursor-not-allowed disabled:opacity-50">Agregar a la cotización</button>
        @endif
    </div>
</dialog>
@unless($inventario)
    <div id="producto-agregado-aviso" class="fixed right-4 top-20 z-60 hidden rounded-r-xl border-l-[6px] border-green-600 bg-green-50 p-4 font-bold text-green-950 shadow-xl" role="status" aria-live="polite"></div>
@endunless

<script>
    (() => {
        const dialog = document.getElementById('producto-detalle');
        const imagen = document.getElementById('producto-detalle-imagen');
        const sinImagen = document.getElementById('producto-detalle-sin-imagen');
        const agregar = dialog.querySelector('[data-producto-detalle-agregar]');

        document.addEventListener('click', event => {
            const producto = event.target.closest('[data-producto-detalle]');
            if (!producto || (event.target.closest('button, a, input, select, textarea') && !event.target.closest('[data-abrir-producto-detalle]'))) return;

            document.getElementById('producto-detalle-nombre').textContent = producto.dataset.productoNombre;
            imagen.hidden = !producto.dataset.productoImagen;
            sinImagen.classList.toggle('hidden', Boolean(producto.dataset.productoImagen));
            if (producto.dataset.productoImagen) {
                imagen.src = producto.dataset.productoImagen;
                imagen.alt = producto.dataset.productoNombre;
            } else {
                imagen.removeAttribute('src');
                imagen.alt = '';
            }
            if (agregar) {
                agregar.dataset.productoId = producto.dataset.productoId;
                agregar.dataset.productoNombre = producto.dataset.productoNombre;
                agregar.dataset.productoStock = producto.dataset.productoStock;
                agregar.disabled = Number(producto.dataset.productoStock) <= 0;
                agregar.textContent = agregar.disabled ? 'Sin stock' : 'Agregar a la cotización';
            } else {
                document.getElementById('producto-detalle-precio-venta').textContent = `$ ${producto.dataset.productoPrecioVenta}`;
                document.getElementById('producto-detalle-precio-neto').textContent = `$ ${producto.dataset.productoPrecioNeto}`;
                document.getElementById('producto-detalle-stock').textContent = producto.dataset.productoStock;
                document.getElementById('producto-detalle-stock-critico').textContent = producto.dataset.productoStockCritico;
            }
            dialog.showModal();
        });
        dialog.querySelector('[data-cerrar-producto-detalle]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', event => {
            if (event.target === dialog) dialog.close();
        });
    })();
</script>

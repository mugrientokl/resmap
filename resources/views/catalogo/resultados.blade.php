<div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
    @forelse($productos as $producto)
        @include('catalogo.tarjeta', ['producto' => $producto])
    @empty
        <p class="col-span-full rounded-2xl bg-white p-6 text-center text-gray-500">No se encontraron productos.</p>
    @endforelse
</div>
<div class="inventario-pagination mt-8 px-1 py-4">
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

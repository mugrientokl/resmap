<article data-producto-detalle data-producto-id="{{ $producto->id_producto }}" data-producto-nombre="{{ $producto->nombre }}" data-producto-imagen="{{ $producto->imagen ? asset('storage/'.$producto->imagen) : '' }}" data-producto-stock="{{ $producto->stock_disponible }}" class="catalogo-card group flex h-full min-w-0 flex-col rounded-[1.75rem] border p-4 text-[#241817] hover:-translate-y-2 hover:border-[#f08c80] hover:shadow-[0_18px_40px_rgba(143,36,29,.35)]">
    <div class="flex flex-1 flex-col">
        <div class="relative mb-3 aspect-[4/3] w-full overflow-hidden rounded-2xl border border-[#e8c8c3]">
            @if($producto->imagen)
                <img src="{{ asset('storage/'.$producto->imagen) }}" alt="{{ $producto->nombre }}" class="h-full w-full object-contain">
            @else
                <div class="flex h-full w-full items-center justify-center bg-transparent">
                    <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-[#8f241d] text-white shadow-md" aria-hidden="true">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M7 7v10m10-10v10M5 17h14M9 11h6"/></svg>
                    </div>
                </span>
            @endif
            @if($producto->estaEnOferta())
                <div class="absolute left-3 top-3 rounded-full bg-[#b52f25] px-3 py-1 text-xs font-black text-white shadow">
                    Oferta -{{ number_format($producto->porcentaje_descuento, 0, ',', '.') }}%
                </div>
            @endif
            @if($producto->stock_disponible <= 0)
                <div class="absolute inset-0 flex items-center justify-center bg-black/40">
                    <span class="rounded-md bg-[#241817] px-4 py-2 text-sm font-bold text-white">Agotado</span>
                </div>
            @endif
            <button type="button" data-abrir-producto-detalle aria-label="Ver detalle de {{ $producto->nombre }}" class="absolute inset-0 h-full w-full border-0 bg-transparent focus-visible:outline-2 focus-visible:outline-offset-[-3px] focus-visible:outline-[#8f241d]"></button>
        </div>
        <p class="text-xs font-bold uppercase tracking-wider text-[#8f241d]">{{ $producto->categoria?->nombre_categoria ?? 'Repuesto' }}</p>
        <h2 class="mt-3 min-h-14 text-lg font-black leading-6 text-[#241817]">{{ $producto->nombre }}</h2>
        <p class="mt-2 min-h-4"></p>
    </div>
    <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-5">
        <span class="text-xl font-black text-[#241817]">
            @if($producto->estaEnOferta())
                <span class="mr-2 text-sm font-bold text-gray-400 line-through">$ {{ number_format($producto->precio, 0, ',', '.') }}</span>
            @endif
            $ {{ number_format($producto->precioVigente(), 0, ',', '.') }}
            @if($producto->unidad === 'metro')<small class="text-sm font-semibold">/ metro</small>@endif
        </span>
        <div id="selector-{{ $producto->id_producto }}" data-nombre="{{ $producto->nombre }}" data-stock="{{ $producto->stock_disponible }}">
            <button type="button" data-agregar-producto data-producto-id="{{ $producto->id_producto }}" data-producto-nombre="{{ $producto->nombre }}" data-producto-stock="{{ $producto->stock_disponible }}"
                @disabled($producto->stock_disponible <= 0)
                class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white enabled:hover:bg-[#8f241d] disabled:cursor-not-allowed disabled:opacity-50">
                {{ $producto->stock_disponible <= 0 ? 'Sin stock' : 'Agregar' }}
            </button>
        </div>
    </div>
</article>

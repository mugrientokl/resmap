@extends('layouts.app')

@section('content')
<style>
    .notificaciones-glass {
        background: var(--resmap-glass-background) !important;
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .notificaciones-panel {
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        box-shadow: 0 18px 45px rgba(100,40,35,.12), inset 0 1px 0 rgba(255,255,255,.82);
    }
</style>
<div class="mx-auto max-w-4xl">
    <header class="notificaciones-panel notificaciones-glass mb-5 p-5">
        <h1 class="mt-1 text-3xl font-black text-gray-900">Avisos</h1>
    </header>
    @if($hayAvisosSinLeer)
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#ead8d5] p-3 shadow-sm notificaciones-panel notificaciones-glass">
        <p class="text-sm text-gray-600">Los avisos se clasifican como leídos o no leídos y se eliminan automáticamente después de 180 días.</p>
        <form method="POST" action="{{ route('notificaciones.read-all') }}">
            @csrf
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#b52f25] bg-[#b52f25] px-4 py-2 text-sm font-bold text-white shadow-sm hover:bg-[#8f241d]">
                Marcar todo como leído
            </button>
        </form>
    </div>
    @endif
    <div class="space-y-3">
        @forelse($notificaciones as $notificacion)
            @php
                $datosAviso = is_array($notificacion->data)
                    ? $notificacion->data
                    : (json_decode((string) $notificacion->data, true) ?: []);
                $rutaAviso = parse_url((string) ($datosAviso['url'] ?? ''), PHP_URL_PATH) ?: '';
                $urlAviso = $rutaAviso !== '' ? url($rutaAviso) : route('notificaciones.index');
            @endphp
            <div class="notificaciones-glass grid grid-cols-1 items-start gap-4 rounded-xl border-l-4 {{ $notificacion->read_at ? 'border-amber-400' : 'border-[#b52f25]' }} p-5 shadow-sm sm:grid-cols-[minmax(0,1fr)_auto]">
                <div class="min-w-0 break-words">
                    <span class="inline-block rounded-full px-3 py-1 text-sm font-bold {{ $notificacion->read_at ? 'bg-amber-100 text-amber-900' : 'bg-red-100 text-red-800' }}">{{ $notificacion->read_at ? 'Leído' : 'No leído' }}</span>
                    <h2 class="mt-1 font-bold text-gray-900">{{ $datosAviso['titulo'] ?? 'Aviso operativo' }}</h2>
                    <p class="mt-1 text-sm text-gray-600">{{ $datosAviso['mensaje'] ?? '' }}</p>
                    <p class="mt-2 text-xs text-gray-500">{{ $notificacion->created_at->diffForHumans() }}</p>
                    <a href="{{ $urlAviso }}" class="mt-3 inline-block text-sm font-bold text-[#9f2f25] hover:text-[#721d18]">{{ ($datosAviso['tipo'] ?? null) === 'stock_critico' ? 'Ver inventario →' : (($datosAviso['tipo_solicitud'] ?? null) === 'servicio' ? 'Ver detalle del servicio →' : 'Ver cotización →') }}</a>
                </div>
                @if(!$notificacion->read_at)
                    <form method="POST" action="{{ route('notificaciones.read', $notificacion->id) }}">
                        @csrf
                        <button type="submit" class="text-sm font-semibold text-[#9f2f25] hover:text-[#721d18]">Marcar leído</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="notificaciones-glass rounded-xl p-8 text-center text-gray-500">No hay avisos pendientes.</div>
        @endforelse
    </div>
    <div class="inventario-pagination mt-6">
        @if($notificaciones->total() > 0)
            <p class="inventario-resultados" role="status" aria-live="polite">
                Mostrando <span>{{ $notificaciones->firstItem() }}</span> a <span>{{ $notificaciones->lastItem() }}</span>
                de <span>{{ $notificaciones->total() }}</span> avisos
            </p>
        @else
            <p class="inventario-resultados">No se encontraron avisos.</p>
        @endif
        {{ $notificaciones->onEachSide(1)->links('vendor.pagination.report-sales') }}
    </div>
</div>
@endsection

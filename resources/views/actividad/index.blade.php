@extends('layouts.app')

@section('content')
@php
    $etiquetaAccion = fn (string $accion): string => ucfirst(str_replace('_', ' ', $accion));
    $colorCategoria = ['seguridad' => 'bg-red-100 text-red-800', 'importacion' => 'bg-amber-100 text-amber-800', 'exportacion' => 'bg-blue-100 text-blue-800', 'sistema' => 'bg-gray-100 text-gray-700', 'datos' => 'bg-emerald-100 text-emerald-800'];
@endphp
<style>
    .actividad-panel {
        position: relative;
        z-index: 10;
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100,40,35,.12), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .actividad-filter-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }
    .actividad-filter-control,
    .actividad-select-trigger {
        box-sizing: border-box;
        width: 100%;
        min-height: 44px;
        border: 1px solid rgba(214,107,96,.38);
        border-radius: 8px;
        background: transparent !important;
        color: #241817;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }
    .actividad-filter-control { padding: 9px 12px; }
    .actividad-filter-control:focus,
    .actividad-select-trigger:focus-visible,
    .actividad-select-trigger[aria-expanded="true"] {
        border-color: #b52f25;
        outline: none;
        box-shadow: 0 0 0 3px rgba(181,47,37,.12) !important;
    }
    .actividad-select-control,
    .actividad-date-control {
        position: relative;
        z-index: 20;
        min-width: 0;
    }
    .actividad-select-control:has(.actividad-select-trigger[aria-expanded="true"]),
    .actividad-date-control:has(.actividad-select-trigger[aria-expanded="true"]) { z-index: 1000; }
    .actividad-select-control > select,
    .actividad-date-control > input[type="hidden"] {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        overflow: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }
    .actividad-select-trigger {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 9px 12px;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }
    .actividad-select-trigger span {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .actividad-select-trigger svg {
        width: 16px;
        height: 16px;
        flex: none;
        fill: none;
        stroke: #721d18;
        stroke-width: 2;
    }
    .actividad-select-menu,
    .actividad-date-menu {
        position: absolute;
        z-index: 9999;
        top: calc(100% + 8px);
        right: 0;
        width: 100%;
        min-width: 11rem;
        max-height: 280px;
        overflow-y: auto;
        padding: 6px;
        border: 1px solid rgba(192,106,96,.32);
        border-radius: 10px;
        background: rgba(255,250,248,.94);
        box-shadow: 0 14px 34px rgba(72,28,24,.22);
        -webkit-backdrop-filter: blur(18px) saturate(125%);
        backdrop-filter: blur(18px) saturate(125%);
    }
    .actividad-select-menu[hidden],
    .actividad-date-menu[hidden] { display: none; }
    .actividad-select-menu button {
        display: block;
        width: 100%;
        padding: 9px 10px;
        border: 0;
        border-radius: 7px;
        background: transparent;
        color: #241817;
        text-align: left;
        cursor: pointer;
    }
    .actividad-select-menu button:hover,
    .actividad-select-menu button[aria-selected="true"] {
        background: rgba(181,47,37,.16);
        color: #721d18;
        font-weight: 800;
    }
    .actividad-date-menu { width: 280px; max-height: none; overflow: visible; }
    .actividad-date-header,
    .actividad-date-weekdays,
    .actividad-date-grid { display: grid; }
    .actividad-date-header {
        grid-template-columns: 36px 1fr 36px;
        align-items: center;
        margin-bottom: 6px;
        text-align: center;
    }
    .actividad-date-header strong { text-transform: capitalize; }
    .actividad-date-header button,
    .actividad-date-grid button {
        border: 0;
        background: transparent;
        color: #241817;
        cursor: pointer;
    }
    .actividad-date-header button { height: 36px; color: #721d18; font-size: 20px; }
    .actividad-date-weekdays,
    .actividad-date-grid { grid-template-columns: repeat(7,1fr); }
    .actividad-date-weekdays span,
    .actividad-date-grid button { height: 34px; padding: 0; text-align: center; line-height: 34px; }
    .actividad-date-weekdays span { color: #8f241d; font-size: 11px; font-weight: 800; }
    .actividad-date-grid button { font-size: 13px; border-radius: 7px; }
    .actividad-date-grid button:hover { background: rgba(181,47,37,.16); }
    .actividad-date-grid button[aria-selected="true"] { background: #b52f25; color: #fff; }
    .actividad-date-grid button.actividad-date-outside { color: #9a8c88; }
    .actividad-detail-modal {
        position: fixed;
        inset: 0;
        z-index: 100;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        background: rgba(36,24,23,.58);
        backdrop-filter: blur(6px);
    }
    .actividad-detail-modal.is-open { display: flex; }
    .actividad-detail-panel {
        width: min(64rem, 100%);
        max-height: calc(100dvh - 2rem);
        overflow-y: auto;
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 16px;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 24px 70px rgba(36,24,23,.28), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .actividad-detail-actions { background: transparent; }
    .actividad-detail-panel #actividad-detail-content section {
        background: transparent !important;
        border: 0;
        box-shadow: none;
    }
    .actividad-detail-panel #actividad-detail-content table {
        width: 100%;
    }
    @media (max-width: 900px) { .actividad-filter-grid { grid-template-columns: repeat(2,minmax(0,1fr)); } }
    @media (max-width: 560px) { .actividad-filter-grid { grid-template-columns: 1fr; } }
</style>
<div class="space-y-6">
    <section class="actividad-panel p-5">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-gray-900">Registro de Actividad</h1>
            <p class="mt-1 text-sm text-gray-500">Quién hizo qué y cuándo en el sistema. Los registros son de solo lectura.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('actividad.exportar', ['formato' => 'csv'] + request()->query()) }}" class="rounded-md border border-[#b52f25] px-4 py-2 font-bold text-[#9f2f25]">Exportar Excel</a>
            <a href="{{ route('actividad.exportar', ['formato' => 'pdf'] + request()->query()) }}" class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white">Exportar PDF</a>
        </div>
    </header>

    @if($errors->any())
        <div class="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <form id="actividad-filtros" method="GET" action="{{ route('actividad.index') }}" class="actividad-filter-grid mt-5 border-t border-[#d9aaa3]/60 pt-5">
        <div class="actividad-select-control"><select name="categoria" class="actividad-filter-control" aria-label="Categoría"><option value="">Todas las categorías</option>@foreach($categorias as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['categoria'] ?? null) === $clave)>{{ $nombre }}</option>@endforeach</select></div>
        <div class="actividad-select-control"><select name="modelo" class="actividad-filter-control" aria-label="Módulo"><option value="">Todos los módulos</option>@foreach($modelos as $clave => $nombre)<option value="{{ $clave }}" @selected(($filtros['modelo'] ?? null) === $clave)>{{ $nombre }}</option>@endforeach</select></div>
        <div class="actividad-select-control"><select name="accion" class="actividad-filter-control" aria-label="Acción"><option value="">Todas las acciones</option>@foreach($acciones as $accion)<option value="{{ $accion }}" @selected(($filtros['accion'] ?? null) === $accion)>{{ $etiquetaAccion($accion) }}</option>@endforeach</select></div>
        <div class="actividad-select-control"><select name="usuario" class="actividad-filter-control" aria-label="Usuario"><option value="">Todos los usuarios</option>@foreach($usuarios as $usuario)<option value="{{ $usuario->id }}" @selected((string) ($filtros['usuario'] ?? '') === (string) $usuario->id)>{{ $usuario->name }}</option>@endforeach</select></div>
        <div class="actividad-select-control"><select name="resultado" class="actividad-filter-control" aria-label="Resultado"><option value="">Cualquier resultado</option><option value="exito" @selected(($filtros['resultado'] ?? null) === 'exito')>Éxito</option><option value="fallo" @selected(($filtros['resultado'] ?? null) === 'fallo')>Fallo</option></select></div>
        <div class="resmap-search-shell relative">
            <input type="number" min="1" name="registro" value="{{ $filtros['registro'] ?? '' }}" placeholder="ID de registro" class="actividad-filter-control" aria-label="ID de registro">
        </div>
        <input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="actividad-date-control actividad-filter-control" aria-label="Desde">
        <input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="actividad-date-control actividad-filter-control" aria-label="Hasta">
        <div class="flex gap-2 md:col-start-4">
            <button class="flex-1 rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white">Filtrar</button>
            <a href="{{ route('actividad.index') }}" class="rounded-md border px-4 py-2 font-bold text-gray-600">Limpiar</a>
        </div>
    </form>
    </section>

    <section class="resmap-table-shell overflow-x-auto rounded-lg shadow-sm">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-[#f7e8e6] text-xs uppercase text-[#8f241d]"><tr><th class="px-5 py-3">Fecha</th><th class="px-5 py-3">Usuario</th><th class="px-5 py-3">Categoría</th><th class="px-5 py-3">Módulo</th><th class="px-5 py-3">Descripción</th><th class="px-5 py-3">Resultado</th><th class="px-5 py-3"></th></tr></thead>
            <tbody class="divide-y">
                @forelse($registros as $registro)
                    <tr>
                        <td class="whitespace-nowrap px-5 py-3">{{ $registro->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3">{{ $registro->nombre_actor }}</td>
                        <td class="px-5 py-3"><span class="rounded-full px-2 py-1 text-xs font-bold {{ $colorCategoria[$registro->categoria] ?? $colorCategoria['sistema'] }}">{{ $registro->etiqueta_categoria }}</span></td>
                        <td class="px-5 py-3">{{ $registro->etiqueta_modelo }}</td>
                        <td class="px-5 py-3">{{ $registro->descripcion ?? $etiquetaAccion($registro->accion).' #'.($registro->modelo_id ?? '—') }}</td>
                        <td class="px-5 py-3 font-bold {{ $registro->resultado === 'fallo' ? 'text-red-700' : 'text-emerald-700' }}">{{ $registro->resultado === 'fallo' ? 'Fallo' : 'Éxito' }}</td>
                        <td class="px-5 py-3"><a href="{{ route('actividad.show', $registro) }}" data-actividad-detail="{{ route('actividad.show', $registro) }}" class="inline-flex rounded-md bg-[#b52f25] px-3 py-2 text-sm font-bold text-white shadow-sm hover:bg-[#8f241d]">Ver detalle</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">No hay actividad para los filtros seleccionados.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="inventario-pagination border-t border-[#ead8d5] p-5">
            @if($registros->total() > 0)
                <p class="inventario-resultados" role="status" aria-live="polite">
                    Mostrando <span>{{ $registros->firstItem() }}</span> a <span>{{ $registros->lastItem() }}</span>
                    de <span>{{ $registros->total() }}</span> registros
                </p>
            @else
                <p class="inventario-resultados">No se encontraron registros.</p>
            @endif
            {{ $registros->onEachSide(1)->links('vendor.pagination.report-sales') }}
        </div>
    </section>
</div>
<div id="actividad-detail-modal" class="actividad-detail-modal" role="dialog" aria-modal="true" aria-labelledby="actividad-detail-title" hidden>
    <div class="actividad-detail-panel">
        <header class="flex items-start justify-between gap-4 p-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#9f2f25]">Registro de actividad</p>
                <h2 id="actividad-detail-title" class="mt-1 text-2xl font-black text-gray-900">Detalle del evento</h2>
            </div>
            <button type="button" id="actividad-detail-close-icon" class="categorias-modal-close" aria-label="Cerrar detalle">&times;</button>
        </header>
        <div id="actividad-detail-content" class="p-5" aria-live="polite"><p class="text-sm text-gray-600">Cargando detalle...</p></div>
        <footer class="actividad-detail-actions flex justify-end border-t p-5">
            <button type="button" id="actividad-detail-close" class="rounded-md bg-[#b52f25] px-5 py-2.5 font-bold text-white shadow-sm hover:bg-[#8f241d]">Volver al registro</button>
        </footer>
    </div>
</div>
<script>
(() => {
    const form = document.getElementById('actividad-filtros');
    if (!form) return;

    let submitTimer = null;
    const submitFilters = () => form.requestSubmit();
    const closeMenus = except => {
        form.querySelectorAll('.actividad-select-trigger[aria-expanded="true"]').forEach(trigger => {
            if (trigger === except) return;
            trigger.setAttribute('aria-expanded', 'false');
            trigger.closest('.actividad-select-control')?.querySelector('.actividad-select-menu')?.setAttribute('hidden', '');
        });
        form.querySelectorAll('.actividad-date-control .actividad-select-trigger[aria-expanded="true"]').forEach(trigger => {
            if (trigger === except) return;
            trigger.setAttribute('aria-expanded', 'false');
            trigger.closest('.actividad-date-control')?.querySelector('.actividad-date-menu')?.setAttribute('hidden', '');
        });
    };

    form.querySelectorAll('select').forEach(select => {
        const control = document.createElement('div');
        control.className = 'actividad-select-control';
        select.before(control);
        control.appendChild(select);
        select.classList.add('actividad-filter-control');

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'actividad-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>';
        control.appendChild(trigger);

        const menu = document.createElement('div');
        menu.className = 'actividad-select-menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;
        control.appendChild(menu);

        const render = () => {
            trigger.querySelector('span').textContent = select.options[select.selectedIndex]?.textContent.trim() || 'Selecciona una opción';
            menu.replaceChildren();
            Array.from(select.options).forEach(option => {
                const item = document.createElement('button');
                item.type = 'button';
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(option.value === select.value));
                item.textContent = option.textContent;
                item.addEventListener('click', () => {
                    select.value = option.value;
                    render();
                    trigger.setAttribute('aria-expanded', 'false');
                    menu.hidden = true;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                });
                menu.appendChild(item);
            });
        };
        trigger.addEventListener('click', () => {
            const abierto = trigger.getAttribute('aria-expanded') === 'true';
            closeMenus(trigger);
            trigger.setAttribute('aria-expanded', String(!abierto));
            menu.hidden = abierto;
        });
        select.addEventListener('change', render);
        render();
    });

    const meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    const dias = ['Lu','Ma','Mi','Ju','Vi','Sa','Do'];
    const parsear = valor => {
        if (!valor) return null;
        const partes = valor.split('-').map(Number);
        return partes.length === 3 ? new Date(partes[0], partes[1] - 1, partes[2]) : null;
    };
    const iso = fecha => `${fecha.getFullYear()}-${String(fecha.getMonth()+1).padStart(2,'0')}-${String(fecha.getDate()).padStart(2,'0')}`;
    const visible = fecha => fecha ? `${String(fecha.getDate()).padStart(2,'0')}/${String(fecha.getMonth()+1).padStart(2,'0')}/${fecha.getFullYear()}` : 'dd-mm-aaaa';

    form.querySelectorAll('input[type="date"]').forEach(input => {
        const control = document.createElement('div');
        control.className = 'actividad-date-control';
        input.before(control);
        control.appendChild(input);
        input.type = 'hidden';

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'actividad-select-trigger';
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 2.5v3M15 2.5v3M2.5 7h15M4 4h12v13H4z"/></svg>';
        control.appendChild(trigger);

        const menu = document.createElement('div');
        menu.className = 'actividad-date-menu';
        menu.hidden = true;
        control.appendChild(menu);
        let mes = parsear(input.value) || new Date();
        mes = new Date(mes.getFullYear(), mes.getMonth(), 1);

        const render = () => {
            const year = mes.getFullYear();
            const month = mes.getMonth();
            const primer = new Date(year, month, 1);
            const inicio = new Date(year, month, 1 - ((primer.getDay()+6)%7));
            trigger.querySelector('span').textContent = visible(parsear(input.value));
            menu.innerHTML = `<div class="actividad-date-header"><button type="button" data-actividad-month="-1" aria-label="Mes anterior">‹</button><strong>${meses[month]} de ${year}</strong><button type="button" data-actividad-month="1" aria-label="Mes siguiente">›</button></div><div class="actividad-date-weekdays">${dias.map(dia => `<span>${dia}</span>`).join('')}</div><div class="actividad-date-grid"></div>`;
            const grid = menu.querySelector('.actividad-date-grid');
            for (let i=0;i<42;i++) {
                const fecha = new Date(inicio);
                fecha.setDate(inicio.getDate()+i);
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = fecha.getDate();
                boton.dataset.actividadDate = iso(fecha);
                boton.classList.toggle('actividad-date-outside', fecha.getMonth() !== month);
                boton.setAttribute('aria-selected', String(input.value === boton.dataset.actividadDate));
                boton.addEventListener('click', () => {
                    input.value = boton.dataset.actividadDate;
                    render();
                    trigger.setAttribute('aria-expanded','false');
                    menu.hidden = true;
                    input.dispatchEvent(new Event('change',{bubbles:true}));
                });
                grid.appendChild(boton);
            }
            menu.querySelectorAll('[data-actividad-month]').forEach(boton => boton.addEventListener('click', () => {
                mes = new Date(year, month + Number(boton.dataset.actividadMonth), 1);
                render();
            }));
        };
        trigger.addEventListener('click', () => {
            const abierto = trigger.getAttribute('aria-expanded') === 'true';
            closeMenus(trigger);
            trigger.setAttribute('aria-expanded', String(!abierto));
            menu.hidden = abierto;
            if (!abierto) render();
        });
        render();
    });

    form.querySelectorAll('select, input[type="hidden"][name="desde"], input[type="hidden"][name="hasta"]').forEach(control => {
        control.addEventListener('change', () => {
            window.clearTimeout(submitTimer);
            submitTimer = window.setTimeout(submitFilters, 80);
        });
    });
    form.querySelectorAll('input[type="number"]').forEach(control => {
        control.addEventListener('input', () => {
            window.clearTimeout(submitTimer);
            submitTimer = window.setTimeout(submitFilters, 400);
        });
    });
    document.addEventListener('click', event => {
        if (!event.target.closest('.actividad-select-control') && !event.target.closest('.actividad-date-control')) closeMenus();
    });
})();
</script>
<script>
(() => {
    const modal = document.getElementById('actividad-detail-modal');
    const content = document.getElementById('actividad-detail-content');
    const title = document.getElementById('actividad-detail-title');
    const close = () => {
        modal.classList.remove('is-open');
        modal.hidden = true;
        document.body.classList.remove('overflow-hidden');
    };

    document.getElementById('actividad-detail-close')?.addEventListener('click', close);
    document.getElementById('actividad-detail-close-icon')?.addEventListener('click', close);
    modal.addEventListener('click', event => {
        if (event.target === modal) close();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) close();
    });

    document.querySelectorAll('[data-actividad-detail]').forEach(link => {
        link.addEventListener('click', async event => {
            event.preventDefault();
            modal.hidden = false;
            modal.classList.add('is-open');
            document.body.classList.add('overflow-hidden');
            content.innerHTML = '<p class="text-sm text-gray-600">Cargando detalle...</p>';

            try {
                const response = await fetch(link.dataset.actividadDetail, { headers: { Accept: 'text/html' } });
                if (!response.ok) throw new Error('No se pudo cargar el detalle.');
                const html = await response.text();
                const page = new DOMParser().parseFromString(html, 'text/html');
                const detail = page.querySelector('main .mx-auto.max-w-5xl') || page.querySelector('main');
                if (!detail) throw new Error('No se encontró el detalle.');

                const heading = detail.querySelector('h1');
                if (heading) title.textContent = heading.textContent.trim();

                const panels = Array.from(detail.querySelectorAll('section'));
                const mainPanel = panels[0];
                if (!mainPanel) throw new Error('No se encontró el detalle.');

                content.replaceChildren();
                mainPanel.classList.add('actividad-detail-data');
                content.appendChild(mainPanel.cloneNode(true));

                const changes = panels[1]?.cloneNode(true);
                if (changes) content.appendChild(changes);
            } catch (error) {
                content.innerHTML = '<p class="text-sm text-red-700">No se pudo cargar el detalle.</p>';
            }
        });
    });
})();
</script>
@endsection

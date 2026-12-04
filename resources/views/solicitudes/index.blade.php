@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl">
    <style>
        .solicitudes-pagination {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: 1rem;
        }
        .solicitudes-pagination nav { grid-column: 2; grid-row: 1; justify-self: end; }
        .solicitudes-pagination nav p { display: none; }
        .solicitudes-pagination nav > div.hidden { justify-content: flex-end; }
        .solicitudes-pagination nav [aria-current="page"] > span,
        .solicitudes-pagination nav a,
        .solicitudes-pagination nav [aria-disabled="true"] > span {
            border-color: #d9aaa3;
            background: transparent !important;
            color: #8f241d;
        }
        .solicitudes-pagination nav [aria-current="page"] > span {
            border-color: #b52f25;
            background: #b52f25;
            color: #fff;
        }
        .solicitudes-pagination .report-sales-paginator-pages {
            display: flex;
            align-items: center;
            gap: .35rem;
        }
        .solicitudes-pagination .report-sales-page {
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
            -webkit-backdrop-filter: none;
            backdrop-filter: none;
        }
        .solicitudes-pagination .report-sales-page:not(.report-sales-page-disabled):not(.report-sales-page-current):hover {
            background: rgba(181, 47, 37, .18) !important;
        }
        .solicitudes-pagination .report-sales-page-current {
            border-color: #b52f25;
            background: #b52f25;
            color: #fff;
        }
        .solicitudes-pagination .report-sales-page-disabled {
            cursor: default;
            opacity: .72;
        }
        .solicitudes-resultados {
            grid-column: 1;
            grid-row: 1;
            justify-self: start;
            margin: 0;
            background: transparent;
            color: #493733;
            font-size: .875rem;
            font-weight: 600;
        }
        .solicitudes-resultados span {
            color: #8f241d;
            font-weight: 800;
            background: transparent;
        }
        .solicitudes-filtros-panel {
            position: relative;
            z-index: 10;
        }
        #filtros-solicitudes .solicitudes-select-trigger {
            min-height: 42px;
            border: 1px solid #d9aaa3;
            border-radius: 8px;
            background: transparent !important;
            color: #241817;
            box-shadow: none;
        }
        #filtros-solicitudes {
            position: relative;
            z-index: 100;
            overflow: visible;
            isolation: isolate;
        }
        #filtros-solicitudes .solicitudes-select-trigger:hover,
        #filtros-solicitudes .solicitudes-select-trigger:focus-visible,
        #filtros-solicitudes .solicitudes-custom-select:has(.solicitudes-select-trigger[aria-expanded="true"]) .solicitudes-select-trigger {
            border-color: #b52f25;
            outline: none;
            box-shadow: 0 0 0 3px rgba(181, 47, 37, .12);
        }
        .solicitudes-custom-select {
            position: relative;
            z-index: 20;
        }
        .solicitudes-custom-select:has(.solicitudes-select-trigger[aria-expanded="true"]) {
            z-index: 1000;
        }
        .solicitudes-native-select {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            overflow: hidden;
            opacity: 0;
            pointer-events: none;
        }
        .solicitudes-select-trigger {
            display: inline-flex;
            width: 100%;
            min-height: 42px;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 7px 10px;
            font: inherit;
            cursor: pointer;
        }
        .solicitudes-select-trigger span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .solicitudes-select-trigger svg {
            width: 16px;
            height: 16px;
            flex: none;
            fill: none;
            stroke: #721d18;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .solicitudes-select-menu {
            position: absolute;
            z-index: 9999;
            top: calc(100% + 8px);
            right: 0;
            width: 100%;
            min-width: 11rem;
            max-height: 260px;
            overflow-y: auto;
            padding: 6px;
            border: 1px solid rgba(192, 106, 96, .32);
            border-radius: 10px;
            background: rgba(255, 250, 248, .94);
            box-shadow: 0 14px 34px rgba(72, 28, 24, .22);
            -webkit-backdrop-filter: blur(18px) saturate(125%);
            backdrop-filter: blur(18px) saturate(125%);
        }
        .solicitudes-select-menu[hidden] { display: none; }
        .solicitudes-select-menu button {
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
        .solicitudes-select-menu button:hover,
        .solicitudes-select-menu button[aria-selected="true"] {
            background: rgba(181, 47, 37, .16);
            color: #721d18;
            font-weight: 800;
        }
        #tipo-control,
        #estado-control { min-width: 11rem; }
        #tipo-control { width: 14rem; }
        #estado-control { width: 16rem; }
        .solicitudes-date-control {
            position: relative;
            z-index: 20;
            width: 10.5rem;
        }
        .solicitudes-date-control:has(.solicitudes-date-trigger[aria-expanded="true"]) {
            z-index: 1000;
        }
        .solicitudes-date-trigger {
            display: inline-flex;
            width: 100%;
            min-height: 42px;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 7px 10px;
            border: 1px solid #d9aaa3;
            border-radius: 8px;
            background: transparent !important;
            color: #241817;
            font: inherit;
            cursor: pointer;
        }
        .solicitudes-date-trigger:hover,
        .solicitudes-date-trigger:focus-visible,
        .solicitudes-date-control:has(.solicitudes-date-trigger[aria-expanded="true"]) .solicitudes-date-trigger {
            border-color: #b52f25;
            outline: none;
            box-shadow: 0 0 0 3px rgba(181, 47, 37, .12);
        }
        .solicitudes-date-trigger svg {
            width: 16px;
            height: 16px;
            flex: none;
            fill: none;
            stroke: #721d18;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .solicitudes-date-calendar {
            position: absolute;
            z-index: 9999;
            top: calc(100% + 8px);
            left: 0;
            width: 280px;
            padding: 10px;
            border: 1px solid rgba(192, 106, 96, .32);
            border-radius: 10px;
            background: rgba(255, 250, 248, .94);
            box-shadow: 0 14px 34px rgba(72, 28, 24, .22);
            -webkit-backdrop-filter: blur(18px) saturate(125%);
            backdrop-filter: blur(18px) saturate(125%);
        }
        .solicitudes-date-calendar[hidden] { display: none; }
        .solicitudes-date-header,
        .solicitudes-date-weekdays,
        .solicitudes-date-grid {
            display: grid;
        }
        .solicitudes-date-header {
            grid-template-columns: 36px 1fr 36px;
            align-items: center;
            margin-bottom: 6px;
            text-align: center;
        }
        .solicitudes-date-header button,
        .solicitudes-date-grid button {
            border: 0;
            background: transparent;
            color: #241817;
            cursor: pointer;
        }
        .solicitudes-date-header button {
            height: 36px;
            border-radius: 7px;
            color: #721d18;
            font-size: 20px;
            font-weight: 800;
        }
        .solicitudes-date-header strong {
            color: #493733;
            text-transform: capitalize;
        }
        .solicitudes-date-weekdays,
        .solicitudes-date-grid {
            grid-template-columns: repeat(7, 1fr);
        }
        .solicitudes-date-weekdays span,
        .solicitudes-date-grid button {
            height: 34px;
            text-align: center;
        }
        .solicitudes-date-weekdays span {
            color: #8f241d;
            font-size: 11px;
            font-weight: 800;
            line-height: 34px;
        }
        .solicitudes-date-grid button {
            border-radius: 7px;
            font-size: 13px;
        }
        .solicitudes-date-grid button:hover {
            background: rgba(181, 47, 37, .16);
        }
        .solicitudes-date-grid button[aria-selected="true"] {
            background: #b52f25;
            color: #fff;
            font-weight: 800;
        }
        .solicitudes-date-grid button.solicitudes-date-outside {
            color: #9a8c88;
        }
        @media (max-width: 639px) {
            #tipo-control,
            #estado-control {
                width: 100%;
                min-width: 0;
            }
            .solicitudes-date-control {
                width: 100%;
            }
            .solicitudes-date-calendar {
                width: min(280px, calc(100vw - 32px));
            }
            .solicitudes-pagination {
                grid-template-columns: minmax(0, 1fr);
            }
            .solicitudes-pagination nav,
            .solicitudes-resultados {
                grid-column: 1;
                justify-self: center;
            }
            .solicitudes-pagination nav { grid-row: 1; }
            .solicitudes-resultados {
                grid-row: 2;
                text-align: center;
            }
        }
    </style>
    <section class="solicitudes-filtros-panel resmap-glass mb-6 rounded-xl border p-6 shadow-sm">
        <h1 class="mt-1 text-3xl font-black text-gray-900">Cotizaciones / Servicios</h1>
        <form id="filtros-solicitudes" method="GET" class="mt-5 flex flex-wrap items-end gap-3 border-t border-[#d9aaa3]/60 pt-5">
        <div id="tipo-control" class="solicitudes-custom-select">
            <label for="tipo" class="solicitudes-select-label block text-xs font-bold text-gray-600">Tipo</label>
            <select id="tipo" name="tipo" class="solicitudes-native-select">
                <option value="">Cotizaciones y servicios</option>
                <option value="cotizaciones" @selected(request('tipo') === 'cotizaciones')>Solo cotizaciones</option>
                <option value="servicios" @selected(request('tipo') === 'servicios')>Solo servicios</option>
            </select>
            <button type="button" class="solicitudes-select-trigger mt-1" data-solicitudes-select="tipo" aria-haspopup="listbox" aria-expanded="false">
                <span>{{ request('tipo') === 'cotizaciones' ? 'Solo cotizaciones' : (request('tipo') === 'servicios' ? 'Solo servicios' : 'Cotizaciones y servicios') }}</span>
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
            </button>
            <div class="solicitudes-select-menu" role="listbox" aria-label="Tipo" hidden>
                <button type="button" role="option" data-value="" aria-selected="{{ ! request('tipo') ? 'true' : 'false' }}">Cotizaciones y servicios</button>
                <button type="button" role="option" data-value="cotizaciones" aria-selected="{{ request('tipo') === 'cotizaciones' ? 'true' : 'false' }}">Solo cotizaciones</button>
                <button type="button" role="option" data-value="servicios" aria-selected="{{ request('tipo') === 'servicios' ? 'true' : 'false' }}">Solo servicios</button>
            </div>
        </div>
        <div id="estado-control" class="solicitudes-custom-select">
            <label for="estado" class="solicitudes-select-label block text-xs font-bold text-gray-600">Etapa comercial</label>
            <select id="estado" name="estado" class="solicitudes-native-select">
                <option value="">Todas</option>
                @foreach([
                    'pendiente_comercial' => 'Pendiente del equipo comercial',
                    'esperando_cliente' => 'Esperando al cliente',
                    'cambios_solicitados' => 'Cambios solicitados',
                    'aceptada' => 'Cotización aceptada',
                    'pendiente_pago' => 'Pago pendiente (todas)',
                    'completada_pendiente_pago' => 'Venta completada · pago pendiente',
                    'completada' => 'Venta completada',
                    'cerrada' => 'Proceso cerrado',
                ] as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(request('estado') === $valor)>{{ $etiqueta }}</option>
                @endforeach
            </select>
            <button type="button" class="solicitudes-select-trigger mt-1" data-solicitudes-select="estado" aria-haspopup="listbox" aria-expanded="false">
                <span>{{ match(request('estado')) {
                    'pendiente_comercial' => 'Pendiente del equipo comercial',
                    'esperando_cliente' => 'Esperando al cliente',
                    'cambios_solicitados' => 'Cambios solicitados',
                    'aceptada' => 'Cotización aceptada',
                    'pendiente_pago' => 'Pago pendiente (todas)',
                    'completada_pendiente_pago' => 'Venta completada · pago pendiente',
                    'completada' => 'Venta completada',
                    'cerrada' => 'Proceso cerrado',
                    default => 'Todas',
                } }}</span>
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
            </button>
            <div class="solicitudes-select-menu" role="listbox" aria-label="Etapa comercial" hidden>
                <button type="button" role="option" data-value="" aria-selected="{{ ! request('estado') ? 'true' : 'false' }}">Todas</button>
                @foreach([
                    'pendiente_comercial' => 'Pendiente del equipo comercial',
                    'esperando_cliente' => 'Esperando al cliente',
                    'cambios_solicitados' => 'Cambios solicitados',
                    'aceptada' => 'Cotización aceptada',
                    'pendiente_pago' => 'Pago pendiente (todas)',
                    'completada_pendiente_pago' => 'Venta completada · pago pendiente',
                    'completada' => 'Venta completada',
                    'cerrada' => 'Proceso cerrado',
                ] as $valor => $etiqueta)
                    <button type="button" role="option" data-value="{{ $valor }}" aria-selected="{{ request('estado') === $valor ? 'true' : 'false' }}">{{ $etiqueta }}</button>
                @endforeach
            </div>
        </div>
        <div class="solicitudes-date-control">
            <label class="block text-xs font-bold text-gray-600">Desde</label>
            <button type="button" class="solicitudes-date-trigger mt-1" data-date-input="desde" aria-haspopup="dialog" aria-expanded="false">
                <span>{{ request('desde') ? \Carbon\Carbon::parse(request('desde'))->format('d/m/Y') : 'dd-mm-aaaa' }}</span>
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 2.5v3M15 2.5v3M2.5 7h15M4 4h12v13H4z"/></svg>
            </button>
            <input id="desde" type="hidden" name="desde" value="{{ request('desde') }}">
            <div class="solicitudes-date-calendar" role="dialog" aria-label="Seleccionar fecha desde" hidden></div>
        </div>
        <div class="solicitudes-date-control">
            <label class="block text-xs font-bold text-gray-600">Hasta</label>
            <button type="button" class="solicitudes-date-trigger mt-1" data-date-input="hasta" aria-haspopup="dialog" aria-expanded="false">
                <span>{{ request('hasta') ? \Carbon\Carbon::parse(request('hasta'))->format('d/m/Y') : 'dd-mm-aaaa' }}</span>
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 2.5v3M15 2.5v3M2.5 7h15M4 4h12v13H4z"/></svg>
            </button>
            <input id="hasta" type="hidden" name="hasta" value="{{ request('hasta') }}">
            <div class="solicitudes-date-calendar" role="dialog" aria-label="Seleccionar fecha hasta" hidden></div>
        </div>
        <button type="submit" class="rounded-md bg-[#b52f25] px-4 py-2 font-bold text-white">Filtrar</button>
        </form>
    </section>
    <div class="space-y-4">
        @forelse($solicitudes as $solicitud)
            @php($esPendiente = $solicitud->tipo_solicitud === 'servicio'
                ? ! in_array($solicitud->estado, ['Finalizado y pagado', 'Finalizado pendiente de pago', 'Entregado y completado', 'Rechazado'], true)
                : ! in_array($solicitud->estado_comercial['estado'], ['cerrada', 'completada'], true))
            @php($esRechazada = $solicitud->estado === 'Rechazado' || in_array($solicitud->cotizacion?->estado, ['rechazada', 'cancelada'], true))
            <article class="resmap-glass rounded-xl border p-6 shadow-sm">
                <div class="flex flex-col justify-between gap-4 md:flex-row md:items-start">
                    <div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="text-lg font-black">
                                {{ $solicitud->tipo_solicitud === 'servicio' ? 'Servicio' : 'Cotización' }} #{{ $solicitud->id_solicitud }}
                            </h2>
                            <span class="rounded-full {{ $esRechazada ? 'bg-red-100 text-red-800' : ($esPendiente ? 'bg-amber-200 text-amber-900' : 'bg-green-100 text-green-800') }} px-3 py-1 text-xs font-bold">
                                {{ $solicitud->estado_comercial['titulo'] }}
                            </span>
                        </div>
                        <p class="mt-2 text-sm text-gray-600">{{ $solicitud->cliente_snapshot->nombre }} · {{ $solicitud->cliente_snapshot->rut_formateado }} · {{ $solicitud->cliente_snapshot->correo ?: 'Sin correo' }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ $solicitud->fecha->format('d/m/Y H:i') }}</p>
                    </div>
                    <div class="flex flex-col gap-2">
                        <a href="{{ route('solicitudes.show', $solicitud->id_solicitud) }}" class="rounded-md bg-[#b52f25] px-4 py-2 text-center text-sm font-bold text-white">Abrir detalle</a>
                        @if($solicitud->tipo_solicitud !== 'servicio')
                            <a href="{{ route('solicitudes.seguimiento', $solicitud->id_solicitud) }}" class="rounded-md border border-[#b52f25] px-4 py-2 text-center text-sm font-bold text-[#b52f25] hover:bg-[#fff1ef]">Ver seguimiento completo</a>
                        @endif
                    </div>
                </div>
                <p class="mt-4 border-t border-current/10 pt-4 text-sm {{ $esRechazada ? 'text-red-800' : ($esPendiente ? 'text-amber-900' : 'text-gray-600') }}">{{ $solicitud->estado_comercial['detalle'] }}</p>
                <p class="mt-2 text-xs text-gray-600">
                    {{ $solicitud->tipo_solicitud === 'servicio' ? 'Servicio de '.$solicitud->tipo_servicio : count($solicitud->detalles_productos).' producto(s) solicitados' }}
                </p>
            </article>
        @empty
            <div class="resmap-glass rounded-xl border p-8 text-center text-gray-500">No hay cotizaciones o servicios recibidos para estos filtros.</div>
        @endforelse
    </div>
    <div class="solicitudes-pagination mt-6">
        @if($solicitudes->total() > 0)
            <p class="solicitudes-resultados" role="status" aria-live="polite">
                Mostrando <span>{{ $solicitudes->firstItem() }}</span> a <span>{{ $solicitudes->lastItem() }}</span>
                de <span>{{ $solicitudes->total() }}</span> resultados
            </p>
        @else
            <p class="solicitudes-resultados">No se encontraron resultados.</p>
        @endif
        {{ $solicitudes->onEachSide(1)->links('vendor.pagination.report-sales') }}
    </div>
</div>
<script>
    const filtrosSolicitudes = document.getElementById('filtros-solicitudes');

    document.querySelectorAll('.solicitudes-custom-select').forEach(control => {
        const trigger = control.querySelector('.solicitudes-select-trigger');
        const menu = control.querySelector('.solicitudes-select-menu');
        if (!trigger || !menu) return;

        const etiqueta = control.querySelector('.solicitudes-select-label');
        etiqueta?.addEventListener('click', event => {
            event.preventDefault();
            trigger.click();
        });

        trigger.addEventListener('click', () => {
            const abierto = trigger.getAttribute('aria-expanded') === 'true';
            document.querySelectorAll('.solicitudes-select-trigger[aria-expanded="true"]').forEach(other => {
                if (other !== trigger) {
                    other.setAttribute('aria-expanded', 'false');
                    other.closest('.solicitudes-custom-select')?.querySelector('.solicitudes-select-menu')?.setAttribute('hidden', '');
                }
            });
            trigger.setAttribute('aria-expanded', abierto ? 'false' : 'true');
            menu.toggleAttribute('hidden', abierto);
        });

        menu.querySelectorAll('[role="option"]').forEach(option => {
            option.addEventListener('click', () => {
                const select = document.getElementById(trigger.dataset.solicitudesSelect);
                if (!select) return;

                select.value = option.dataset.value;
                trigger.querySelector('span').textContent = option.textContent;
                menu.querySelectorAll('[role="option"]').forEach(item => item.setAttribute('aria-selected', 'false'));
                option.setAttribute('aria-selected', 'true');
                trigger.setAttribute('aria-expanded', 'false');
                menu.setAttribute('hidden', '');
                select.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('.solicitudes-custom-select')) {
            document.querySelectorAll('.solicitudes-select-trigger[aria-expanded="true"]').forEach(trigger => {
                trigger.setAttribute('aria-expanded', 'false');
                trigger.closest('.solicitudes-custom-select')?.querySelector('.solicitudes-select-menu')?.setAttribute('hidden', '');
            });
        }
        if (!event.target.closest('.solicitudes-date-control')) {
            document.querySelectorAll('.solicitudes-date-trigger[aria-expanded="true"]').forEach(trigger => {
                trigger.setAttribute('aria-expanded', 'false');
                trigger.closest('.solicitudes-date-control')?.querySelector('.solicitudes-date-calendar')?.setAttribute('hidden', '');
            });
        }
    });

    const nombresMeses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    const nombresDias = ['Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa', 'Do'];

    document.querySelectorAll('.solicitudes-date-control').forEach(control => {
        const trigger = control.querySelector('.solicitudes-date-trigger');
        const calendar = control.querySelector('.solicitudes-date-calendar');
        if (!trigger || !calendar) return;

        const inputId = trigger.dataset.dateInput;
        const hiddenInput = document.getElementById(inputId);
        if (!hiddenInput) return;

        const parsearFecha = valor => {
            if (!valor) return null;
            const partes = valor.split('-').map(Number);
            return partes.length === 3 ? new Date(partes[0], partes[1] - 1, partes[2]) : null;
        };
        const fechaSeleccionada = parsearFecha(hiddenInput.value);
        let mesVisible = fechaSeleccionada ? new Date(fechaSeleccionada.getFullYear(), fechaSeleccionada.getMonth(), 1) : new Date();

        const formatoIso = fecha => {
            const year = fecha.getFullYear();
            const month = String(fecha.getMonth() + 1).padStart(2, '0');
            const day = String(fecha.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };

        const formatoVisible = fecha => {
            const day = String(fecha.getDate()).padStart(2, '0');
            const month = String(fecha.getMonth() + 1).padStart(2, '0');
            return `${day}/${month}/${fecha.getFullYear()}`;
        };

        const renderizar = () => {
            const year = mesVisible.getFullYear();
            const month = mesVisible.getMonth();
            const primerDia = new Date(year, month, 1);
            const inicioSemana = (primerDia.getDay() + 6) % 7;
            const inicio = new Date(year, month, 1 - inicioSemana);

            calendar.innerHTML = `
                <div class="solicitudes-date-header">
                    <button type="button" data-calendar-action="previous" aria-label="Mes anterior">‹</button>
                    <strong>${nombresMeses[month]} de ${year}</strong>
                    <button type="button" data-calendar-action="next" aria-label="Mes siguiente">›</button>
                </div>
                <div class="solicitudes-date-weekdays">${nombresDias.map(dia => `<span>${dia}</span>`).join('')}</div>
                <div class="solicitudes-date-grid"></div>
            `;

            const grid = calendar.querySelector('.solicitudes-date-grid');
            for (let indice = 0; indice < 42; indice += 1) {
                const fecha = new Date(inicio);
                fecha.setDate(inicio.getDate() + indice);
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = String(fecha.getDate());
                boton.dataset.date = formatoIso(fecha);
                boton.classList.toggle('solicitudes-date-outside', fecha.getMonth() !== month);
                boton.setAttribute('aria-selected', hiddenInput.value === formatoIso(fecha) ? 'true' : 'false');
                grid.appendChild(boton);
            }

            calendar.querySelector('[data-calendar-action="previous"]').addEventListener('click', () => {
                mesVisible = new Date(year, month - 1, 1);
                renderizar();
            });
            calendar.querySelector('[data-calendar-action="next"]').addEventListener('click', () => {
                mesVisible = new Date(year, month + 1, 1);
                renderizar();
            });
            grid.querySelectorAll('[data-date]').forEach(boton => {
                boton.addEventListener('click', () => {
                    hiddenInput.value = boton.dataset.date;
                    trigger.querySelector('span').textContent = formatoVisible(parsearFecha(boton.dataset.date));
                    trigger.setAttribute('aria-expanded', 'false');
                    calendar.setAttribute('hidden', '');
                    hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
        };

        trigger.addEventListener('click', () => {
            const abierto = trigger.getAttribute('aria-expanded') === 'true';
            document.querySelectorAll('.solicitudes-date-trigger[aria-expanded="true"]').forEach(other => {
                if (other !== trigger) {
                    other.setAttribute('aria-expanded', 'false');
                    other.closest('.solicitudes-date-control')?.querySelector('.solicitudes-date-calendar')?.setAttribute('hidden', '');
                }
            });
            trigger.setAttribute('aria-expanded', abierto ? 'false' : 'true');
            calendar.toggleAttribute('hidden', abierto);
            if (!abierto) renderizar();
        });
    });

    filtrosSolicitudes?.querySelectorAll('select, input[type="hidden"]').forEach(campo => {
        campo.addEventListener('change', () => filtrosSolicitudes.requestSubmit());
    });
</script>
@endsection

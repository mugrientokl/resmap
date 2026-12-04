@extends('layouts.app')

@section('content')
    <style>
        #catalogo-destacado {
            width: 100%;
            max-width: none !important;
            margin-left: 0;
            margin-right: 0;
            padding-left: 0;
            padding-right: 0;
        }
        .home-section-gutter {
            padding-left: var(--content-gutter);
            padding-right: var(--content-gutter);
        }
        .home-banner-frame,
        .home-service-frame {
            position: relative;
            overflow: hidden;
        }
        body.floating-public-navigation.homepage .home-banner {
            display: flow-root;
            padding-top: 0;
        }
        body.floating-public-navigation.homepage .home-banner-frame {
            margin-top: calc(-1 * clamp(.5rem, 2vw, 1.5rem));
        }
        @media (max-width: 1023px) {
            body.floating-public-navigation.homepage .home-banner {
                padding-top: clamp(0px, 5.75rem - 14vw, 3rem);
                background: #0b0f0b;
            }
            body.floating-public-navigation.homepage .home-banner-frame {
                margin-top: 0;
            }
        }
        @media (min-width: 1024px) {
            body.floating-public-navigation.homepage .home-banner-frame {
                margin-top: calc(-1 * clamp(0px, 14vw - clamp(.75rem, 1.4vw, 1.5rem) - clamp(6rem, 8vw, 8rem) - 1rem, 12rem));
            }
        }
        .home-promo-action {
            position: absolute;
            top: 0;
            bottom: 0;
            width: 50%;
            font-size: clamp(.75rem, 1.1vw, 1.125rem);
            line-height: 1.15;
            color: white;
            font-weight: 700;
        }
        .home-promo-action span {
            position: absolute;
            top: min(75%, calc(100% - 3rem));
            transform: translateX(-50%);
            white-space: nowrap;
            text-shadow: 0 1px 5px #000;
            transition: transform .2s ease;
        }
        .home-promo-action--catalog { right: 0; }
        .home-promo-action--service { left: 0; width: 100%; }
        .home-promo-action--catalog span { left: 64%; }
        .home-promo-action--catalog:hover span,
        .home-promo-action--catalog:focus-visible span {
            transform: translateX(-50%) scale(1.2);
        }
        .home-promo-action:focus-visible,
        .home-service-card:focus-visible {
            outline: 2px solid white;
            outline-offset: -3px;
        }
        .home-service-cards {
            position: absolute;
            inset: 0 0 0 50%;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            align-content: start;
            gap: clamp(.4rem, 1vw, 1rem);
            padding: clamp(.5rem, 1.5vw, 1.5rem);
            padding-top: clamp(1.5rem, 7vw, 6rem);
            pointer-events: none;
        }
        body.estilo-moderno .home-services-section {
            margin-top: -1px;
        }
        .home-service-card {
            position: relative;
            display: flex;
            flex-direction: column;
            gap: .75rem;
            padding: clamp(.7rem, 1.3vw, 1.25rem);
            border: 1px solid rgba(255, 255, 255, .45);
            border-radius: 1rem;
            background: rgba(25, 25, 25, .48);
            -webkit-backdrop-filter: blur(16px);
            backdrop-filter: blur(16px);
            color: white;
            pointer-events: auto;
            text-shadow: 0 1px 4px rgba(0, 0, 0, .8);
            transition: transform .24s ease, background-color .24s ease, box-shadow .24s ease;
        }
        .home-service-card:hover,
        .home-service-card:focus-visible {
            background: rgba(143, 36, 29, .75);
            box-shadow: 0 10px 24px rgba(0, 0, 0, .3);
            transform: translateY(-.25rem);
        }
        .home-service-card svg {
            width: 2rem;
            height: 2rem;
        }
        .home-service-card strong { font-size: clamp(.9rem, 1.3vw, 1.25rem); }
        .home-service-card p { font-size: clamp(.75rem, .95vw, .95rem); line-height: 1.45; }
        @media (max-width: 767px) {
            .home-service-cards {
                grid-template-columns: 1fr;
                align-content: center;
                gap: .25rem;
                padding: .3rem;
            }
            .home-service-card {
                top: -.25rem;
                min-height: 2.75rem;
                flex-direction: row;
                align-items: center;
                gap: .4rem;
                padding: .3rem .5rem;
                border-radius: .6rem;
            }
            .home-service-card svg { width: 1.25rem; height: 1.25rem; flex: none; }
            .home-service-card p { display: none; }
        }
        .offer-heading-panel {
            border: 1px solid rgba(192, 106, 96, .22);
            background: rgba(255, 255, 255, .58);
            -webkit-backdrop-filter: blur(16px) saturate(125%);
            backdrop-filter: blur(16px) saturate(125%);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .82);
        }
        .offer-heading-panel {
            max-width: 48rem;
            border-radius: 1.25rem;
            padding: 1.25rem;
        }
        #ofertas-track {
            max-width: 100%;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        #ofertas-track::-webkit-scrollbar {
            display: none;
        }
        .offer-track-item {
            flex: 0 0 min(23rem, 85%);
            max-width: 23rem;
        }
        .home-categories {
            background: var(--resmap-glass-background);
            -webkit-backdrop-filter: var(--resmap-glass-backdrop);
            backdrop-filter: var(--resmap-glass-backdrop);
        }
        .home-category-image {
            width: 100%;
            height: 11rem;
            object-fit: contain;
        }
        .home-category:focus-visible {
            background: rgba(181, 47, 37, .1);
            box-shadow: 0 8px 20px rgba(100, 40, 35, .18);
            transform: translateY(-.25rem);
        }
        @media (hover: hover) {
            .home-category:hover {
                background: rgba(181, 47, 37, .1);
                box-shadow: 0 8px 20px rgba(100, 40, 35, .18);
                transform: translateY(-.25rem);
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .home-category,
            .home-service-card,
            .home-promo-action span {
                transition: none;
            }
            .home-category:hover,
            .home-category:focus-visible,
            .home-service-card:hover,
            .home-service-card:focus-visible {
                transform: none;
            }
        }
        @media (max-width: 639px) {
            .offer-heading-panel {
                padding: 1rem;
            }
            .offer-heading-panel h2 {
                font-size: 2.25rem;
                line-height: 1.05;
                overflow-wrap: anywhere;
            }
            .offer-track-item {
                flex-basis: 78%;
                max-width: 78%;
            }
        }

    </style>
    <div class="-mt-6">
        <section class="home-banner pt-32 sm:pt-36" aria-label="Repuestos eléctricos">
            <h1 class="sr-only">Repuestos eléctricos para maquinaria pesada, camiones y vehículos</h1>
            <div class="home-banner-frame">
                <img src="{{ asset('images/banner-principal-repuestos.png') }}" alt="Repuestos eléctricos para maquinaria pesada, camiones y vehículos" width="1536" height="768" fetchpriority="high" class="h-auto w-full">
                <a href="{{ route('catalogo.index') }}" class="home-promo-action home-promo-action--catalog"><span>Ver catálogo</span></a>
            </div>
        </section>

        <section id="catalogo-destacado">
            @if($productosOferta->isNotEmpty())
            <section class="home-section-gutter border-y border-[#e8c8c3] py-10" aria-labelledby="ofertas-title">
                <div>
                    <div class="offer-heading-panel">
                        <p class="text-base font-bold uppercase tracking-[.2em] text-[#8f241d]">Aprovecha antes que termine</p>
                        <h2 id="ofertas-title" class="mt-3 text-4xl font-black tracking-tight text-[#241817] sm:text-5xl">Ofertas destacadas</h2>
                        <p class="mt-3 max-w-xl text-lg font-medium leading-7 text-[#241817] sm:text-xl sm:leading-8">Precios especiales seleccionados por nuestro equipo.</p>
                    </div>
                </div>
                    <div class="relative mt-8">
                        <button type="button" id="ofertas-prev" class="absolute left-0 top-1/2 z-10 hidden -translate-x-1/2 -translate-y-1/2 rounded-full bg-white px-3 py-2 shadow md:inline-flex" aria-label="Oferta anterior">←</button>
                        <div id="ofertas-track" class="flex snap-x snap-mandatory gap-5 overflow-x-auto pb-4">
                        @foreach($productosOferta as $producto)
                            <div class="offer-track-item snap-start">
                            @include('catalogo.tarjeta', ['producto' => $producto])
                            </div>
                        @endforeach
                        </div>
                        <button type="button" id="ofertas-next" class="absolute right-0 top-1/2 z-10 hidden translate-x-1/2 -translate-y-1/2 rounded-full bg-white px-3 py-2 shadow md:inline-flex" aria-label="Oferta siguiente">→</button>
                    </div>
                    <script>
                        const ofertasTrack = document.getElementById('ofertas-track');
                        if (ofertasTrack) {
                            const ofertasItems = Array.from(ofertasTrack.querySelectorAll('.offer-track-item'));

                            if (ofertasItems.length > 1) {
                                const clonesAlInicio = ofertasItems.map((item) => item.cloneNode(true));
                                const clonesAlFinal = ofertasItems.map((item) => item.cloneNode(true));

                                clonesAlInicio.slice().reverse().forEach((item) => {
                                    item.setAttribute('aria-hidden', 'true');
                                    item.querySelectorAll('[id]').forEach((elemento) => elemento.removeAttribute('id'));
                                    item.querySelectorAll('button').forEach((elemento) => elemento.disabled = true);
                                    ofertasTrack.prepend(item);
                                });
                                clonesAlFinal.forEach((item) => {
                                    item.setAttribute('aria-hidden', 'true');
                                    item.querySelectorAll('[id]').forEach((elemento) => elemento.removeAttribute('id'));
                                    item.querySelectorAll('button').forEach((elemento) => elemento.disabled = true);
                                    ofertasTrack.append(item);
                                });

                                const todosLosItems = () => Array.from(ofertasTrack.querySelectorAll('.offer-track-item'));
                                const posicionInicioOriginal = () => {
                                    const items = todosLosItems();
                                    return items[ofertasItems.length].offsetLeft - ofertasTrack.offsetLeft;
                                };
                                const posicionFinOriginal = () => {
                                    const items = todosLosItems();
                                    return items[ofertasItems.length * 2 - 1].offsetLeft
                                        - ofertasTrack.offsetLeft
                                        + items[ofertasItems.length * 2 - 1].offsetWidth;
                                };
                                const desplazamientoItem = () => {
                                    const primerItem = todosLosItems()[ofertasItems.length];
                                    return primerItem ? primerItem.offsetWidth + 20 : ofertasTrack.clientWidth * 0.8;
                                };

                                requestAnimationFrame(() => {
                                    ofertasTrack.scrollLeft = posicionInicioOriginal();
                                });

                                let reposicionando = false;
                                const normalizarPosicion = () => {
                                    if (reposicionando) {
                                        return;
                                    }

                                    const inicio = posicionInicioOriginal();
                                    const fin = posicionFinOriginal();
                                    if (ofertasTrack.scrollLeft < inicio - desplazamientoItem()) {
                                        reposicionando = true;
                                        ofertasTrack.scrollLeft = fin - desplazamientoItem();
                                        requestAnimationFrame(() => { reposicionando = false; });
                                    } else if (ofertasTrack.scrollLeft >= fin) {
                                        reposicionando = true;
                                        ofertasTrack.scrollLeft = inicio;
                                        requestAnimationFrame(() => { reposicionando = false; });
                                    }
                                };

                                const mover = (direccion) => {
                                    ofertasTrack.scrollBy({
                                        left: direccion * desplazamientoItem(),
                                        behavior: 'smooth',
                                    });
                                    window.setTimeout(normalizarPosicion, 450);
                                };

                                document.getElementById('ofertas-prev')?.addEventListener('click', () => mover(-1));
                                document.getElementById('ofertas-next')?.addEventListener('click', () => mover(1));
                                ofertasTrack.addEventListener('scroll', normalizarPosicion, { passive: true });

                                let temporizadorAutomatico = window.setInterval(() => mover(1), 5000);
                                ofertasTrack.addEventListener('pointerenter', () => window.clearInterval(temporizadorAutomatico));
                                ofertasTrack.addEventListener('pointerleave', () => {
                                    temporizadorAutomatico = window.setInterval(() => mover(1), 5000);
                                });
                            }
                        }
                    </script>
                <div class="mt-8 text-center">
                    <a href="{{ route('catalogo.index', ['tipo_precio' => 'oferta']) }}" class="inline-flex min-h-14 items-center justify-center rounded-xl bg-[#b52f25] px-8 py-3 text-lg font-bold text-white shadow-lg transition hover:bg-[#8f241d]">Ver todas las ofertas <span class="ml-3" aria-hidden="true">→</span></a>
                </div>
            </section>
            @endif
            <section class="home-categories home-section-gutter py-10" aria-labelledby="categorias-title">
                <h2 id="categorias-title" class="text-3xl font-black tracking-tight text-[#241817] sm:text-4xl">Cotiza nuestro productos</h2>
                <div class="mt-8 grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-5">
                    @forelse($categorias as $categoria)
                        <a href="{{ route('catalogo.index', ['categoria' => $categoria->id_categoria]) }}" class="home-category flex min-w-0 flex-col items-center gap-4 rounded-xl p-3 text-center font-bold text-[#241817] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f241d]">
                            <img src="{{ asset('images/categoria-'.$categoria->clave_destacada.'.png') }}" alt="" class="home-category-image" loading="lazy">
                            <span>{{ $categoria->nombre_categoria }}</span>
                        </a>
                    @empty
                        <p class="col-span-full text-[#65504c]">No hay categorías destacadas disponibles.</p>
                    @endforelse
                </div>
                <div class="mt-8 text-center">
                    <a href="{{ route('catalogo.index') }}#catalogo-filtros" class="inline-flex min-h-14 items-center justify-center rounded-xl bg-[#b52f25] px-8 py-3 text-lg font-bold text-white shadow-lg transition hover:bg-[#8f241d]">Ver todas las categorías <span class="ml-3" aria-hidden="true">→</span></a>
                </div>
            </section>
        </section>
        <section aria-label="Servicios en terreno" class="home-services-section">
            <h2 class="sr-only">Servicios en terreno de mantención, reparación y soldadura</h2>
            <div class="home-service-frame">
                <img src="{{ asset('images/banner-servicios-seccion.png') }}" alt="Servicios en terreno de mantención, reparación y soldadura" width="1536" height="768" loading="lazy" class="h-auto w-full">
                <a href="{{ route('servicios.index') }}" data-open-servicio class="home-promo-action home-promo-action--service" aria-label="Solicitar servicio"></a>
                <div class="home-service-cards" aria-label="Tipos de servicio">
                    @foreach([
                        ['Mantención', 'Prevención e inspección para mantener tu equipo operativo.', 'M12 8v4l2.5 1.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM7 3h10v4H7z'],
                        ['Reparación', 'Diagnóstico y corrección de averías mecánicas o técnicas.', 'M14.7 6.3a4 4 0 0 0-5 5L4 17l3 3 5.7-5.7a4 4 0 0 0 5-5l-3 3-3-3 3-3Z'],
                        ['Soldadura', 'Refuerzo y reparación de estructuras y piezas metálicas.', 'm14 3-7 9h5l-2 9 7-10h-5l2-8Z'],
                    ] as [$tipo, $descripcion, $icono])
                        <a href="{{ route('servicios.index', ['tipo_servicio' => $tipo]) }}" data-open-servicio data-tipo-servicio="{{ $tipo }}" class="home-service-card">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icono }}"/></svg>
                            <strong>{{ $tipo }}</strong>
                            <p>{{ $descripcion }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    @include('catalogo.seleccion')
@endsection

<!DOCTYPE html>
@php($isHome = request()->routeIs('home'))
@php($isStaff = auth()->check() && in_array(auth()->user()->rol, ['Administrador', 'Vendedor'], true))
@php($floatingPublicNavigation = ! $isStaff && request()->routeIs('home', 'catalogo.index'))
<html lang="es" @if($isStaff) style="font-size: {{ $resmapFontSizePx }}px" @endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RESMAP - Sistema de Gestión</title>
    @vite('resources/css/app.css')
    <script src="{{ asset('js/select-menu.js') }}"></script>
    <script defer src="{{ asset('js/notifications.js') }}"></script>
    <script defer src="{{ asset('js/submission-loading.js') }}"></script>
    <script>window.resmapFormSaveSucceeded = @json(session()->has('success') || session()->has('status') || session()->has('warning') || session()->has('rejected'));</script>
    <script defer src="{{ asset('js/unsaved-changes.js') }}"></script>
    <style>
        [x-cloak] { display: none !important; }

        #servicio-modal .servicio-select-control:has(select[data-zona-bloqueada="true"]) > .servicio-select-trigger,
        #solicitud-modal .solicitud-select-control:has(select[data-zona-bloqueada="true"]) > .solicitud-select-trigger,
        .pos-custom-select:has(select[data-zona-bloqueada="true"]) > .pos-select-trigger,
        select[data-zona-bloqueada="true"]:disabled {
            background: #e5e7eb !important;
            border-color: #b6bdc7 !important;
            color: #4b5563 !important;
            cursor: not-allowed;
            opacity: 1;
        }
        #servicio-modal .servicio-select-control:has(select[data-zona-bloqueada="true"]) > .servicio-select-trigger svg,
        #solicitud-modal .solicitud-select-control:has(select[data-zona-bloqueada="true"]) > .solicitud-select-trigger svg,
        .pos-custom-select:has(select[data-zona-bloqueada="true"]) > .pos-select-trigger svg {
            stroke: #6b7280;
        }
        .aviso-cobertura-limitada { display: none; }
        form:has(select[data-zona-bloqueada="true"]) .aviso-cobertura-limitada { display: block; }

        body { padding-top: 76px; }
        body.homepage { padding-top: 0; }
        :root { --content-gutter: clamp(1rem, 10vw, 5cm); }
        body.homepage,
        body.catalogo-page,
        body.servicios-page { --content-gutter: clamp(1.25rem, 5vw, 5rem); }

        body > main {
            max-width: none !important;
            padding-left: var(--content-gutter);
            padding-right: var(--content-gutter);
        }

        .max-w-5xl,
        .max-w-6xl,
        .max-w-7xl { max-width: 100% !important; }

        .hero-bleed {
            margin-left: calc(var(--content-gutter) * -1);
            margin-right: calc(var(--content-gutter) * -1);
            width: calc(100% + (var(--content-gutter) * 2));
        }

        .hero-content {
            padding-left: var(--content-gutter);
            padding-right: var(--content-gutter);
        }

        .home-footer-info {
            border-top: 1px solid rgba(214, 107, 96, .6);
            background: var(--resmap-glass-background);
            -webkit-backdrop-filter: var(--resmap-glass-backdrop);
            backdrop-filter: var(--resmap-glass-backdrop);
            color: #382723;
        }
        .contact-footer .home-contact-content { grid-template-columns: minmax(0, 1fr); }
        .home-contact-content > div { min-width: 0; grid-template-columns: minmax(0, 1fr); }
        @media (max-width: 1023px) {
            .home-contact-content h3 { overflow-wrap: anywhere; }
            .home-contact-content address a { max-width: 100%; }
            .home-contact-cards > :not(h2) { gap: .75rem; }
            .home-contact-cards > :not(h2) > span:first-child { width: 3rem; height: 3rem; }
            .home-contact-cards > :not(h2) > span:last-child { min-width: 0; overflow-wrap: anywhere; }
            .home-contact-cards > :not(h2) strong,
            .home-contact-cards > :not(h2) > span:last-child > span { font-size: 1rem; overflow-wrap: anywhere; }
        }
        @media (min-width: 1280px) {
            .contact-footer .home-contact-content { grid-template-columns: minmax(0, 25rem) minmax(0, 1fr); }
        }
        .home-footer-grid {
            display: grid;
            gap: 2rem;
            align-items: start;
        }
        .home-contact-heading-panel {
            display: inline-flex;
            max-width: 100%;
            border: 1px solid rgba(192, 106, 96, .22);
            border-radius: 9999px;
            background: rgba(255, 255, 255, .58);
            padding: .65rem 1.25rem;
            -webkit-backdrop-filter: blur(16px) saturate(125%);
            backdrop-filter: blur(16px) saturate(125%);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .82);
        }
        .home-contact-address {
            background: linear-gradient(135deg, rgba(255, 255, 255, .78), rgba(255, 239, 236, .68));
            -webkit-backdrop-filter: blur(18px) saturate(125%);
            backdrop-filter: blur(18px) saturate(125%);
        }
        body.estilo-clasico.homepage .home-contact-address {
            border: 0;
            box-shadow: none;
        }
        @media (max-width: 639px) {
            .home-contact-heading-panel {
                width: 100%;
                border-radius: 1rem;
                justify-content: center;
                text-align: center;
            }
            .home-contact-heading-panel h2,
            .home-contact-heading-panel h3 {
                font-size: 1.45rem;
                line-height: 1.15;
                overflow-wrap: anywhere;
            }
        }
        .home-footer-brand { display: flex; align-items: center; gap: 1rem; }
        .home-footer-brand a { flex: 0 0 45%; }
        .home-footer-brand img { width: 14rem; max-width: 100%; }
        .home-footer-heading {
            color: #8f241d;
            font-size: 1.125rem;
            font-weight: 800;
        }
        .home-footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem 1.5rem;
            margin-top: 1rem;
        }
        .home-footer-links a {
            color: #493733;
            transition: color .2s ease;
        }
        .home-footer-links a:hover { color: #b52f25; }
        .home-footer-links a:focus-visible {
            outline: 2px solid #8f241d;
            outline-offset: 4px;
        }
        .home-footer-credit a { display: inline-flex; align-items: center; gap: .5rem; max-width: 100%; }
        .home-footer-credit img { width: 16rem; min-width: 0; }
        .home-footer-credit a span { flex-shrink: 0; }
        @media (min-width: 1024px) {
            .home-footer-grid { grid-template-columns: 1fr 1fr 1.3fr; gap: 3rem; }
        }

        nav > div.max-w-7xl {
            max-width: calc(100% - var(--content-gutter) - var(--content-gutter)) !important;
            padding-left: 0;
            padding-right: 0;
        }

        body.public-navigation > nav > div {
            max-width: none !important;
            padding-left: clamp(1.25rem, 5vw, 5rem);
            padding-right: clamp(1.25rem, 5vw, 5rem);
        }

        body:not(.catalogo-page) nav[role="navigation"] a,
        body:not(.catalogo-page) nav[role="navigation"] span {
            border-color: #e8c8c3 !important;
            color: #9f2f25 !important;
            background-color: #fff !important;
        }

        body:not(.catalogo-page) nav[role="navigation"] a:hover {
            background-color: #f7e8e6 !important;
            color: #8f241d !important;
        }

        body:not(.catalogo-page) nav[role="navigation"] span[aria-current="page"] span {
            background-color: #b52f25 !important;
            border-color: #b52f25 !important;
            color: #fff !important;
        }
        body:not(.catalogo-page) nav[role="navigation"] span.report-sales-page-current[aria-current="page"] {
            background-color: #b52f25 !important;
            border-color: #b52f25 !important;
            color: #fff !important;
        }

        .nav-icon { display: none; }

        #home-navigation { transition: background-color .3s ease, box-shadow .3s ease; }
        #home-navigation.is-scrolled { box-shadow: 0 4px 16px rgba(36, 24, 23, .2); }

        body.navegacion-superior #main-navigation {
            background: var(--resmap-glass-background);
            -webkit-backdrop-filter: var(--resmap-glass-backdrop);
            backdrop-filter: var(--resmap-glass-backdrop);
            box-shadow: 0 5px 18px rgba(55, 16, 13, .2);
        }
        body.navegacion-superior > nav > div {
            max-width: none !important;
            min-height: 76px;
            gap: 1rem;
            padding: .55rem clamp(1rem, 2vw, 2rem);
        }
        body.navegacion-superior .brand-link {
            flex: none;
        }
        body.navegacion-superior .brand-logo {
            width: auto;
            height: 3.4rem;
        }
        body.navegacion-superior .nav-link {
            display: flex;
            align-items: center;
            gap: .45rem;
            min-height: 2.75rem;
            padding: .6rem .45rem;
            border: 1px solid transparent;
            border-radius: .65rem;
            color: #721d18;
            font-size: 1.0625rem;
            font-weight: 600;
            line-height: 1.25;
            transition: background-color .15s ease, border-color .15s ease;
        }
        body.navegacion-superior .nav-icon {
            display: none;
            width: 1.1rem;
            height: 1.1rem;
            flex: none;
            color: #ffd5c9;
        }
        body.navegacion-superior .nav-link:hover,
        body.navegacion-superior #profile-menu-button:hover {
            background-color: rgba(255, 255, 255, .1);
        }
        body.navegacion-superior .nav-link[aria-current="page"] {
            border-color: #f5d6cf;
            background-color: #fff4f0;
            color: #721d18;
            box-shadow: 0 3px 10px rgba(49, 12, 9, .16);
        }
        body.navegacion-superior .nav-link[aria-current="page"] .nav-icon { color: #9f2f25; }
        body.navegacion-superior .brand-link:focus-visible,
        body.navegacion-superior .nav-link:focus-visible,
        body.navegacion-superior #mobile-menu-button:focus-visible,
        body.navegacion-superior #profile-menu-button:focus-visible {
            outline: 3px solid #ffd5c9;
            outline-offset: 2px;
        }
        body.navegacion-superior #profile-menu-button {
            min-height: 2.75rem;
            border: 1px solid rgba(255, 255, 255, .2);
            border-radius: .65rem;
            background-color: rgba(255, 255, 255, .07);
            font-size: 1rem;
        }
        body.navegacion-superior #profile-menu-button > span:first-child { flex: none; }
        body.navegacion-superior #profile-menu-button > span:nth-child(2) {
            overflow: hidden;
            max-width: 7rem;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        body.navegacion-superior #profile-menu-button > svg { flex: none; }
        body.navegacion-superior #profile-menu {
            border: 1px solid #e8c8c3;
            border-radius: .65rem;
            font-size: .9375rem;
        }
        body.estilo-clasico #profile-menu button[type="submit"] {
            color: #b42318;
            font-weight: 800;
        }
        body.estilo-clasico #profile-menu button[type="submit"]:hover,
        body.estilo-clasico #profile-menu button[type="submit"]:focus-visible {
            background: rgba(181, 47, 37, .12);
            color: #8f241d;
        }
        @media (max-width: 1279px) {
            body.navegacion-superior #mobile-menu-button {
                display: flex;
                align-items: center;
                justify-content: center;
                min-width: 2.75rem;
                min-height: 2.75rem;
                border: 1px solid rgba(255, 255, 255, .25);
                background: rgba(255, 255, 255, .08);
            }
            body.navegacion-superior #main-menu {
                position: absolute;
                top: 100%;
                right: 0;
                left: 0;
                display: flex;
                max-height: calc(100dvh - 76px);
                overflow-y: auto;
                align-items: stretch;
                flex-direction: column;
                gap: .25rem;
                padding: .75rem 1rem 1rem;
                background: #b52f25;
                box-shadow: 0 8px 18px rgba(36, 24, 23, .2);
            }
            body.navegacion-superior #main-menu.hidden { display: none; }
            body.navegacion-superior .nav-badge { margin-left: auto; }
            body.navegacion-superior .profile-section {
                margin-top: .5rem;
                padding-top: .75rem;
                border-top: 1px solid rgba(255, 255, 255, .25);
            }
            body.navegacion-superior #profile-menu-button > span:nth-child(2) {
                flex: 1;
                max-width: none;
            }
            body.navegacion-superior #profile-menu { position: static; margin-top: .35rem; }
        }
        @media (min-width: 1280px) {
            body.navegacion-superior #main-menu { gap: .15rem; }
            body.navegacion-superior #main-menu > .nav-link { flex: none; white-space: nowrap; }
            body.navegacion-superior .profile-section { flex: none; margin-left: .35rem; }
        }

        @media (max-width: 767px) {
            #main-menu { max-height: calc(100vh - 76px); overflow-y: auto; }
        }

        @media all {
            body.navegacion-izquierda { --content-gutter: clamp(1rem, 2vw, 2rem); }
            body.navegacion-izquierda > nav {
                right: auto;
                bottom: 0;
                width: 5.25rem;
                overflow-x: hidden;
                overflow-y: auto;
                border-right: 1px solid rgba(214, 107, 96, .24);
                background: var(--resmap-glass-background);
                color: #5a302b;
                box-shadow: 8px 0 28px rgba(100, 40, 35, .14);
                -webkit-backdrop-filter: var(--resmap-glass-backdrop);
                backdrop-filter: var(--resmap-glass-backdrop);
                transition: width .22s ease, box-shadow .22s ease;
            }
            body.navegacion-izquierda > nav > div {
                max-width: none !important;
                align-items: stretch;
                flex-direction: column;
                min-width: 5.25rem;
                padding: .85rem .65rem 1rem;
            }
            body.navegacion-izquierda .brand-link {
                flex-direction: column;
                justify-content: center;
                padding: .8rem .2rem .75rem;
            }
            body.navegacion-izquierda .brand-link:focus-visible {
                outline: 3px solid #ffd5c9;
                outline-offset: 3px;
            }
            body.navegacion-izquierda .brand-logo {
                width: 100%;
                height: auto;
                max-width: 4rem;
                transition: max-width .22s ease;
            }
            body.navegacion-izquierda #main-menu,
            body.navegacion-izquierda #public-menu {
                align-items: stretch;
                flex-direction: column;
                gap: .25rem;
                margin-top: 1rem;
            }
            body.navegacion-izquierda .nav-link {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                gap: .75rem;
                min-height: 2.75rem;
                padding: .6rem .75rem;
                border: 1px solid transparent;
                border-radius: .65rem;
                color: #493733;
                font-size: 1.0625rem;
                font-weight: 600;
                line-height: 1.35;
                white-space: normal;
                transition: background-color .2s ease, border-color .2s ease, color .2s ease, padding .55s cubic-bezier(.22, 1, .36, 1), gap .55s cubic-bezier(.22, 1, .36, 1);
            }
            body.navegacion-izquierda .nav-icon {
                display: block;
                width: 1.35rem;
                height: 1.35rem;
                flex: none;
                color: #a84a40;
            }
            body.navegacion-izquierda .nav-link > span:not(.nav-badge),
            body.navegacion-izquierda #profile-menu-button > span:nth-child(2) {
                width: auto;
                min-width: 0;
                max-width: 15rem;
                overflow: hidden;
                overflow-wrap: anywhere;
                opacity: 1;
                transform: translateX(0);
                white-space: normal;
            }
            body.navegacion-izquierda .nav-link:hover {
                border-color: rgba(214, 107, 96, .28);
                background-color: rgba(255, 255, 255, .72);
                color: #721d18;
            }
            body.navegacion-izquierda .nav-link[aria-current="page"] {
                border-color: #a52e25;
                background-color: #b52f25;
                color: #fff;
                box-shadow: 0 6px 16px rgba(143, 36, 29, .24);
            }
            body.navegacion-izquierda .nav-link[aria-current="page"] .nav-icon { color: #fff; }
            body.navegacion-izquierda .nav-link[aria-current="page"]:hover,
            body.navegacion-izquierda .nav-link[aria-current="page"]:focus-visible {
                border-color: rgba(181, 47, 37, .42);
                background-color: rgba(255, 255, 255, .92);
                color: #b52f25;
            }
            body.navegacion-izquierda .nav-link[aria-current="page"]:hover .nav-icon,
            body.navegacion-izquierda .nav-link[aria-current="page"]:focus-visible .nav-icon {
                color: #b52f25;
            }
            body.navegacion-izquierda .nav-link:focus-visible,
            body.navegacion-izquierda #profile-menu-button:focus-visible {
                outline: 3px solid #d9aaa3;
                outline-offset: 2px;
            }
            body.navegacion-izquierda .nav-badge {
                position: static;
                flex: none;
                margin-left: auto;
                font-size: .75rem;
            }
            body.navegacion-izquierda .nav-link { position: relative; }
            body.navegacion-izquierda .profile-section {
                margin-bottom: .75rem;
                padding-bottom: .75rem;
                border-bottom: 1px solid rgba(214, 107, 96, .22);
            }
            body.navegacion-izquierda #profile-menu-button {
                min-height: 3.25rem;
                justify-content: flex-start;
                padding: .6rem .75rem;
                border: 1px solid rgba(214, 107, 96, .22);
                border-radius: .65rem;
                background: transparent !important;
                color: #493733;
                font-size: 1rem;
                -webkit-backdrop-filter: var(--resmap-glass-backdrop);
                backdrop-filter: var(--resmap-glass-backdrop);
            }
            body.navegacion-izquierda #profile-menu-button:hover,
            body.navegacion-izquierda #profile-menu-button[aria-expanded="true"] {
                border-color: #b52f25;
                background: rgba(181, 47, 37, .10) !important;
                box-shadow: 0 0 0 3px rgba(181, 47, 37, .12);
            }
            body.navegacion-izquierda #profile-menu-button > svg { margin-left: auto; flex: none; }
            body.navegacion-izquierda #profile-menu {
                position: static;
                margin-top: .25rem;
                z-index: 9999;
                border: 1px solid rgba(192, 106, 96, .32);
                border-radius: .65rem;
                background: transparent !important;
                box-shadow: none;
                font-size: .9375rem;
                -webkit-backdrop-filter: none;
                backdrop-filter: none;
            }
            body.navegacion-izquierda #profile-menu a,
            body.navegacion-izquierda #profile-menu button {
                border-radius: .45rem;
                margin: 3px 5px;
                background: transparent;
            }
            body.navegacion-izquierda #profile-menu a:hover,
            body.navegacion-izquierda #profile-menu button:hover {
                background: rgba(181, 47, 37, .16);
                color: #721d18;
            }
        }
        @media (min-width: 768px) {
            body.navegacion-izquierda { padding-top: 0; padding-left: 21rem; }
            body.navegacion-izquierda > nav {
                width: 20rem;
                box-shadow: 8px 0 24px rgba(36, 24, 23, .28);
            }
            body.navegacion-izquierda > nav > div {
                padding: 1rem;
            }
            body.navegacion-izquierda .brand-logo {
                max-width: 14.5rem;
            }
            body.navegacion-izquierda.panel-colapsado { padding-left: 5.25rem; }
            body.navegacion-izquierda.panel-colapsado > nav { width: 5.25rem; }
            body.navegacion-izquierda.panel-colapsado > nav > div { padding: .85rem .65rem 1rem; }
            body.navegacion-izquierda.panel-colapsado .brand-logo { max-width: 4rem; }
            body.navegacion-izquierda.panel-colapsado #profile-menu-button,
            body.navegacion-izquierda.panel-colapsado .nav-link {
                justify-content: center;
                padding-left: .75rem;
                padding-right: .75rem;
            }
            body.navegacion-izquierda.panel-colapsado #profile-menu-button > span:nth-child(2),
            body.navegacion-izquierda.panel-colapsado #profile-menu-button > svg,
            body.navegacion-izquierda.panel-colapsado .nav-link > span,
            body.navegacion-izquierda.panel-colapsado .profile-section #profile-menu {
                display: none;
            }
        }
        @media (max-width: 767px) {
            body.navegacion-izquierda { padding-top: 4rem; }
            body.navegacion-izquierda > nav {
                width: min(18rem, 100vw);
                visibility: hidden;
                transform: translateX(-100%);
                transition: transform .2s ease, visibility .2s;
            }
            body.navegacion-izquierda > nav.is-open {
                visibility: visible;
                transform: translateX(0);
            }
            body.navegacion-izquierda > nav > div { padding-top: 4rem; }
            body.navegacion-izquierda #main-menu {
                position: static;
                display: flex;
                max-height: none;
                overflow: visible;
                padding: 0;
                background: transparent;
                box-shadow: none;
            }
            body.navegacion-izquierda #mobile-menu-button {
                position: fixed;
                top: .75rem;
                left: .75rem;
                z-index: 50;
                background: #b52f25;
                box-shadow: 0 2px 8px rgba(36, 24, 23, .25);
            }
        }

        body.navegacion-izquierda.homepage > main {
            padding-left: 0;
            padding-right: 0;
        }
        body.homepage > main {
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        body.homepage .hero-bleed {
            margin-left: 0;
            margin-right: 0;
            width: 100% !important;
        }
        body.homepage footer:not(.contact-footer) {
            padding-left: var(--content-gutter);
            padding-right: var(--content-gutter);
        }
        body.homepage .home-footer-inner {
            width: 100%;
            max-width: none;
        }
        body.navegacion-izquierda.homepage .hero-bleed {
            margin-left: 0;
            margin-right: 0;
            width: 100% !important;
        }

        body.public-navigation .nav-link[aria-current="page"] {
            border-color: rgba(255, 164, 151, .55);
            background-color: #b52f25;
            color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .28);
        }
        body.public-navigation .nav-link[aria-current="page"] .nav-icon { color: #f6b941; }
        #public-menu-toggle { display: none; }
        body.public-navigation #public-menu-toggle { color: #8f241d; }
        #public-menu-toggle:hover { background: rgba(255, 255, 255, .16); }
        #public-menu-toggle:focus-visible { outline: 3px solid #ffd5c9; outline-offset: 2px; }
        body.public-navigation.navegacion-superior #public-menu { gap: .25rem; }
        body.public-navigation.navegacion-superior #public-menu > * { white-space: nowrap; }
        @media (max-width: 1023px) {
            body.public-navigation.navegacion-superior #public-menu-toggle:not([hidden]) {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 2.75rem;
                height: 2.75rem;
                border: 1px solid rgba(255, 255, 255, .3);
                border-radius: .65rem;
                background: rgba(255, 255, 255, .08);
            }
            body.public-navigation.navegacion-superior #public-menu {
                position: absolute;
                top: 100%;
                right: 0;
                left: 0;
                display: none;
                max-height: calc(100dvh - 76px);
                overflow-y: auto;
                align-items: stretch;
                flex-direction: column;
                padding: .75rem 1rem 1rem;
                background: var(--resmap-glass-background);
                -webkit-backdrop-filter: var(--resmap-glass-backdrop);
                backdrop-filter: var(--resmap-glass-backdrop);
                box-shadow: 0 8px 18px rgba(36, 24, 23, .2);
            }
            body.public-navigation.navegacion-superior #public-menu.is-open { display: flex; }
            body.public-navigation > nav:has(#public-menu.is-open) {
                -webkit-backdrop-filter: none;
                backdrop-filter: none;
            }
        }

        body.floating-public-navigation:not(.homepage) {
            padding-top: calc(clamp(.75rem, 1.4vw, 1.5rem) + clamp(6rem, 8vw, 8rem) + .5rem);
        }
        body.floating-public-navigation :is(#home-navigation, #main-navigation) {
            top: clamp(.75rem, 1.4vw, 1.5rem);
            right: auto;
            left: 50%;
            width: calc(100% - clamp(2rem, 5.7vw, 6rem));
            transform: translateX(-50%);
            border: 1px solid rgba(205, 112, 105, .58);
            border-radius: 9999px;
            background: var(--resmap-glass-background);
            box-shadow: 0 10px 30px rgba(100, 40, 35, .18);
            -webkit-backdrop-filter: var(--resmap-glass-backdrop);
            backdrop-filter: var(--resmap-glass-backdrop);
            transition: background-color .3s ease, box-shadow .3s ease, transform .3s ease;
        }
        body.floating-public-navigation :is(#home-navigation, #main-navigation).is-scrolled {
            box-shadow: 0 12px 32px rgba(100, 40, 35, .22);
        }
        .navigation-progress {
            position: absolute;
            right: 12%;
            bottom: 3px;
            left: 12%;
            height: 3px;
            overflow: hidden;
            border-radius: 9999px;
            background: rgba(143, 36, 29, .12);
            pointer-events: none;
        }
        .navigation-progress::after {
            display: block;
            width: 100%;
            height: 100%;
            border-radius: inherit;
            background: #b52f25;
            content: '';
            transform: scaleX(var(--scroll-progress, 0));
            transform-origin: left;
        }
        body.floating-public-navigation :is(#home-navigation, #main-navigation) > div {
            width: 100%;
            max-width: none !important;
            min-height: clamp(6rem, 8vw, 8rem);
            padding: .45rem clamp(2.5rem, 7vw, 7.5rem);
            transition: min-height .3s ease;
        }
        body.floating-public-navigation .brand-logo {
            height: clamp(5.25rem, 6.5vw, 6.5rem);
            max-width: 13rem;
            filter: drop-shadow(0 2px 4px rgba(100, 40, 35, .18));
            transition: height .3s ease;
        }
        body.floating-public-navigation :is(#home-navigation, #main-navigation).is-compact > div {
            min-height: 4.5rem;
        }
        body.floating-public-navigation :is(#home-navigation, #main-navigation).is-compact .brand-logo {
            height: 3rem;
        }
        body.floating-public-navigation.public-navigation #public-menu { gap: clamp(.25rem, .5vw, .5rem); }
        body.floating-public-navigation #public-menu .nav-link {
            min-height: 2.75rem;
            padding: .6rem 1rem;
            border: 1px solid transparent;
            border-radius: 9999px;
            background: transparent;
            color: #721d18;
            font-size: clamp(1.125rem, 1.4vw, 1.375rem);
            font-weight: 500;
            box-shadow: none;
            transition: transform .2s ease, color .2s ease, background-color .2s ease, border-color .2s ease, box-shadow .2s ease;
        }
        body.floating-public-navigation #public-menu .nav-link:hover {
            border-color: transparent;
            background: transparent;
            color: #b52f25;
            box-shadow: none;
        }
        body.floating-public-navigation #public-menu .nav-link[aria-current="page"],
        body.floating-public-navigation #public-menu .nav-link[aria-current="page"]:hover {
            border: 1px solid rgba(255, 164, 151, .55);
            background: #b52f25;
            color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .28);
        }
        body.floating-public-navigation #public-menu .nav-link:focus-visible {
            outline: 2px solid #8f241d;
            outline-offset: 3px;
            transform: translateY(-3px);
        }
        @media (hover: hover) {
            body.floating-public-navigation #public-menu .nav-link:hover {
                transform: translateY(-3px);
            }
        }
        @media (min-width: 1024px) {
            body.floating-public-navigation.homepage .hero-content {
                padding-top: calc(clamp(.75rem, 1.4vw, 1.5rem) + clamp(6rem, 8vw, 8rem) + 2rem);
            }
        }
        @media (max-width: 1023px) {
            body.floating-public-navigation:not(.homepage) { padding-top: 100px; }
            body.floating-public-navigation :is(#home-navigation, #main-navigation) {
                top: .75rem;
                width: calc(100% - 2rem);
            }
            body.floating-public-navigation :is(#home-navigation, #main-navigation) > div {
                min-height: 4.5rem;
                padding: .35rem .85rem;
            }
            body.floating-public-navigation .brand-logo {
                height: 3.25rem;
                max-width: 7rem;
            }
            body.floating-public-navigation :is(#home-navigation, #main-navigation).is-compact > div {
                min-height: 3.75rem;
            }
            body.floating-public-navigation :is(#home-navigation, #main-navigation).is-compact .brand-logo {
                height: 2.5rem;
            }
            body.floating-public-navigation.public-navigation.navegacion-superior #public-menu {
                top: calc(100% + .5rem);
                gap: .25rem;
                padding: .75rem;
                border: 1px solid rgba(205, 112, 105, .58);
                border-radius: 1rem;
                background: var(--resmap-glass-background);
                -webkit-backdrop-filter: var(--resmap-glass-backdrop);
                backdrop-filter: var(--resmap-glass-backdrop);
            }
            body.floating-public-navigation #public-menu .nav-link {
                justify-content: flex-start;
                padding: .65rem 1rem;
            }
            body.floating-public-navigation #public-menu-toggle:not([hidden]) {
                border-color: #d9aaa3;
                background: rgba(255, 255, 255, .6);
                color: #8f241d;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            body.floating-public-navigation :is(#home-navigation, #main-navigation) > div,
            body.floating-public-navigation .brand-logo,
            body.floating-public-navigation #public-menu .nav-link {
                transition: none;
            }
            body.floating-public-navigation #public-menu .nav-link:is(:hover, :focus-visible) {
                transform: none;
            }
        }

        .solicitud-modal .solicitud-panel {
            overflow: hidden;
            border: 1px solid rgba(214, 107, 96, .7);
            border-radius: 1.5rem;
            background: linear-gradient(135deg, rgba(255, 255, 255, .82), rgba(255, 239, 236, .68));
            color: #241817;
            box-shadow: 0 24px 70px rgba(100, 40, 35, .28), inset 0 1px 0 rgba(255, 255, 255, .9);
            -webkit-backdrop-filter: blur(22px) saturate(130%);
            backdrop-filter: blur(22px) saturate(130%);
        }
        .solicitud-modal .solicitud-header { border-color: #e8c8c3; }
        .solicitud-modal .solicitud-title { color: #8f241d; }
        .solicitud-modal .solicitud-close {
            display: flex;
            width: 2.5rem;
            height: 2.5rem;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            background: #f7e8e6;
            color: #8f241d;
        }
        .solicitud-modal .solicitud-close:hover { background: #f0d1cc; }
        .solicitud-modal form label,
        .solicitud-modal form legend {
            color: #382723;
            font-size: 1.125rem;
            line-height: 1.4;
        }
        .solicitud-modal form :is(label, legend) > span[aria-hidden="true"] { color: #b52f25; }
        .solicitud-modal form label > span:not([aria-hidden]) { color: #65504c; }
        .solicitud-modal .solicitud-panel > p { color: #65504c; }
        .solicitud-modal form h3 { color: #8f241d; }
        .solicitud-modal form > p,
        .solicitud-modal #rut_solicitud + p {
            color: #65504c;
            font-size: 1rem;
            line-height: 1.4;
        }
        .solicitud-modal form input:not([type="radio"]):not([type="hidden"]),
        .solicitud-modal form select:not([name="prefijo_telefono"]),
        .solicitud-modal form textarea {
            border-color: rgba(214, 107, 96, .6);
            background: #fff;
            color: #241817;
            font-size: 1.125rem;
        }
        .solicitud-modal form :is(input, textarea)::placeholder { color: #786a67; }
        .solicitud-modal form input[type="radio"] { accent-color: #b52f25; }
        .solicitud-modal form select:not([name="prefijo_telefono"]) { color-scheme: light; }
        .solicitud-modal form select:disabled { color: #786a67; }
        #servicio-modal form label > span.font-normal { font-size: 1rem; }
        #servicio-modal form :is(input:not([type="hidden"]), select, textarea) {
            font-weight: 400;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        #servicio-modal form :is(input:not([type="hidden"]), select, textarea):hover {
            border-color: #f08c80;
        }
        .solicitud-modal form [aria-label="Seleccionar código de país"] {
            border-color: rgba(214, 107, 96, .6);
            background: #fff;
            color: #241817;
            font-size: 1.0625rem;
        }
        .solicitud-modal form [aria-label="Seleccionar código de país"] + div {
            border-color: rgba(214, 107, 96, .6);
            background: #fff;
            color: #241817;
        }
        .solicitud-modal form [aria-label="Seleccionar código de país"] + div button:hover { background: #f7e8e6; }
        #servicio-modal form [aria-label="Seleccionar código de país"] { min-height: 100%; }
        .solicitud-modal form [aria-label="Seleccionar código de país"] + div button,
        .solicitud-modal form button[type="submit"] { font-size: 1.125rem; }
        .solicitud-modal :is(input, select, textarea, button):focus-visible {
            outline: 2px solid #8f241d;
            outline-offset: 2px;
        }
        #barra-whatsapp {
            position: fixed;
            z-index: 40;
            right: 1.75rem;
            bottom: calc(5.75rem + var(--whatsapp-limite, 0px));
        }
        #barra-whatsapp a {
            display: inline-flex;
            min-height: 3.75rem;
            align-items: center;
            gap: .65rem;
            border: 1px solid rgba(255, 255, 255, .6);
            border-radius: 9999px;
            background: #25d366;
            padding: .9rem 1.5rem;
            color: #fff;
            font-size: 1rem;
            font-weight: 800;
            box-shadow: 0 8px 25px rgba(0, 0, 0, .28);
            transition: background .2s ease, transform .2s ease, box-shadow .2s ease;
        }
        #barra-whatsapp a:hover {
            transform: translateY(-2px);
            background: #1ebe5b;
            box-shadow: 0 12px 28px rgba(37, 211, 102, .26);
        }
        #barra-whatsapp svg { width: 1.6rem; height: 1.6rem; flex: none; }
        #barra-whatsapp.en-contacto {
            bottom: calc(5.75rem + var(--whatsapp-limite, 0px));
        }
        #barra-whatsapp.en-contacto a {
            width: 3.75rem;
            height: 3.75rem;
            justify-content: center;
            padding: 0;
        }
        #barra-whatsapp.en-contacto .whatsapp-boton-texto {
            position: absolute;
            width: 1px;
            height: 1px;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
        }
        @media (max-width: 639px) {
            #barra-whatsapp { right: 1.25rem; bottom: calc(5.25rem + var(--whatsapp-limite, 0px)); }
            #barra-whatsapp.en-contacto { bottom: calc(5.25rem + var(--whatsapp-limite, 0px)); }
            #barra-whatsapp a {
                width: 3.75rem;
                height: 3.75rem;
                justify-content: center;
                padding: 0;
            }
            #barra-whatsapp .whatsapp-boton-texto {
                position: absolute;
                width: 1px;
                height: 1px;
                margin: -1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            #servicio-modal form :is(input, select, textarea) { transition: none; }
        }
    </style>
    <script>window.resmapZonasAtencion = {{ Illuminate\Support\Js::from($zonasAtencion) }};</script>
    <script src="{{ asset('js/form-controls.js') }}" defer></script>
</head>
<body class="resmap-background estilo-{{ $resmapEstilo }} bg-[#f7f3f0] font-sans antialiased text-[#241817] {{ $isHome ? 'homepage' : '' }} {{ $isStaff ? 'navegacion-izquierda' : 'navegacion-superior public-navigation' }}{{ $floatingPublicNavigation ? ' floating-public-navigation' : '' }}{{ request()->routeIs('catalogo.index') ? ' catalogo-page' : '' }}" style="--resmap-background-url: url('{{ $resmapBackgroundUrl }}')">
    @if($isStaff)
        <button type="button" id="mobile-menu-button" class="rounded-md p-2 text-white hover:bg-[#721d18] md:hidden" aria-controls="{{ $isHome ? 'home-navigation' : 'main-navigation' }}" aria-expanded="false" aria-label="Abrir menú">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
        </button>
    @endif
    <nav id="{{ $isHome ? 'home-navigation' : 'main-navigation' }}" class="fixed inset-x-0 top-0 z-40 text-white {{ $isHome ? 'bg-transparent' : 'bg-[#b52f25] shadow-lg' }}">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" id="admin-brand-link" class="brand-link flex items-center" aria-label="{{ $isStaff ? 'Plegar o desplegar el panel administrativo' : 'Ir al inicio de Resmap' }}">
                <img src="{{ $resmapLogoUrl }}" alt="Resmap" class="brand-logo h-12 w-auto max-w-45 object-contain">
            </a>
            @if($isStaff)
                @php($pendingRequests = auth()->user()->tienePermiso('cotizaciones.ver') ? \App\Models\SolicitudWeb::where(function ($query) {
                    $query->where(function ($query) {
                        $query->where(function ($query) {
                            $query->whereNull('tipo_solicitud')
                                ->orWhere('tipo_solicitud', '!=', 'servicio');
                        })->where(function ($query) {
                                $query->whereDoesntHave('cotizacion')
                                    ->orWhereHas('cotizacion', fn ($query) => $query->whereIn('estado', ['pendiente_revision', 'borrador', 'cambios_solicitados']));
                            });
                    })->orWhere(function ($query) {
                        $query->where('tipo_solicitud', 'servicio')
                            ->whereNotIn('estado', ['Finalizado y pagado', 'Finalizado pendiente de pago', 'Entregado y completado', 'Rechazado']);
                    });
                })->count() : 0)
                <div id="main-menu" class="flex flex-col md:static md:items-center md:gap-1 md:bg-transparent md:p-0 md:shadow-none xl:gap-4">
                    <div class="profile-section relative">
                        <button type="button" id="profile-menu-button" class="flex w-full items-center gap-2 rounded px-3 py-2 text-left text-sm hover:bg-[#721d18]" aria-haspopup="true" aria-expanded="false">
                            <span class="admin-profile-avatar flex h-7 w-7 items-center justify-center rounded-full bg-[#b52f25] font-bold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <span>{{ auth()->user()->name }}</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7" /></svg>
                        </button>
                        <div id="profile-menu" class="absolute right-0 mt-1 hidden min-w-48 rounded-md py-1 text-sm text-gray-700 shadow-xl">
                            <a href="{{ route('perfil.show') }}" class="block px-4 py-2 hover:bg-[#f7e8e6]">Mi perfil</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="block w-full px-4 py-2 text-left text-red-700 hover:bg-red-50">Cerrar sesión</button></form>
                        </div>
                    </div>
                    @if(auth()->user()->tienePermiso('dashboard.ver'))
                    <a href="{{ route('dashboard') }}" class="nav-link block rounded px-3 py-2 text-sm hover:bg-[#721d18] hover:text-[#ffd5c9]" @if(request()->routeIs('dashboard', 'dashboard.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10Zm0 8h8v-5H3v5Zm11 0h7V11h-7v10Zm0-18v5h7V3h-7Z"/></svg><span>Dashboard</span></a>
                    @endif
                    @if(auth()->user()->tienePermiso('productos.ver'))
                    <a href="{{ route('productos.index') }}" class="nav-link block rounded px-3 py-2 text-sm hover:bg-[#721d18] hover:text-[#ffd5c9]" @if(request()->routeIs('productos.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m3 7 9-4 9 4-9 4-9-4Zm0 0v10l9 4 9-4V7m-9 4v10"/></svg><span>Inventario</span> @if($cantidadStockCritico)<span class="nav-badge ml-1 rounded-full bg-[#ffd5c9] px-2 py-0.5 text-xs text-[#8f241d]">{{ $cantidadStockCritico }}</span>@endif</a>
                    @endif
                    @if(auth()->user()->tienePermiso('ventas.ver'))
                    <a href="{{ route('pos.index') }}" class="nav-link block rounded px-3 py-2 text-sm hover:bg-[#721d18] hover:text-[#ffd5c9]" @if(request()->routeIs('pos.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2 11h11l3-8H6m2 12h.01M17 19h.01"/></svg><span>POS</span></a>
                    @endif
                    @if(auth()->user()->tienePermiso('cotizaciones.ver'))
                    <a href="{{ route('solicitudes.index') }}" class="nav-link block rounded px-3 py-2 text-sm hover:bg-[#721d18] hover:text-[#ffd5c9]" @if(request()->routeIs('solicitudes.*', 'cotizaciones.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 3h8l4 4v14H6V3Zm8 0v4h4M9 11h6M9 15h6"/></svg><span>Cotizaciones / Servicios</span> @if($pendingRequests)<span class="nav-badge ml-1 rounded-full bg-[#ffd5c9] px-2 py-0.5 text-xs text-[#8f241d]">{{ $pendingRequests }}</span>@endif</a>
                    @endif
                    @if(auth()->user()->tienePermiso('reportes.ver'))
                        <a href="{{ route('reportes.index') }}" class="nav-link" @if(request()->routeIs('reportes.*') && !request()->routeIs('reportes.guias.*', 'reportes.notas.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20h16M6 17v-6m6 6V5m6 12V9"/></svg><span>Reportes de venta</span></a>
                    @endif
                    @if(auth()->user()->tienePermiso('movimientos.ver'))
                        <a href="{{ route('inventario.movimientos') }}" class="nav-link" @if(request()->routeIs('inventario.movimientos*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8h15m-4-4 4 4-4 4M20 16H5m4-4-4 4 4 4"/></svg><span>Movimientos de Inventario</span></a>
                    @endif
                    @can('ver-actividad')
                        <a href="{{ route('actividad.index') }}" class="nav-link" @if(request()->routeIs('actividad.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2M4 12a8 8 0 1 0 2-5.3L4 9m0-5v5m0-5h5"/></svg><span>Registro de Actividad</span></a>
                    @endcan
                    @if(auth()->user()->rol === 'Administrador')
                        <a href="{{ route('reportes.guias.index') }}" class="nav-link" @if(request()->routeIs('reportes.guias.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5h12v12H3V5Zm12 4h3l3 3v5h-6V9ZM7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm11 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/></svg><span>Guías de despacho</span></a>
                        <a href="{{ route('reportes.notas.index') }}" class="nav-link" @if(request()->routeIs('reportes.notas.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 3h8l4 4v14H6V3Zm8 0v4h4M9 11h6M9 15h6"/></svg><span>Notas de crédito</span></a>
                    @endif
                    @if(auth()->user()->tienePermiso('clientes.ver'))
                        <a href="{{ route('clientes.index') }}" class="nav-link block rounded px-3 py-2 text-sm hover:bg-[#721d18] hover:text-[#ffd5c9]" @if(request()->routeIs('clientes.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-5a4 4 0 0 1 0 7m2 8v-2a4 4 0 0 0-2-3.46"/></svg><span>Clientes</span></a>
                    @endif
                    @if(auth()->user()->tienePermiso('proveedores.ver'))
                        <a href="{{ route('proveedores.index') }}" class="nav-link" @if(request()->routeIs('proveedores.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5h12v12H3V5Zm12 4h3l3 3v5h-6V9ZM7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm11 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/></svg><span>Proveedores</span></a>
                    @endif
                    @if(auth()->user()->tienePermiso('categorias.ver'))
                        <a href="{{ route('categorias.index') }}" class="nav-link" @if(request()->routeIs('categorias.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h7v7H4V4Zm9 0h7v7h-7V4ZM4 13h7v7H4v-7Zm9 0h7v7h-7v-7Z"/></svg><span>Categorías</span></a>
                    @endif
                    @if(auth()->user()->rol === 'Administrador')
                        <a href="{{ route('usuarios.index') }}" class="nav-link" @if(request()->routeIs('usuarios.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-5a4 4 0 0 1 0 7m2 8v-2a4 4 0 0 0-2-3.46"/></svg><span>Usuarios</span></a>
                        <a href="{{ route('backups.index') }}" class="nav-link" @if(request()->routeIs('backups.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v14H4V5Zm3 3h10M7 12h10M7 16h6"/></svg><span>Backups</span></a>
                        <a href="{{ route('configuracion.index') }}" class="nav-link" @if(request()->routeIs('configuracion.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm7.4-2.1a7.7 7.7 0 0 0 0-2.8l2-1.5-2-3.4-2.4 1a7.5 7.5 0 0 0-2.4-1.4L14.3 3h-4.6l-.4 3.3a7.5 7.5 0 0 0-2.4 1.4l-2.4-1-2 3.4 2 1.5a7.7 7.7 0 0 0 0 2.8l-2 1.5 2 3.4 2.4-1a7.5 7.5 0 0 0 2.4 1.4l.3 3.3h4.7l.3-3.3a7.5 7.5 0 0 0 2.4-1.4l2.4 1 2-3.4-2-1.5Z"/></svg><span>Configuración</span></a>
                    @endif
                </div>
            @else
                <button type="button" id="public-menu-toggle" hidden aria-controls="public-menu" aria-expanded="false" aria-label="Abrir menú">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                </button>
                <div id="public-menu" class="flex items-center gap-3 text-sm">
                    <a href="{{ route('home') }}" class="nav-link" @if($isHome) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7M5 9v11h14V9m-9 11v-6h4v6"/></svg><span>Inicio</span></a>
                    <a href="{{ route('catalogo.index') }}" class="nav-link" @if(request()->routeIs('catalogo.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h6a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H4V5Zm16 0h-6a2 2 0 0 0-2 2v13a2 2 0 0 1 2-2h6V5Z"/></svg><span>Catálogo</span></a>
                    <a href="{{ route('servicios.index') }}" data-open-servicio class="nav-link" @if(request()->routeIs('servicios.*')) aria-current="page" @endif><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.5 6.5a5 5 0 0 0-6.3 6.3l-5 5a2 2 0 0 0 2.8 2.8l5-5a5 5 0 0 0 6.3-6.3l-3.1 3.1-2.6-2.6 2.9-3.3Z"/></svg><span>Servicios</span></a>
                    <a href="{{ route('login') }}" class="nav-link"><svg class="nav-icon" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4h5v16h-5M10 8l4 4-4 4m4-4H3"/></svg><span>Acceso interno</span></a>
                </div>
            @endif
        </div>
        @if($floatingPublicNavigation && $resmapEstilo === 'moderno')
            <span class="navigation-progress" aria-hidden="true"></span>
        @endif
    </nav>

    <main class="mx-auto min-h-[calc(100vh-140px)] py-6">
            <div id="flash-notifications" class="pointer-events-none fixed right-4 top-20 z-60 flex w-[min(32rem,calc(100vw-2rem))] flex-col gap-3 sm:right-6" aria-live="polite" aria-relevant="additions">
                @foreach ([
                    'success' => ['Operación completada', 'border-green-600 bg-green-50 text-green-950 ring-green-200', 'status', '✓'],
                    'status' => ['Aviso', 'border-green-600 bg-green-50 text-green-950 ring-green-200', 'status', '✓'],
                    'warning' => ['Atención', 'border-amber-500 bg-amber-50 text-amber-950 ring-amber-200', 'alert', '!'],
                    'error' => ['No se pudo completar', 'border-red-600 bg-red-50 text-red-950 ring-red-200', 'alert', '!'],
                    'rejected' => ['Cotización rechazada', 'border-red-600 bg-red-50 text-red-950 ring-red-200', 'status', '!'],
                ] as $flashKey => [$flashTitle, $flashClasses, $flashRole, $flashIcon])
                    @if (filled(session($flashKey)) && ! ($flashKey === 'success' && request()->routeIs('catalogo.index')))
                        <div class="pointer-events-auto flex items-start gap-4 rounded-r-xl border-l-[6px] p-5 shadow-xl ring-1 {{ $flashClasses }}" role="{{ $flashRole }}" data-auto-dismiss>
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white text-2xl font-black shadow-sm" aria-hidden="true">{{ $flashIcon }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="text-base font-black">{{ $flashTitle }}</p>
                                <p class="mt-1 wrap-break-word text-sm leading-6">{{ session($flashKey) }}</p>
                            </div>
                            <button type="button" class="-mr-2 -mt-2 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xl font-bold opacity-70 transition hover:bg-black/5 hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-current" aria-label="Cerrar notificación" data-dismiss-notification>×</button>
                        </div>
                    @endif
                @endforeach
                @stack('flash-notifications')
            </div>
        @yield('content')
    </main>
    @if(request()->routeIs('home', 'catalogo.index'))
        @include('servicios.formulario')
    @endif
    @if(!$isStaff && $isHome)
        <div id="barra-whatsapp" aria-label="Contacto directo por WhatsApp">
            <a href="https://wa.me/56976477124" target="_blank" rel="noopener noreferrer" aria-label="Escríbenos por WhatsApp al +56 9 7647 7124">
                <svg fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12.04 2A9.91 9.91 0 0 0 2.1 11.94c0 1.75.46 3.46 1.33 4.96L2 22l5.23-1.37a10 10 0 0 0 4.81 1.22A9.91 9.91 0 0 0 21.98 12 9.91 9.91 0 0 0 12.04 2Zm0 18.1a8.2 8.2 0 0 1-4.18-1.15l-.3-.18-3.1.81.83-3.02-.2-.31a8.12 8.12 0 1 1 6.95 3.85Zm4.46-6.1c-.24-.12-1.43-.7-1.65-.78-.22-.08-.38-.12-.54.12-.16.24-.62.78-.76.94-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.01-.37.1-.49.11-.11.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.19-.47-.39-.4-.54-.41h-.46c-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2s.86 2.32.98 2.48c.12.16 1.69 2.58 4.1 3.62.57.24 1.02.39 1.37.5.58.18 1.1.16 1.52.1.46-.07 1.43-.58 1.63-1.15.2-.57.2-1.06.14-1.16-.06-.1-.22-.16-.46-.28Z"/>
                </svg>
                <span class="whatsapp-boton-texto">Escríbenos por WhatsApp</span>
            </a>
        </div>
    @endif
    <footer class="{{ $isStaff ? 'mt-8 px-4 pb-8 text-sm text-gray-800' : ($isHome ? 'contact-footer mt-0 overflow-hidden bg-transparent p-0 text-sm text-gray-600' : (request()->routeIs('catalogo.index') ? 'public-footer mt-0 border-t border-[#e8c8c3] px-4 py-8 pb-24 text-sm text-gray-600 lg:pb-8' : 'public-footer mt-8 border-t border-[#e8c8c3] px-4 py-8 text-sm text-gray-600')) }}">
        @if($isHome && ! $isStaff)
            <section class="home-contact-section relative isolate overflow-hidden px-[var(--content-gutter)] py-10 sm:py-14 lg:py-16" aria-labelledby="contacto-titulo">
                <div class="home-contact-content grid w-full gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:items-start lg:gap-10 xl:gap-16">
                    <div class="home-contact-cards grid w-full max-w-[25rem] grid-rows-[auto_repeat(3,1fr)] justify-self-center gap-4">
                        <div class="home-contact-heading-panel mb-3">
                            <h2 id="contacto-titulo" class="text-2xl font-black uppercase text-[#721d18] sm:text-3xl xl:text-4xl">Contáctanos</h2>
                        </div>
                        <a href="https://wa.me/56976477124" target="_blank" rel="noopener noreferrer" class="resmap-glass group flex min-h-28 items-center gap-4 rounded-full border px-4 py-4 text-[#382723] transition duration-300 hover:-translate-y-1 hover:border-[#f08c80] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#8f241d]" style="border-radius: 9999px" aria-label="Escribirnos por WhatsApp al +56 9 7647 7124">
                            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border border-[#d66b60]/30 bg-[#8f241d] text-white" aria-hidden="true">
                                <svg class="h-9 w-9" fill="currentColor" viewBox="0 0 24 24"><path d="M20.5 3.5A11.8 11.8 0 0 0 12.1 0C5.6 0 .3 5.3.3 11.8c0 2.1.6 4.1 1.6 5.8L.2 24l6.5-1.7a11.8 11.8 0 0 0 5.4 1.3h.1c6.5 0 11.8-5.3 11.8-11.8 0-3.1-1.2-6.1-3.5-8.3ZM12.1 21.6h-.1c-1.7 0-3.4-.5-4.8-1.3l-.3-.2-3.8 1 1-3.7-.2-.3a9.8 9.8 0 1 1 8.2 4.5Zm5.4-7.3c-.3-.1-1.8-.9-2.1-1-.3-.1-.5-.1-.7.2l-.9 1.1c-.2.2-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.8-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.4s1 2.8 1.1 3c.1.2 2 3.1 4.8 4.3 2.8 1.2 2.8.8 3.3.8.5 0 1.8-.7 2-1.4.3-.6.3-1.2.2-1.3Z" /></svg>
                            </span>
                            <span><strong class="block text-xl font-medium sm:text-2xl">WhatsApp</strong><span class="mt-1 block text-xl font-medium sm:text-2xl">+56 9 7647 7124</span></span>
                        </a>
                        <div class="resmap-glass flex min-h-28 items-center gap-4 rounded-full border px-4 py-4 text-[#382723] transition duration-300 hover:-translate-y-1 hover:border-[#f08c80]">
                            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border border-[#d66b60]/30 bg-[#8f241d] text-white" aria-hidden="true">
                                <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/></svg>
                            </span>
                            <span><strong class="block text-xl font-medium sm:text-2xl">Horarios de atención</strong><span class="mt-1 block text-lg font-medium leading-tight sm:text-xl">Lunes a viernes<br>09:00 - 17:00</span></span>
                        </div>
                        <div class="resmap-glass flex min-h-28 items-center gap-4 rounded-full border px-4 py-4 text-[#382723] transition duration-300 hover:-translate-y-1 hover:border-[#f08c80]">
                            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border border-[#d66b60]/30 bg-[#8f241d] text-white" aria-hidden="true">
                                <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6.75h18v10.5H3zM3 7l9 6 9-6"/></svg>
                            </span>
                            <span class="min-w-0"><strong class="block text-xl font-medium sm:text-2xl">Correo electrónico</strong><span class="mt-1 block break-all text-lg font-medium sm:text-xl">resmap.la@gmail.com</span></span>
                        </div>
                    </div>

                    <div class="grid gap-4">
                        <div class="home-contact-heading-panel mb-3">
                            <h3 class="text-2xl font-black uppercase text-[#721d18] sm:text-3xl xl:text-4xl">Dónde encontrarnos</h3>
                        </div>
                        <address class="resmap-glass home-contact-address flex flex-col rounded-3xl border p-5 text-left not-italic text-[#382723] transition duration-300 hover:-translate-y-1 hover:border-[#f08c80] sm:p-7">
                            <p class="text-lg font-medium leading-snug sm:text-xl">Av. Gabriela Mistral 1255, Bodega 48<br>Los Ángeles, Región del Biobío, Chile</p>
                            <div class="mt-5 min-h-56 flex-1 overflow-hidden rounded-lg border border-[#e8c8c3] bg-[#f7f3f0] sm:min-h-72">
                                <iframe title="Ubicación de RESMAP en Los Ángeles, Biobío" src="https://www.google.com/maps?q=-37.4741361,-72.32925&z=17&output=embed" class="h-56 w-full border-0 sm:h-72 lg:h-full lg:min-h-72" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                            </div>
                            <a href="https://www.google.com/maps/search/?api=1&query=-37.4741361,-72.32925" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center self-start text-lg font-semibold text-[#8f241d] underline underline-offset-4 transition hover:text-[#b52f25] sm:text-xl">Abrir en Google Maps <span class="ml-2" aria-hidden="true">→</span></a>
                        </address>
                    </div>
                </div>
            </section>
        @endif

        @if(! $isStaff && ($isHome || request()->routeIs('catalogo.index')))
            <section class="home-footer-info px-[var(--content-gutter)] py-8 sm:py-10" aria-label="Información de RESMAP">
                <div class="home-footer-grid">
                    <div class="home-footer-brand">
                        <a href="{{ route('home') }}" class="inline-block" aria-label="Ir al inicio de Resmap">
                            <img src="{{ $resmapLogoUrl }}" alt="Resmap" class="brand-logo h-auto object-contain" loading="lazy">
                        </a>
                        <p class="text-base text-[#65504c]">Repuestos electricos y servicios para maquinaria pesada agricola y forestal</p>
                    </div>

                    <nav aria-label="Enlaces rápidos">
                        <h2 class="home-footer-heading">Enlaces rápidos</h2>
                        <ul class="home-footer-links text-base">
                            <li><a href="{{ route('home') }}">Inicio</a></li>
                            <li><a href="{{ route('catalogo.index') }}">Catálogo</a></li>
                            <li><a href="{{ route('servicios.index') }}" data-open-servicio>Servicios</a></li>
                            <li><a href="{{ route('login') }}">Acceso interno</a></li>
                        </ul>
                    </nav>

                    <div class="home-footer-credit">
                        <a href="https://admision.virginiogomez.cl/sedes/" target="_blank" rel="noopener noreferrer">
                            <img src="{{ asset('images/logo-virginio-gomez.png') }}" alt="Instituto Profesional Virginio Gómez" class="h-auto object-contain" loading="lazy">
                            <span class="text-sm">Sede Los Ángeles</span>
                        </a>
                        <h2 class="mt-4 text-base font-semibold">Desarrollado por Patricia Belen Francisca Illanes Contreras - Gabriel Alexis Pinela Muñoz</h2>
                    </div>
                </div>
            </section>
        @endif
        <p class="{{ $isStaff ? 'border-t border-[#f0ddda] pt-5 text-center' : ($isHome ? 'home-footer-copy border-t border-[#e8c8c3] px-4 pt-4 text-center text-[#65504c] '.($resmapEstilo === 'clasico' ? 'pb-0' : 'pb-24 lg:pb-4') : (request()->routeIs('catalogo.index') ? ($resmapEstilo === 'clasico' ? 'home-footer-copy px-4 text-center' : 'text-center') : 'mt-8 border-t border-[#f0ddda] pt-5 text-center')) }}">© RESMAP 2026. Todos Los Derechos Reservados.</p>
    </footer>
    @include('components.resmap-dialog')
    <style>
        .resmap-search-shell input::-webkit-search-cancel-button,
        .inventario-search-shell input::-webkit-search-cancel-button,
        input[type="search"]::-webkit-search-cancel-button {
            display: none;
        }
        .resmap-search-clear {
            position: absolute;
            z-index: 5;
            right: 7px;
            top: 50%;
            width: 32px;
            height: 32px;
            transform: translateY(-50%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: #721d18;
            cursor: pointer;
        }
        .resmap-search-clear:hover,
        .resmap-search-clear:focus-visible {
            background: rgba(181,47,37,.12);
            outline: none;
        }
        .resmap-search-clear[hidden] { display: none; }
        .resmap-search-clear svg {
            position: static;
            transform: none;
            width: 16px;
            height: 16px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
        }
        .resmap-search-shell:has(.resmap-search-clear:not([hidden])) input,
        .inventario-search-shell:has(.resmap-search-clear:not([hidden])) input,
        input[data-search-clear="true"] {
            padding-right: 2.75rem !important;
        }
        .resmap-search-shell:has(.resmap-search-clear:not([hidden]))::after {
            display: none;
        }
        .inventario-search-shell > svg[aria-hidden="true"] {
            pointer-events: none;
        }
        .inventario-search-shell:has(.resmap-search-clear:not([hidden])) > svg {
            display: none;
        }
        .inventario-search-shell {
            height: 42px;
        }
        .inventario-search-shell .resmap-search-clear {
            right: 5px;
            width: 32px;
            height: 32px;
        }
        .product-picker > .resmap-search-clear {
            top: auto;
            bottom: 3px;
            transform: none;
        }
    </style>
    <script src="{{ asset('js/search-clear.js') }}"></script>
    <script>
        document.addEventListener('click', event => {
            const label = event.target.closest('label[for]');
            if (!label) return;
            const select = document.getElementById(label.htmlFor);
            if (!(select instanceof HTMLSelectElement)) return;
            if (select.closest(
                '.resumen-custom-control, .movement-select-control, .pos-custom-select, .servicio-select-control, .solicitud-select-control, .inventario-custom-select, .cliente-custom-select'
            )) {
                event.preventDefault();
            }
        });

        document.addEventListener('click', event => {
            if (!event.target.closest('.movement-date-control, .actividad-date-control, .report-custom-control')) {
                document.querySelectorAll('.movement-date-menu, .actividad-date-menu, .report-custom-menu').forEach(menu => {
                    menu.hidden = true;
                    menu.closest('.movement-date-control, .actividad-date-control, .report-custom-control')
                        ?.querySelector('.movement-select-trigger, .actividad-select-trigger, .report-custom-trigger')
                        ?.setAttribute('aria-expanded', 'false');
                });
            }
        });
        document.querySelectorAll('input[name="numero_oc"], input[name="documento_proveedor"], #numero_oc').forEach(input => {
            const numericOnly = input.name === 'documento_proveedor';
            input.addEventListener('input', event => {
                event.currentTarget.value = numericOnly
                    ? event.currentTarget.value.replace(/[^0-9]/g, '').slice(0, 10)
                    : event.currentTarget.value.replace(/[^A-Za-z0-9]/g, '').slice(0, 20);
            });
        });
    </script>
    <script>
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const staffNavigation = mobileMenuButton && document.getElementById(mobileMenuButton.getAttribute('aria-controls'));
        const profileMenuButton = document.getElementById('profile-menu-button');
        const profileMenu = document.getElementById('profile-menu');
        const adminBrandLink = document.getElementById('admin-brand-link');
        const adminNavigationKey = 'resmap-admin-panel-collapsed';
        const isAdminDesktop = document.body.classList.contains('navegacion-izquierda') && window.matchMedia('(min-width: 768px)').matches;

        if (isAdminDesktop && localStorage.getItem(adminNavigationKey) === 'true') {
            document.body.classList.add('panel-colapsado');
            adminBrandLink?.setAttribute('aria-expanded', 'false');
        } else {
            adminBrandLink?.setAttribute('aria-expanded', 'true');
        }

        adminBrandLink?.addEventListener('click', event => {
            if (!document.body.classList.contains('navegacion-izquierda')) {
                return;
            }
            if (!window.matchMedia('(min-width: 768px)').matches) {
                return;
            }
            event.preventDefault();
            const collapsed = document.body.classList.toggle('panel-colapsado');
            localStorage.setItem(adminNavigationKey, String(collapsed));
            adminBrandLink.setAttribute('aria-expanded', String(!collapsed));
            if (collapsed && profileMenu && profileMenuButton) {
                profileMenu.classList.add('hidden');
                profileMenuButton.setAttribute('aria-expanded', 'false');
            }
        });
        const homeNavigation = document.getElementById('home-navigation');
        const catalogNavigation = document.body.classList.contains('estilo-clasico')
            && document.body.classList.contains('catalogo-page')
            && document.body.classList.contains('public-navigation')
            ? document.getElementById('main-navigation')
            : null;
        const heroBanner = document.querySelector('.home-banner-frame');
        const classicNavigationBanner = document.body.classList.contains('estilo-clasico')
            && document.body.classList.contains('public-navigation')
            ? document.querySelector('.home-banner-frame')
            : null;
        const serviceNavigationBanner = classicNavigationBanner ? document.querySelector('.home-service-frame') : null;
        const publicMenu = document.getElementById('public-menu');
        const publicMenuToggle = document.getElementById('public-menu-toggle');
        const barraWhatsapp = document.getElementById('barra-whatsapp');
        const actualizarPosicionWhatsapp = () => {
            if (!barraWhatsapp) return;
            const limite = document.querySelector('.home-footer-info') || document.querySelector('body > footer');
            if (!limite) return;
            const seccionContacto = document.querySelector('.contact-footer > section');
            const enContacto = seccionContacto
                ? seccionContacto.getBoundingClientRect().top < window.innerHeight
                : false;
            const desplazamiento = Math.max(0, window.innerHeight - limite.getBoundingClientRect().top);
            barraWhatsapp.style.setProperty('--whatsapp-limite', `${desplazamiento}px`);
            barraWhatsapp.classList.toggle('en-contacto', enContacto);
        };
        window.addEventListener('scroll', actualizarPosicionWhatsapp, { passive: true });
        window.addEventListener('resize', actualizarPosicionWhatsapp);
        window.addEventListener('load', actualizarPosicionWhatsapp);
        actualizarPosicionWhatsapp();
        if (publicMenuToggle && publicMenu) {
            publicMenuToggle.hidden = false;

            publicMenuToggle.addEventListener('click', () => {
                const isOpen = publicMenu.classList.toggle('is-open');
                publicMenuToggle.setAttribute('aria-expanded', String(isOpen));
                publicMenuToggle.setAttribute('aria-label', isOpen ? 'Cerrar menú' : 'Abrir menú');
            });

        }

        const updateHomeNavigation = () => {
            catalogNavigation?.classList.toggle('is-compact', window.scrollY > 80);

            if (!homeNavigation || !heroBanner) {
                return;
            }

            homeNavigation.classList.toggle('is-scrolled', window.scrollY >= heroBanner.offsetHeight - homeNavigation.offsetHeight);
            homeNavigation.classList.toggle('is-compact', window.scrollY > 80);

            if (classicNavigationBanner) {
                const navigationBounds = homeNavigation.getBoundingClientRect();
                if (navigationBounds.height > 0) {
                    const bannerBottom = classicNavigationBanner.getBoundingClientRect().bottom;
                    const serviceBounds = serviceNavigationBanner?.getBoundingClientRect();
                    let fill = Math.min(1, Math.max(0, (navigationBounds.bottom - bannerBottom) / navigationBounds.height));
                    let direction = 'to top';
                    if (serviceBounds && serviceBounds.top < navigationBounds.bottom && serviceBounds.bottom > navigationBounds.top) {
                        if (serviceBounds.top > navigationBounds.top) {
                            fill = Math.min(1, (serviceBounds.top - navigationBounds.top) / navigationBounds.height);
                            direction = 'to bottom';
                        } else {
                            fill = Math.min(1, Math.max(0, (navigationBounds.bottom - serviceBounds.bottom) / navigationBounds.height));
                        }
                    }
                    homeNavigation.style.setProperty('--navigation-fill', `${fill * 100}%`);
                    homeNavigation.style.setProperty('--navigation-fill-direction', direction);
                    homeNavigation.classList.add('has-banner-fill');
                    const boundary = direction === 'to top'
                        ? navigationBounds.bottom - fill * navigationBounds.height
                        : navigationBounds.top + fill * navigationBounds.height;
                    homeNavigation.querySelectorAll('#public-menu .nav-link, #public-menu .nav-link span, #public-menu-toggle').forEach((element) => {
                        const bounds = element.getBoundingClientRect();
                        if (bounds.height === 0) {
                            return;
                        }
                        const covered = direction === 'to top'
                            ? (bounds.bottom - boundary) / bounds.height
                            : (boundary - bounds.top) / bounds.height;
                        element.style.setProperty('--button-fill', `${Math.min(1, Math.max(0, covered)) * 100}%`);
                    });
                }
            }
        };

        window.addEventListener('scroll', updateHomeNavigation, { passive: true });
        window.addEventListener('resize', updateHomeNavigation);
        updateHomeNavigation();
        if (homeNavigation && classicNavigationBanner && 'ResizeObserver' in window) {
            const navigationResizeObserver = new ResizeObserver(updateHomeNavigation);
            navigationResizeObserver.observe(homeNavigation);
            navigationResizeObserver.observe(classicNavigationBanner);
            if (serviceNavigationBanner) {
                navigationResizeObserver.observe(serviceNavigationBanner);
            }
        }

        const navigationProgress = document.querySelector('.navigation-progress');
        if (navigationProgress) {
            const floatingNavigation = navigationProgress.closest('nav');
            const updateNavigationProgress = () => {
                const scrollableHeight = document.documentElement.scrollHeight - window.innerHeight;
                const progress = scrollableHeight > 0 ? Math.min(1, Math.max(0, window.scrollY / scrollableHeight)) : 0;
                navigationProgress.style.setProperty('--scroll-progress', progress);
                floatingNavigation.classList.toggle('is-compact', window.scrollY > 80);
            };
            window.addEventListener('scroll', updateNavigationProgress, { passive: true });
            window.addEventListener('resize', updateNavigationProgress);
            updateNavigationProgress();
        }

        if (document.body.classList.contains('public-navigation')
            && (document.body.classList.contains('homepage') || document.body.classList.contains('catalogo-page'))
            && 'IntersectionObserver' in window
            && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            const revealObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('resmap-reveal');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1 });
            const revealSelectors = document.body.classList.contains('homepage')
                ? '.home-banner-frame > img, .offer-heading-panel, .offer-track-item, .home-categories h2, .home-category, .home-categories > div:last-child, .home-service-frame > img, .home-service-card, .home-contact-heading-panel, .home-contact-cards > a, .home-contact-cards > div:not(.home-contact-heading-panel), .home-contact-address, .home-footer-grid > div, .home-footer-grid > nav, .home-footer-copy'
                : '.catalogo-heading, .catalogo-master-shell aside, .catalogo-results-toolbar, #catalogo-resultados .catalogo-card, #catalogo-resultados .inventario-pagination, .home-footer-grid > div, .home-footer-grid > nav, .home-footer-copy';
            document.querySelectorAll(revealSelectors).forEach((element) => revealObserver.observe(element));

            const catalogResults = document.getElementById('catalogo-resultados');
            if (catalogResults && 'MutationObserver' in window) {
                const resultSelectors = '.catalogo-card, .inventario-pagination';
                const updateResultAnimations = (node, observe) => {
                    if (!(node instanceof Element)) return;
                    if (node.matches(resultSelectors)) observe(node);
                    node.querySelectorAll(resultSelectors).forEach(observe);
                };
                new MutationObserver((mutations) => {
                    mutations.forEach((mutation) => {
                        mutation.removedNodes.forEach((node) => updateResultAnimations(node, (element) => revealObserver.unobserve(element)));
                        mutation.addedNodes.forEach((node) => updateResultAnimations(node, (element) => revealObserver.observe(element)));
                    });
                }).observe(catalogResults, { childList: true });
            }
        }


        mobileMenuButton?.addEventListener('click', () => {
            const isOpen = staffNavigation.classList.toggle('is-open');
            mobileMenuButton.setAttribute('aria-expanded', String(isOpen));
            mobileMenuButton.setAttribute('aria-label', isOpen ? 'Cerrar menú' : 'Abrir menú');
        });

        profileMenuButton?.addEventListener('click', () => {
            const isHidden = profileMenu.classList.toggle('hidden');
            profileMenuButton.setAttribute('aria-expanded', String(!isHidden));
        });

        document.addEventListener('click', (event) => {
            if (staffNavigation && mobileMenuButton && !staffNavigation.contains(event.target) && !mobileMenuButton.contains(event.target)) {
                staffNavigation.classList.remove('is-open');
                mobileMenuButton.setAttribute('aria-expanded', 'false');
                mobileMenuButton.setAttribute('aria-label', 'Abrir menú');
            }
            if (profileMenu && profileMenuButton && !profileMenuButton.contains(event.target) && !profileMenu.contains(event.target)) {
                profileMenu.classList.add('hidden');
                profileMenuButton.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && profileMenu && !profileMenu.classList.contains('hidden')) {
                profileMenu.classList.add('hidden');
                profileMenuButton.setAttribute('aria-expanded', 'false');
                profileMenuButton.focus();
            }
            if (event.key === 'Escape' && staffNavigation?.classList.contains('is-open')) {
                staffNavigation.classList.remove('is-open');
                mobileMenuButton.setAttribute('aria-expanded', 'false');
                mobileMenuButton.setAttribute('aria-label', 'Abrir menú');
                mobileMenuButton.focus();
            }
        });

    </script>
</body>
</html>
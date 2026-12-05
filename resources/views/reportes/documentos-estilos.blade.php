<style>
    .documentos-cabecera, .documentos-filtros, .documentos-tabla, .documento-modal {
        border: 1px solid rgba(192,106,96,.28);
        border-radius: 1.25rem;
        background: var(--resmap-glass-background) !important;
        box-shadow: 0 18px 45px rgba(100,40,35,.12), inset 0 1px 0 rgba(255,255,255,.82);
        -webkit-backdrop-filter: var(--resmap-glass-backdrop);
        backdrop-filter: var(--resmap-glass-backdrop);
    }
    .documentos-cabecera, .documentos-filtros { padding: 1.25rem 1.5rem; }
    .documentos-tabla { overflow: hidden; }
    .documentos-tabla thead, .documentos-tabla thead tr, .documentos-tabla thead th { background: #b52f25 !important; color: white !important; text-transform: uppercase; font-size: .75rem; }
    .documentos-tabla tbody tr:hover { background: rgba(181,47,37,.12); }
    .documento-btn { display: inline-flex; align-items: center; justify-content: center; border: 1px solid #b52f25; border-radius: .5rem; background: #b52f25; padding: .6rem 1rem; color: white; font-weight: 700; text-align: center; }
    .documento-btn:hover { background: #8f241d; }
    .documento-btn:disabled { opacity: .5; cursor: not-allowed; }
    .documento-modal { position: fixed; inset: 0; margin: auto; width: min(42rem, calc(100% - 2rem)); max-width: none; max-height: calc(100% - 2rem); overflow: auto; padding: 0; color: #241817; }
    .documento-modal-ancho { width: min(58rem, calc(100% - 2rem)); }
    .documento-modal::backdrop { background: rgba(36,24,23,.6); }
    .documento-form { display: grid; gap: 1rem; padding: 1.5rem; }
    .documento-modal-heading { display: flex; align-items: center; justify-content: space-between; gap: 1rem; border-bottom: 1px solid #ead8d5; padding-bottom: 1rem; }
    .documento-modal-heading h2 { color: #721d18; font-size: 1.25rem; font-weight: 900; }
    .documento-cerrar { color: #721d18; font-size: 1.75rem; line-height: 1; }
    .documento-grid { display: grid; gap: .875rem; grid-template-columns: repeat(2, minmax(0,1fr)); }
    .documento-wide { grid-column: 1 / -1; }
    .documento-form label, .documentos-filtros label { display: block; margin-bottom: .3rem; font-size: .875rem; font-weight: 700; }
    .documento-form label span { font-weight: 400; color: #65504c; }
    .documento-form input:not([type=checkbox]), .documento-form textarea, .documentos-filtros input {
        width: 100%; min-width: 0; min-height: 44px; border: 1px solid #d9aaa3; border-radius: .5rem; background: transparent; padding: .65rem .75rem; color: #241817;
    }
    body.estilo-moderno .documento-form :is(input:not([type=checkbox]), textarea),
    body.estilo-moderno .documentos-filtros input {
        background: transparent !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
        box-shadow: none !important;
    }
    .documento-form input:focus, .documento-form textarea:focus, .documento-select-trigger:focus-visible { outline: 2px solid #b52f25; outline-offset: 1px; }
    .documento-inline, .documento-telefono, .documento-acciones { display: flex; gap: .5rem; }
    .documento-telefono { gap: 0; }
    .documento-telefono span { display: flex; align-items: center; flex-shrink: 0; border: 1px solid #d9aaa3; border-right: 0; border-radius: .5rem 0 0 .5rem; padding: 0 .75rem; }
    .documento-telefono input { border-radius: 0 .5rem .5rem 0 !important; }
    .documento-acciones { justify-content: flex-end; flex-wrap: wrap; border-top: 1px solid #ead8d5; padding-top: 1rem; }
    .documento-error { border-radius: .5rem; background: #fef2f2; padding: .75rem; color: #991b1b; }
    .guia-productos-seccion { display: grid; gap: .75rem; border: 1px solid #e1b7b1; border-radius: .75rem; padding: 1rem; }
    .guia-productos-fila { display: grid; grid-template-columns: minmax(0, 1fr) 10rem 2.75rem; align-items: end; gap: .75rem; padding: .75rem; border: 1px solid #ead8d5; border-radius: .5rem; }
    .guia-productos-nombre { min-width: 0; overflow-wrap: anywhere; }
    .guia-productos-nombre strong, .guia-productos-nombre span { display: block; }
    .guia-productos-nombre span { color: #65504c; font-size: .8rem; }
    .guia-cantidad-controles { display: flex; align-items: stretch; gap: .25rem; }
    .guia-cantidad-controles input { text-align: center; padding-inline: .25rem !important; }
    .guia-cantidad-controles button { flex: 0 0 2.25rem; border: 1px solid #b52f25; border-radius: .5rem; background: #b52f25; color: #fff; font-size: 1.25rem; font-weight: bold; }
    .guia-cantidad-controles button:hover { background: #8f241d; }
    .guia-productos-quitar { display: flex; width: 2.75rem; height: 2.75rem; align-items: center; justify-content: center; border: 1px solid #b52f25; border-radius: .5rem; background: #b52f25; color: #fff; }
    .guia-productos-quitar:hover { background: #8f241d; }
    .guia-productos-quitar svg { width: 1.15rem; height: 1.15rem; fill: none; stroke: currentColor; stroke-width: 1.8; }
    .documento-select { position: relative; }
    .documento-select:has([aria-expanded="true"]) { z-index: 20; }
    .documento-select select { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .documento-select-trigger { display: flex; align-items: center; justify-content: space-between; gap: .5rem; width: 100%; min-height: 44px; border: 1px solid #d9aaa3; border-radius: .5rem; background: transparent; padding: .65rem .75rem; text-align: left; }
    body.estilo-moderno .documento-select-trigger { background: transparent !important; }
    .documento-select-trigger svg { width: 16px; height: 16px; flex: none; fill: none; stroke: #721d18; stroke-width: 2; }
    .documento-select-trigger:disabled { background: #e5e7eb; border-color: #b6bdc7; color: #4b5563; cursor: not-allowed; opacity: 1; }
    .documento-select-menu { position: absolute; top: calc(100% + 6px); left: 0; z-index: 30; width: 100%; max-height: 220px; overflow-y: auto; padding: 6px; border: 1px solid #d9aaa3; border-radius: .6rem; background: rgba(255,250,248,.96); box-shadow: 0 14px 34px rgba(72,28,24,.22); backdrop-filter: var(--resmap-glass-backdrop); }
    body.estilo-clasico .documento-select-menu { background: #fff; }
    .documento-select-menu[hidden] { display: none; }
    .documento-select-menu button { display: block; width: 100%; border: 0; border-radius: .4rem; padding: .6rem; text-align: left; }
    .documento-select-menu button:hover, .documento-select-menu button:focus-visible { background: #f7e8e6; }
    @media (max-width: 640px) { .documento-grid { grid-template-columns: minmax(0,1fr); } .documento-wide { grid-column: auto; } .documento-form { padding: 1rem; } .guia-productos-fila { grid-template-columns: minmax(0,1fr) 9rem 2.75rem; gap: .5rem; padding: .5rem; } .guia-productos-nombre { grid-column: 1 / -1; } .guia-productos-nombre + div { grid-column: 2; } }
</style>

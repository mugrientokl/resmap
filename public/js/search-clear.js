(() => {
    const inicializarBuscadores = () => {
    const esBuscador = (input) => {
        if (!(input instanceof HTMLInputElement)) return false;
        if (input.type === 'search') return true;
        const valor = [
            input.id,
            input.name,
            input.placeholder,
            input.getAttribute('aria-label') ?? '',
        ].join(' ').toLocaleLowerCase('es');
        return input.hasAttribute('data-buscar-producto')
            || /(buscar|búsqueda|busqueda|search)/.test(valor)
            || input.classList.contains('inventario-search-input')
            || ['movement-filter-product-search', 'buscar-producto', 'catalogo-buscar', 'clientes-buscar'].includes(input.id);
    };

    const actualizarBoton = (input, boton) => {
        boton.hidden = input.value.length === 0;
        boton.setAttribute('aria-hidden', String(input.value.length === 0));
    };

    document.querySelectorAll('input').forEach((input) => {
        if (!esBuscador(input) || input.dataset.searchClear === 'true') return;
        input.dataset.searchClear = 'true';

        const contenedor = input.closest('.resmap-search-shell, .inventario-search-shell')
            || input.parentElement;
        if (!contenedor) return;

        contenedor.style.position = 'relative';
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'resmap-search-clear';
        boton.hidden = true;
        boton.setAttribute('aria-label', 'Borrar búsqueda');
        boton.setAttribute('title', 'Borrar búsqueda');
        boton.innerHTML = '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15"/></svg>';
        contenedor.appendChild(boton);

        actualizarBoton(input, boton);
        input.addEventListener('input', () => actualizarBoton(input, boton));
        input.addEventListener('change', () => actualizarBoton(input, boton));
        boton.addEventListener('click', () => {
            input.value = '';
            actualizarBoton(input, boton);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            input.focus();
        });
    });

    window.actualizarControlesBusqueda = () => {
        document.querySelectorAll('input[data-search-clear="true"]').forEach((input) => {
            const contenedor = input.closest('.resmap-search-shell, .inventario-search-shell') || input.parentElement;
            const boton = contenedor?.querySelector('.resmap-search-clear');
            if (boton) actualizarBoton(input, boton);
        });
    };
    };

    inicializarBuscadores();
    if (typeof MutationObserver !== 'undefined' && document.body) {
        const observer = new MutationObserver(() => {
            window.actualizarControlesBusqueda?.();
            document.querySelectorAll('input').forEach((input) => {
                if (input.dataset.searchClear === 'true') return;
                inicializarBuscadores();
            });
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }
})();

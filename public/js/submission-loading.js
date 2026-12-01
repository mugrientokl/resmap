(() => {
    const estados = new Map();
    const formulariosEnProceso = new WeakSet();

    function iniciar(boton, texto) {
        if (!(boton instanceof HTMLButtonElement) || estados.has(boton)) return;

        const contenido = Array.from(boton.childNodes);
        const ariaBusy = boton.getAttribute('aria-busy');
        const ariaDisabled = boton.getAttribute('aria-disabled');
        const ariaLabel = boton.getAttribute('aria-label');
        const etiqueta = ariaLabel || boton.textContent.trim();
        const estado = document.createElement('span');
        estado.className = 'resmap-loading-content';
        estado.setAttribute('role', 'status');
        estado.setAttribute('aria-live', 'polite');
        const spinner = document.createElement('span');
        spinner.className = 'resmap-loading-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        const mensaje = document.createElement('span');
        mensaje.textContent = texto || boton.dataset.loadingText || (etiqueta ? `Procesando: ${etiqueta}` : 'Procesando…');
        estado.append(spinner, mensaje);

        estados.set(boton, { contenido, ariaBusy, ariaDisabled, ariaLabel });
        boton.replaceChildren(estado);
        boton.classList.add('resmap-loading-button');
        boton.setAttribute('aria-busy', 'true');
        boton.setAttribute('aria-disabled', 'true');
        if (ariaLabel) boton.setAttribute('aria-label', mensaje.textContent);
    }

    function detener(boton) {
        const estado = estados.get(boton);
        if (!estado) return;

        boton.replaceChildren(...estado.contenido);
        boton.classList.remove('resmap-loading-button');
        for (const [atributo, valor] of [['aria-busy', estado.ariaBusy], ['aria-disabled', estado.ariaDisabled], ['aria-label', estado.ariaLabel]]) {
            if (valor === null) boton.removeAttribute(atributo);
            else boton.setAttribute(atributo, valor);
        }
        estados.delete(boton);
    }

    function iniciarFormulario(formulario, submitter) {
        if (formulariosEnProceso.has(formulario)) return;
        const boton = submitter instanceof HTMLButtonElement
            ? submitter
            : formulario.querySelector('button[type="submit"], button:not([type])');
        if (!boton) return;
        formulariosEnProceso.add(formulario);
        iniciar(boton);
    }

    window.resmapLoading = { iniciar, detener, iniciarFormulario };

    document.addEventListener('submit', event => {
        if (formulariosEnProceso.has(event.target)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.addEventListener('submit', event => {
        const formulario = event.target;
        if (!(formulario instanceof HTMLFormElement) || event.defaultPrevented
            || (formulario.target && formulario.target !== '_self')) return;
        iniciarFormulario(formulario, event.submitter);
    });

    window.addEventListener('pageshow', () => {
        for (const boton of estados.keys()) {
            if (boton.form) formulariosEnProceso.delete(boton.form);
            detener(boton);
        }
    });
})();

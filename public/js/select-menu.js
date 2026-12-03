(() => {
    const controles = new WeakMap();

    window.posicionarMenuSelect = (trigger, menu) => {
        if (menu.hidden || menu.classList.contains('hidden')) return;

        const control = controles.get(menu) || {
            trigger,
            alturaMaxima: parseFloat(getComputedStyle(menu).maxHeight) || Infinity,
        };
        controles.set(menu, control);
        const rect = trigger.getBoundingClientRect();
        let limiteSuperior = 8;
        let limiteInferior = window.innerHeight - 8;
        for (let padre = trigger.parentElement; padre; padre = padre.parentElement) {
            if (!/(auto|scroll|hidden|clip)/.test(getComputedStyle(padre).overflowY)) continue;
            const borde = padre.getBoundingClientRect();
            limiteSuperior = Math.max(limiteSuperior, borde.top + padre.clientTop);
            limiteInferior = Math.min(limiteInferior, borde.top + padre.clientTop + padre.clientHeight);
        }

        const debajo = Math.max(0, limiteInferior - rect.bottom - 8);
        const encima = Math.max(0, rect.top - limiteSuperior - 8);
        const altura = Math.min(menu.scrollHeight, control.alturaMaxima);
        const haciaArriba = altura > debajo && encima > debajo;
        menu.style.top = haciaArriba ? 'auto' : 'calc(100% + 8px)';
        menu.style.bottom = haciaArriba ? 'calc(100% + 8px)' : 'auto';
        menu.style.maxHeight = `${Math.min(altura, haciaArriba ? encima : debajo)}px`;
        menu.dataset.selectMenuPosicionado = 'true';
    };

    const actualizarMenus = () => {
        document.querySelectorAll('[data-select-menu-posicionado]').forEach(menu => {
            window.posicionarMenuSelect(controles.get(menu).trigger, menu);
        });
    };
    window.addEventListener('resize', actualizarMenus);
    document.addEventListener('scroll', actualizarMenus, true);
})();

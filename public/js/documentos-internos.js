function resmapDocumentoUuid() {
    if (typeof crypto.randomUUID === 'function') return crypto.randomUUID();
    return '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, c =>
        (Number(c) ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> Number(c) / 4).toString(16));
}

async function resmapDocumentoFetch(url, datos = null) {
    const opciones = {headers: {'Accept': 'application/json'}};
    if (datos !== null) {
        opciones.method = 'POST';
        opciones.headers['Content-Type'] = 'application/json';
        opciones.headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
        opciones.body = JSON.stringify(datos);
    }
    const respuesta = await fetch(url, opciones);
    const contenido = await respuesta.json();
    if (!respuesta.ok) throw new Error(Object.values(contenido.errors || {}).flat().join(' ') || contenido.message || 'No se pudo completar la operación.');
    return contenido;
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.documento-form select, .documentos-filtros select').forEach(select => {
        const wrapper = document.createElement('div');
        wrapper.className = 'documento-select';
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        select.before(wrapper);
        wrapper.append(select);
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'documento-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-label', document.querySelector(`label[for="${select.id}"]`)?.textContent.trim() || 'Seleccionar opción');
        trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>';
        const menu = document.createElement('div');
        menu.className = 'documento-select-menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;
        wrapper.append(trigger, menu);
        const close = () => { menu.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };
        const render = () => {
            trigger.disabled = select.disabled;
            trigger.querySelector('span').textContent = select.selectedOptions[0]?.textContent || 'Seleccionar';
            menu.replaceChildren();
            Array.from(select.options).forEach(option => {
                if (option.disabled) return;
                const button = document.createElement('button');
                button.type = 'button';
                button.setAttribute('role', 'option');
                button.setAttribute('aria-selected', String(option.selected));
                button.textContent = option.textContent;
                button.addEventListener('click', () => {
                    select.value = option.value;
                    select.dispatchEvent(new Event('input', {bubbles: true}));
                    select.dispatchEvent(new Event('change', {bubbles: true}));
                    close(); trigger.focus();
                });
                menu.append(button);
            });
        };
        trigger.addEventListener('click', () => {
            if (!menu.hidden) { close(); return; }
            document.querySelectorAll('.documento-select-menu').forEach(other => {
                other.hidden = true;
                other.parentElement.querySelector('.documento-select-trigger').setAttribute('aria-expanded', 'false');
            });
            render(); menu.hidden = false; trigger.setAttribute('aria-expanded', 'true');
            window.posicionarMenuSelect(trigger, menu);
        });
        wrapper.addEventListener('keydown', event => { if (event.key === 'Escape' && !menu.hidden) { event.stopPropagation(); close(); trigger.focus(); } });
        document.addEventListener('click', event => { if (!wrapper.contains(event.target)) close(); });
        select.addEventListener('change', render);
        select.addEventListener('invalid', event => {
            event.preventDefault();
            const error = select.form?.querySelector('[role="alert"]');
            if (error) {
                error.textContent = `Selecciona una opción para ${trigger.getAttribute('aria-label').replace(/\s*\*$/, '')}.`;
                error.hidden = false;
            }
            trigger.focus();
        });
        select.form?.addEventListener('reset', () => setTimeout(render, 0));
        new MutationObserver(render).observe(select, {childList: true, subtree: true, attributes: true, attributeFilter: ['disabled']});
        render();
    });
});

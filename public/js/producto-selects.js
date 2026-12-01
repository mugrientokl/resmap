document.querySelectorAll('.producto-form select').forEach(select => {
    if (select.dataset.productoSelect === 'true') return;
    select.dataset.productoSelect = 'true';

    const wrapper = document.createElement('div');
    wrapper.className = 'producto-custom-select mt-1';
    select.before(wrapper);
    wrapper.appendChild(select);
    select.classList.remove('mt-1');

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'producto-select-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute(
        'aria-label',
        document.querySelector(`label[for="${select.id}"]`)?.textContent.trim() || 'Seleccionar opción'
    );
    trigger.innerHTML = '<span></span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>';
    wrapper.appendChild(trigger);

    const menu = document.createElement('div');
    menu.className = 'producto-select-menu';
    menu.setAttribute('role', 'listbox');
    menu.hidden = true;
    wrapper.appendChild(menu);

    const render = () => {
        const selectedOption = select.options[select.selectedIndex];
        trigger.querySelector('span').textContent = selectedOption?.textContent.trim() || 'Selecciona una opción';
        menu.replaceChildren();

        Array.from(select.options).forEach(option => {
            const button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('role', 'option');
            button.setAttribute('aria-selected', String(option.value === select.value));
            button.textContent = option.textContent;
            button.addEventListener('click', () => {
                select.value = option.value;
                trigger.setAttribute('aria-expanded', 'false');
                menu.hidden = true;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                render();
                trigger.focus();
            });
            menu.appendChild(button);
        });
    };

    const close = () => {
        trigger.setAttribute('aria-expanded', 'false');
        menu.hidden = true;
    };

    trigger.addEventListener('click', () => {
        const isOpen = trigger.getAttribute('aria-expanded') === 'true';
        document.querySelectorAll('.producto-select-trigger[aria-expanded="true"]').forEach(other => {
            if (other !== trigger) {
                other.setAttribute('aria-expanded', 'false');
                other.closest('.producto-custom-select')?.querySelector('.producto-select-menu')?.setAttribute('hidden', '');
            }
        });
        trigger.setAttribute('aria-expanded', String(!isOpen));
        menu.hidden = isOpen;
    });

    wrapper.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            close();
            trigger.focus();
        }
    });
    const label = document.querySelector(`label[for="${select.id}"]`);
    label?.addEventListener('click', event => {
        event.preventDefault();
        trigger.click();
    });
    document.addEventListener('click', event => {
        if (!wrapper.contains(event.target)) close();
    });
    select.addEventListener('change', render);
    render();
});

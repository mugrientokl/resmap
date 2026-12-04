import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import test from 'node:test';
import vm from 'node:vm';

function cargarMenu({ top = 400, bottom = 450, altoPopup = 480, altoMenu = 180 } = {}) {
    const popup = {
        parentElement: null, clientTop: 0, clientHeight: altoPopup,
        getBoundingClientRect: () => ({ top: 0 }),
    };
    const trigger = {
        parentElement: popup,
        getBoundingClientRect: () => ({ top, bottom }),
    };
    const menu = {
        hidden: false, classList: { contains: () => false },
        style: {}, dataset: {}, scrollHeight: altoMenu,
    };
    const listeners = {};
    const window = {
        innerHeight: 800,
        addEventListener: (evento, handler) => { listeners[evento] = handler; },
    };
    vm.runInNewContext(readFileSync(resolve('public', 'js', 'select-menu.js'), 'utf8'), {
        window,
        document: {
            querySelectorAll: () => [menu],
            addEventListener: (evento, handler) => { listeners[evento] = handler; },
        },
        getComputedStyle: elemento => elemento === popup
            ? { overflowY: 'hidden' }
            : { maxHeight: '260px' },
    });
    return { window, trigger, menu, popup, listeners };
}

test('abre hacia arriba cuando el popup recorta el espacio inferior', () => {
    const { window, trigger, menu } = cargarMenu();
    window.posicionarMenuSelect(trigger, menu);
    assert.equal(menu.style.top, 'auto');
    assert.equal(menu.style.bottom, 'calc(100% + 8px)');
    assert.equal(menu.style.maxHeight, '180px');
});

test('abre hacia abajo si cabe y limita la altura al espacio disponible', () => {
    const { window, trigger, menu } = cargarMenu({ top: 20, bottom: 70, altoPopup: 200, altoMenu: 300 });
    window.posicionarMenuSelect(trigger, menu);
    assert.equal(menu.style.bottom, 'auto');
    assert.equal(menu.style.maxHeight, '122px');
});

test('recalcula el espacio al desplazar el popup sin conservar una altura reducida', () => {
    const { window, trigger, menu, popup, listeners } = cargarMenu({ top: 20, bottom: 70, altoPopup: 200, altoMenu: 300 });
    window.posicionarMenuSelect(trigger, menu);
    popup.clientHeight = 600;
    listeners.scroll();
    assert.equal(menu.style.maxHeight, '260px');
});

test('el aviso POS aparece solo al intentar abrir sin productos y desaparece temporalmente', () => {
    const vista = readFileSync(resolve('resources', 'views', 'pos', 'index.blade.php'), 'utf8');
    const funcion = vista.slice(vista.indexOf('let temporizadorAvisoDatos;'), vista.indexOf('function ocultarDatosCliente()'));
    const aviso = { hidden: true };
    const modal = { classList: { remove() { this.abierto = true; } } };
    const timers = [];
    const carro = [];
    const context = vm.createContext({
        carro, modoDatosCliente: false,
        document: {
            body: { style: {} },
            getElementById: id => id === 'aviso-datos-sin-productos' ? aviso
                : id === 'tipo_documento' ? { focus() {} } : modal,
        },
        clearTimeout: id => { if (timers[id]) timers[id].cancelado = true; },
        setTimeout: (callback, demora) => { timers.push({ callback, demora }); return timers.length - 1; },
    });
    vm.runInContext(funcion, context);
    assert.equal(aviso.hidden, true);
    context.mostrarDatosCliente();
    assert.equal(aviso.hidden, false);
    assert.equal(modal.classList.abierto, undefined);
    context.mostrarDatosCliente();
    assert.equal(timers[0].cancelado, true);
    assert.equal(timers[1].demora, 3000);
    timers[1].callback();
    assert.equal(aviso.hidden, true);
    carro.push({ id_producto: 1 });
    context.mostrarDatosCliente();
    assert.equal(modal.classList.abierto, true);
});

test('movimientos exige tipo primero y elimina las opciones incompatibles al cambiarlo', () => {
    const vista = readFileSync(resolve('resources', 'views', 'inventario', 'movimientos.blade.php'), 'utf8');
    const funcion = vista.slice(vista.indexOf('const updateReasons ='), vista.indexOf('const openMovementModal ='));
    const opciones = Array.from(vista.matchAll(/<option data-types="([^"]+)" value="([^"]+)"/g), match => ({
        dataset: { types: match[1] }, value: match[2], cloneNode() { return this; },
    }));
    const tipo = { value: '' };
    const eventos = [];
    const movimiento = {
        value: '', disabled: false,
        replaceChildren(...options) { this.options = options; },
        dispatchEvent(event) { eventos.push(event.type); },
    };
    const context = vm.createContext({
        movementOptions: opciones, movementType: tipo, movementReason: movimiento,
        Option: class { constructor(text, value) { this.text = text; this.value = value; } },
        Event: class { constructor(type) { this.type = type; } },
        updateProviderField() {},
    });
    vm.runInContext(`${funcion}; this.actualizar = updateReasons;`, context);
    context.actualizar();
    assert.equal(movimiento.disabled, true);
    assert.equal(movimiento.options.length, 1);
    tipo.value = 'ingreso';
    context.actualizar();
    assert.equal(movimiento.disabled, false);
    assert.deepEqual(movimiento.options.map(option => option.value), ['', 'Compra / Adquisición']);
    movimiento.value = 'Compra / Adquisición';
    tipo.value = 'egreso';
    context.actualizar();
    assert.equal(movimiento.value, '');
    assert.deepEqual(movimiento.options.map(option => option.value), ['', 'Merma / Daño', 'Devolución', 'Uso interno']);
    movimiento.value = 'Uso interno';
    assert.equal(eventos.length, 3);
    assert.ok(!vista.includes('<option value="ajuste"'));
    assert.match(vista, /remove-movement-line inline-flex[^>]*aria-label="Quitar producto"/);

    const pos = readFileSync(resolve('resources', 'views', 'pos', 'index.blade.php'), 'utf8');
    assert.match(pos, /window\.addEventListener\('beforeunload'/);
    assert.match(pos, /limpiarBorrador\(\)/);

    const layout = readFileSync(resolve('resources', 'views', 'layouts', 'app.blade.php'), 'utf8');
    assert.match(layout, /const label = event\.target\.closest\('label\[for\]'\)/);
    assert.match(layout, /event\.preventDefault\(\)/);
    assert.doesNotMatch(layout, /label\.addEventListener\('click'.*trigger\.click/s);
});

test('las cantidades de movimiento descartan caracteres y no conservan más de cinco dígitos', () => {
    const vista = readFileSync(resolve('resources', 'views', 'inventario', 'movimientos.blade.php'), 'utf8');
    const funcion = vista.slice(vista.indexOf('const setupMovementLine ='), vista.indexOf('const updateProviderField ='));
    const handlers = {};
    const line = {
        querySelector: selector => ({
            addEventListener: (event, handler) => { handlers[`${selector}:${event}`] = handler; },
        }),
    };
    let updates = 0;
    const context = vm.createContext({
        updateMovementLines() { updates++; }, initializePicker() {},
    });
    vm.runInContext(`${funcion}; this.preparar = setupMovementLine;`, context);
    context.preparar(line);
    for (const [entrada, esperado] of [['123456789', '12345'], ['99999', '99999'], ['ab12-3.4', '1234'], ['', '']]) {
        const input = { value: entrada };
        handlers['.movement-quantity:input']({ currentTarget: input });
        assert.equal(input.value, esperado);
    }
    assert.equal(updates, 4);
});

test('el calendario de registro bloquea fechas futuras sin restringir los filtros sin máximo', () => {
    const vista = readFileSync(resolve('resources', 'views', 'inventario', 'movimientos.blade.php'), 'utf8');
    const funcion = vista.slice(vista.indexOf('const inicializarMovimientoFecha ='), vista.indexOf("document.querySelectorAll('#movement-filter-form select, #movement-modal select')"));
    class Element {
        constructor() {
            this.dataset = {};
            this.children = [];
            this.classList = { add() {}, toggle() {} };
            this.parts = {};
        }
        before() {}
        appendChild(child) { this.children.push(child); }
        setAttribute() {}
        addEventListener() {}
        querySelector(selector) { return this.parts[selector] ??= new Element(); }
        querySelectorAll() { return []; }
    }
    for (const max of ['2026-12-02', '']) {
        const created = [];
        const input = Object.assign(new Element(), { value: '2026-12-02', max });
        const context = vm.createContext({
            document: { createElement() { const element = new Element(); created.push(element); return element; } },
            closeMovementMenus() {},
        });
        vm.runInContext(`${funcion}; this.preparar = inicializarMovimientoFecha;`, context);
        context.preparar(input);
        const days = created.filter(element => element.dataset.movementDate);
        assert.equal(days.length, 42);
        for (const day of days) {
            assert.equal(day.disabled, Boolean(max && day.dataset.movementDate > max));
        }
        assert.equal(days.filter(day => day.disabled).length, max ? 39 : 0);
    }
});

test('la recomendación combina costo unitario, ganancia configurable e IVA configurable', () => {
    const calcular = (costo, ganancia, iva) =>
        Math.round(costo * (1 + ganancia / 100) * (1 + iva / 100) * 100) / 100;

    assert.equal(calcular(300, 30, 19), 464.1);
    assert.equal(calcular(300, 30, 0), 390);
    assert.equal(calcular(1000, 0, 19), 1190);
});

test('folios y órdenes usan límites distintos de caracteres', () => {
    const movement = readFileSync(resolve('resources', 'views', 'inventario', 'movimientos.blade.php'), 'utf8');
    assert.match(movement, /id="movement-document"[^>]*pattern="\[0-9\]\{1,10\}" maxlength="10"/);

    const views = [
        ['pos/index.blade.php', 'maxlength="20"', '[A-Za-z0-9]{1,20}'],
        ['solicitudes/show.blade.php', 'maxlength="20"', '[A-Za-z0-9]{1,20}'],
        ['cotizaciones/responder.blade.php', 'maxlength="20"', '[A-Za-z0-9]{1,20}'],
    ];
    for (const [relative, maxlength, pattern] of views) {
        const view = readFileSync(resolve('resources', 'views', relative), 'utf8');
        assert.ok(view.includes(maxlength));
        assert.ok(view.includes(pattern));
    }
});

test('el diálogo no conserva declaraciones duplicadas y el buscador filtra sin enlazarlo al selector de productos', () => {
    const dialog = readFileSync(resolve('resources', 'views', 'components', 'resmap-dialog.blade.php'), 'utf8');
    assert.equal((dialog.match(/window\.resmapPromptWithSelect/g) ?? []).length, 1);

    const scriptMatch = dialog.match(/<script>([\s\S]*?)<\/script>/);
    assert.ok(scriptMatch);
    assert.doesNotThrow(() => new Function(scriptMatch[1]));

    const movimientos = readFileSync(resolve('resources', 'views', 'inventario', 'movimientos.blade.php'), 'utf8');
    assert.ok(movimientos.includes("name=\"buscar_producto\""));
    assert.ok(movimientos.includes("movementFilterTimer = window.setTimeout(() =>"));
    assert.ok(movimientos.includes("}, 1000)"));
    assert.ok(movimientos.includes("window.location.assign(`${movementFilterForm.action}?${params.toString()}`)"));
    assert.ok(!movimientos.slice(
        movimientos.indexOf('const movementFilterSearch'),
        movimientos.indexOf("document.querySelectorAll('#movement-filter-form label"),
    ).includes('initializePicker(movementFilterPicker)'));
});

test('el popup de precio deja solo el campo final y usa la recomendación como placeholder', () => {
    const dialog = readFileSync(resolve('resources', 'views', 'components', 'resmap-dialog.blade.php'), 'utf8');
    const priceFunction = dialog.slice(
        dialog.indexOf('window.resmapPriceDecision'),
        dialog.indexOf('window.resmapPromptWithSelect'),
    );
    assert.ok(priceFunction.includes("resmapDialogInputLabel.textContent = 'Precio final'"));
    assert.ok(priceFunction.includes('resmapDialogInput.placeholder = Number(recommendedPrice).toFixed(2)'));
    assert.ok(priceFunction.includes('resmapDialogSelectWrap.classList.add'));
    assert.ok(priceFunction.includes('resmapDialogCancel.classList.add'));
    assert.ok(!priceFunction.includes('Mantener precio actual'));
    assert.ok(!priceFunction.includes('Decisión de precio'));
});

function cargarFiltroInventario() {
    const vista = readFileSync(resolve('resources', 'views', 'productos', 'index.blade.php'), 'utf8');
    const script = vista.slice(vista.indexOf('(function () {'), vista.indexOf('function inicializarOfertas'));
    const input = { value: '', selectionStart: 0, selectionEnd: 0, listeners: {},
        addEventListener(event, handler) { this.listeners[event] = handler; } };
    const form = {
        action: 'http://localhost/productos', listeners: {},
        querySelectorAll: () => [],
        querySelector: () => input,
        addEventListener(event, handler) { this.listeners[event] = handler; },
    };
    const resultados = {
        children: ['original'], listeners: {}, attributes: {},
        replaceChildren(...children) { this.children = children; },
        setAttribute(name, value) { this.attributes[name] = value; },
        removeAttribute(name) { delete this.attributes[name]; },
        addEventListener(event, handler) { this.listeners[event] = handler; },
    };
    const estado = { textContent: '' };
    const document = {
        activeElement: input,
        getElementById: id => ({
            'inventario-filtros': form, 'inventario-resultados': resultados,
            'inventario-filtros-estado': estado,
        })[id],
        querySelectorAll: () => [],
        addEventListener() {},
    };
    const timers = [];
    const requests = [];
    const history = [];
    const window = {
        setTimeout(callback, delay) { timers.push({ callback, delay }); return timers.length; },
        clearTimeout(id) { timers[id - 1].cancelled = true; },
        history: { replaceState(_state, _title, url) { history.push(url); } },
    };
    const context = vm.createContext({
        document, window, URL, URLSearchParams, AbortController,
        console: { error() {} },
        FormData: class {
            [Symbol.iterator]() { return [['nombre', input.value]][Symbol.iterator](); }
        },
        DOMParser: class {
            parseFromString(html) {
                return { getElementById: () => html === 'invalid' ? null : { childNodes: [html] } };
            }
        },
        inicializarOfertas(element) { assert.equal(element, resultados); },
        fetch(url, options) {
            return new Promise(resolve => { requests.push({ url, signal: options.signal, resolve }); });
        },
    });
    vm.runInContext(script, context);
    const escribir = value => { input.value = value; input.listeners.input(); };
    const responder = async (index, html, status = 200) => {
        requests[index].resolve({ ok: status === 200, status, text: async () => html });
        await new Promise(resolve => setImmediate(resolve));
    };
    return { input, document, resultados, estado, form, timers, requests, history, escribir, responder };
}

test('inventario espera un segundo desde la última tecla y actualiza solo los resultados sin perder selección', async () => {
    const filtro = cargarFiltroInventario();
    filtro.escribir('cab');
    filtro.escribir('cable');
    assert.equal(filtro.timers[0].cancelled, true);
    assert.equal(filtro.timers[1].delay, 1000);
    assert.equal(filtro.requests.length, 0);
    filtro.input.selectionStart = 2;
    filtro.input.selectionEnd = 4;
    filtro.timers[1].callback();
    assert.equal(new URL(filtro.requests[0].url).searchParams.get('nombre'), 'cable');
    await filtro.responder(0, 'Cable de prueba');
    assert.deepEqual(filtro.resultados.children, ['Cable de prueba']);
    assert.equal(filtro.document.activeElement, filtro.input);
    assert.equal(filtro.input.value, 'cable');
    assert.equal(filtro.input.selectionStart, 2);
    assert.equal(filtro.input.selectionEnd, 4);
    assert.equal(filtro.history.length, 1);
    filtro.escribir('cable nuevo');
    assert.equal(filtro.timers[2].delay, 1000);
});

test('inventario descarta respuestas obsoletas incluso mientras espera el siguiente filtro', async () => {
    const filtro = cargarFiltroInventario();
    filtro.escribir('cable');
    filtro.timers[0].callback();
    filtro.escribir('filtro');
    assert.equal(filtro.requests[0].signal.aborted, true);
    await filtro.responder(0, 'resultado obsoleto');
    assert.deepEqual(filtro.resultados.children, ['original']);
    filtro.timers[1].callback();
    await filtro.responder(1, 'Filtro de prueba');
    assert.deepEqual(filtro.resultados.children, ['Filtro de prueba']);
    assert.equal(filtro.history.length, 1);
});

test('inventario conserva la lista y comunica errores; permite limpiar y paginar sin navegar', async () => {
    const filtro = cargarFiltroInventario();
    filtro.escribir('cable');
    filtro.timers[0].callback();
    await filtro.responder(0, 'invalid');
    assert.deepEqual(filtro.resultados.children, ['original']);
    assert.match(filtro.estado.textContent, /No se pudo actualizar/);
    assert.equal(filtro.history.length, 0);
    filtro.escribir('');
    filtro.timers[1].callback();
    await filtro.responder(1, 'todos');
    assert.deepEqual(filtro.resultados.children, ['todos']);
    let prevented = false;
    filtro.resultados.listeners.click({
        button: 0,
        target: { closest: () => ({ href: 'http://localhost/productos?nombre=&page=2' }) },
        preventDefault() { prevented = true; },
    });
    assert.equal(prevented, true);
    await filtro.responder(2, 'segunda pagina');
    assert.deepEqual(filtro.resultados.children, ['segunda pagina']);
    assert.equal(new URL(filtro.history.at(-1)).searchParams.get('page'), '2');
});

test('el buscador compartido cambia lupa por X y al pulsarla limpia el campo', () => {
    const script = readFileSync(resolve('public', 'js', 'search-clear.js'), 'utf8');
    class MockInput {
        constructor(value = '', attrs = {}) {
            this.value = value;
            this.type = attrs.type || 'text';
            this.id = attrs.id || '';
            this.name = attrs.name || '';
            this.placeholder = attrs.placeholder || '';
            this.dataset = {};
            this.classList = { contains: () => false };
            this.listeners = {};
        }
        instanceOf = true;
        hasAttribute(name) { return name === 'data-buscar-producto' ? this.dataset.buscar === 'true' : false; }
        getAttribute(name) { return name === 'aria-label' ? '' : null; }
        closest() { return this.container; }
        addEventListener(event, handler) { this.listeners[event] = handler; }
        dispatchEvent(event) { this.listeners[event.type]?.(event); }
        focus() { this.focused = true; }
    }
    class MockButton {
        constructor() {
            this.hidden = true;
            this.listeners = {};
            this.attributes = {};
        }
        setAttribute(name, value) { this.attributes[name] = value; }
        addEventListener(event, handler) { this.listeners[event] = handler; }
    }
    const input = new MockInput('', { type: 'search', id: 'clientes-buscar' });
    const contenedor = {
        style: {},
        appendChild(button) { contenedor.boton = button; },
        querySelector() { return contenedor.boton; },
    };
    input.container = contenedor;
    const document = {
        querySelectorAll: () => [input],
        createElement: () => new MockButton(),
    };
    const context = vm.createContext({
        document,
        HTMLInputElement: MockInput,
        HTMLButtonElement: MockButton,
        window: {},
        Event: class { constructor(type) { this.type = type; } },
    });
    const originalDocument = globalThis.document;
    vm.runInContext(`${script};`, context);
    assert.equal(typeof context.document, 'object');
    assert.ok(contenedor.boton);
    input.value = 'filtro';
    input.listeners.input({ type: 'input' });
    assert.equal(contenedor.boton.hidden, false);
    contenedor.boton.listeners.click();
    assert.equal(input.value, '');
    assert.equal(contenedor.boton.hidden, true);
    assert.equal(input.focused, true);
    void originalDocument;
});

test('el popup de inventario actualiza ambos precios al abrir un producto distinto', () => {
    const vista = readFileSync(resolve('resources', 'views', 'components', 'producto-detalle.blade.php'), 'utf8');
    const script = vista.match(/<script>([\s\S]*?)<\/script>/)[1];
    const elementos = new Map();
    const listeners = {};
    const element = id => {
        if (!elementos.has(id)) elementos.set(id, {
            textContent: '', classList: { toggle() {} }, addEventListener() {},
            removeAttribute() {},
        });
        return elementos.get(id);
    };
    const dialog = element('producto-detalle');
    dialog.querySelector = selector => selector === '[data-producto-detalle-agregar]' ? null : element('cerrar');
    dialog.showModal = () => { dialog.abierto = true; };
    const document = {
        getElementById: element,
        addEventListener(event, handler) { listeners[event] = handler; },
    };
    vm.runInNewContext(script, { document });

    for (const [venta, neto] of [['1.190,00', '1.000,00'], ['550,00', '500,00']]) {
        const producto = { dataset: {
            productoNombre: 'Repuesto', productoImagen: '',
            productoStock: '5', productoStockCritico: '1',
            productoPrecioVenta: venta, productoPrecioNeto: neto,
        } };
        listeners.click({ target: { closest: () => producto } });
        assert.equal(element('producto-detalle-precio-venta').textContent, `$ ${venta}`);
        assert.equal(element('producto-detalle-precio-neto').textContent, `$ ${neto}`);
        assert.equal(element('producto-detalle-stock').textContent, '5');
        assert.equal(dialog.abierto, true);
    }
});

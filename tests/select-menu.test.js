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
    tipo.value = 'ajuste';
    context.actualizar();
    assert.equal(movimiento.value, '');
    assert.deepEqual(movimiento.options.map(option => option.value), ['', 'Ajuste de inventario']);
    assert.equal(eventos.length, 4);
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

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import test from 'node:test';
import vm from 'node:vm';

class Option {
    constructor(text, value, defaultSelected = false, selected = false) {
        Object.assign(this, { text, value, defaultSelected, selected });
    }
}

class Select {
    constructor(name, form) {
        Object.assign(this, { name, form, dataset: {}, disabled: false, options: [], listeners: {} });
    }

    replaceChildren(...options) { this.options = options; }
    add(option) { this.options.push(option); }
    addEventListener(type, callback) { this.listeners[type] = callback; }
    dispatchEvent(event) { this.listeners[event.type]?.(event); }
    get value() { return this.options.find(option => option.selected)?.value ?? this.options[0]?.value ?? ''; }
    set value(value) { this.options.forEach(option => { option.selected = option.value === value; }); }
}

function cargar(zonas) {
    const listeners = [];
    const form = { addEventListener: (type, callback) => listeners.push({ type, callback }) };
    const campos = Object.fromEntries(['region', 'comuna', 'ciudad'].map(name => [name, new Select(name, form)]));
    const window = { resmapZonasAtencion: zonas };
    const document = { getElementById: id => campos[id] };
    vm.runInNewContext(readFileSync(resolve('public', 'js', 'chile-location.js'), 'utf8'), { window, document, Option });
    window.inicializarZonaAtencion('region', 'comuna', 'ciudad');
    return { campos, listeners };
}

const losAngeles = { region: 'Biobío', comuna: 'Los Ángeles', ciudad: 'Los Ángeles' };

test('la única zona Los Ángeles queda bloqueada y sus valores se incluyen al enviar', () => {
    const { campos, listeners } = cargar([losAngeles]);
    for (const [nombre, campo] of Object.entries(campos)) {
        assert.equal(campo.disabled, true);
        assert.equal(campo.value, losAngeles[nombre]);
    }

    const formData = new Map();
    listeners.filter(listener => listener.type === 'formdata').forEach(listener => listener.callback({ formData }));
    assert.deepEqual(Object.fromEntries(formData), losAngeles);
});

test('al ampliar la cobertura se habilita la selección de la zona', () => {
    const { campos } = cargar([losAngeles, { region: 'Biobío', comuna: 'Nacimiento', ciudad: 'Nacimiento' }]);
    assert.equal(campos.region.disabled, false);
    campos.region.value = 'Biobío';
    campos.region.dispatchEvent({ type: 'change' });
    assert.equal(campos.comuna.disabled, false);
    campos.comuna.value = 'Nacimiento';
    campos.comuna.dispatchEvent({ type: 'change' });
    assert.equal(campos.ciudad.disabled, false);
    assert.deepEqual(Array.from(campos.ciudad.options, option => option.value), ['', 'Nacimiento']);
});

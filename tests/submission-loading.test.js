import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import test from 'node:test';
import vm from 'node:vm';

class Element {
    constructor(text = '') {
        this.childNodes = [];
        this.attributes = new Map();
        this.dataset = {};
        this.text = text;
        this.classList = { add() {}, remove() {} };
    }

    get textContent() {
        return this.text + this.childNodes.map(child => child.textContent).join('');
    }

    set textContent(text) {
        this.text = text;
        this.childNodes = [];
    }

    append(...children) { this.childNodes.push(...children); }
    replaceChildren(...children) { this.text = ''; this.childNodes = children; }
    setAttribute(name, value) { this.attributes.set(name, value); }
    getAttribute(name) { return this.attributes.get(name) ?? null; }
    removeAttribute(name) { this.attributes.delete(name); }
}

class Button extends Element {
    constructor(text) {
        super();
        this.append(new Element(text));
    }
}

class Form {
    constructor(button) {
        this.button = button;
        this.button.form = this;
        this.method = 'post';
        this.target = '';
    }

    querySelector() { return this.button; }
}

function cargar() {
    const listeners = {};
    const windowListeners = {};
    const document = {
        createElement: () => new Element(),
        addEventListener(name, callback, capture = false) {
            (listeners[name] ??= []).push({ callback, capture });
        },
    };
    const window = {
        addEventListener(name, callback) { windowListeners[name] = callback; },
    };
    vm.runInNewContext(readFileSync(resolve('public', 'js', 'submission-loading.js'), 'utf8'), {
        document, window, HTMLButtonElement: Button, HTMLFormElement: Form,
    });

    function enviar(form, button, prevented = false) {
        const event = {
            target: form,
            submitter: button,
            defaultPrevented: prevented,
            stopped: false,
            preventDefault() { this.defaultPrevented = true; },
            stopImmediatePropagation() { this.stopped = true; },
        };
        for (const listener of listeners.submit.filter(item => item.capture)) listener.callback(event);
        if (!event.stopped) {
            for (const listener of listeners.submit.filter(item => !item.capture)) listener.callback(event);
        }
        return event;
    }

    return { window, windowListeners, enviar };
}

test('un envío válido muestra el estado, evita duplicados y se restaura al volver', () => {
    const { enviar, windowListeners } = cargar();
    const button = new Button('Ingresar');
    button.dataset.loadingText = 'Iniciando sesión…';
    const form = new Form(button);

    assert.equal(enviar(form, button).defaultPrevented, false);
    assert.equal(button.textContent, 'Iniciando sesión…');
    assert.equal(button.getAttribute('aria-busy'), 'true');
    assert.equal(enviar(form, button).defaultPrevented, true);

    windowListeners.pageshow();
    assert.equal(button.textContent, 'Ingresar');
    assert.equal(button.getAttribute('aria-busy'), null);
    assert.equal(enviar(form, button).defaultPrevented, false);
});

test('no muestra carga cuando el envío se cancela o se abre en otra ventana', () => {
    const { enviar } = cargar();
    const button = new Button('Guardar');
    const form = new Form(button);

    enviar(form, button, true);
    assert.equal(button.textContent, 'Guardar');
    form.target = '_blank';
    enviar(form, button);
    assert.equal(button.textContent, 'Guardar');
});

test('una operación asíncrona restaura el botón y su etiqueta original', () => {
    const { window } = cargar();
    const button = new Button('Registrar');
    button.setAttribute('aria-label', 'Registrar venta');

    window.resmapLoading.iniciar(button, 'Registrando venta…');
    assert.equal(button.textContent, 'Registrando venta…');
    assert.equal(button.getAttribute('aria-label'), 'Registrando venta…');
    window.resmapLoading.detener(button);
    assert.equal(button.textContent, 'Registrar');
    assert.equal(button.getAttribute('aria-label'), 'Registrar venta');
    assert.equal(button.getAttribute('aria-disabled'), null);
});

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import test from 'node:test';
import vm from 'node:vm';

class HTMLInputElement {
    constructor({ name, value = '', type = 'text', checked = false, tracked = false, files = [] }) {
        this.name = name;
        this.value = value;
        this.type = type;
        this.checked = checked;
        this.files = files;
        this.attributes = new Set(tracked ? ['data-unsaved-track'] : []);
    }

    hasAttribute(name) {
        return this.attributes.has(name);
    }

    closest(selector) {
        return selector === 'form' ? this.form ?? null : this.form?.closest(selector) ?? null;
    }
}

class HTMLSelectElement {
    constructor({ name, value = '', options = [], multiple = false }) {
        this.name = name;
        this.value = value;
        this.multiple = multiple;
        this.selectedOptions = options;
    }

    closest(selector) {
        return selector === 'form' ? this.form ?? null : this.form?.closest(selector) ?? null;
    }
}

class HTMLTextAreaElement {
    constructor({ name, value = '' }) {
        this.name = name;
        this.value = value;
        this.type = 'textarea';
    }

    closest(selector) {
        return selector === 'form' ? this.form ?? null : this.form?.closest(selector) ?? null;
    }
}

class HTMLFormElement {
    constructor(elements, { id = 'form', method = 'post', protectedForm = true } = {}) {
        this.elements = elements;
        this.id = id;
        this.method = method;
        this.action = '/save';
        this.dataset = {};
        this.protectedForm = protectedForm;
        elements.forEach(element => {
            element.form = this;
        });
    }

    closest(selector) {
        return selector === 'form[data-unsaved-changes]' || selector === 'form'
            ? this
            : null;
    }
}

function createSessionStorage(seed = {}) {
    const values = new Map(Object.entries(seed));
    return {
        getItem: key => values.get(key) ?? null,
        setItem: (key, value) => values.set(key, String(value)),
        removeItem: key => values.delete(key),
        values,
    };
}

function load({ forms, saveSucceeded = false, storageSeed = {} }) {
    const documentListeners = new Map();
    const windowListeners = new Map();
    const sessionStorage = createSessionStorage(storageSeed);
    const document = {
        querySelectorAll(selector) {
            return selector === 'form[data-unsaved-changes]'
                ? forms.filter(form => form.protectedForm)
                : [];
        },
        addEventListener(name, listener) {
            documentListeners.set(name, [...(documentListeners.get(name) || []), listener]);
        },
    };
    const window = {
        location: { pathname: '/editor' },
        sessionStorage,
        resmapFormSaveSucceeded: saveSucceeded,
        addEventListener(name, listener) {
            windowListeners.set(name, [...(windowListeners.get(name) || []), listener]);
        },
    };

    vm.runInNewContext(
        readFileSync(resolve('public', 'js', 'unsaved-changes.js'), 'utf8'),
        {
            document,
            window,
            HTMLFormElement,
            HTMLInputElement,
            HTMLSelectElement,
            HTMLTextAreaElement,
            JSON,
            Array,
            Object,
        },
    );

    return {
        dispatchDocument(name, target, defaultPrevented = false, isTrusted = false) {
            const event = {
                target,
                defaultPrevented,
                isTrusted,
            };
            documentListeners.get(name)?.forEach(listener => listener(event));
            return event;
        },
        beforeunload() {
            const event = {
                defaultPrevented: false,
                preventDefault() {
                    this.defaultPrevented = true;
                },
                returnValue: undefined,
            };
            windowListeners.get('beforeunload')?.forEach(listener => listener(event));
            return event;
        },
        sessionStorage,
        window,
    };
}

test('no advierte al abrir o navegar desde un formulario sin cambios', () => {
    const input = new HTMLInputElement({ name: 'nombre', value: 'Producto guardado' });
    const form = new HTMLFormElement([input]);
    const app = load({ forms: [form] });

    assert.equal(app.window.resmapUnsavedChanges.isDirty(form), false);
    assert.equal(app.beforeunload().defaultPrevented, false);
});

test('advierte por cambios y deja de advertir al restaurar los valores iniciales', () => {
    const input = new HTMLInputElement({ name: 'nombre', value: 'Producto guardado' });
    const form = new HTMLFormElement([input]);
    const app = load({ forms: [form] });

    input.value = 'Producto editado';
    app.dispatchDocument('input', input, false, true);
    assert.equal(app.beforeunload().defaultPrevented, true);

    input.value = 'Producto guardado';
    assert.equal(app.beforeunload().defaultPrevented, false);
});

test('los filtros y consultas no protegidos nunca activan la advertencia', () => {
    const input = new HTMLInputElement({ name: 'buscar', value: '' });
    const form = new HTMLFormElement([input], { protectedForm: false });
    const app = load({ forms: [form] });

    input.value = 'búsqueda';
    assert.equal(app.beforeunload().defaultPrevented, false);
});

test('conserva la protección si el envío vuelve con errores de validación', () => {
    const storage = createSessionStorage();
    const input = new HTMLInputElement({ name: 'nombre', value: 'Original' });
    const form = new HTMLFormElement([input]);
    const firstPage = load({
        forms: [form],
        storageSeed: Object.fromEntries(storage.values),
    });

    input.value = 'Nuevo';
    firstPage.dispatchDocument('input', input, false, true);
    firstPage.dispatchDocument('submit', form);
    const pendingStorage = Object.fromEntries(firstPage.sessionStorage.values);

    const returnedInput = new HTMLInputElement({ name: 'nombre', value: 'Nuevo' });
    const returnedForm = new HTMLFormElement([returnedInput]);
    const returnedPage = load({
        forms: [returnedForm],
        storageSeed: pendingStorage,
    });

    assert.equal(returnedPage.window.resmapUnsavedChanges.isDirty(returnedForm), true);
    assert.equal(returnedPage.beforeunload().defaultPrevented, true);
});

test('un submit confirmado nunca muestra la advertencia durante su propia navegación', () => {
    const input = new HTMLInputElement({ name: 'detalle', value: '' });
    const form = new HTMLFormElement([input]);
    const app = load({ forms: [form] });

    input.value = 'Servicio finalizado';
    app.dispatchDocument('input', input, false, true);
    assert.equal(app.beforeunload().defaultPrevented, true);

    app.dispatchDocument('resmap:confirmed', form);

    assert.equal(app.beforeunload().defaultPrevented, false);
});

test('un submit prevenido por el diálogo de confirmación queda marcado como envío', () => {
    const input = new HTMLInputElement({ name: 'medio_pago', value: 'Transferencia' });
    const form = new HTMLFormElement([input]);
    const app = load({ forms: [form] });

    input.value = 'Tarjeta';
    app.dispatchDocument('input', input, false, true);
    app.dispatchDocument('submit', form, true, true);

    assert.equal(app.beforeunload().defaultPrevented, false);
});

test('un submit directo limpio no activa la protección durante la navegación', () => {
    const input = new HTMLInputElement({ name: 'detalle', value: 'Valor guardado' });
    const form = new HTMLFormElement([input]);
    const app = load({ forms: [form] });

    app.dispatchDocument('submit', form);

    assert.equal(app.beforeunload().defaultPrevented, false);
});

test('resetear al cancelar descarta cambios del modal y permite filtrar o salir', () => {
    const input = new HTMLInputElement({ name: 'observaciones', value: '' });
    const form = new HTMLFormElement([input], { id: 'movement-form' });
    const app = load({ forms: [form] });

    input.value = 'Dato que se cancela';
    app.dispatchDocument('input', input, false, true);
    assert.equal(app.beforeunload().defaultPrevented, true);

    input.value = '';
    app.dispatchDocument('resmap:form-reset', form);

    assert.equal(app.window.resmapUnsavedChanges.isDirty(form), false);
    assert.equal(app.beforeunload().defaultPrevented, false);
});

test('desactiva la protección al confirmar un guardado correcto', () => {
    const input = new HTMLInputElement({ name: 'nombre', value: 'Original' });
    const form = new HTMLFormElement([input]);
    const firstPage = load({ forms: [form] });

    input.value = 'Nuevo';
    firstPage.dispatchDocument('input', input, false, true);
    firstPage.dispatchDocument('submit', form);

    const savedInput = new HTMLInputElement({ name: 'nombre', value: 'Nuevo' });
    const savedForm = new HTMLFormElement([savedInput]);
    const savedPage = load({
        forms: [savedForm],
        saveSucceeded: true,
        storageSeed: Object.fromEntries(firstPage.sessionStorage.values),
    });

    assert.equal(savedPage.window.resmapUnsavedChanges.isDirty(savedForm), false);
    assert.equal(savedPage.beforeunload().defaultPrevented, false);
});

test('los formularios dinámicos pueden restablecer su estado inicial después de cargarlos', () => {
    const input = new HTMLInputElement({ name: 'nombre', value: '' });
    const form = new HTMLFormElement([input], { id: 'edit-form' });
    const app = load({ forms: [form] });

    input.value = 'Dato cargado de base de datos';
    app.window.resmapUnsavedChanges.reset(form);

    assert.equal(app.beforeunload().defaultPrevented, false);
});

test('ignora cambios programáticos en formularios ocultos sin interacción del usuario', () => {
    const input = new HTMLInputElement({ name: 'tipo', value: '' });
    const form = new HTMLFormElement([input], { id: 'movement-form' });
    const app = load({ forms: [form] });

    input.value = 'ingreso';
    app.dispatchDocument('change', input, false, false);

    assert.equal(app.window.resmapUnsavedChanges.isDirty(form), false);
    assert.equal(app.beforeunload().defaultPrevented, false);
});

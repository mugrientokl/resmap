(() => {
    const storageKey = 'resmap-unsaved-form-submissions';
    const states = new Map();
    const pendingInteractions = new WeakSet();

    function readPending() {
        try {
            const value = JSON.parse(window.sessionStorage.getItem(storageKey) || '{}');
            return value && typeof value === 'object' && !Array.isArray(value) ? value : {};
        } catch {
            return {};
        }
    }

    function writePending(pending) {
        const entries = Object.entries(pending).slice(-10);
        if (entries.length === 0) {
            window.sessionStorage.removeItem(storageKey);
            return;
        }
        window.sessionStorage.setItem(storageKey, JSON.stringify(Object.fromEntries(entries)));
    }

    function isTrackable(control) {
        if (!(control instanceof HTMLInputElement || control instanceof HTMLSelectElement || control instanceof HTMLTextAreaElement)) {
            return false;
        }
        if (!control.name || ['button', 'reset', 'submit'].includes(control.type)) {
            return false;
        }
        return control.type !== 'hidden' || control.hasAttribute('data-unsaved-track');
    }

    function snapshot(form) {
        return JSON.stringify(
            Array.from(form.elements)
                .filter(isTrackable)
                .map(control => {
                    if (control instanceof HTMLInputElement && control.type === 'file') {
                        return [control.name, control.files ? Array.from(control.files, file => [file.name, file.size, file.lastModified]) : []];
                    }
                    if (control instanceof HTMLInputElement && ['checkbox', 'radio'].includes(control.type)) {
                        return [control.name, control.value, control.checked];
                    }
                    if (control instanceof HTMLSelectElement && control.multiple) {
                        return [control.name, Array.from(control.selectedOptions, option => option.value)];
                    }
                    return [control.name, control.value];
                })
        );
    }

    function formKey(form, index) {
        const identity = form.dataset.unsavedId || form.id || String(index);
        return `${window.location.pathname}|${form.method}|${identity}`;
    }

    function register(form, index) {
        const key = formKey(form, index);
        const pending = readPending();
        const saved = window.resmapFormSaveSucceeded === true;
        const previousSubmission = pending[key];
        const initial = previousSubmission && !saved
            ? previousSubmission.initial
            : snapshot(form);

        if (saved) {
            delete pending[key];
            writePending(pending);
        }

        states.set(form, {
            key,
            initial,
            submitting: false,
            active: Boolean(previousSubmission && !saved),
        });
    }

    function isDirty(form) {
        const state = states.get(form);
        return Boolean(state?.active && snapshot(form) !== state.initial);
    }

    function reset(form) {
        const state = states.get(form);
        if (!state) return;
        state.initial = snapshot(form);
        state.submitting = false;
        state.active = false;
    }

    function activate(form) {
        const state = states.get(form);
        if (state) state.active = true;
    }

    function markSubmitting(form) {
        const state = states.get(form);
        if (!state) return;
        state.submitting = true;
    }

    function rememberSubmission(form) {
        const state = states.get(form);
        if (!state) return;
        markSubmitting(form);
        if (!isDirty(form)) return;
        const pending = readPending();
        pending[state.key] = { initial: state.initial };
        writePending(pending);
    }

    if (window.resmapFormSaveSucceeded === true) {
        writePending({});
    }

    const forms = Array.from(document.querySelectorAll('form[data-unsaved-changes]'));
    forms.forEach(register);

    document.addEventListener('input', event => {
        const form = event.target.closest?.('form');
        if (form && states.has(form) && (event.isTrusted || pendingInteractions.has(form))) {
            activate(form);
        }
        if (form) pendingInteractions.delete(form);
    }, true);

    document.addEventListener('change', event => {
        const form = event.target.closest?.('form');
        if (form && states.has(form) && (event.isTrusted || pendingInteractions.has(form))) {
            activate(form);
        }
        if (form) pendingInteractions.delete(form);
    }, true);

    document.addEventListener('pointerdown', event => {
        const form = event.target.closest?.('form[data-unsaved-changes]');
        if (form) pendingInteractions.add(form);
    }, true);

    document.addEventListener('keydown', event => {
        const form = event.target.closest?.('form[data-unsaved-changes]');
        if (form && event.isTrusted) pendingInteractions.add(form);
    }, true);

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !states.has(form)) {
            return;
        }
        rememberSubmission(form);
    });

    document.addEventListener('resmap:confirmed', event => {
        const form = event.target;
        if (form instanceof HTMLFormElement && states.has(form)) {
            rememberSubmission(form);
        }
    });

    document.addEventListener('resmap:submitting', event => {
        const form = event.target;
        if (form instanceof HTMLFormElement && states.has(form)) {
            rememberSubmission(form);
        }
    });

    document.addEventListener('resmap:form-saved', event => {
        const form = event.target instanceof HTMLFormElement
            ? event.target
            : event.target.closest?.('form');
        if (!form || !states.has(form)) return;
        const pending = readPending();
        delete pending[states.get(form).key];
        writePending(pending);
        reset(form);
    });

    document.addEventListener('resmap:form-reset', event => {
        const form = event.target instanceof HTMLFormElement
            ? event.target
            : event.target.closest?.('form');
        if (form && states.has(form)) reset(form);
    });

    document.addEventListener('resmap:confirmation-cancelled', event => {
        const form = event.target;
        const state = form instanceof HTMLFormElement ? states.get(form) : null;
        if (state) state.submitting = false;
    });

    window.addEventListener('beforeunload', event => {
        const hasPendingChanges = Array.from(states.entries()).some(([form, state]) =>
            !state.submitting && state.active && snapshot(form) !== state.initial
        );
        if (!hasPendingChanges) return;
        event.preventDefault();
        event.returnValue = '';
    });

    window.addEventListener('pageshow', () => {
        states.forEach(state => {
            state.submitting = false;
        });
    });

    window.resmapUnsavedChanges = {
        isDirty,
        reset,
    };
})();

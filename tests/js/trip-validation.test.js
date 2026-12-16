'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

function setup() {
    class Element extends EventTarget {
        constructor() {
            super();
            this.value = '';
            this.textContent = '';
            this.attributes = new Map();
            this.classes = new Set();
            this.classList = {
                toggle: (name, enabled) => enabled ? this.classes.add(name) : this.classes.delete(name),
            };
            this.focused = false;
        }

        setAttribute(name, value) { this.attributes.set(name, value); }
        removeAttribute(name) { this.attributes.delete(name); }
        focus() { this.focused = true; }
    }

    const form = new Element();
    const total = new Element();
    const available = new Element();
    const error = new Element();
    const elements = {
        'trip-form': form,
        'places_total': total,
        'places_disponibles': available,
        'places-disponibles-error': error,
    };
    const script = fs.readFileSync(path.join(__dirname, '..', '..', 'public', 'assets', 'trip-validation.js'), 'utf8');
    vm.runInNewContext(script, { document: { getElementById: id => elements[id] } });

    return { form, total, available, error };
}

test('signals and blocks more available seats than total', () => {
    const { form, total, available, error } = setup();
    total.value = '2';
    available.value = '3';
    available.dispatchEvent(new Event('input'));
    assert.match(error.textContent, /ne peuvent pas dépasser/);
    assert.equal(available.attributes.get('aria-invalid'), 'true');
    assert.equal(available.classes.has('is-invalid'), true);

    const submit = new Event('submit', { cancelable: true });
    form.dispatchEvent(submit);
    assert.equal(submit.defaultPrevented, true);
    assert.equal(available.focused, true);
});

test('clears the error and allows submission when total is increased', () => {
    const { form, total, available, error } = setup();
    total.value = '2';
    available.value = '3';
    available.dispatchEvent(new Event('input'));
    total.value = '3';
    total.dispatchEvent(new Event('input'));
    assert.equal(error.textContent, '');
    assert.equal(available.attributes.has('aria-invalid'), false);
    assert.equal(available.classes.has('is-invalid'), false);
    const submit = new Event('submit', { cancelable: true });
    form.dispatchEvent(submit);
    assert.equal(submit.defaultPrevented, false);
});

test('leaves empty or invalid numbers for server validation', () => {
    const { form, total, available, error } = setup();
    total.value = '4';
    for (const value of ['', '-1', '1.5', '10000']) {
        available.value = value;
        available.dispatchEvent(new Event('input'));
        assert.equal(error.textContent, '');
        const submit = new Event('submit', { cancelable: true });
        form.dispatchEvent(submit);
        assert.equal(submit.defaultPrevented, false);
    }
});

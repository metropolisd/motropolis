import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { setImmediate as flush } from 'node:timers/promises';
import { parseHTML } from 'linkedom';
import { initCityGrid } from '../../resources/js/city-grid.js';

function component(name) {
    return readFileSync(new URL(`../../resources/views/components/${name}.blade.php`, import.meta.url), 'utf8');
}

function setup(t) {
    const { document, Event } = parseHTML(`
        <meta name="csrf-token" content="test">
        <section>
            <div data-city-grid-selection></div>
            <div data-city-grid data-rows="1" data-columns="3">
                <button data-city-cell data-row="1" data-col="1" data-area="1,1"><span data-city-cell-label>Leeg</span></button>
                <button data-city-cell data-row="1" data-col="3" data-area="1,3"><span data-city-cell-label>Leeg</span></button>
            </div>
        </section>
        ${component('city-area-functions')}
        ${component('city-quality-of-life').replaceAll('{{ $baseline }}', '50').replace('{{ $calculateUrl }}', '/quality-of-life/assignment')}
    `);
    globalThis.document = document;
    globalThis.requestAnimationFrame = (callback) => callback();
    t.after(() => {
        delete globalThis.document;
        delete globalThis.requestAnimationFrame;
    });

    const [first, second] = document.querySelectorAll('[data-city-cell]');
    first.dataset.functions = JSON.stringify([
        { id: 'housing', name: 'Wonen', quality_of_life: { value: 2, explanation: 'Extra woningen.' } },
        { id: 'parks', name: 'Parken' },
    ]);
    second.dataset.functions = JSON.stringify([{ id: 'commercial', name: 'Commercieel' }]);

    const requests = [];
    t.mock.method(globalThis, 'fetch', (url, options) => new Promise((resolve) => {
        requests.push({
            body: JSON.parse(options.body),
            respond: (payload, ok = true) => resolve({ ok, json: async () => payload }),
        });
    }));

    initCityGrid(document.querySelector('[data-city-grid]'));
    first.click();
    const button = (id) => document.querySelector(`[data-function-id="${id}"]`);
    const qol = (field) => document.querySelector(`[data-city-qol-${field}]`);
    return { first, second, button, qol, requests, Event };
}

function change(before, after, tradeOffs = []) {
    return { before: { total: before }, after: { total: after }, delta: after - before, trade_offs: tradeOffs };
}

test('assigning, replacing and removing keep the selected cell and its impact in sync', async (t) => {
    const { first, button, qol, requests } = setup(t);
    const housing = button('housing');
    housing.click();
    await flush();
    assert.deepEqual(requests[0].body, { area: '1,1', function_id: 'housing', assignments: {} });
    requests[0].respond(change(50, 52, [
        { kind: 'assigned', function_name: 'Wonen', polarity: 'positive', value: 2, category_label: 'Wonen', explanation: 'Extra woonruimte.' },
    ]));
    await flush();
    assert.equal(first.dataset.assignedFunctionId, 'housing');
    assert.equal(button('housing'), housing);
    assert.equal(housing.getAttribute('aria-pressed'), 'true');
    assert.equal(qol('city-total').textContent, '52');
    assert.equal(qol('details').hidden, false);
    assert.equal(qol('delta').textContent, '+2 punten');
    assert.match(qol('outcome').textContent, /is gestegen/);
    assert.match(qol('announcement').textContent, /Extra woonruimte/);
    assert.equal(qol('comparison').hidden, true);

    button('parks').click();
    await flush();
    assert.deepEqual(requests[1].body.assignments, { '1,1': 'housing' });
    requests[1].respond(change(52, 55, [
        { kind: 'removed', function_name: 'Wonen', polarity: 'negative', value: -2, category_label: 'Wonen', explanation: 'Minder woningen.' },
        { kind: 'assigned', function_name: 'Parken', polarity: 'positive', value: 5, category_label: 'Groen', explanation: 'Meer groen.' },
    ]));
    await flush();
    assert.equal(qol('score-range').textContent, '(52 → 55)');
    assert.equal(qol('comparison').hidden, false);
    assert.match(qol('comparison').textContent, /Parken.*5 punten.*voordeel.*Wonen.*2 punten.*valt weg/);
    assert.match(qol('announcement').textContent, /Minder woningen.*Meer groen/);
    assert.match(qol('benefits-list').textContent, /Meer groen/);
    assert.match(qol('drawbacks-list').textContent, /Minder woningen/);
    assert.equal(housing.getAttribute('aria-pressed'), 'false');

    button('parks').click();
    await flush();
    assert.deepEqual(requests[2].body, { area: '1,1', function_id: null, assignments: { '1,1': 'parks' } });
    requests[2].respond(change(55, 50));
    await flush();
    assert.equal(first.dataset.assignedFunctionId, undefined);
    assert.equal(qol('city-total').textContent, '50');
    assert.equal(qol('delta').textContent, '-5 punten');
    assert.match(qol('outcome').textContent, /is gedaald/);
    assert.equal(qol('comparison').hidden, true);
    assert.match(qol('subtitle').textContent, /Parken verwijderd/);
});

test('equally scored alternatives still explain both sides of the trade-off', async (t) => {
    const { button, qol, requests } = setup(t);
    button('housing').click();
    await flush();
    requests[0].respond(change(50, 52));
    await flush();
    button('parks').click();
    await flush();
    requests[1].respond(change(52, 52, [
        { kind: 'removed', function_name: 'Wonen', polarity: 'negative', value: -2, category_label: 'Wonen', explanation: 'Minder woningen.' },
        { kind: 'assigned', function_name: 'Parken', polarity: 'positive', value: 2, category_label: 'Groen', explanation: 'Meer groen.' },
    ]));
    await flush();
    assert.match(qol('outcome').textContent, /gelijk gebleven/);
    assert.match(qol('comparison').textContent, /Parken.*Wonen.*evenveel/);
    assert.equal(qol('benefits').hidden, false);
    assert.equal(qol('drawbacks').hidden, false);
});

test('a preview never changes the score, and leaving restores the confirmed breakdown', async (t) => {
    const { first, button, qol, requests, Event } = setup(t);
    t.mock.timers.enable({ apis: ['setTimeout'] });
    button('housing').dispatchEvent(new Event('mouseenter'));
    t.mock.timers.tick(200);
    requests[0].respond(change(50, 52));
    await flush();
    assert.equal(qol('city-total').textContent, '50');
    assert.match(qol('subtitle').textContent, /Voorbeeld/);
    assert.match(qol('outcome').textContent, /zou stijgen/);
    button('housing').dispatchEvent(new Event('focusin'));
    button('housing').click();
    await flush();
    assert.equal(requests.length, 1);
    assert.equal(qol('city-total').textContent, '52');
    assert.match(qol('outcome').textContent, /is gestegen/);

    button('parks').dispatchEvent(new Event('focusin'));
    t.mock.timers.tick(200);
    requests[1].respond(change(52, 55));
    await flush();
    assert.equal(qol('delta').textContent, '+3 punten');
    button('parks').dispatchEvent(new Event('focusout'));
    assert.equal(qol('delta').textContent, '+2 punten');
    assert.match(qol('subtitle').textContent, /Wonen toegewezen/);

    first.click();
    assert.equal(qol('city-total').textContent, '52');
    assert.equal(qol('details').hidden, true);
    first.click();
    assert.match(qol('subtitle').textContent, /Wonen \(\+2 punten\)/);
});

test('the preview button moves focus to a persistent, announced preview without assigning', async (t) => {
    const { first, button, qol, requests, Event } = setup(t);
    const trigger = document.querySelector('[data-function-preview="parks"]');
    const panel = document.getElementById(trigger.getAttribute('aria-controls'));
    const panelFocus = t.mock.method(panel, 'focus');
    const triggerFocus = t.mock.method(trigger, 'focus');
    assert.equal(trigger.getAttribute('aria-label'), 'Voorbeeld: Parken toewijzen');
    assert.equal(button('parks').getAttribute('aria-controls'), panel.id);

    trigger.click();
    assert.equal(panelFocus.mock.callCount(), 1);
    assert.equal(qol('close-preview').hidden, false);
    assert.equal(qol('details').getAttribute('aria-busy'), 'true');
    assert.equal(qol('loading').hidden, false);
    requests[0].respond(change(50, 55, [
        { kind: 'assigned', function_name: 'Parken', polarity: 'positive', value: 5, category_label: 'Groen', explanation: 'Meer groen.' },
    ]));
    await flush();
    button('parks').dispatchEvent(new Event('mouseleave'));
    assert.equal(qol('details').getAttribute('aria-busy'), 'false');
    assert.equal(qol('details').hidden, false);
    assert.equal(qol('city-total').textContent, '50');
    assert.equal(first.dataset.assignedFunctionId, undefined);
    assert.match(qol('announcement').textContent, /Voorbeeld:.*Parken.*zou stijgen.*van 50 naar 55/);
    assert.doesNotMatch(qol('announcement').textContent, /Meer groen/);
    assert.match(qol('benefits-list').textContent, /Meer groen/);
    assert.match(qol('score-description').textContent, /van 50 naar 55/);

    const escape = new Event('keydown', { bubbles: true, cancelable: true });
    escape.key = 'Escape';
    qol('close-preview').dispatchEvent(escape);
    assert.equal(triggerFocus.mock.callCount(), 1);
    assert.equal(qol('close-preview').hidden, true);
    assert.equal(qol('details').hidden, true);
    assert.equal(qol('announcement').textContent, '');
});

test('closing a pending removal preview restores the applied result and ignores late responses', async (t) => {
    const { button, qol, requests } = setup(t);
    button('housing').click();
    await flush();
    requests[0].respond(change(50, 52));
    await flush();

    const trigger = document.querySelector('[data-function-preview="housing"]');
    assert.equal(trigger.getAttribute('aria-label'), 'Voorbeeld: Wonen verwijderen');
    trigger.click();
    assert.equal(requests[1].body.function_id, null);
    qol('close-preview').click();
    requests[1].respond(change(52, 50));
    await flush();

    assert.equal(qol('loading').hidden, true);
    assert.equal(qol('details').getAttribute('aria-busy'), 'false');
    assert.equal(qol('city-total').textContent, '52');
    assert.match(qol('score-description').textContent, /van 50 naar 52/);
    assert.match(qol('subtitle').textContent, /Wonen toegewezen/);
});

test('rapid clicks use the latest grid without letting late results replace the selected area', async (t) => {
    const { second, button, qol, requests, Event } = setup(t);
    t.mock.timers.enable({ apis: ['setTimeout'] });
    button('parks').dispatchEvent(new Event('mouseenter'));
    t.mock.timers.tick(200);
    button('housing').click();
    await flush();
    second.click();
    button('commercial').click();
    requests[1].respond(change(50, 52));
    await flush();
    assert.match(qol('subtitle').textContent, /Kolom 3/);
    assert.equal(qol('details').hidden, true);
    assert.deepEqual(requests[2].body, { area: '1,3', function_id: 'commercial', assignments: { '1,1': 'housing' } });
    requests[2].respond(change(52, 51));
    await flush();
    requests[0].respond(change(50, 55));
    await flush();
    assert.equal(second.dataset.assignedFunctionId, 'commercial');
    assert.equal(qol('city-total').textContent, '51');
    assert.equal(qol('delta').textContent, '-1 punt');
    assert.match(qol('subtitle').textContent, /Commercieel toegewezen/);

    button('commercial').click();
    await flush();
    assert.deepEqual(requests[3].body.assignments, { '1,1': 'housing', '1,3': 'commercial' });
    requests[3].respond(change(51, 52));
    await flush();
    assert.equal(qol('city-total').textContent, '52');
    assert.equal(qol('delta').textContent, '+1 punt');
});

test('a failed calculation leaves the grid unchanged and allows retry', async (t) => {
    const { first, button, qol, requests } = setup(t);
    button('housing').click();
    await flush();
    requests[0].respond({ message: 'Niet beschikbaar.' }, false);
    await flush();
    assert.equal(first.dataset.assignedFunctionId, undefined);
    assert.equal(qol('city-total').textContent, '50');
    assert.match(qol('error').textContent, /Niet beschikbaar/);
    assert.equal(qol('error').hidden, false);
    assert.equal(qol('details').getAttribute('aria-busy'), 'false');
    button('housing').click();
    await flush();
    requests[1].respond(change(50, 52));
    await flush();
    assert.equal(qol('city-total').textContent, '52');
    assert.equal(qol('error').hidden, true);
});

// Dispatches a key on an element and reports which of the given elements received focus.
function keyboard(t, Event, elements) {
    let focused = null;
    Object.entries(elements).forEach(([name, element]) => {
        t.mock.method(element, 'focus', () => {
            focused = name;
        });
    });

    return (element, key, options = {}) => {
        focused = null;
        const event = new Event('keydown', { bubbles: true, cancelable: true });
        Object.assign(event, { key, ...options });
        element.dispatchEvent(event);
        return { focused, prevented: event.defaultPrevented };
    };
}

test('arrow keys, Home and End move through the functions and their preview buttons', (t) => {
    const { button, Event } = setup(t);
    const preview = (id) => document.querySelector(`[data-function-preview="${id}"]`);
    const list = document.querySelector('[data-city-area-functions-list]');
    const press = keyboard(t, Event, {
        housing: button('housing'),
        parks: button('parks'),
        housingPreview: preview('housing'),
        parksPreview: preview('parks'),
    });

    assert.equal(press(list, 'ArrowDown').focused, 'housing');
    assert.equal(press(list, 'End').focused, 'parks');

    assert.equal(press(button('housing'), 'ArrowDown').focused, 'parks');
    assert.equal(press(button('parks'), 'ArrowDown').focused, 'housing');
    assert.equal(press(button('housing'), 'ArrowUp').focused, 'parks');
    assert.equal(press(button('parks'), 'Home').focused, 'housing');
    assert.equal(press(button('housing'), 'End').focused, 'parks');

    assert.equal(press(button('parks'), 'ArrowRight').focused, 'parksPreview');
    assert.equal(press(preview('parks'), 'ArrowUp').focused, 'housingPreview');
    assert.equal(press(preview('housing'), 'ArrowLeft').focused, 'housing');
});

test('the function list leaves Tab, activation and browser shortcuts to the browser', (t) => {
    const { button, Event } = setup(t);
    const press = keyboard(t, Event, { housing: button('housing'), parks: button('parks') });

    for (const [key, options] of [['Tab'], ['Enter'], [' '], ['ArrowLeft', { altKey: true }], ['ArrowDown', { metaKey: true }]]) {
        assert.deepEqual(press(button('housing'), key, options), { focused: null, prevented: false });
    }
    assert.equal(press(button('housing'), 'Enter', { repeat: true }).prevented, true);
});

test('Escape in the function list clears the selection and returns focus to the area', (t) => {
    const { second, button, Event } = setup(t);
    second.click();
    const press = keyboard(t, Event, { second });

    assert.deepEqual(press(button('commercial'), 'Escape'), { focused: 'second', prevented: true });
    assert.equal(second.getAttribute('aria-pressed'), 'false');
    assert.equal(document.querySelector('[data-city-area-functions-list]').hidden, true);
});

const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const vm = require('node:vm');

function harness() {
    const listeners = new Map();
    const hooks = {};
    const frames = [];
    const nodes = new Map();
    let disconnected = false;
    const root = {
        contains: node => node === root || [...nodes.values()].includes(node),
        querySelector: selector => [...nodes.entries()].find(([id]) => selector.includes(`"${id}"`))?.[1],
    };
    const window = {
        addEventListener: (name, handler) => listeners.set(name, handler),
        removeEventListener: name => listeners.delete(name),
    };
    vm.runInNewContext(readFileSync('public/js/budget-dashboard-loading.js', 'utf8'), {
        window, Livewire: { hook: (name, handler) => hooks[name] = handler },
        performance: { now: () => 100 }, setInterval: () => 1, clearInterval: () => {},
        MutationObserver: class { observe() {} disconnect() { disconnected = true; } },
        requestAnimationFrame: callback => frames.push(callback), CSS: { escape: value => value },
    });
    const state = window.budgetDashboardLoading();
    state.$el = root;
    state.init();
    const flush = () => { while (frames.length) frames.shift()(); };
    const component = (id, chart = false) => {
        const attrs = {};
        const el = {
            querySelector: () => true,
            closest: () => el,
            getAttribute: () => id,
            setAttribute: (key, value) => attrs[key] = value,
        };
        nodes.set(id, el);
        return { id, el, attrs, name: `app.filament.widgets.anggaran.${chart ? 'budget-phase-chart-widget' : 'budget-stats-overview'}` };
    };
    const commit = component => {
        const callbacks = {};
        hooks.commit({ component, succeed: callback => callbacks.success = callback, fail: callback => callbacks.fail = callback });
        return callbacks;
    };
    return { state, component, commit, flush, listeners, disconnected: () => disconnected };
}

test('keeps loading until both server work and chart rendering finish, regardless of completion order', () => {
    const h = harness();
    const table = h.component('table');
    const chart = h.component('chart', true);
    const a = h.commit(table);
    const b = h.commit(chart);
    a.success({ effects: {} });
    b.success({ effects: { dispatches: [{ name: 'updateOptions' }] } });
    h.flush();
    assert.equal(h.state.busy, true);
    assert.equal(chart.attrs['aria-busy'], 'true');
    h.listeners.get('budget-chart-ready')({ detail: { element: chart.el } });
    h.flush();
    assert.equal(h.state.busy, false);
    assert.equal(chart.attrs['aria-busy'], 'false');
});

test('does not let an earlier response end the latest filter request', () => {
    const h = harness();
    const widget = h.component('stats');
    const older = h.commit(widget);
    const newer = h.commit(widget);
    older.success({ effects: {} });
    h.flush();
    assert.equal(h.state.busy, true);
    newer.success({ effects: {} });
    h.flush();
    assert.equal(h.state.busy, false);
});

test('handles a chart-ready event before the server success callback and unchanged charts', () => {
    const h = harness();
    const chart = h.component('chart', true);
    const request = h.commit(chart);
    h.listeners.get('budget-chart-ready')({ detail: { element: chart.el } });
    h.flush();
    assert.equal(h.state.busy, true);
    request.success({ effects: { dispatches: [{ name: 'updateOptions' }] } });
    h.flush();
    assert.equal(h.state.busy, false);
    h.commit(chart).success({ effects: {} });
    h.flush();
    assert.equal(h.state.busy, false);
});

test('stops loading on failure, retains a visible error, and permits a fresh attempt', () => {
    const h = harness();
    const chart = h.component('chart', true);
    h.commit(chart).fail();
    h.flush();
    assert.equal(h.state.busy, false);
    assert.equal(h.state.failed, true);
    const retry = h.commit(chart);
    assert.equal(h.state.failed, false);
    retry.success({ effects: {} });
    h.flush();
    assert.equal(h.state.busy, false);
});

test('reports chart runtime failures without suppressing errors and removes page listeners on navigation', () => {
    const h = harness();
    const chart = h.component('chart', true);
    h.commit(chart).success({ effects: { dispatches: [{ name: 'updateOptions' }] } });
    h.listeners.get('unhandledrejection')();
    h.flush();
    assert.equal(h.state.failed, true);
    assert.equal(h.state.busy, false);
    h.state.destroy();
    assert.equal(h.disconnected(), true);
    assert.equal(h.listeners.size, 0);
});

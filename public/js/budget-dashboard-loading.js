(() => {
    const dashboards = new Set();
    let hooked = false;
    const isChart = component => component.name.startsWith('app.filament.widgets.anggaran.') &&
        /chart/.test(component.name);

    function installHooks() {
        if (hooked) return;
        hooked = true;
        Livewire.hook('commit', ({ component, succeed, fail }) => {
            for (const dashboard of dashboards) {
                if (!dashboard.root.contains(component.el)) continue;
                const token = Symbol();
                const initialChart = isChart(component) && !component.el.querySelector('.filament-apex-charts-chart-object');
                dashboard.begin(token, component);
                if (isChart(component)) dashboard.charts.add(component.id);
                succeed(({ effects }) => {
                    const updatesChart = (effects.dispatches || []).some(event => event.name === 'updateOptions');
                    if (!initialChart && !updatesChart) dashboard.charts.delete(component.id);
                    dashboard.finish(token, component);
                });
                fail(() => dashboard.fail(token, component));
            }
        });
    }

    window.budgetDashboardLoading = () => ({
        busy: false,
        failed: false,
        elapsed: '0.0',
        root: null,
        pending: new Map(),
        charts: new Set(),
        started: 0,
        timer: null,
        observer: null,
        ready: null,
        init() {
            this.root = this.$el;
            dashboards.add(this);
            installHooks();
            this.ready = event => {
                const element = event.detail.element;
                if (!this.root.contains(element)) return;
                const component = element.closest('[wire\\:id]');
                if (component) {
                    const id = component.getAttribute('wire:id');
                    this.charts.delete(id);
                    if (![...this.pending.values()].includes(id)) component.setAttribute('aria-busy', 'false');
                }
                this.settle();
            };
            window.addEventListener('budget-chart-ready', this.ready);
            this.chartError = event => {
                if (this.root.contains(event.detail.element)) {
                    this.failed = true;
                    const component = event.detail.element.closest('[wire\\:id]');
                    if (component) this.charts.delete(component.getAttribute('wire:id'));
                    this.settle();
                }
            };
            window.addEventListener('budget-chart-failed', this.chartError);
            // Keep runtime/library failures visible; do not suppress the original error.
            this.runtimeError = () => {
                if (!this.charts.size) return;
                this.failed = true;
                for (const id of this.charts) {
                    if (![...this.pending.values()].includes(id)) {
                        this.root.querySelector(`[wire\\:id="${CSS.escape(id)}"]`)?.setAttribute('aria-busy', 'false');
                    }
                }
                this.charts.clear();
                this.settle();
            };
            window.addEventListener('error', this.runtimeError, true);
            window.addEventListener('unhandledrejection', this.runtimeError);
            this.observer = new MutationObserver(() => this.settle());
            this.observer.observe(this.root, { childList: true, subtree: true });
        },
        begin(token, component) {
            if (!this.busy) {
                this.started = performance.now();
                this.failed = false;
                this.elapsed = '0.0';
                this.busy = true;
                this.timer = setInterval(() => {
                    this.elapsed = ((performance.now() - this.started) / 1000).toFixed(1);
                }, 100);
            }
            this.pending.set(token, component.id);
            if (component.el !== this.root) component.el.setAttribute('aria-busy', 'true');
        },
        finish(token, component) {
            this.pending.delete(token);
            if (component.el !== this.root && !this.charts.has(component.id) && ![...this.pending.values()].includes(component.id)) component.el.setAttribute('aria-busy', 'false');
            this.settle();
        },
        fail(token, component) {
            this.failed = true;
            this.charts.delete(component.id);
            this.finish(token, component);
        },
        settle() {
            // Child commits and chart DOM updates may follow the parent response.
            requestAnimationFrame(() => requestAnimationFrame(() => {
                for (const id of this.charts) {
                    if (!this.root.querySelector(`[wire\\:id="${CSS.escape(id)}"]`)) this.charts.delete(id);
                }
                if (this.pending.size || this.charts.size) return;
                this.busy = false;
                clearInterval(this.timer);
                this.timer = null;
            }));
        },
        destroy() {
            dashboards.delete(this);
            clearInterval(this.timer);
            this.observer.disconnect();
            window.removeEventListener('budget-chart-ready', this.ready);
            window.removeEventListener('budget-chart-failed', this.chartError);
            window.removeEventListener('error', this.runtimeError, true);
            window.removeEventListener('unhandledrejection', this.runtimeError);
        },
    });
})();

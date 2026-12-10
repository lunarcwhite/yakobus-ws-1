<x-filament-widgets::widget class="fi-wi-table finance-work-queue-widget">
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\Widgets\View\WidgetsRenderHook::TABLE_WIDGET_START, scopes: static::class) }}

    @php
        $tabCounts = method_exists($this, 'getTabCounts') ? $this->getTabCounts() : [];
        $currentTab = $this->activeTab ?? 'proposal';
        $tabs = [
            'proposal' => 'Proposal Event',
            'pencairan' => 'Pencairan & Transfer',
            'honor' => 'Approval Honor',
            'lpj' => 'LPJ Kegiatan',
        ];
    @endphp

    <div class="fwq-tabs-wrapper">
        <div class="fwq-tabs-list" role="tablist" aria-label="Antrean Kerja Keuangan">
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    wire:click="$set('activeTab', '{{ $key }}')"
                    class="fwq-tab-btn {{ $currentTab === $key ? 'active' : '' }}"
                    role="tab"
                    aria-selected="{{ $currentTab === $key ? 'true' : 'false' }}"
                >
                    <span class="fwq-tab-label">{{ $label }}</span>
                    <span class="fwq-tab-badge {{ ($tabCounts[$key] ?? 0) > 0 ? 'has-items' : 'is-clear' }}">
                        {{ $tabCounts[$key] ?? 0 }}
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    {{ $this->getTable() }}

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\Widgets\View\WidgetsRenderHook::TABLE_WIDGET_END, scopes: static::class) }}

    <style>
        .finance-work-queue-widget .fwq-tabs-wrapper {
            margin-bottom: 0.875rem;
            padding: 0.25rem 0;
        }

        .finance-work-queue-widget .fwq-tabs-list {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            padding: 0.35rem;
            background-color: var(--fwq-tabs-bg, #f1f5f9);
            border: 1px solid var(--fwq-tabs-border, #e2e8f0);
            border-radius: 0.75rem;
        }

        .dark .finance-work-queue-widget .fwq-tabs-list {
            --fwq-tabs-bg: #18181b;
            --fwq-tabs-border: #27272a;
        }

        .finance-work-queue-widget .fwq-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.45rem 0.875rem;
            border-radius: 0.5rem;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--fwq-text-inactive, #64748b);
            background: transparent;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
            user-select: none;
            outline: none;
        }

        .dark .finance-work-queue-widget .fwq-tab-btn {
            --fwq-text-inactive: #94a3b8;
        }

        .finance-work-queue-widget .fwq-tab-btn:hover:not(.active) {
            color: var(--fwq-text-hover, #334155);
            background-color: var(--fwq-hover-bg, rgba(255, 255, 255, 0.7));
        }

        .dark .finance-work-queue-widget .fwq-tab-btn:hover:not(.active) {
            --fwq-text-hover: #e2e8f0;
            --fwq-hover-bg: rgba(39, 39, 42, 0.6);
        }

        .finance-work-queue-widget .fwq-tab-btn.active {
            color: var(--fwq-text-active, #0f172a);
            background-color: var(--fwq-active-bg, #ffffff);
            border-color: var(--fwq-active-border, #cbd5e1);
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
        }

        .dark .finance-work-queue-widget .fwq-tab-btn.active {
            --fwq-text-active: #f8fafc;
            --fwq-active-bg: #27272a;
            --fwq-active-border: #3f3f46;
        }

        .finance-work-queue-widget .fwq-tab-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.4rem;
            padding: 0.1rem 0.45rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .finance-work-queue-widget .fwq-tab-badge.has-items {
            background-color: var(--fwq-badge-warn-bg, #fef3c7);
            color: var(--fwq-badge-warn-fg, #92400e);
        }

        .dark .finance-work-queue-widget .fwq-tab-badge.has-items {
            --fwq-badge-warn-bg: rgba(245, 158, 11, 0.2);
            --fwq-badge-warn-fg: #fbbf24;
        }

        .finance-work-queue-widget .fwq-tab-badge.is-clear {
            background-color: var(--fwq-badge-clear-bg, #e2e8f0);
            color: var(--fwq-badge-clear-fg, #475569);
        }

        .dark .finance-work-queue-widget .fwq-tab-badge.is-clear {
            --fwq-badge-clear-bg: #3f3f46;
            --fwq-badge-clear-fg: #cbd5e1;
        }
    </style>
</x-filament-widgets::widget>

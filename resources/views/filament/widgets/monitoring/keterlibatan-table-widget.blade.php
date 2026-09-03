<x-filament-widgets::widget class="fi-wi-table keterlibatan-table-widget">
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\Widgets\View\WidgetsRenderHook::TABLE_WIDGET_START, scopes: static::class) }}

    @php
        $tabCounts = method_exists($this, 'getTabCounts') ? $this->getTabCounts() : ['all' => 0, 'own' => 0, 'other' => 0];
        $currentTab = $this->activeTab ?? 'all';
    @endphp

    <div class="ktw-tabs-wrapper">
        <div class="ktw-tabs-list" role="tablist" aria-label="Filter Kepemilikan Event">
            <button 
                type="button"
                wire:click="$set('activeTab', 'all')"
                class="ktw-tab-btn {{ $currentTab === 'all' ? 'active' : '' }}"
                role="tab"
                aria-selected="{{ $currentTab === 'all' ? 'true' : 'false' }}">
                <span class="ktw-tab-label">Semua Keterlibatan</span>
                <span class="ktw-tab-badge count-all">{{ $tabCounts['all'] ?? 0 }}</span>
            </button>

            <button 
                type="button"
                wire:click="$set('activeTab', 'own')"
                class="ktw-tab-btn {{ $currentTab === 'own' ? 'active' : '' }}"
                role="tab"
                aria-selected="{{ $currentTab === 'own' ? 'true' : 'false' }}">
                <span class="ktw-tab-label">Event Sendiri (PIC)</span>
                <span class="ktw-tab-badge count-own">{{ $tabCounts['own'] ?? 0 }}</span>
            </button>

            <button 
                type="button"
                wire:click="$set('activeTab', 'other')"
                class="ktw-tab-btn {{ $currentTab === 'other' ? 'active' : '' }}"
                role="tab"
                aria-selected="{{ $currentTab === 'other' ? 'true' : 'false' }}">
                <span class="ktw-tab-label">Event Rekan (Panitia)</span>
                <span class="ktw-tab-badge count-other">{{ $tabCounts['other'] ?? 0 }}</span>
            </button>
        </div>
    </div>

    {{ $this->getTable() }}

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\Widgets\View\WidgetsRenderHook::TABLE_WIDGET_END, scopes: static::class) }}

    <style>
        .keterlibatan-table-widget .ktw-tabs-wrapper {
            margin-bottom: 0.875rem;
            padding: 0.25rem;
        }

        .keterlibatan-table-widget .ktw-tabs-list {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            padding: 0.35rem;
            background-color: var(--ktw-tabs-bg, #f1f5f9);
            border: 1px solid var(--ktw-tabs-border, #e2e8f0);
            border-radius: 0.75rem;
        }

        .dark .keterlibatan-table-widget .ktw-tabs-list {
            --ktw-tabs-bg: #18181b;
            --ktw-tabs-border: #27272a;
        }

        .keterlibatan-table-widget .ktw-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.45rem 0.875rem;
            border-radius: 0.5rem;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--ktw-text-inactive, #64748b);
            background: transparent;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
            user-select: none;
            outline: none;
        }

        .dark .keterlibatan-table-widget .ktw-tab-btn {
            --ktw-text-inactive: #94a3b8;
        }

        .keterlibatan-table-widget .ktw-tab-btn:hover:not(.active) {
            color: var(--ktw-text-hover, #334155);
            background-color: var(--ktw-hover-bg, rgba(255, 255, 255, 0.6));
        }

        .dark .keterlibatan-table-widget .ktw-tab-btn:hover:not(.active) {
            --ktw-text-hover: #e2e8f0;
            --ktw-hover-bg: rgba(39, 39, 42, 0.6);
        }

        .keterlibatan-table-widget .ktw-tab-btn.active {
            color: var(--ktw-text-active, #0f172a);
            background-color: var(--ktw-active-bg, #ffffff);
            border-color: var(--ktw-active-border, #cbd5e1);
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.08), 0 1px 2px -1px rgba(0, 0, 0, 0.08);
        }

        .dark .keterlibatan-table-widget .ktw-tab-btn.active {
            --ktw-text-active: #ffffff;
            --ktw-active-bg: #27272a;
            --ktw-active-border: #3f3f46;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.3);
        }

        .keterlibatan-table-widget .ktw-tab-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.35rem;
            height: 1.35rem;
            padding: 0 0.4rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1;
        }

        .keterlibatan-table-widget .ktw-tab-badge.count-all {
            background-color: rgba(100, 116, 139, 0.15);
            color: var(--ktw-badge-all, #475569);
        }
        .dark .keterlibatan-table-widget .ktw-tab-badge.count-all {
            --ktw-badge-all: #cbd5e1;
            background-color: rgba(203, 213, 225, 0.15);
        }

        .keterlibatan-table-widget .ktw-tab-badge.count-own {
            background-color: rgba(16, 185, 129, 0.15);
            color: #059669;
        }
        .dark .keterlibatan-table-widget .ktw-tab-badge.count-own {
            color: #34d399;
            background-color: rgba(16, 185, 129, 0.25);
        }

        .keterlibatan-table-widget .ktw-tab-badge.count-other {
            background-color: rgba(59, 130, 246, 0.15);
            color: #2563eb;
        }
        .dark .keterlibatan-table-widget .ktw-tab-badge.count-other {
            color: #60a5fa;
            background-color: rgba(59, 130, 246, 0.25);
        }
    </style>
</x-filament-widgets::widget>

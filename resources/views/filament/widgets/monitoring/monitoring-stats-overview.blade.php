<x-filament-widgets::widget>
    {{-- Filament Action Modals (needed for mountAction to open modals) --}}
    <x-filament-actions::modals />

    <style>
        .monitoring-scorecard-grid .fi-wi-stats-overview-stat {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
            border: 1px solid var(--gray-200, #e5e7eb) !important;
            border-radius: 0.75rem !important;
            cursor: pointer !important;
        }

        .dark .monitoring-scorecard-grid .fi-wi-stats-overview-stat {
            border-color: var(--gray-800, #27272a) !important;
        }

        .monitoring-scorecard-grid .fi-wi-stats-overview-stat:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.04) !important;
            border-color: var(--primary-500, #6366f1) !important;
        }
    </style>

    <div class="monitoring-scorecard-grid">
        @include('filament-widgets::stats-overview-widget')
    </div>
</x-filament-widgets::widget>

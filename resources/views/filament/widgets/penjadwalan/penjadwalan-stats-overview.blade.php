@php
    $columns = $this->getColumns();
    $pollingInterval = $this->getPollingInterval();
@endphp

<x-filament-widgets::widget
    :attributes="
        (new \Illuminate\View\ComponentAttributeBag)
            ->merge([
                'wire:poll.' . $pollingInterval => $pollingInterval ? true : null,
            ], escape: false)
            ->class([
                'fi-wi-stats-overview',
                'penjadwalan-scorecard-widget-wrapper',
            ])
    "
>
    <style>
        .penjadwalan-scorecard-widget-wrapper .fi-wi-stats-overview-stat {
            cursor: pointer;
            transition: transform 0.18s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.18s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .penjadwalan-scorecard-widget-wrapper .fi-wi-stats-overview-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px -2px rgba(0, 0, 0, 0.08), 0 3px 6px -2px rgba(0, 0, 0, 0.04);
        }

        .dark .penjadwalan-scorecard-widget-wrapper .fi-wi-stats-overview-stat:hover {
            box-shadow: 0 6px 12px -2px rgba(0, 0, 0, 0.4), 0 3px 6px -2px rgba(0, 0, 0, 0.2);
        }

        .penjadwalan-scorecard-widget-wrapper .fi-wi-stats-overview-stat:active {
            transform: translateY(0);
        }
    </style>

    {{ $this->content }}

    <x-filament-actions::modals />
</x-filament-widgets::widget>

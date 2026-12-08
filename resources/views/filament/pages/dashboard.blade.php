<x-filament-panels::page>
    @if (auth()->user()?->hasActiveRole('KEUANGAN'))
        <div style="margin-bottom: 1.25rem;">
            {{ $this->filtersForm }}
        </div>

        <x-filament-widgets::widgets
            :columns="$this->getColumns()"
            :data="[
                ...(property_exists($this, 'filters') ? ['pageFilters' => $this->filters] : []),
                ...$this->getWidgetData(),
            ]"
            :widgets="$this->getWidgets()"
        />
    @endif
</x-filament-panels::page>

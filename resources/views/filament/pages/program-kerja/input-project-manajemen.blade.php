<x-filament-panels::page>
    <form wire:submit.prevent="">
        {{ $this->form }}

        <div style="margin-top: 1.5rem; display: flex; justify-content: center; width:100%;">
            {{ $this->submitAction }}
        </div>
    </form>

    <x-filament-actions::modals />
</x-filament-panels::page>
<x-filament-panels::page>
    <form wire:submit="submit">
        {{ $this->form }}

        <div class="mt-6 flex justify-end">
            <x-filament::button type="submit" size="lg">
                Simpan & Langsung ke Perencanaan
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>

<x-filament::dropdown placement="bottom-end" teleport class="table-row-actions" x-on:click.stop>
    <x-slot name="trigger">
        <x-filament::button color="gray" size="sm" icon="heroicon-m-chevron-down" icon-position="after">
            Aksi
        </x-filament::button>
    </x-slot>

    <div class="table-row-actions-menu" x-on:click="close">
        <x-filament::dropdown.list>
            {{ $slot }}
        </x-filament::dropdown.list>
    </div>
</x-filament::dropdown>

<div>
    <div x-data x-init="
        setInterval(() => { Livewire.emit('tick') }, 60000);
    " class="px-4">
        <span class="text-sm text-gray-700 dark:text-gray-100">
            {{ $text }}
        </span>
    </div>
</div>

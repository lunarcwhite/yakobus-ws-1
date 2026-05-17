<div>
    <div x-data x-init="
        setInterval(() => { Livewire.emit('tick') }, 60000);
    " class="px-4">
        <span class="">
            {{ $text }}
        </span>
    </div>
</div>

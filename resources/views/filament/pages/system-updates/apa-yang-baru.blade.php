<x-filament-panels::page>
    <style>
        .system-updates { --su-bg: #fff; --su-text: #1f2937; --su-border: #d1d5db; --su-muted: #4b5563; color: var(--su-text); display: grid; gap: 1rem; }
        .dark .system-updates { --su-bg: #1f2937; --su-text: #f3f4f6; --su-border: #4b5563; --su-muted: #d1d5db; }
        .system-updates .su-card { background: var(--su-bg); border: 1px solid var(--su-border); border-radius: .75rem; padding: 1rem; }
        .system-updates .su-filters { display: flex; flex-wrap: wrap; gap: .75rem; }
        .system-updates input, .system-updates select { background: var(--su-bg); color: var(--su-text); border: 1px solid var(--su-border); border-radius: .5rem; padding: .55rem; }
        .system-updates button, .system-updates a { color: #a16207; font-weight: 600; text-decoration: underline; cursor: pointer; }
        .dark .system-updates button, .dark .system-updates a { color: #fcd34d; }
        .system-updates .su-meta { color: var(--su-muted); font-size: .9rem; }
        .system-updates .su-body { white-space: pre-wrap; overflow-wrap: anywhere; }
    </style>
    <div class="system-updates">
        <div class="su-card su-filters">
            <label>Cari <input type="search" wire:model.live.debounce.300ms="search" maxlength="250"></label>
            <label>Kategori <select wire:model.live="category"><option value="">Semua kategori</option>@foreach (\App\Services\SystemUpdates\SystemUpdateService::CATEGORIES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
            <label>Modul <input type="text" wire:model.live.debounce.300ms="module" maxlength="255" placeholder="Nama modul"></label>
        </div>
        @if ($this->selected)
            @php($selected = $this->selected)
            <article class="su-card">
                <button type="button" wire:click="$set('selectedId', null)">Kembali ke daftar</button>
                <h2>{{ $selected->title }}</h2>
                <p class="su-meta">{{ \App\Services\SystemUpdates\SystemUpdateService::CATEGORIES[$selected->category] }} · {{ $selected->module }} · {{ $selected->publish_at->format('d/m/Y') }}</p>
                <p class="su-meta">Untuk: {{ $selected->all_roles ? 'Semua pengguna' : implode(', ', $selected->roles) }}</p>
                <p>{{ $selected->summary }}</p>
                <div class="su-body">{{ $selected->content }}</div>
                @if ($selected->guide_key)
                    <a href="{{ \App\Filament\Pages\Panduan\PanduanSistem::getUrl(['topic' => $selected->guide_key]) }}">Lihat panduan</a>
                @endif
                @if ($url = app(\App\Services\SystemUpdates\SystemUpdateService::class)->featureUrl($selected))
                    <a href="{{ $url }}">Buka fitur</a>
                @endif
            </article>
        @else
            @forelse ($this->updates as $item)
                <article class="su-card">
                    <p class="su-meta">{{ $item->important ? 'Penting · ' : '' }}{{ $item->is_read ? '' : 'Belum dibaca · ' }}{{ \App\Services\SystemUpdates\SystemUpdateService::CATEGORIES[$item->category] }} · {{ $item->module }} · {{ $item->publish_at->format('d/m/Y') }}</p>
                    <h2><button type="button" wire:click="openUpdate({{ $item->system_update_id }})">{{ $item->title }}</button></h2>
                    <p>{{ $item->summary }}</p>
                </article>
            @empty
                <p class="su-card">Tidak ada pembaruan yang sesuai.</p>
            @endforelse
        @endif
    </div>
</x-filament-panels::page>

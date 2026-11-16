<x-filament-panels::page>
    <style>
        .update-admin { --ua-bg: #fff; --ua-text: #1f2937; --ua-border: #d1d5db; color: var(--ua-text); display: grid; gap: 1rem; }
        .dark .update-admin { --ua-bg: #1f2937; --ua-text: #f3f4f6; --ua-border: #4b5563; }
        .update-admin .ua-card { background: var(--ua-bg); border: 1px solid var(--ua-border); border-radius: .75rem; padding: 1rem; display: grid; gap: .75rem; }
        .update-admin label { display: grid; gap: .25rem; }
        .update-admin input:not([type=checkbox]), .update-admin select, .update-admin textarea { background: var(--ua-bg); color: var(--ua-text); border: 1px solid var(--ua-border); border-radius: .4rem; padding: .5rem; width: 100%; }
        .update-admin button { border: 1px solid var(--ua-border); border-radius: .4rem; padding: .45rem .75rem; cursor: pointer; }
        .update-admin .ua-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .update-admin .ua-errors { color: #b91c1c; }
        .dark .update-admin .ua-errors { color: #fca5a5; }
    </style>
    <div class="update-admin">
        @if (session('update_message')) <p role="status">{{ session('update_message') }}</p> @endif
        @if ($errors->any()) <div role="alert" class="ua-errors">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div> @endif
        <section class="ua-card">
            <h2>Impor pembaruan dari rilis</h2>
            <p>Tinjau isi file rilis dan impor sebagai draf. Draf tidak diterbitkan otomatis.</p>
            <div class="ua-actions"><button type="button" wire:click="previewRelease">Tinjau file rilis</button></div>
            @if ($releasePreview !== null)
                @forelse ($releasePreview['items'] as $item)
                    <div>
                        <p><strong>{{ $item['data']['title'] }}</strong> · {{ $item['key'] }} · versi {{ $item['version'] }} · {{ $item['status'] === 'new' ? 'Draf baru' : 'Sudah diimpor' }}</p>
                        <p>{{ $item['data']['summary'] }}</p>
                        <p>{{ $item['data']['content'] }}</p>
                        <p>Modul: {{ $item['data']['module'] }} · Sasaran: {{ $item['data']['all_roles'] ? 'Semua pengguna' : implode(', ', $item['data']['roles']) }} · Berlaku: {{ $item['data']['publish_at'] }} · {{ $item['data']['substantive'] ? 'Substantif' : 'Koreksi kecil' }}</p>
                        <p>Kategori: {{ \App\Services\SystemUpdates\SystemUpdateService::CATEGORIES[$item['data']['category']] }} · {{ $item['data']['important'] ? 'Penting' : 'Tidak ditandai penting' }} · Panduan: {{ $item['data']['guide_key'] ?? 'Tidak ada' }} · Tujuan fitur: {{ $item['data']['feature_key'] ?? 'Tidak ada' }}</p>
                    </div>
                @empty
                    <p>Tidak ada pembaruan dalam file rilis.</p>
                @endforelse
                @if (collect($releasePreview['items'])->contains('status', 'new'))
                    <div class="ua-actions"><button type="button" wire:confirm="Impor pembaruan yang belum ada sebagai draf?" wire:click="importRelease">Impor sebagai draf</button></div>
                @endif
            @endif
        </section>
        <form wire:submit="save" class="ua-card">
            <h2>{{ $draftId ? 'Sunting draf' : ($updateId ? 'Buat revisi' : 'Buat pembaruan') }}</h2>
            <label>Judul <input wire:model="data.title" required maxlength="255"></label>
            <label>Kategori <select wire:model="data.category">@foreach (\App\Services\SystemUpdates\SystemUpdateService::CATEGORIES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
            <label>Modul <input wire:model="data.module" required maxlength="255"></label>
            <label>Ringkasan <textarea wire:model="data.summary" required maxlength="2000"></textarea></label>
            <label>Penjelasan dan langkah <textarea wire:model="data.content" required maxlength="20000" rows="6"></textarea></label>
            <label><span><input type="checkbox" wire:model="data.important"> Penting</span></label>
            <label><span><input type="checkbox" wire:model.live="data.all_roles"> Semua pengguna</span></label>
            @if (! $data['all_roles'])
                <fieldset><legend>Peran sasaran</legend>@foreach (\Spatie\Permission\Models\Role::query()->orderBy('name')->pluck('name') as $role)<label><span><input type="checkbox" wire:model="data.roles" value="{{ $role }}"> {{ $role }}</span></label>@endforeach</fieldset>
            @endif
            <label>Panduan <select wire:model="data.guide_key"><option value="">Tidak ada</option>@foreach (\App\Services\Panduan\PanduanRegistry::getTopics() as $key => $topic)<option value="{{ $key }}">{{ $topic['title'] }}</option>@endforeach</select></label>
            <label>Tujuan fitur <select wire:model="data.feature_key"><option value="">Tidak ada</option>@foreach (\App\Services\SystemUpdates\SystemUpdateService::FEATURES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
            <label>Tanggal mulai berlaku <input type="datetime-local" wire:model="data.publish_at" required></label>
            @if ($updateId)<label><span><input type="checkbox" wire:model="data.substantive"> Revisi substantif (muncul kembali sebagai belum dibaca)</span></label>@endif
            <div class="ua-actions"><button type="submit">Simpan draf</button><button type="button" wire:click="resetForm">Buat baru</button></div>
        </form>
        @foreach ($this->records as $record)
            <section class="ua-card">
                <h2>{{ $record->revisions->first()?->title }}</h2>
                @if ($record->withdrawn)<p>Sudah ditarik</p>@else<button type="button" wire:confirm="Tarik pembaruan ini dari pengguna?" wire:click="withdraw({{ $record->id }})">Tarik pembaruan</button>@endif
                @foreach ($record->revisions as $revision)
                    <div><p>Versi {{ $revision->version }} · {{ $revision->status }} · {{ $revision->title }}</p>
                        @unless ($record->withdrawn)
                            <div class="ua-actions">
                                @if ($revision->status === 'draft')<button type="button" wire:click="editRevision({{ $revision->id }})">Sunting draf</button><button type="button" wire:click="review({{ $revision->id }})">Tandai ditinjau</button>@endif
                                @if ($revision->status === 'reviewed')<button type="button" wire:click="publish({{ $revision->id }})">Terbitkan</button><button type="button" wire:click="returnToDraft({{ $revision->id }})">Kembalikan ke draf</button>@endif
                                @if ($revision->status === 'published' && $loop->first)<button type="button" wire:click="editRevision({{ $revision->id }})">Buat revisi</button>@endif
                            </div>
                        @endunless
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
</x-filament-panels::page>

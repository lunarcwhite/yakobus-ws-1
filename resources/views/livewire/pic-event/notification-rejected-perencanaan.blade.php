<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">
            <x-slot name="trigger">
                <button title="Perencanaan Perlu Revisi" style="position: relative; padding: 8px; color: #ef4444; transition: color 0.2s;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    @if($this->perencanaanRejected->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #ef4444; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->perencanaanRejected->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #060800;">Perencanaan Perlu Revisi</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                @forelse($this->perencanaanRejected as $item)
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #fecaca; background-color: #fef2f2; border-radius: 8px;">
                    <div style="margin-bottom: 15px;">
                        <h4 style="font-weight: 600; font-size: 16px; color: #b91c1c;">
                            {{ $item->tanggalPelaksanaanKegiatan->nama_kegiatan }}
                        </h4>
                        @if($item->nama_sub_kegiatan)
                        <p style="font-size: 14px; color: #4b5563;">Sub kegiatan: {{ $item->nama_sub_kegiatan }}</p>
                        @endif
                        
                        @php
                            $latestRevision = $item->revisiPerencanaan()->latest()->first();
                        @endphp
                        
                        @if($latestRevision)
                        <div style="margin-top: 10px; padding: 10px; background-color: white; border-left: 4px solid #ef4444; border-radius: 4px;">
                            <p style="font-size: 13px; font-weight: 600; color: #374151;">Catatan Kepala Unit:</p>
                            <p style="font-size: 13px; color: #4b5563;">{{ $latestRevision->keterangan_revisi }}</p>
                        </div>
                        @endif
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button wire:click="lihat({{ $item->id }})" style="padding: 6px 20px; background-color: #ef4444; color: white; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer;">
                            Perbaiki Perencanaan
                        </button>
                    </div>
                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada perencanaan yang perlu direvisi.
                </div>
                @endforelse
            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

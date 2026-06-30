<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">
            <x-slot name="trigger">
                <button title="Perencanaan Diajukan" style="position: relative; padding: 8px; color: #f97316; transition: color 0.2s;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z" />
                    </svg>
                    @if($this->perencanaanSubmitted->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #f97316; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->perencanaanSubmitted->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #060800;">Perencanaan Diajukan</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                @forelse($this->perencanaanSubmitted as $item)
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #fed7aa; background-color: #fff7ed; border-radius: 8px;">
                    <div style="margin-bottom: 15px;">
                        <h4 style="font-weight: 600; font-size: 16px; color: #000000;">
                            Nama event: {{ optional($item->tanggalPelaksanaanKegiatan)->nama_kegiatan ?? 'Event Tidak Ditemukan' }}
                        </h4>
                        @if($item->nama_sub_kegiatan)
                        <p style="font-size: 14px; color: #4b5563;">Sub kegiatan: {{ $item->nama_sub_kegiatan }}</p>
                        @endif
                        <p style="font-size: 13px; color: #6b7280; margin-top: 5px;">
                            PIC: <strong>{{ optional($item->employee)->nama ?? '-' }}</strong>
                        </p>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button wire:click="lihat({{ $item->id }})" style="padding: 6px 20px; background-color: #f97316; color: white; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer;">
                            Lihat Perencanaan
                        </button>
                    </div>
                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada perencanaan yang diajukan.
                </div>
                @endforelse
            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>
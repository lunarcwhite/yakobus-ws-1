<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">

            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #10b981; transition: color 0.2s;"
                    onmouseover="this.style.color='#059669'"
                    onmouseout="this.style.color='#10b981'">

                    {{-- Icon: Wallet --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3" />
                    </svg>

                    {{-- Counter Badge --}}
                    @if($this->pencairanDiajukan->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #ef4444; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->pencairanDiajukan->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #111827;">Pengajuan Pencairan Anggaran</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                @forelse($this->pencairanDiajukan as $pencairan)
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #d1fae5; background-color: #f0fdf4; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">

                    {{-- Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #065f46;">
                                Jumlah: {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($pencairan->total_pencairan) }}
                            </h4>
                            <p style="font-size: 14px; color: #374151; margin-top: 4px;">
                                Event: <strong>{{ $pencairan->tanggalPelaksanaanKegiatan->nama_kegiatan ?? 'N/A' }}</strong>
                            </p>
                            <p style="font-size: 13px; color: #6b7280;">
                                Unit: {{ $pencairan->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization ?? '-' }}
                            </p>
                            <p style="font-size: 13px; color: #6b7280;">
                                PIC: {{ $pencairan->tanggalPelaksanaanKegiatan->employee->nama ?? '-' }}
                            </p>
                        </div>

                        <div style="text-align: right;">
                            <span style="background-color: #10b981; color: white; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;">
                                Submitted
                            </span>
                            <p style="font-size: 11px; color: #9ca3af; margin-top: 8px;">
                                {{ \Carbon\Carbon::parse($pencairan->submitted_at)->diffForHumans() }}
                            </p>
                        </div>
                    </div>

                    {{-- Action --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #d1fae5; padding-top: 12px;">
                        <button wire:click="lihat"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: #10b981; color: white; border: 1px solid #10b981; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#059669'"
                            onmouseout="this.style.backgroundColor='#10b981'">
                            Buka Daftar Pengajuan
                        </button>
                    </div>

                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada pengajuan pencairan yang menunggu.
                </div>
                @endforelse

            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">

            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #ef4444; transition: color 0.2s;"
                    onmouseover="this.style.color='#dc2626'"
                    onmouseout="this.style.color='#ef4444'">

                    {{-- Icon: Clipboard Document (Honor) --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-.621-.504-1.125-1.125-1.125H9.75M8.25 21.75h7.5a2.25 2.25 0 0 0 2.25-2.25v-13.5A2.25 2.25 0 0 0 15.75 3.75h-7.5A2.25 2.25 0 0 0 6 6v13.5a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>

                    {{-- Counter Badge --}}
                    @if($this->honorRejected->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #ef4444; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->honorRejected->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #111827;">Laporan Honor Ditolak</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                @forelse($this->honorRejected as $honor)
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #fecaca; background-color: #fef2f2; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">

                    {{-- Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #991b1b;">
                                Jumlah: {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($honor->jumlah_honor) }}
                            </h4>
                            <p style="font-size: 14px; color: #374151; margin-top: 4px;">
                                Kegiatan: <strong>{{ $honor->kegiatan }}</strong>
                            </p>
                            <p style="font-size: 13px; color: #6b7280;">
                                Event: {{ $honor->tanggalPelaksanaanKegiatan->nama_kegiatan ?? 'N/A' }}
                            </p>
                            <p style="font-size: 13px; color: #6b7280;">
                                Penerima: {{ $honor->nama_employee }}
                            </p>
                            <p style="font-size: 13px; color: #6b7280;">
                                Unit: {{ $honor->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization ?? '-' }}
                            </p>
                            @if($honor->catatanRincianHonor && $honor->catatanRincianHonor->count() > 0)
                            <div style="margin-top: 8px; padding: 8px; background-color: #fca5a5; border-radius: 4px; font-size: 12px; color: #7f1d1d;">
                                <strong>Catatan Penolakan:</strong>
                                <ul style="margin: 4px 0 0 16px; list-style-type: disc;">
                                    @foreach($honor->catatanRincianHonor as $catatan)
                                        <li>{{ $catatan->catatan }} ({{ $catatan->creator->name ?? 'System' }})</li>
                                    @endforeach
                                </ul>
                            </div>
                            @endif
                        </div>

                        <div style="text-align: right;">
                            <span style="background-color: #ef4444; color: white; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;">
                                {{ $honor->status_approval->getLabel() }}
                            </span>
                            <p style="font-size: 11px; color: #9ca3af; margin-top: 8px;">
                                {{ \Carbon\Carbon::parse($honor->rejected_at)->diffForHumans() }}
                            </p>
                        </div>
                    </div>

                    {{-- Action --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #fecaca; padding-top: 12px;">
                        <button wire:click="lihat({{ $honor->id_tanggal_pelaksanaan_kegiatan }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: #ef4444; color: white; border: 1px solid #ef4444; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#dc2626'"
                            onmouseout="this.style.backgroundColor='#ef4444'">
                            Perbaiki Laporan Honor
                        </button>
                    </div>

                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada laporan honor yang ditolak.
                </div>
                @endforelse

            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

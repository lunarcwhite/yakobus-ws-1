<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">

            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #38bdf8; transition: color 0.2s;"
                    onmouseover="this.style.color='#38bdf8'"
                    onmouseout="this.style.color='#38bdf8'">

                    {{-- Icon: Document Check --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.125 2.25h3.75a2.25 2.25 0 012.25 2.25v15a2.25 2.25 0 01-2.25 2.25h-3.75a2.25 2.25 0 01-2.25-2.25v-15a2.25 2.25 0 012.25-2.25z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 10h6m-6 4h6" />
                    </svg>

                    {{-- Counter Badge --}}
                    @if($this->proposalDiajukan->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #f59e0b; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->proposalDiajukan->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #060800;">LPJ Diajukan</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                @forelse($this->proposalDiajukan as $proposal)
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #fed7aa; background-color: #fff7ed; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">

                    {{-- Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #000000;">
                                Nama event: {{ $proposal->tanggalFrekuensi->tanggalPelaksanaanKegiatan->nama_kegiatan ?? 'Nama Event Tidak Ada' }}
                            </h4>

                            <h4 style="font-weight: 600; font-size: 16px; color: #000000;">
                                Nama project: {{ $proposal->tanggalFrekuensi->tanggalPelaksanaanKegiatan->programKerja->nama_program_kerja ?? 'Nama Project Tidak Ada' }}
                            </h4>

                            <div>
                                <span style="font-size: 13px; color: #374151;">
                                    Unit: <strong>{{ $proposal->tanggalFrekuensi->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization ?? '-' }}</strong>
                                </span>
                            </div>
                            <div>
                                <span style="font-size: 13px; color: #374151;">
                                    PIC: <strong>{{ $proposal->tanggalFrekuensi->employee->nama ?? 'Tidak di set' }}</strong>
                                </span>
                            </div>

                        </div>

                        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                            {{-- Status Badge --}}
                            @php
                                $statusColor = $proposal->status_approved->getColor() ?? 'warning';
                                [$bgColor, $borderColor, $textColor] = match ($statusColor) {
                                    'success' => ['#dcfce7', '#22c55e', '#166534'],
                                    'info' => ['#e0f2fe', '#38bdf8', '#075985'],
                                    'warning' => ['#fef3c7', '#f59e0b', '#92400e'],
                                    'danger' => ['#fee2e2', '#ef4444', '#991b1b'],
                                    'gray' => ['#f3f4f6', '#9ca3af', '#374151'],
                                    default => ['#ffedd5', '#fdba74', '#000000'],
                                };
                            @endphp
                            <span style="background-color: {{ $bgColor }}; color: {{ $textColor }}; border: 1px solid {{ $borderColor }}; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; max-width: 300px;">
                                {{ $proposal->status_approved->getLabel() }}
                            </span>
                        </div>
                    </div>

                    {{-- Dates --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 13px; color: #374151; margin-bottom: 20px;">
                        <div>
                            <p style="color: #6b7280;">Tanggal Mulai:</p>
                            <p style="font-weight: 600;">
                                {{ \Carbon\Carbon::parse($proposal->tanggalFrekuensi->tanggal_mulai)->format('d F Y') }}
                            </p>
                        </div>

                        <div>
                            <p style="color: #6b7280;">Tanggal Selesai:</p>
                            <p style="font-weight: 600;">
                                {{ \Carbon\Carbon::parse($proposal->tanggalFrekuensi->tanggal_selesai)->format('d F Y') }}
                            </p>
                        </div>
                    </div>

                    @if($proposal->catatan)
                    <div style="margin-bottom: 15px; padding: 10px 12px; background-color: #fee2e2; border: 1px solid #fca5a5; border-radius: 6px;">
                        <p style="font-size: 12px; font-weight: 700; color: #991b1b; margin-bottom: 2px;">Catatan Penolakan:</p>
                        <p style="font-size: 13px; color: #7f1d1d; white-space: pre-line;">{{ $proposal->catatan }}</p>
                    </div>
                    @endif

                    {{-- Action --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #fed7aa; padding-top: 12px;">
                        <button wire:click="lihat({{ $proposal->id_tgl_frekuensi }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: #f59e0b; color: white; border: 1px solid #f59e0b; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#d97706'"
                            onmouseout="this.style.backgroundColor='#f59e0b'">
                            Lihat LPJ
                        </button>
                    </div>

                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada LPJ event yang diajukan.
                </div>
                @endforelse

            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">

            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button title="LPJ Perlu Disubmit" style="position: relative; padding: 8px; color: #f97316; transition: color 0.2s;">
                    {{-- Icon: Clock / Deadline --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>

                    {{-- Counter Badge --}}
                    @if($this->proposalSubmitLpj->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #f97316; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->proposalSubmitLpj->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #060800;">LPJ Perlu Disubmit</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                @forelse($this->proposalSubmitLpj as $item)
                @php
                    $rem = $this->getRemainingDays($item);
                @endphp
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #fed7aa; background-color: #fff7ed; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">

                    {{-- Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #000000;">
                                Nama event: {{ $item->tanggalPelaksanaanKegiatan->nama_kegiatan ?? 'Nama Event Tidak Ada' }}
                            </h4>

                            <h4 style="font-weight: 600; font-size: 16px; color: #000000;">
                                Nama project: {{ $item->tanggalPelaksanaanKegiatan->programKerja->nama_program_kerja ?? 'Nama Project Tidak Ada' }}
                            </h4>

                            <div>
                                <span style="font-size: 13px; color: #374151;">
                                    PIC: <strong>{{ $item->employee->nama ?? 'Tidak di set' }}</strong>
                                </span>
                            </div>

                        </div>

                        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                            {{-- Warning / Remaining time Badge --}}
                            <span style="background-color: #fff; color: {{ $rem['color'] }}; border: 1px solid {{ $rem['color'] }}; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 700;">
                                {{ $rem['text'] }}
                            </span>
                            @if($item->approvalLpj?->status_approved?->isRejected())
                            <span style="background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600;">
                                Rejected: Perlu Submit Ulang
                            </span>
                            @endif
                        </div>
                    </div>

                    {{-- Dates --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 13px; color: #374151; margin-bottom: 20px;">
                        <div>
                            <p style="color: #6b7280;">Tanggal Mulai:</p>
                            <p style="font-weight: 600;">
                                {{ \Carbon\Carbon::parse($item->tanggal_mulai)->format('d F Y') }}
                            </p>
                        </div>

                        <div>
                            <p style="color: #6b7280;">Tanggal Selesai:</p>
                            <p style="font-weight: 600;">
                                {{ \Carbon\Carbon::parse($item->tanggal_selesai)->format('d F Y') }}
                            </p>
                        </div>
                    </div>

                    {{-- Action --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #fed7aa; padding-top: 12px;">
                        <button wire:click="lihat({{ $item->id }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: #f97316; color: white; border: 1px solid #f97316; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#d97706'"
                            onmouseout="this.style.backgroundColor='#f97316'">
                            Submit LPJ
                        </button>
                    </div>

                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada LPJ event yang perlu disubmit.
                </div>
                @endforelse

            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

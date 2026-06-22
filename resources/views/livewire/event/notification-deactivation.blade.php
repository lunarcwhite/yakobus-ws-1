<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        @php
            $pendingCount = $this->pendingRequests->count();
            $resultsCount = $this->deactivationResults->count();
            $totalCount = $pendingCount + $resultsCount;
        @endphp

        @if($totalCount > 0)
        <x-filament::dropdown placement="bottom-end" width="3xl">

            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #ef4444; transition: color 0.2s;"
                    onmouseover="this.style.color='#f87171'"
                    onmouseout="this.style.color='#ef4444'">

                    {{-- Icon: X Circle --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>

                    {{-- Counter Badge --}}
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #ef4444; border-radius: 9999px; border: 1px solid white;">
                        {{ $totalCount }}
                    </span>
                </button>
            </x-slot>

            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #060800;">Notifikasi Nonaktif Event</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                {{-- KEPALA UNIT: Pending deactivation requests --}}
                @if(auth()->user()->hasRole('KEPALA_UNIT') && $pendingCount > 0)
                    <div style="margin-bottom: 15px; font-weight: 600; font-size: 14px; color: #374151;">
                        Pengajuan Penonaktifan Butuh Approval:
                    </div>
                    @foreach($this->pendingRequests as $event)
                    <div style="padding: 15px; margin-bottom: 12px; border: 1px solid #fecaca; background-color: #fef2f2; border-radius: 8px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                            <div>
                                <h4 style="font-weight: 600; font-size: 15px; color: #991b1b;">
                                    {{ $event->nama_kegiatan }}
                                </h4>
                                <p style="font-size: 13px; color: #4b5563; margin-top: 4px;">
                                    Project: <strong>{{ $event->programKerja->nama_program_kerja ?? '-' }}</strong><br>
                                    PIC: <strong>{{ $event->employee->nama ?? '-' }}</strong>
                                </p>
                                @php
                                    $latestNote = $event->catatanNonaktifEvents()->latest()->first();
                                @endphp
                                @if($latestNote)
                                <p style="font-size: 13px; color: #4b5563; background: #fff; padding: 6px 10px; border-radius: 4px; border: 1px solid #fee2e2; margin-top: 8px;">
                                    <strong>Alasan:</strong> {{ $latestNote->catatan }}
                                </p>
                                @endif
                            </div>
                            <span style="background-color: #fef3c7; color: #d97706; border: 1px solid #fcd34d; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap;">
                                Menunggu Approval
                            </span>
                        </div>
                        <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #fee2e2; padding-top: 10px;">
                            <button wire:click="lihat"
                                style="padding: 6px 16px; background-color: #ef4444; color: white; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; transition: background-color 0.2s;"
                                onmouseover="this.style.backgroundColor='#dc2626'"
                                onmouseout="this.style.backgroundColor='#ef4444'">
                                Proses di Halaman Nonaktif
                            </button>
                        </div>
                    </div>
                    @endforeach
                @endif

                {{-- PIC / PIC_EVENT: Deactivation results --}}
                @if(auth()->user()->hasRole(['PIC', 'PIC_EVENT']) && $resultsCount > 0)
                    <div style="margin-bottom: 15px; font-weight: 600; font-size: 14px; color: #374151;">
                        Hasil Pengajuan Penonaktifan Anda (7 Hari Terakhir):
                    </div>
                    @foreach($this->deactivationResults as $event)
                    @php
                        $isApproved = $event->is_active === \App\Enums\StatusActiveEvent::NON_ACTIVE;
                        $borderColor = $isApproved ? '#bbf7d0' : '#fee2e2';
                        $bgColor = $isApproved ? '#f0fdf4' : '#fef2f2';
                        $titleColor = $isApproved ? '#166534' : '#991b1b';
                        $badgeColor = $isApproved ? '#dcfce7' : '#fee2e2';
                        $badgeText = $isApproved ? 'Disetujui (Nonaktif)' : 'Ditolak (Aktif)';
                        $badgeBorder = $isApproved ? '#86efac' : '#f87171';
                        $badgeTxtColor = $isApproved ? '#15803d' : '#b91c1c';
                    @endphp
                    <div style="padding: 15px; margin-bottom: 12px; border: 1px solid {{ $borderColor }}; background-color: {{ $bgColor }}; border-radius: 8px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                            <div>
                                <h4 style="font-weight: 600; font-size: 15px; color: {{ $titleColor }};">
                                    {{ $event->nama_kegiatan }}
                                </h4>
                                <p style="font-size: 13px; color: #4b5563; margin-top: 4px;">
                                    Project: <strong>{{ $event->programKerja->nama_program_kerja ?? '-' }}</strong>
                                </p>
                                @php
                                    $latestNote = $event->catatanNonaktifEvents()->latest()->first();
                                    $reply = $latestNote ? $latestNote->balasanCatatanNonaktifEvent()->latest()->first() : null;
                                @endphp
                                @if(!$isApproved && $reply)
                                <p style="font-size: 13px; color: #4b5563; background: #fff; padding: 6px 10px; border-radius: 4px; border: 1px solid #fee2e2; margin-top: 8px;">
                                    <strong>Alasan Ditolak Kepala Unit:</strong> {{ $reply->catatan }}
                                </p>
                                @endif
                            </div>
                            <span style="background-color: {{ $badgeColor }}; color: {{ $badgeTxtColor }}; border: 1px solid {{ $badgeBorder }}; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap;">
                                {{ $badgeText }}
                            </span>
                        </div>
                    </div>
                    @endforeach
                @endif

            </div>
        </x-filament::dropdown>
        @endif
    </div>
    @endif
</div>

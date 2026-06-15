<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">

            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #f59e0b; transition: color 0.2s;"
                    onmouseover="this.style.color='#d97706'"
                    onmouseout="this.style.color='#f59e0b'">

                    {{-- Icon: Shield Exclamation --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>

                    {{-- Counter Badge --}}
                    @if($this->proposalDiajukan->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #ea580c; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->proposalDiajukan->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #7c2d12;">Eskalasi Proposal Event</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                @forelse($this->proposalDiajukan as $proposal)
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #fde047; background-color: #fffbeb; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">

                    {{-- Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #000000;">
                                Nama event: {{ $proposal->tanggalPelaksanaanKegiatan->nama_kegiatan ?? 'Nama Event Tidak Ada' }}
                            </h4>
                            <h3 style="font-weight: 600; font-size: 16px; color: #b45309;">
                                Event budget: {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($proposal->tanggalPelaksanaanKegiatan?->anggaranProgramKerja()->sum('total_budget_line'))  ?? 'Rp 0' }}
                            </h3>
                            <h2 style="font-weight: 600; font-size: 16px; color: #000000;">
                                Nama project: {{ $proposal->programKerja->nama_program_kerja ?? 'Nama Project Tidak Ada' }}
                            </h2>

                            <div>
                                <span style="font-size: 13px; color: #374151;">
                                    Unit: <strong>{{ $proposal->programKerja->organization->nama_organization ?? '-' }}</strong>
                                </span>
                            </div>
                            <div>
                                <span style="font-size: 13px; color: #374151;">
                                    PIC: <strong>{{ $proposal->tanggalPelaksanaanKegiatan->employee->nama ?? 'Tidak di set' }}</strong>
                                </span>
                            </div>

                        </div>

                        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                            {{-- Status Badge --}}
                            <span style="background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; max-width: 300px;">
                                {{ $proposal->status_approved->getLabel() }}
                            </span>

                            @php
                            $budgetRule = \App\Utils\Event\EventPlanningHelper::checkBudgetRule($proposal->tanggalPelaksanaanKegiatan);
                            $conflictBadge = \App\Utils\Event\EventPlanningHelper::getScheduleConflictBadge($proposal->tanggalPelaksanaanKegiatan);
                            @endphp

                            {{-- Budget Rule Badge --}}
                            @if(!$budgetRule['status'])
                            <span style="background-color: #fee2e2; color: #991b1b; border: 1px solid #f87171; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; max-width: 300px; text-align: right;">
                                ⚠️ {{ $budgetRule['message'] }}
                            </span>
                            @else
                            <span style="background-color: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; max-width: 300px; text-align: right;">
                                ✅ {{ $budgetRule['message'] ?: 'Budget Aman' }}
                            </span>
                            @endif

                            {{-- Schedule Conflict Badge --}}
                            @if(!$conflictBadge['status'])
                            <span style="background-color: #fef08a; color: #854d0e; border: 1px solid #fde047; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; max-width: 300px; text-align: right;">
                                ⚠️ {{ $conflictBadge['message'] }}
                            </span>
                            @else
                            <span style="background-color: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; max-width: 300px; text-align: right;">
                                ✅ {{ $conflictBadge['message'] }}
                            </span>
                            @endif
                        </div>
                    </div>

                    {{-- Dates --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 13px; color: #374151; margin-bottom: 20px;">
                        <div>
                            <p style="color: #6b7280;">Tanggal Mulai:</p>
                            <p style="font-weight: 600;">
                                {{ \Carbon\Carbon::parse($proposal->tanggalPelaksanaanKegiatan->tanggal_mulai_kegiatan)->format('d F Y') }}
                            </p>
                        </div>

                        <div>
                            <p style="color: #6b7280;">Tanggal Selesai:</p>
                            <p style="font-weight: 600;">
                                {{ \Carbon\Carbon::parse($proposal->tanggalPelaksanaanKegiatan->tanggal_selesai_kegiatan)->format('d F Y') }}
                            </p>
                        </div>
                    </div>

                    {{-- Action --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #fde047; padding-top: 12px;">
                        <button wire:click="lihat({{ $proposal->id_tanggal_pelaksanaan_kegiatan }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: #ea580c; color: white; border: 1px solid #ea580c; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#c2410c'"
                            onmouseout="this.style.backgroundColor='#ea580c'">
                            Lihat Event
                        </button>
                    </div>

                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada proposal event eskalasi yang perlu disetujui.
                </div>
                @endforelse

            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

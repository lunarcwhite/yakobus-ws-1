<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">

            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #dc2626; transition: color 0.2s;"
                    onmouseover="this.style.color='#b91c1c'"
                    onmouseout="this.style.color='#dc2626'"
                    title="Project Report Ditolak">

                    {{-- Icon: Exclamation Triangle --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>

                    {{-- Counter Badge --}}
                    @if($this->rejectedReports->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #dc2626; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->rejectedReports->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #991b1b;">Project Report Ditolak / Perlu Revisi</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                @forelse($this->rejectedReports as $project)
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #fca5a5; background-color: #fef2f2; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">

                    {{-- Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #991b1b;">
                                {{ $project->nama_program_kerja ?? 'Nama Project Tidak Ada' }}
                            </h4>

                            <div>
                                <span style="font-size: 13px; color: #374151;">
                                    Unit: <strong>{{ $project->organization->nama_organization ?? '-' }}</strong>
                                </span>
                            </div>

                            @if($project->bidang)
                            <div style="margin-top:5px;">
                                <span style="background-color: #dc2626; color: white; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 600;">
                                    {{ $project->bidang->nama_bidang ?? 'Umum' }}
                                </span>
                            </div>
                            @endif
                        </div>

                        {{-- Status Badge --}}
                        <span style="background-color: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; max-width: 300px;">
                            {{ $project->approvalProjectReport?->status_approved?->getLabel() ?? 'Rejected' }}
                        </span>
                    </div>

                    {{-- Dates --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 13px; color: #374151; margin-bottom: 20px;">
                        <div>
                            <p style="color: #6b7280;">Tanggal Mulai:</p>
                            <p style="font-weight: 600;">
                                {{ \Carbon\Carbon::parse($project->tanggal_mulai_rentang_program)->format('d F Y') }}
                            </p>
                        </div>

                        <div>
                            <p style="color: #6b7280;">Tanggal Selesai:</p>
                            <p style="font-weight: 600;">
                                {{ \Carbon\Carbon::parse($project->tanggal_selesai_rentang_program)->format('d F Y') }}
                            </p>
                        </div>
                    </div>

                    {{-- Action --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #fca5a5; padding-top: 12px;">
                        <button wire:click="viewReport({{ $project->id }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: #dc2626; color: white; border: 1px solid #dc2626; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#b91c1c'"
                            onmouseout="this.style.backgroundColor='#dc2626'">
                            Perbaiki Laporan
                        </button>
                    </div>

                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada laporan yang ditolak.
                </div>
                @endforelse

            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

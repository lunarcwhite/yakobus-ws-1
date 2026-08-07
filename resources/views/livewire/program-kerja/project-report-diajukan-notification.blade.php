<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">

            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #059669; transition: color 0.2s;"
                    onmouseover="this.style.color='#047857'"
                    onmouseout="this.style.color='#059669'"
                    title="Project Report Diajukan">

                    {{-- Icon: Clipboard Document Check --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25h3c.969 0 1.771.614 2.05 1.586m-5.8 0c-.37.14-.684.387-.9.713M18.55 3.836c.37.14.684.387.9.713M5.25 6h13.5A2.25 2.25 0 0121 8.25v10.5A2.25 2.25 0 0118.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6z" />
                    </svg>

                    {{-- Counter Badge --}}
                    @if($this->diajukanReports->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #059669; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->diajukanReports->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #065f46;">Project Report Diajukan</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                @forelse($this->diajukanReports as $project)
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #a7f3d0; background-color: #ecfdf5; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">

                    {{-- Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #065f46;">
                                {{ $project->nama_program_kerja ?? 'Nama Project Tidak Ada' }}
                            </h4>

                            <div>
                                <span style="font-size: 13px; color: #374151;">
                                    Unit: <strong>{{ $project->organization->nama_organization ?? '-' }}</strong>
                                </span>
                            </div>

                            @if (! Auth::user()->hasRole('PIC'))
                            <div>
                                <span style="font-size: 13px; color: #374151;">
                                    PIC: <strong>{{ $this->picProject($project) ?? '-' }}</strong>
                                </span>
                            </div>
                            @endif

                            @if($project->bidang)
                            <div style="margin-top:5px;">
                                <span style="background-color: #059669; color: white; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 600;">
                                    {{ $project->bidang->nama_bidang ?? 'Umum' }}
                                </span>
                            </div>
                            @endif
                        </div>

                        {{-- Status Badge --}}
                        <span style="background-color: #d1fae5; color: #047857; border: 1px solid #6ee7b7; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; max-width: 300px;">
                            {{ $project->approvalProjectReport?->status_approved?->getLabel() ?? 'Submitted' }}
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
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #a7f3d0; padding-top: 12px;">
                        <button wire:click="viewReport({{ $project->id }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: #059669; color: white; border: 1px solid #059669; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#047857'"
                            onmouseout="this.style.backgroundColor='#059669'">
                            Lihat Project Report
                        </button>
                    </div>

                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada pengajuan Project Report.
                </div>
                @endforelse

            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

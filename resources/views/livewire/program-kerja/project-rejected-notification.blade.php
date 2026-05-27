<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">
            {{-- 1. TRIGGER BUTTON (Alert Icon) --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #ef4444; transition: color 0.2s;" onmouseover="this.style.color='#b91c1c'" onmouseout="this.style.color='#ef4444'">
                    {{-- Icon: Exclamation Circle / Clipboard Error --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>

                    {{-- Counter Badge --}}
                    @if($this->rejectedProjects->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #dc2626; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->rejectedProjects->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>


            {{-- 2. DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Main Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #1f2937;">Rejected Project</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 20px; height: 20px;">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>

                {{-- Loop Rejected Projects --}}
                @forelse($this->rejectedProjects as $project)
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #fecaca; background-color: #fef2f2; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">

                    {{-- Card Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #111827;">
                                {{ $project->nama_program_kerja ?? 'Nama Project Tidak Ada' }}
                            </h4>
                            <div class="unit-project">
                                <span style="font-size: 13px; color: #4b5563;">
                                    Unit: <strong>{{ $project->organization->nama_organization ?? '-' }}</strong>
                                </span>
                            </div>
                            @if (! Auth::user()->hasRole('PIC'))
                            <div class="pic-project">
                                <span style="font-size: 13px; color: #4b5563;">
                                    PIC: <strong>{{ $this->picProject($project) ?? '-' }}</strong>
                                </span>
                            </div>
                            @endif
                            <div style="display: flex; align-items: center; gap: 8px; margin-top: 5px;">
                                {{-- Bidang Badge --}}
                                @if($project->bidang)
                                <span style="background-color: #4b5563; color: white; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 600;">
                                    {{ $project->bidang->nama_bidang ?? 'Umum' }}
                                </span>
                                @endif
                            </div>
                        </div>

                        {{-- Status Badge (Red for Rejection) --}}
                        {{-- Uses the Enum getLabel() method for specific rejection reason --}}
                        <span style="background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; text-align: right; max-width: 300px;">
                            {{ $project->status_approval->getLabel() ?? 'Ditolak' }}
                        </span>
                    </div>

                    {{-- Data Grid --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 13px; color: #374151; margin-bottom: 20px;">
                        {{-- Col 1 --}}
                        <div>
                            <div style="margin-bottom: 10px;">
                                <p style="color: #6b7280; margin-bottom: 2px;">Tanggal Mulai:</p>
                                <p style="font-weight: 600;" class="text-gray-900 dark:text-white">
                                    {{ \Carbon\Carbon::parse($project->tanggal_mulai_rentang_program)->format('d F Y') }}
                                </p>
                            </div>
                        </div>

                        {{-- Col 2 --}}
                        <div>
                            <div style="margin-bottom: 10px;">
                                <p style="color: #6b7280; margin-bottom: 2px;">Tanggal Selesai:</p>
                                <p style="font-weight: 600;" class="text-gray-900 dark:text-white">
                                    {{ \Carbon\Carbon::parse($project->tanggal_selesai_rentang_program)->format('d F Y') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #fecaca; padding-top: 12px;">
                        {{-- Assuming you have an 'edit' method or redirect helper in your Livewire component --}}
                        <button wire:click="edit({{ $project->id }})" wire:loading.attr="disabled" style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: white; color: #b91c1c; border: 1px solid #b91c1c; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.backgroundColor='#b91c1c'; this.style.color='white'" onmouseout="this.style.backgroundColor='white'; this.style.color='#b91c1c'">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 16px; height: 16px;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                            </svg>
                            Lihat Project
                        </button>
                    </div>
                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px; display: flex; flex-direction: column; align-items: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 48px; height: 48px; margin-bottom: 10px; opacity: 0.5;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p>Tidak ada project yang ditolak.</p>
                </div>
                @endforelse
            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>
<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">
 
            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #4f46e5; transition: color 0.2s;"
                    onmouseover="this.style.color='#3730a3'"
                    onmouseout="this.style.color='#4f46e5'">
 
                    {{-- Icon: Chat Bubble --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                    </svg>
 
                    {{-- Counter Badge --}}
                    @if($this->repliedRevisions->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #4f46e5; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->repliedRevisions->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>
 
            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">
 
                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #3730a3;">Balasan Catatan Revisi (Kepala Unit)</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>
 
                @forelse($this->repliedRevisions as $balasan)
                @php
                    $revisi = $balasan->revisiProgramKerja;
                    $project = $revisi?->programKerja;
                @endphp
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #c7d2fe; background-color: #f5f3ff; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
 
                    {{-- Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #3730a3;">
                                {{ $project->nama_program_kerja ?? 'Nama Project Tidak Ada' }}
                            </h4>
 
                            <div>
                                <span style="font-size: 13px; color: #374151;">
                                    Unit: <strong>{{ $project->organization->nama_organization ?? '-' }}</strong>
                                </span>
                            </div>
 
                            <div>
                                <span style="font-size: 13px; color: #374151;">
                                    Bagian: <strong>{{ $revisi->bagian_yang_perlu_direvisi ?? '-' }}</strong>
                                </span>
                            </div>
                        </div>
 
                        {{-- Date Badge --}}
                        <span style="background-color: #e0e7ff; color: #4f46e5; border: 1px solid #c7d2fe; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;">
                            {{ $balasan->created_at->diffForHumans() }}
                        </span>
                    </div>
 
                    {{-- Content Cards for Revisi & Balasan --}}
                    <div style="margin-bottom: 20px;">
                        <div style="background-color: #fee2e2; border-left: 4px solid #ef4444; padding: 10px; margin-bottom: 8px; border-radius: 4px;">
                            <p style="font-size: 11px; color: #991b1b; font-weight: bold; margin-bottom: 2px;">CATATAN REVISI:</p>
                            <p style="font-size: 13px; color: #7f1d1d;">{{ $revisi->keterangan_revisi ?? '-' }}</p>
                        </div>
 
                        <div style="background-color: #dbeafe; border-left: 4px solid #3b82f6; padding: 10px; border-radius: 4px;">
                            <p style="font-size: 11px; color: #1e40af; font-weight: bold; margin-bottom: 2px;">BALASAN (Oleh: {{ $balasan->user->name ?? '-' }}):</p>
                            <p style="font-size: 13px; color: #1e3a8a; font-weight: 600;">{{ $balasan->catatan ?? '-' }}</p>
                        </div>
                    </div>
 
                    {{-- Action --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #c7d2fe; padding-top: 12px;">
                        <button wire:click="markAsRead({{ $balasan->id }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 15px; background-color: transparent; color: #4b5563; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#f3f4f6'"
                            onmouseout="this.style.backgroundColor='transparent'">
                            Tandai Dibaca
                        </button>
                        
                        <button wire:click="viewProject({{ $project->id ?? 0 }}, {{ $balasan->id }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: #4f46e5; color: white; border: 1px solid #4f46e5; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#3730a3'"
                            onmouseout="this.style.backgroundColor='#4f46e5'">
                            Lihat Project
                        </button>
                    </div>
 
                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada balasan revisi baru.
                </div>
                @endforelse
 
            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

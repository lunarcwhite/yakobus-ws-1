<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">

            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #e11d48; transition: color 0.2s;"
                    onmouseover="this.style.color='#9f1239'"
                    onmouseout="this.style.color='#e11d48'">

                    {{-- Icon: Exclamation Triangle / Warning --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>

                    {{-- Counter Badge --}}
                    @if($this->activeRevisions->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #e11d48; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->activeRevisions->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 15px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <h3 style="font-weight: 700; font-size: 18px; color: #9f1239; margin: 0;">Catatan Revisi Baru</h3>
                        @if($this->activeRevisions->count() > 0)
                        <button wire:click="markAllAsRead"
                            wire:loading.attr="disabled"
                            style="font-size: 12px; font-weight: 600; color: #e11d48; background-color: #ffe4e6; border: 1px solid #fecdd3; padding: 4px 10px; border-radius: 6px; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#fecdd3'"
                            onmouseout="this.style.backgroundColor='#ffe4e6'">
                            Tandai Semua Dibaca
                        </button>
                        @endif
                    </div>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer; border: none; background: none; font-size: 16px;">✕</button>
                </div>

                @forelse($this->activeRevisions as $revisi)
                @php
                    $project = $revisi->programKerja;
                @endphp
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #fecdd3; background-color: #fff1f2; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">

                    {{-- Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #9f1239;">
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
                        <span style="background-color: #ffe4e6; color: #e11d48; border: 1px solid #fecdd3; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;">
                            {{ $revisi->created_at->diffForHumans() }}
                        </span>
                    </div>

                    {{-- Warning Note --}}
                    <div style="margin-bottom: 20px;">
                        <div style="background-color: #ffe4e6; border-left: 4px solid #e11d48; padding: 12px; border-radius: 4px;">
                            <p style="font-size: 11px; color: #9f1239; font-weight: bold; margin-bottom: 4px;">⚠️ CATATAN REVISI DARI {{ strtoupper($revisi->user->name ?? 'Unit/Division Head') }}:</p>
                            <p style="font-size: 13px; color: #881337; font-weight: 600; line-height: 1.4;">{{ $revisi->keterangan_revisi ?? '-' }}</p>
                        </div>
                    </div>

                    {{-- Action --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #fecdd3; padding-top: 12px;">
                        <button wire:click="markAsRead({{ $revisi->id }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 15px; background-color: transparent; color: #4b5563; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#f3f4f6'"
                            onmouseout="this.style.backgroundColor='transparent'">
                            Tandai Dibaca
                        </button>

                        <button wire:click="viewProject({{ $project->id ?? 0 }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: #e11d48; color: white; border: 1px solid #e11d48; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#be123c'"
                            onmouseout="this.style.backgroundColor='#e11d48'">
                            Lihat & Balas Revisi
                        </button>
                    </div>

                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada catatan revisi baru.
                </div>
                @endforelse

            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

<div>
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">
            {{-- 1. TRIGGER BUTTON (Bell Icon) --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #6b7280; transition: color 0.2s;" onmouseover="this.style.color='#4f46e5'" onmouseout="this.style.color='#6b7280'">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>

                    @if($this->approvals->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: #fee2e2; background-color: #dc2626; border-radius: 9999px;">
                        {{ $this->approvals->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            {{-- 2. DROPDOWN CONTENT --}}
            <div style="padding: 20px;  max-height: 80vh; overflow-y: auto;">

                {{-- Main Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px;">Undangan Kegiatan</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 20px; height: 20px;">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>

                @forelse($this->approvals as $approval)
                @if($approval->activity)
                <div style="padding: 20px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">

                    {{-- Card Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; margin-bottom: 5px;">
                                {{ $approval->activity->nama ?? 'Nama Kegiatan' }}
                            </h4>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                @if($approval->activity->kategori_relation)
                                <span style="background-color: {{ $approval->activity->kategori_relation->color ?? '#6d717a' }}; color: white; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 600;">
                                    {{ $approval->activity->kategori_relation->name ?? '' }}
                                </span>
                                @endif
                                <span style="font-size: 13px;">
                                    Dari: <strong>{{ $approval->activity->unit->nama_organization ?? '-' }}</strong>
                                </span>
                            </div>
                        </div>

                        {{-- Status Badge (Yellow) --}}
                        <span style="background-color: #fefce8; color: #854d0e; border: 1px solid #fef08a; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 500;">
                            Menunggu Persetujuan
                        </span>
                    </div>

                    {{-- Data Grid --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 13px; color: #374151; margin-bottom: 20px;">
                        {{-- Col 1 --}}
                        <div>
                            <div style="margin-bottom: 10px;">
                                <p style="color: #9ca3af; margin-bottom: 2px;">Tanggal Mulai:</p>
                                <p style="font-weight: 600;" class="text-gray-900 dark:text-white">
                                    {{ $approval->activity->tanggal_mulai ? \Carbon\Carbon::parse($approval->activity->tanggal_mulai)->format('d F Y') : '-' }}
                                </p>
                            </div>
                            <div>
                                <p style="color: #9ca3af; margin-bottom: 2px;">Jam:</p>
                                <p style="font-weight: 600;" class="text-gray-900 dark:text-white">
                                    {{ $approval->activity->jam_mulai ? \Carbon\Carbon::parse($approval->activity->jam_mulai)->format('H:i') : '-' }} -
                                    {{ $approval->activity->jam_selesai ? \Carbon\Carbon::parse($approval->activity->jam_selesai)->format('H:i') : '-' }}
                                </p>
                            </div>
                        </div>

                        {{-- Col 2 --}}
                        <div>
                            <div style="margin-bottom: 10px;">
                                <p style="color: #9ca3af; margin-bottom: 2px;">Tanggal Selesai:</p>
                                <p style="font-weight: 600;" class="text-gray-900 dark:text-white">
                                    {{ $approval->activity->tanggal_selesai ? \Carbon\Carbon::parse($approval->activity->tanggal_selesai)->format('d F Y') : '-' }}
                                </p>
                            </div>
                            <div>
                                <p style="color: #9ca3af; margin-bottom: 4px;">Unit Terlibat:</p>
                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    @foreach($approval->activity->organisasi ?? [] as $org)
                                    <span style="background-color: #3b82f6; color: white; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 500;">
                                        {{ $org->nama_organization }}
                                    </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px;">
                        <button wire:click="reject({{ $approval->id }})" wire:loading.attr="disabled" style="padding: 6px 20px; border: 1px solid #ef4444; color: #ef4444; background: white; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer; transition: background 0.2s;" onmouseover="this.style.backgroundColor='#fef2f2'" onmouseout="this.style.backgroundColor='white'">
                            Tolak
                        </button>

                        <button wire:click="approve({{ $approval->id }})" wire:loading.attr="disabled" style="padding: 6px 20px; background-color: #3b82f6; color: white; border: none; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer; transition: background 0.2s;" onmouseover="this.style.backgroundColor='#2563eb'" onmouseout="this.style.backgroundColor='#3b82f6'">
                            Setujui
                        </button>
                    </div>
                </div>
                @endif
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    <p>Tidak ada undangan.</p>
                </div>
                @endforelse
            </div>
        </x-filament::dropdown>
    </div>
</div>

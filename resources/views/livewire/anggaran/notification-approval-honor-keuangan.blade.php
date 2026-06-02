<div>
    @if($neccesarryRoleCheck)
    <div class="relative">
        <x-filament::dropdown placement="bottom-end" width="3xl">

            {{-- TRIGGER BUTTON --}}
            <x-slot name="trigger">
                <button style="position: relative; padding: 8px; color: #3b82f6; transition: color 0.2s;"
                    onmouseover="this.style.color='#2563eb'"
                    onmouseout="this.style.color='#3b82f6'">

                    {{-- Icon: Clipboard Document Check --}}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.125 2.25h3.75a2.25 2.25 0 0 1 2.25 2.25v.75H7.875V4.5a2.25 2.25 0 0 1 2.25-2.25Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5H18M4.5 19.5h15m-15-6h15m-15 3h15" />
                    </svg>

                    {{-- Counter Badge --}}
                    @if($this->honorPending->count() > 0)
                    <span style="position: absolute; top: 2px; right: 2px; display: inline-flex; align-items: center; justify-content: center; padding: 2px 5px; font-size: 10px; font-weight: bold; line-height: 1; color: white; background-color: #ef4444; border-radius: 9999px; border: 1px solid white;">
                        {{ $this->honorPending->count() }}
                    </span>
                    @endif
                </button>
            </x-slot>

            {{-- DROPDOWN CONTENT --}}
            <div style="padding: 20px; max-height: 80vh; overflow-y: auto;">

                {{-- Title --}}
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="font-weight: 700; font-size: 18px; color: #111827;">Approval Laporan Honor (Keuangan)</h3>
                    <button x-on:click="close" style="color: #9ca3af; cursor: pointer;">✕</button>
                </div>

                @forelse($this->honorPending as $honor)
                <div style="padding: 20px; margin-bottom: 16px; border: 1px solid #bfdbfe; background-color: #eff6ff; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">

                    {{-- Header --}}
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h4 style="font-weight: 600; font-size: 16px; color: #1e3a8a;">
                                Jumlah: {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($honor['jumlah']) }}
                            </h4>
                            <p style="font-size: 14px; color: #374151; margin-top: 4px;">
                                Kegiatan: <strong>{{ $honor['kegiatan'] }}</strong> <span style="font-size: 11px; background:#dbeafe; color:#1d4ed8; padding: 2px 8px; border-radius: 99px; margin-left: 6px;">{{ $honor['type'] === 'ekskur' ? 'Ekskur' : 'Non-Ekskur' }}</span>
                            </p>
                            <p style="font-size: 13px; color: #6b7280;">
                                Event/Proker: {{ $honor['sub_kegiatan'] }}
                            </p>
                            <p style="font-size: 13px; color: #6b7280;">
                                Penerima: {{ $honor['penerima'] }}
                            </p>
                            <p style="font-size: 13px; color: #6b7280;">
                                Unit: {{ $honor['unit'] }}
                            </p>
                        </div>

                        <div style="text-align: right;">
                            <span style="background-color: #3b82f6; color: white; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;">
                                Approved KU
                            </span>
                            <p style="font-size: 11px; color: #9ca3af; margin-top: 8px;">
                                {{ \Carbon\Carbon::parse($honor['approved_at'])->diffForHumans() }}
                            </p>
                        </div>
                    </div>

                    {{-- Action --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid #bfdbfe; padding-top: 12px;">
                        <button wire:click="lihat('{{ $honor['type'] }}', {{ $honor['id'] }})"
                            wire:loading.attr="disabled"
                            style="display: flex; align-items: center; gap: 6px; padding: 6px 20px; background-color: #3b82f6; color: white; border: 1px solid #3b82f6; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.backgroundColor='#2563eb'"
                            onmouseout="this.style.backgroundColor='#3b82f6'">
                            Buka Laporan Honor
                        </button>
                    </div>

                </div>
                @empty
                <div style="text-align: center; color: #9ca3af; padding: 30px;">
                    Tidak ada laporan honor menunggu approval Keuangan.
                </div>
                @endforelse

            </div>
        </x-filament::dropdown>
    </div>
    @endif
</div>

<x-filament-panels::page>
    @if ($isSyncing)
        <div wire:poll.2s="checkSyncStatus" class="sync-banner-container">
            <div class="sync-banner-content">
                <span class="sync-spinner-wrapper">
                    <svg class="sync-spinner" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" style="opacity: 0.25;"></circle>
                        <path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" style="opacity: 0.75;"></path>
                    </svg>
                </span>
                <div>
                    <h4 class="sync-banner-title">Sedang Memproses Data Honor WS-2</h4>
                    <p class="sync-banner-desc">Proses sedang berlangsung di latar belakang. Halaman dan tabel akan otomatis memuat data terbaru setelah selesai.</p>
                </div>
            </div>
            <div class="sync-badge">
                <span>● Berjalan di Background</span>
            </div>
        </div>

        <style>
            .sync-banner-container {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 0.875rem 1.25rem;
                margin-bottom: 1rem;
                border-radius: 0.75rem;
                background-color: #eff6ff;
                border: 1px solid #bfdbfe;
                box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            }
            :root.dark .sync-banner-container, .dark .sync-banner-container {
                background-color: #172554;
                border-color: #1e3a8a;
            }
            .sync-banner-content {
                display: flex;
                align-items: center;
                gap: 0.75rem;
            }
            .sync-spinner-wrapper {
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 0.5rem;
                border-radius: 0.5rem;
                background-color: #dbeafe;
                color: #1d4ed8;
            }
            :root.dark .sync-spinner-wrapper, .dark .sync-spinner-wrapper {
                background-color: #1e3a8a;
                color: #93c5fd;
            }
            .sync-spinner {
                width: 1.5rem;
                height: 1.5rem;
                animation: sync-spin 1s linear infinite;
            }
            @keyframes sync-spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
            .sync-banner-title {
                font-size: 0.875rem;
                font-weight: 700;
                color: #1e40af;
                margin: 0;
            }
            :root.dark .sync-banner-title, .dark .sync-banner-title {
                color: #bfdbfe;
            }
            .sync-banner-desc {
                font-size: 0.75rem;
                color: #2563eb;
                margin: 0.125rem 0 0 0;
            }
            :root.dark .sync-banner-desc, .dark .sync-banner-desc {
                color: #93c5fd;
            }
            .sync-badge {
                display: inline-flex;
                align-items: center;
                padding: 0.25rem 0.625rem;
                border-radius: 9999px;
                font-size: 0.75rem;
                font-weight: 600;
                background-color: #dbeafe;
                color: #1e40af;
            }
            :root.dark .sync-badge, .dark .sync-badge {
                background-color: #1e3a8a;
                color: #bfdbfe;
            }
        </style>
    @endif

    <div wire:init="checkResubmittedStatus"></div>

    @if ($hasResubmitted)
        <div class="p-4 mb-4 rounded-xl bg-amber-50 dark:bg-amber-950 border border-amber-200 dark:border-amber-900 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <span class="p-2 rounded-lg bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-6 w-6" />
                </span>
                <div>
                    <h4 class="font-bold text-sm text-amber-800 dark:text-amber-200">Ada Pengajuan Ulang (Resubmitted) di WS-2</h4>
                    <p class="text-xs text-amber-600 dark:text-amber-400">Terdapat data kehadiran pelatih ekskur yang telah diajukan ulang di WS-2 untuk bulan ini dan belum ditarik.</p>
                </div>
            </div>
            <x-filament::button 
                x-on:click="$wire.mountAction('tarik_data_ekskur', { 
                    hanya_resubmitted: true
                })" 
                size="sm" 
                color="warning" 
                icon="heroicon-m-arrow-path">
                Tarik Data Pengajuan Ulang
            </x-filament::button>
        </div>
    @endif

    {{-- Collapsible Quick Guide for Finance --}}
    <div x-data="{ showGuide: false }" class="mb-4">
        <style>
            .guide-box {
                background: linear-gradient(to right, rgba(59, 130, 246, 0.05), rgba(147, 51, 234, 0.05));
                border: 1px solid rgba(59, 130, 246, 0.2);
                border-radius: 0.75rem;
                padding: 0.75rem 1rem;
                transition: all 0.2s ease-in-out;
            }
            :root.dark .guide-box, .dark .guide-box {
                background: linear-gradient(to right, rgba(30, 58, 138, 0.2), rgba(88, 28, 135, 0.2));
                border-color: rgba(59, 130, 246, 0.3);
            }
            .guide-toggle-btn {
                display: flex;
                align-items: center;
                justify-content: space-between;
                width: 100%;
                background: none;
                border: none;
                cursor: pointer;
                padding: 0;
                font-size: 0.8125rem;
                font-weight: 600;
                color: #2563eb;
                text-align: left;
            }
            :root.dark .guide-toggle-btn, .dark .guide-toggle-btn {
                color: #60a5fa;
            }
            .guide-content {
                margin-top: 0.75rem;
                padding-top: 0.75rem;
                border-top: 1px dashed rgba(59, 130, 246, 0.2);
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
                gap: 0.75rem;
                font-size: 0.75rem;
                line-height: 1.4;
                color: #4b5563;
            }
            :root.dark .guide-content, .dark .guide-content {
                color: #9ca3af;
                border-top-color: rgba(59, 130, 246, 0.3);
            }
            .guide-item {
                display: flex;
                flex-direction: column;
                gap: 0.2rem;
            }
            .guide-item-title {
                font-weight: 700;
                color: #1f2937;
                display: flex;
                align-items: center;
                gap: 0.35rem;
            }
            :root.dark .guide-item-title, .dark .guide-item-title {
                color: #f3f4f6;
            }
        </style>
        
        <div class="guide-box">
            <button type="button" @click="showGuide = !showGuide" class="guide-toggle-btn">
                <span style="display: flex; align-items: center; gap: 0.5rem;">
                    <span>💡</span>
                    <span>Panduan & Aturan Approval Honor Keuangan</span>
                    <span style="font-size: 0.7rem; font-weight: normal; opacity: 0.8;">(Klik untuk panduan cepat)</span>
                </span>
                <span x-text="showGuide ? '▲ Sembunyikan' : '▼ Lihat Panduan'" style="font-size: 0.75rem;"></span>
            </button>

            <div x-show="showGuide" x-collapse class="guide-content">
                <div class="guide-item">
                    <div class="guide-item-title">👥 Sesi Bersama (Ekskul & Binpres)</div>
                    <div>Bukti presensi melekat pada sesi pertemuan (`monitoring_id`). Menyetujui atau menolak 1 pelatih akan otomatis menerapkan status yang sama untuk seluruh pelatih di sesi tersebut dan mengirim 1x status ke WS-2.</div>
                </div>
                <div class="guide-item">
                    <div class="guide-item-title">🏫 Non-Ekskur (Event Internal)</div>
                    <div>Pengajuan internal mandiri per baris guru/pegawai. Approval dan rejection tidak mempengaruhi pengajuan lain dan tidak memanggil API WS-2.</div>
                </div>
                <div class="guide-item">
                    <div class="guide-item-title">🔗 Auto-Rekapitulasi Kasir</div>
                    <div>Setiap pengajuan yang di-approve otomatis dikelompokkan ke buku kas <strong>Rekap Honor Per Orang</strong> masing-masing pelatih/guru (termasuk penggabungan lintas unit untuk nama yang sama).</div>
                </div>
                <div class="guide-item">
                    <div class="guide-item-title">🚐 Uang Transport (+Rp 60.000)</div>
                    <div>Hanya Keuangan yang berhak mencentang/membatalkan uang transport. Maksimal 1x transport per pelatih per tanggal pertemuan.</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Render UI Tab Navigation --}}
    <x-filament::tabs class="mb-4">
        @foreach ($this->getTabs() as $tabKey => $tab)
        <x-filament::tabs.item
            :active="$activeTab === $tabKey"
            wire:click="selectTab('{{ $tabKey }}')"
            :icon="$tab->getIcon()"
            :badge="$tab->getBadge()">
            {{ $tabKey }}
        </x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>

    {{-- Render Tabel Data --}}
    <div wire:key="approval-honor-table-{{ $activeTab }}">
        {{ $this->table }}
    </div>
</x-filament-panels::page>

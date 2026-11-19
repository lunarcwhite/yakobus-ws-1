@php
    $pesertaData = $data['peserta'] ?? [];
    $panitiaData = $data['panitia'] ?? [];
    $sdmData = $data['sdm'] ?? [];
    $rundownData = $data['rundown'] ?? [];
    $activeTab = in_array($initialTab ?? '', ['peserta', 'panitia', 'sdm', 'rundown']) ? $initialTab : 'peserta';
@endphp

<div class="pdm-container" x-data="{
    activeTab: '{{ $activeTab }}',
    searchPeserta: '',
    searchPanitia: '',
    searchSdm: '',
    searchRundown: ''
}">
    <style>
        .pdm-container {
            --pdm-bg: #ffffff;
            --pdm-card-bg: #f8fafc;
            --pdm-border: #e2e8f0;
            --pdm-text-main: #0f172a;
            --pdm-text-muted: #64748b;

            --pdm-primary-bg: #eff6ff;
            --pdm-primary-text: #1d4ed8;
            --pdm-primary-border: #bfdbfe;

            --pdm-success-bg: #f0fdf4;
            --pdm-success-text: #15803d;
            --pdm-success-border: #bbf7d0;

            --pdm-warning-bg: #fffbeb;
            --pdm-warning-text: #b45309;
            --pdm-warning-border: #fde68a;

            --pdm-danger-bg: #fef2f2;
            --pdm-danger-text: #b91c1c;
            --pdm-danger-border: #fecaca;

            --pdm-row-hover: #f1f5f9;
            --pdm-tab-active-bg: #2563eb;
            --pdm-tab-active-text: #ffffff;

            font-family: inherit;
            color: var(--pdm-text-main);
            display: flex;
            flex-direction: column;
            gap: 16px;
            width: 100%;
            box-sizing: border-box;
        }

        .dark .pdm-container {
            --pdm-bg: #0f172a;
            --pdm-card-bg: #1e293b;
            --pdm-border: #334155;
            --pdm-text-main: #f8fafc;
            --pdm-text-muted: #94a3b8;

            --pdm-primary-bg: rgba(37, 99, 235, 0.15);
            --pdm-primary-text: #60a5fa;
            --pdm-primary-border: rgba(37, 99, 235, 0.3);

            --pdm-success-bg: rgba(22, 163, 74, 0.15);
            --pdm-success-text: #4ade80;
            --pdm-success-border: rgba(22, 163, 74, 0.3);

            --pdm-warning-bg: rgba(217, 119, 6, 0.15);
            --pdm-warning-text: #fbbf24;
            --pdm-warning-border: rgba(217, 119, 6, 0.3);

            --pdm-danger-bg: rgba(220, 38, 38, 0.15);
            --pdm-danger-text: #f87171;
            --pdm-danger-border: rgba(220, 38, 38, 0.3);

            --pdm-row-hover: #243248;
            --pdm-tab-active-bg: #3b82f6;
            --pdm-tab-active-text: #ffffff;
        }

        /* Nav Tabs */
        .pdm-tabs-nav {
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 2px solid var(--pdm-border);
            padding-bottom: 8px;
            overflow-x: auto;
        }

        .pdm-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            background-color: transparent;
            color: var(--pdm-text-muted);
            transition: all 0.15s ease-in-out;
            white-space: nowrap;
        }

        .pdm-tab-btn:hover {
            color: var(--pdm-text-main);
            background-color: var(--pdm-card-bg);
        }

        .pdm-tab-btn.active {
            background-color: var(--pdm-tab-active-bg);
            color: var(--pdm-tab-active-text);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .pdm-tab-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 7px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            background-color: rgba(0, 0, 0, 0.08);
            color: inherit;
        }

        .pdm-tab-btn.active .pdm-tab-badge {
            background-color: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }

        /* Summary Stats Cards */
        .pdm-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px;
            margin-bottom: 12px;
        }

        .pdm-kpi-card {
            background-color: var(--pdm-card-bg);
            border: 1px solid var(--pdm-border);
            border-radius: 10px;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .pdm-kpi-title {
            font-size: 12px;
            font-weight: 500;
            color: var(--pdm-text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .pdm-kpi-value {
            font-size: 20px;
            font-weight: 700;
            color: var(--pdm-text-main);
            line-height: 1.2;
        }

        .pdm-kpi-value.success { color: var(--pdm-success-text); }
        .pdm-kpi-value.danger { color: var(--pdm-danger-text); }
        .pdm-kpi-value.primary { color: var(--pdm-primary-text); }
        .pdm-kpi-value.warning { color: var(--pdm-warning-text); }

        /* Search Bar & Actions Bar */
        .pdm-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .pdm-search-input {
            width: 100%;
            max-width: 320px;
            padding: 7px 12px;
            border-radius: 8px;
            border: 1px solid var(--pdm-border);
            background-color: var(--pdm-bg);
            color: var(--pdm-text-main);
            font-size: 13px;
            box-sizing: border-box;
            outline: none;
            transition: border-color 0.15s ease-in-out;
        }

        .pdm-search-input:focus {
            border-color: #3b82f6;
        }

        .pdm-proof-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            background-color: var(--pdm-success-bg);
            border: 1px solid var(--pdm-success-border);
            color: var(--pdm-success-text);
            text-decoration: none;
            transition: opacity 0.15s;
        }

        .pdm-proof-link:hover {
            opacity: 0.85;
        }

        /* Table Styling */
        .pdm-table-wrapper {
            max-height: 440px;
            overflow-y: auto;
            border: 1px solid var(--pdm-border);
            border-radius: 10px;
            background-color: var(--pdm-bg);
        }

        .pdm-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }

        .pdm-table th {
            position: sticky;
            top: 0;
            background-color: var(--pdm-card-bg);
            border-bottom: 2px solid var(--pdm-border);
            padding: 10px 14px;
            font-weight: 600;
            color: var(--pdm-text-main);
            z-index: 10;
        }

        .pdm-table td {
            padding: 10px 14px;
            border-bottom: 1px solid var(--pdm-border);
            color: var(--pdm-text-main);
            vertical-align: middle;
        }

        .pdm-table tbody tr:hover {
            background-color: var(--pdm-row-hover);
        }

        .pdm-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .pdm-badge-success {
            background-color: var(--pdm-success-bg);
            border: 1px solid var(--pdm-success-border);
            color: var(--pdm-success-text);
        }

        .pdm-badge-danger {
            background-color: var(--pdm-danger-bg);
            border: 1px solid var(--pdm-danger-border);
            color: var(--pdm-danger-text);
        }

        .pdm-badge-warning {
            background-color: var(--pdm-warning-bg);
            border: 1px solid var(--pdm-warning-border);
            color: var(--pdm-warning-text);
        }

        .pdm-badge-neutral {
            background-color: var(--pdm-card-bg);
            border: 1px solid var(--pdm-border);
            color: var(--pdm-text-muted);
        }

        .pdm-empty-state {
            padding: 32px 16px;
            text-align: center;
            color: var(--pdm-text-muted);
            font-size: 13px;
        }
    </style>

    {{-- Tabs Navigation --}}
    <div class="pdm-tabs-nav">
        <button type="button" 
            class="pdm-tab-btn" 
            :class="{ 'active': activeTab === 'peserta' }"
            @click="activeTab = 'peserta'">
            <span>👥 Peserta</span>
            <span class="pdm-tab-badge">{{ $pesertaData['hadir'] ?? 0 }}/{{ $pesertaData['total'] ?? 0 }}</span>
        </button>

        <button type="button" 
            class="pdm-tab-btn" 
            :class="{ 'active': activeTab === 'panitia' }"
            @click="activeTab = 'panitia'">
            <span>👔 Panitia</span>
            <span class="pdm-tab-badge">{{ $panitiaData['hadir'] ?? 0 }}/{{ $panitiaData['total'] ?? 0 }}</span>
        </button>

        <button type="button" 
            class="pdm-tab-btn" 
            :class="{ 'active': activeTab === 'sdm' }"
            @click="activeTab = 'sdm'">
            <span>🤝 SDM Non-Panitia</span>
            <span class="pdm-tab-badge">{{ $sdmData['hadir'] ?? 0 }}/{{ $sdmData['total'] ?? 0 }}</span>
        </button>

        <button type="button" 
            class="pdm-tab-btn" 
            :class="{ 'active': activeTab === 'rundown' }"
            @click="activeTab = 'rundown'">
            <span>⏱️ Rundown Acara</span>
            <span class="pdm-tab-badge">{{ $rundownData['tersampaikan'] ?? 0 }}/{{ $rundownData['total'] ?? 0 }}</span>
        </button>
    </div>

    {{-- ==================== TAB 1: PESERTA ==================== --}}
    <div x-show="activeTab === 'peserta'" x-cloak>
        <div class="pdm-kpi-grid">
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Total Target</span>
                <span class="pdm-kpi-value primary">{{ $pesertaData['total'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Aktual Hadir</span>
                <span class="pdm-kpi-value success">{{ $pesertaData['hadir'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Tidak Hadir</span>
                <span class="pdm-kpi-value danger">{{ $pesertaData['tidak_hadir'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Persentase Kehadiran</span>
                <span class="pdm-kpi-value {{ ($pesertaData['persentase'] ?? 0) >= 80 ? 'success' : 'warning' }}">
                    {{ $pesertaData['persentase'] ?? 0 }}%
                </span>
            </div>
        </div>

        <div class="pdm-toolbar">
            <input type="text" 
                class="pdm-search-input" 
                placeholder="Cari nama peserta, jenjang, kategori..." 
                x-model="searchPeserta">

            @if(!empty($pesertaData['bukti_kehadiran']))
                <a href="{{ \Illuminate\Support\Facades\Storage::url($pesertaData['bukti_kehadiran']) }}" target="_blank" class="pdm-proof-link">
                    <svg style="width: 15px; height: 15px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                    </svg>
                    <span>Berkas Bukti Absensi</span>
                </a>
            @endif
        </div>

        <div class="pdm-table-wrapper">
            <table class="pdm-table table-readable-headings">
                <thead>
                    <tr>
                        <th style="width: 48px; text-align: center;">No</th>
                        <th>Nama Peserta</th>
                        <th>Kategori</th>
                        <th>Jenjang</th>
                        <th>Unit</th>
                        <th style="text-align: center;">Status Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pesertaData['items'] ?? [] as $index => $item)
                        @php
                            $searchText = strtolower(($item->nama_peserta ?? '') . ' ' . ($item->kategoriAktor?->kategori ?? '') . ' ' . ($item->jenjang ?? '') . ' ' . ($item->unit ?? ''));
                        @endphp
                        <tr x-show="!searchPeserta || {{ json_encode($searchText) }}.includes(searchPeserta.toLowerCase())">
                            <td style="text-align: center; color: var(--pdm-text-muted);">{{ $index + 1 }}</td>
                            <td class="table-readable-text" style="font-weight: 600;">{{ $item->nama_peserta ?? '-' }}</td>
                            <td class="table-readable-text">{{ $item->kategoriAktor?->kategori ?? '-' }}</td>
                            <td class="table-readable-text">{{ $item->jenjang ?? '-' }}</td>
                            <td class="table-readable-text">{{ $item->unit ?? '-' }}</td>
                            <td style="text-align: center;">
                                @if($item->kehadiran)
                                    <span class="pdm-badge pdm-badge-success">✓ Hadir</span>
                                @else
                                    <span class="pdm-badge pdm-badge-danger">✗ Tidak Hadir</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="pdm-empty-state">Belum ada rincian data peserta terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ==================== TAB 2: PANITIA ==================== --}}
    <div x-show="activeTab === 'panitia'" x-cloak>
        <div class="pdm-kpi-grid">
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Total Panitia</span>
                <span class="pdm-kpi-value primary">{{ $panitiaData['total'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Aktual Hadir</span>
                <span class="pdm-kpi-value success">{{ $panitiaData['hadir'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Tidak Hadir</span>
                <span class="pdm-kpi-value danger">{{ $panitiaData['tidak_hadir'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Persentase Kehadiran</span>
                <span class="pdm-kpi-value {{ ($panitiaData['persentase'] ?? 0) >= 80 ? 'success' : 'warning' }}">
                    {{ $panitiaData['persentase'] ?? 0 }}%
                </span>
            </div>
        </div>

        <div class="pdm-toolbar">
            <input type="text" 
                class="pdm-search-input" 
                placeholder="Cari nama panitia, peran, tugas..." 
                x-model="searchPanitia">
        </div>

        <div class="pdm-table-wrapper">
            <table class="pdm-table table-readable-headings">
                <thead>
                    <tr>
                        <th style="width: 48px; text-align: center;">No</th>
                        <th>Nama Panitia</th>
                        <th>Peran Kepanitiaan</th>
                        <th>Tugas</th>
                        <th>Sumber</th>
                        <th style="text-align: center;">Status Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($panitiaData['items'] ?? [] as $index => $item)
                        @php
                            $nama = $item->employee?->nama ?? '-';
                            $nik = $item->employee?->nik ? ' (' . $item->employee->nik . ')' : '';
                            $searchText = strtolower($nama . ' ' . ($item->nama_peran ?? '') . ' ' . ($item->tugas_panitia ?? '') . ' ' . ($item->sumber ?? ''));
                        @endphp
                        <tr x-show="!searchPanitia || {{ json_encode($searchText) }}.includes(searchPanitia.toLowerCase())">
                            <td style="text-align: center; color: var(--pdm-text-muted);">{{ $index + 1 }}</td>
                            <td class="table-readable-text" style="font-weight: 600;">{{ $nama }}{{ $nik }}</td>
                            <td class="table-readable-text"><span class="pdm-badge pdm-badge-neutral">{{ $item->nama_peran ?? '-' }}</span></td>
                            <td class="table-readable-text">{{ $item->tugas_panitia ?? '-' }}</td>
                            <td class="table-readable-text">{{ $item->sumber ?? '-' }}</td>
                            <td style="text-align: center;">
                                @if($item->kehadiran)
                                    <span class="pdm-badge pdm-badge-success">✓ Hadir</span>
                                @else
                                    <span class="pdm-badge pdm-badge-danger">✗ Tidak Hadir</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="pdm-empty-state">Belum ada data panitia terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ==================== TAB 3: SDM NON-PANITIA ==================== --}}
    <div x-show="activeTab === 'sdm'" x-cloak>
        <div class="pdm-kpi-grid">
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Total SDM</span>
                <span class="pdm-kpi-value primary">{{ $sdmData['total'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Aktual Hadir</span>
                <span class="pdm-kpi-value success">{{ $sdmData['hadir'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Tidak Hadir</span>
                <span class="pdm-kpi-value danger">{{ $sdmData['tidak_hadir'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Persentase Kehadiran</span>
                <span class="pdm-kpi-value {{ ($sdmData['persentase'] ?? 0) >= 80 ? 'success' : 'warning' }}">
                    {{ $sdmData['persentase'] ?? 0 }}%
                </span>
            </div>
        </div>

        <div class="pdm-toolbar">
            <input type="text" 
                class="pdm-search-input" 
                placeholder="Cari nama SDM, posisi, peran..." 
                x-model="searchSdm">
        </div>

        <div class="pdm-table-wrapper">
            <table class="pdm-table table-readable-headings">
                <thead>
                    <tr>
                        <th style="width: 48px; text-align: center;">No</th>
                        <th>Nama SDM</th>
                        <th>Peran / Posisi</th>
                        <th>Tugas</th>
                        <th>Sumber</th>
                        <th style="text-align: center;">Status Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sdmData['items'] ?? [] as $index => $item)
                        @php
                            $searchText = strtolower(($item->nama ?? '') . ' ' . ($item->nama_peran ?? '') . ' ' . ($item->tugas_sdm ?? '') . ' ' . ($item->sumber ?? ''));
                        @endphp
                        <tr x-show="!searchSdm || {{ json_encode($searchText) }}.includes(searchSdm.toLowerCase())">
                            <td style="text-align: center; color: var(--pdm-text-muted);">{{ $index + 1 }}</td>
                            <td class="table-readable-text" style="font-weight: 600;">{{ $item->nama ?? '-' }}</td>
                            <td class="table-readable-text"><span class="pdm-badge pdm-badge-neutral">{{ $item->nama_peran ?? '-' }}</span></td>
                            <td class="table-readable-text">{{ $item->tugas_sdm ?? '-' }}</td>
                            <td class="table-readable-text">{{ $item->sumber ?? '-' }}</td>
                            <td style="text-align: center;">
                                @if($item->kehadiran)
                                    <span class="pdm-badge pdm-badge-success">✓ Hadir</span>
                                @else
                                    <span class="pdm-badge pdm-badge-danger">✗ Tidak Hadir</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="pdm-empty-state">Belum ada data SDM non-panitia terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ==================== TAB 4: RUNDOWN ACARA ==================== --}}
    <div x-show="activeTab === 'rundown'" x-cloak>
        <div class="pdm-kpi-grid">
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Total Agenda</span>
                <span class="pdm-kpi-value primary">{{ $rundownData['total'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Materi Tersampaikan</span>
                <span class="pdm-kpi-value success">
                    {{ \App\Utils\Event\PelaksanaanDetailHelper::formatPenyampaianMateri($rundownData['tersampaikan'] ?? 0, $rundownData['total'] ?? 0) }}
                </span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Belum Tersampaikan</span>
                <span class="pdm-kpi-value warning">{{ $rundownData['belum_tersampaikan'] ?? 0 }}</span>
            </div>
            <div class="pdm-kpi-card">
                <span class="pdm-kpi-title">Ketercapaian Rundown</span>
                <span class="pdm-kpi-value {{ ($rundownData['persentase'] ?? 0) >= 80 ? 'success' : 'warning' }}">
                    {{ $rundownData['persentase'] ?? 0 }}%
                </span>
            </div>
        </div>

        <div class="pdm-toolbar">
            <input type="text" 
                class="pdm-search-input" 
                placeholder="Cari aktivitas, PIC, materi, lokasi..." 
                x-model="searchRundown">
        </div>

        <div class="pdm-table-wrapper">
            <table class="pdm-table table-readable-headings">
                <thead>
                    <tr>
                        <th style="width: 48px; text-align: center;">No</th>
                        <th>Jadwal Rencana</th>
                        <th>Aktivitas</th>
                        <th>PIC / Lokasi</th>
                        <th>Materi / Silabus</th>
                        <th>Realisasi Waktu</th>
                        <th style="text-align: center;">Materi Tersampaikan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rundownData['items'] ?? [] as $index => $item)
                        @php
                            $tglRencana = $item->tanggal_rundown ? \Illuminate\Support\Carbon::parse($item->tanggal_rundown)->format('d M Y') : '-';
                            $jamRencana = ($item->jam_mulai ? substr($item->jam_mulai, 0, 5) : '-') . ' - ' . ($item->jam_selesai ? substr($item->jam_selesai, 0, 5) : '-');
                            
                            $tglAktual = $item->aktual_tanggal ? \Illuminate\Support\Carbon::parse($item->aktual_tanggal)->format('d M Y') : null;
                            $jamAktual = ($item->aktual_mulai ? substr($item->aktual_mulai, 0, 5) : null) . ($item->aktual_selesai ? ' - ' . substr($item->aktual_selesai, 0, 5) : '');
                            
                            $searchText = strtolower(($item->aktivitas ?? '') . ' ' . ($item->PIC ?? '') . ' ' . ($item->lokasi ?? '') . ' ' . ($item->daftarMateriPersiapan?->materi ?? ''));
                        @endphp
                        <tr x-show="!searchRundown || {{ json_encode($searchText) }}.includes(searchRundown.toLowerCase())">
                            <td style="text-align: center; color: var(--pdm-text-muted);">{{ $index + 1 }}</td>
                            <td class="table-readable-schedule">
                                <div style="font-weight: 600;">{{ $tglRencana }}</div>
                                <div style="font-size: 11px; color: var(--pdm-text-muted);">{{ $jamRencana }}</div>
                            </td>
                            <td class="table-readable-text" style="font-weight: 600;">{{ $item->aktivitas ?? '-' }}</td>
                            <td class="table-readable-text">
                                <div>{{ $item->PIC ?? '-' }}</div>
                                @if(!empty($item->lokasi))
                                    <div style="font-size: 11px; color: var(--pdm-text-muted);">📍 {{ $item->lokasi }}</div>
                                @endif
                            </td>
                            <td class="table-readable-text">{{ $item->daftarMateriPersiapan?->materi ?? '-' }}</td>
                            <td class="table-readable-schedule">
                                @if($tglAktual || $jamAktual)
                                    <div style="font-weight: 500;">{{ $tglAktual ?? '-' }}</div>
                                    <div style="font-size: 11px; color: var(--pdm-text-muted);">{{ $jamAktual ?: '-' }}</div>
                                @else
                                    <span style="color: var(--pdm-text-muted); font-style: italic;">Sesuai Rencana</span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                @if($item->materi_tersampaikan)
                                    <span class="pdm-badge pdm-badge-success">✓ Tersampaikan</span>
                                @else
                                    <span class="pdm-badge pdm-badge-warning">✗ Belum</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="pdm-empty-state">Belum ada susunan rundown acara terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

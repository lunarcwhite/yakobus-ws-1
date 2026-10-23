@php
    $type = $data['type'] ?? 'unknown';
    $title = $data['title'] ?? 'Rincian Metrik Monitoring';
    $description = $data['description'] ?? '';
    $kpis = $data['kpis'] ?? [];
    $projects = $data['projects'] ?? [];
    $events = $data['events'] ?? [];
    $outcomes = $data['outcomes'] ?? [];
    $outputs = $data['outputs'] ?? [];
    $partisipasi = $data['partisipasi'] ?? [];
    $phaseBreakdown = $data['phase_breakdown'] ?? [];
    $eventsByPhase = $data['events_by_phase'] ?? ($type === 'sebaran_fase' ? $events : []);
    $topEmployees = $data['top_employees'] ?? [];
    $panitiaList = $data['panitia_list'] ?? [];
@endphp

<div class="msc-modal-container">
    <style>
        :root {
            --msc-primary: #4f46e5;
            --msc-primary-light: #eef2ff;
            --msc-success: #10b981;
            --msc-success-light: #ecfdf5;
            --msc-warning: #f59e0b;
            --msc-warning-light: #fffbeb;
            --msc-danger: #ef4444;
            --msc-danger-light: #fef2f2;
            --msc-info: #3b82f6;
            --msc-info-light: #eff6ff;
            --msc-gray-50: #f9fafb;
            --msc-gray-100: #f3f4f6;
            --msc-gray-200: #e5e7eb;
            --msc-gray-300: #d1d5db;
            --msc-gray-600: #4b5563;
            --msc-gray-700: #374151;
            --msc-gray-800: #1f2937;
            --msc-gray-900: #111827;
            --msc-card-bg: #ffffff;
            --msc-border: #e5e7eb;
            --msc-text-main: #111827;
            --msc-text-muted: #6b7280;
        }

        .dark .msc-modal-container {
            --msc-primary-light: rgba(79, 70, 229, 0.15);
            --msc-success-light: rgba(16, 185, 129, 0.15);
            --msc-warning-light: rgba(245, 158, 11, 0.15);
            --msc-danger-light: rgba(239, 68, 68, 0.15);
            --msc-info-light: rgba(59, 130, 246, 0.15);
            --msc-gray-50: #18181b;
            --msc-gray-100: #27272a;
            --msc-gray-200: #3f3f46;
            --msc-gray-300: #52525b;
            --msc-gray-600: #a1a1aa;
            --msc-gray-700: #d4d4d8;
            --msc-gray-800: #27272a;
            --msc-gray-900: #09090b;
            --msc-card-bg: #1f2937;
            --msc-border: #374151;
            --msc-text-main: #f9fafb;
            --msc-text-muted: #9ca3af;
        }

        .msc-modal-container {
            font-family: inherit;
            color: var(--msc-text-main);
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .msc-header {
            border-bottom: 1px solid var(--msc-border);
            padding-bottom: 0.75rem;
        }

        .msc-header h3 {
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0 0 0.25rem 0;
            color: var(--msc-text-main);
        }

        .msc-header p {
            font-size: 0.875rem;
            color: var(--msc-text-muted);
            margin: 0;
        }

        /* KPI Cards Grid */
        .msc-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .msc-kpi-card {
            background-color: var(--msc-card-bg);
            border: 1px solid var(--msc-border);
            border-radius: 0.75rem;
            padding: 1rem 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .msc-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .msc-kpi-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--msc-text-muted);
        }

        .msc-kpi-val {
            font-size: 1.35rem;
            font-weight: 800;
            line-height: 1.2;
        }

        .msc-kpi-val.success { color: var(--msc-success); }
        .msc-kpi-val.danger { color: var(--msc-danger); }
        .msc-kpi-val.warning { color: var(--msc-warning); }
        .msc-kpi-val.primary { color: var(--msc-primary); }
        .msc-kpi-val.info { color: var(--msc-info); }
        .msc-kpi-val.gray { color: var(--msc-text-main); }

        /* Section Cards */
        .msc-section-card {
            background-color: var(--msc-card-bg);
            border: 1px solid var(--msc-border);
            border-radius: 0.75rem;
            padding: 1.25rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .msc-section-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--msc-text-main);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Modern Table */
        .msc-table-wrapper {
            width: 100%;
            overflow-x: auto;
            border: 1px solid var(--msc-border);
            border-radius: 0.5rem;
        }

        .msc-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.875rem;
        }

        .msc-table th {
            background-color: var(--msc-gray-50);
            color: var(--msc-text-muted);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--msc-border);
        }

        .msc-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--msc-border);
            color: var(--msc-text-main);
            vertical-align: middle;
        }

        .msc-table tr:last-child td {
            border-bottom: none;
        }

        .msc-table tr:hover td {
            background-color: var(--msc-gray-50);
        }

        /* Status Badges */
        .msc-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.65rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .msc-badge.success { background-color: var(--msc-success-light); color: var(--msc-success); }
        .msc-badge.danger { background-color: var(--msc-danger-light); color: var(--msc-danger); }
        .msc-badge.warning { background-color: var(--msc-warning-light); color: var(--msc-warning); }
        .msc-badge.primary { background-color: var(--msc-primary-light); color: var(--msc-primary); }
        .msc-badge.info { background-color: var(--msc-info-light); color: var(--msc-info); }
        .msc-badge.gray { background-color: var(--msc-gray-100); color: var(--msc-text-muted); }

        .msc-progress-bar {
            background-color: var(--msc-gray-100);
            height: 6px;
            border-radius: 9999px;
            overflow: hidden;
            width: 100%;
            margin-top: 0.35rem;
        }

        .msc-progress-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.3s ease;
        }

        .msc-btn-action {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            background-color: var(--msc-primary-light);
            color: var(--msc-primary);
            text-decoration: none;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .msc-btn-action:hover {
            opacity: 0.85;
            transform: translateY(-1px);
        }

        .msc-link {
            color: var(--msc-primary);
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .msc-link:hover {
            text-decoration: underline;
        }
    </style>

    <!-- Header -->
    <div class="msc-header">
        <h3>{{ $title }}</h3>
        <p>{{ $description }}</p>
    </div>

    <!-- KPI Summary Grid -->
    @if(!empty($kpis))
        <div class="msc-kpi-grid">
            @foreach($kpis as $kpi)
                <div class="msc-kpi-card">
                    <span class="msc-kpi-label">{{ $kpi['label'] ?? '' }}</span>
                    <span class="msc-kpi-val {{ $kpi['color'] ?? 'gray' }}">{{ $kpi['value'] ?? '-' }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Total Project Breakdown -->
    @if($type === 'total_project' && !empty($projects))
        <div class="msc-section-card">
            <div class="msc-section-title">
                <span>Daftar Program Kerja</span>
                <span class="msc-badge primary">{{ count($projects) }} Project</span>
            </div>
            <div class="msc-table-wrapper">
                <table class="msc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Program Kerja</th>
                            <th>Unit / Divisi</th>
                            <th style="text-align: center;">Status Approval</th>
                            <th style="text-align: center;">Jumlah Event</th>
                            <th style="text-align: right;">Capaian Outcome</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($projects as $row)
                            <tr>
                                <td style="font-family: monospace; font-size: 0.75rem; font-weight: 600;">{{ $row['kode_proker'] ?? '-' }}</td>
                                <td style="font-weight: 700;" class="table-readable-text">{{ $row['nama_proker'] ?? '-' }}</td>
                                <td style="color: var(--msc-text-muted);" class="table-readable-text">{{ $row['unit'] ?? '-' }}</td>
                                <td style="text-align: center;">
                                    <span class="msc-badge {{ $row['status_color'] ?? 'gray' }}">{{ $row['status'] ?? 'Draft' }}</span>
                                </td>
                                <td style="text-align: center; font-weight: 600;">{{ $row['total_event'] ?? '0 Event' }}</td>
                                <td style="text-align: right; font-weight: 700; color: var(--msc-primary);">{{ $row['capaian_pct'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Total Event Breakdown -->
    @if($type === 'total_event' && !empty($events))
        <div class="msc-section-card">
            <div class="msc-section-title">
                <span>Daftar Event & Jadwal Pelaksanaan</span>
                <span class="msc-badge success">{{ count($events) }} Event</span>
            </div>
            <div class="msc-table-wrapper">
                <table class="msc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Nama Event</th>
                            <th>Project & Unit</th>
                            <th>Frekuensi</th>
                            <th>Jadwal Pelaksanaan</th>
                            <th style="text-align: center;">Fase Saat Ini</th>
                            <th style="text-align: right;">Progres Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($events as $ev)
                            <tr>
                                <td style="font-weight: 700;" class="table-readable-text">{{ $ev['nama_kegiatan'] ?? '-' }}</td>
                                <td class="table-readable-text">
                                    <div style="font-weight: 600;">{{ $ev['program_kerja'] ?? '-' }}</div>
                                    <div style="font-size: 0.75rem; color: var(--msc-text-muted);">{{ $ev['unit'] ?? '-' }}</div>
                                </td>
                                <td>{{ $ev['frekuensi'] ?? '-' }}</td>
                                <td class="table-readable-text">{{ $ev['jadwal_display'] ?? '-' }}</td>
                                <td style="text-align: center;">
                                    <span class="msc-badge {{ $ev['fase_color'] ?? 'gray' }}">{{ $ev['fase'] ?? '-' }}</span>
                                </td>
                                <td style="text-align: right;">
                                    <div style="font-weight: 700;">{{ $ev['progress_pct'] ?? '0%' }}</div>
                                    <div class="msc-progress-bar">
                                        <div class="msc-progress-fill" style="width: {{ floatval($ev['progress_raw'] ?? 0) }}%; background-color: var(--msc-{{ $ev['fase_color'] ?? 'primary' }});"></div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Outcome Indicators Breakdown -->
    @if($type === 'capaian_outcome' && !empty($outcomes))
        <div class="msc-section-card">
            <div class="msc-section-title">
                <span>Rincian Indikator Outcome per Project</span>
                <span class="msc-badge info">{{ count($outcomes) }} Indikator</span>
            </div>
            <div class="msc-table-wrapper">
                <table class="msc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Program Kerja & Unit</th>
                            <th>Kode</th>
                            <th>Indikator Outcome</th>
                            <th>Target / Aktual</th>
                            <th style="text-align: center;">Status Pengisian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($outcomes as $oc)
                            <tr>
                                <td class="table-readable-text">
                                    <div style="font-weight: 700;">{{ $oc['program_kerja'] ?? '-' }}</div>
                                    <div style="font-size: 0.75rem; color: var(--msc-text-muted);">{{ $oc['unit'] ?? '-' }}</div>
                                </td>
                                <td style="font-family: monospace; font-size: 0.75rem;">{{ $oc['kode_outcome'] ?? '-' }}</td>
                                <td style="font-weight: 600;" class="table-readable-text">{{ $oc['indikator'] ?? '-' }}</td>
                                <td>{{ $oc['aktual'] ?? '-' }}</td>
                                <td style="text-align: center;">
                                    <span class="msc-badge {{ $oc['status_color'] ?? 'gray' }}">{{ $oc['status'] ?? '-' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Output Kunci Breakdown -->
    @if($type === 'capaian_output' && !empty($outputs))
        <div class="msc-section-card">
            <div class="msc-section-title">
                <span>Rincian Target Output Kunci Event</span>
                <span class="msc-badge success">{{ count($outputs) }} Output</span>
            </div>
            <div class="msc-table-wrapper">
                <table class="msc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Nama Kegiatan & Unit</th>
                            <th>Output Kunci</th>
                            <th>Target</th>
                            <th>Realisasi Aktual</th>
                            <th style="text-align: center;">Status</th>
                            <th class="table-action-heading" style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($outputs as $out)
                            <tr>
                                <td class="table-readable-text">
                                    <div style="font-weight: 700;">{{ $out['nama_kegiatan'] ?? '-' }}</div>
                                    <div style="font-size: 0.75rem; color: var(--msc-text-muted);">{{ $out['unit'] ?? '-' }} ({{ $out['program_kerja'] ?? '-' }})</div>
                                </td>
                                <td style="font-weight: 600;" class="table-readable-text">
                                    @if(!empty($out['url']))
                                        <a href="{{ $out['url'] }}" target="_blank" class="msc-link" title="Buka Output Kunci di Pelaksanaan">
                                            {{ $out['output_kunci'] ?? '-' }} ↗
                                        </a>
                                    @else
                                        {{ $out['output_kunci'] ?? '-' }}
                                    @endif
                                </td>
                                <td>{{ $out['target'] ?? '-' }}</td>
                                <td>{{ $out['aktual'] ?? '-' }}</td>
                                <td style="text-align: center;">
                                    <span class="msc-badge {{ $out['status_color'] ?? 'gray' }}">{{ $out['status'] ?? '-' }}</span>
                                </td>
                                <td class="table-action-cell" style="text-align: center;">
                                    @if(!empty($out['url']))
                                        <x-table-row-actions><a href="{{ $out['url'] }}" target="_blank" class="msc-btn-action" title="Buka Output Kunci di Pelaksanaan">
                                            <span>Buka</span>
                                            <svg style="width: 10px; height: 10px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                        </a></x-table-row-actions>
                                    @else
                                        <span style="color: var(--msc-text-muted);">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Partisipasi Peserta Breakdown -->
    @if($type === 'partisipasi_peserta' && !empty($partisipasi))
        <div class="msc-section-card">
            <div class="msc-section-title">
                <span>Rincian Kehadiran & Partisipasi Peserta</span>
                <span class="msc-badge warning">{{ count($partisipasi) }} Event</span>
            </div>
            <div class="msc-table-wrapper">
                <table class="msc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Nama Kegiatan & Unit</th>
                            <th>Tanggal Periode</th>
                            <th style="text-align: right;">Terdaftar</th>
                            <th style="text-align: right;">Hadir</th>
                            <th style="text-align: right;">Persentase Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($partisipasi as $pRow)
                            <tr>
                                <td class="table-readable-text">
                                    <div style="font-weight: 700;">{{ $pRow['nama_kegiatan'] ?? '-' }}</div>
                                    <div style="font-size: 0.75rem; color: var(--msc-text-muted);">{{ $pRow['unit'] ?? '-' }}</div>
                                </td>
                                <td>{{ $pRow['tanggal_display'] ?? '-' }}</td>
                                <td style="text-align: right;">{{ $pRow['terdaftar'] ?? '0 Orang' }}</td>
                                <td style="text-align: right; font-weight: 600; color: var(--msc-success);">{{ $pRow['hadir'] ?? '0 Orang' }}</td>
                                <td style="text-align: right; font-weight: 700; color: var(--msc-{{ $pRow['status_color'] ?? 'primary' }});">{{ $pRow['kehadiran_pct'] ?? '0%' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Sebaran Fase Breakdown -->
    @if($type === 'sebaran_fase')
        @if(!empty($phaseBreakdown))
            <div class="msc-section-card">
                <div class="msc-section-title">
                    <span>Distribusi Sebaran Fase Pelaksanaan Event</span>
                    <span class="msc-badge info">5 Fase Siklus</span>
                </div>
                <div class="msc-table-wrapper">
                    <table class="msc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Tahapan Fase</th>
                                <th>Deskripsi Aktivitas Kunci</th>
                                <th style="text-align: center;">Jumlah Event</th>
                                <th style="text-align: right;">Proporsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($phaseBreakdown as $pPhase)
                                <tr>
                                    <td class="table-readable-text">
                                        <span class="msc-badge {{ $pPhase['color'] ?? 'gray' }}">{{ $pPhase['fase'] ?? '-' }}</span>
                                    </td>
                                    <td style="color: var(--msc-text-muted);" class="table-readable-text">{{ $pPhase['deskripsi'] ?? '-' }}</td>
                                    <td style="text-align: center; font-weight: 700;">{{ $pPhase['count'] ?? '0 Event' }}</td>
                                    <td style="text-align: right;">
                                        <div style="font-weight: 600;">{{ $pPhase['percentage'] ?? '0%' }}</div>
                                        <div class="msc-progress-bar">
                                            <div class="msc-progress-fill" style="width: {{ floatval($pPhase['percentage'] ?? 0) }}%; background-color: var(--msc-{{ $pPhase['color'] ?? 'primary' }});"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(!empty($eventsByPhase))
            <div class="msc-section-card">
                <div class="msc-section-title">
                    <span>Daftar Event Berdasarkan Fase Berjalan</span>
                    <span class="msc-badge success">{{ count($eventsByPhase) }} Event</span>
                </div>
                <div class="msc-table-wrapper">
                    <table class="msc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Nama Event</th>
                                <th>Project & Unit</th>
                                <th style="text-align: center;">Fase Saat Ini</th>
                                <th>Jadwal Pelaksanaan</th>
                                <th style="text-align: right;">Progres Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($eventsByPhase as $ev)
                                <tr>
                                    <td style="font-weight: 700;" class="table-readable-text">{{ $ev['nama_kegiatan'] ?? '-' }}</td>
                                    <td class="table-readable-text">
                                        <div style="font-weight: 600;">{{ $ev['program_kerja'] ?? '-' }}</div>
                                        <div style="font-size: 0.75rem; color: var(--msc-text-muted);">{{ $ev['unit'] ?? '-' }}</div>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="msc-badge {{ $ev['fase_color'] ?? 'gray' }}">{{ $ev['fase'] ?? '-' }}</span>
                                    </td>
                                    <td class="table-readable-text">{{ $ev['jadwal_display'] ?? '-' }}</td>
                                    <td style="text-align: right;">
                                        <div style="font-weight: 700;">{{ $ev['progress_pct'] ?? '0%' }}</div>
                                        <div class="msc-progress-bar">
                                            <div class="msc-progress-fill" style="width: {{ floatval($ev['progress_raw'] ?? 0) }}%; background-color: var(--msc-{{ $ev['fase_color'] ?? 'primary' }});"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    <!-- Keterlibatan Panitia Breakdown -->
    @if($type === 'keterlibatan_panitia')
        @if(!empty($data['user_summary']))
            <div class="msc-section-card" style="border-left: 4px solid var(--msc-primary, #4f46e5);">
                <div class="msc-section-title">
                    <span>Ringkasan Keterlibatan Anda ({{ $data['user_summary']['nama'] ?? 'Saya' }})</span>
                    <span class="msc-badge info">{{ $data['user_summary']['total'] ?? 0 }} Total Penugasan</span>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 0.75rem;">
                    <div style="padding: 0.875rem; border-radius: 0.5rem; background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.2);">
                        <div style="font-size: 0.8rem; font-weight: 600; color: #059669;">Event Sendiri (PIC Utama)</div>
                        <div style="font-size: 1.35rem; font-weight: 700; color: #059669; margin-top: 0.25rem;">{{ $data['user_summary']['own_events'] ?? 0 }} Event</div>
                    </div>
                    <div style="padding: 0.875rem; border-radius: 0.5rem; background: rgba(59, 130, 246, 0.08); border: 1px solid rgba(59, 130, 246, 0.2);">
                        <div style="font-size: 0.8rem; font-weight: 600; color: #2563eb;">Event Rekan (Panitia Pendukung)</div>
                        <div style="font-size: 1.35rem; font-weight: 700; color: #2563eb; margin-top: 0.25rem;">{{ $data['user_summary']['other_events'] ?? 0 }} Event</div>
                    </div>
                </div>
            </div>
        @endif

        @if(!empty($topEmployees))
            <div class="msc-section-card">
                <div class="msc-section-title">
                    <span>10 Pegawai dengan Keterlibatan Tertinggi</span>
                    <span class="msc-badge primary">Top SDM</span>
                </div>
                <div class="msc-table-wrapper">
                    <table class="msc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Nama Pegawai</th>
                                <th>Unit / Divisi</th>
                                <th style="text-align: right;">Total Event Kepanitiaan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($topEmployees as $emp)
                                <tr>
                                    <td style="font-weight: 700;" class="table-readable-text">{{ $emp['nama'] ?? '-' }}</td>
                                    <td style="color: var(--msc-text-muted);" class="table-readable-text">{{ $emp['unit'] ?? '-' }}</td>
                                    <td style="text-align: right; font-weight: 700; color: var(--msc-primary);">{{ $emp['total_event'] ?? 0 }} Event</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(!empty($panitiaList))
            <div class="msc-section-card">
                <div class="msc-section-title">
                    <span>Daftar Penugasan Panitia Terdaftar</span>
                    <span class="msc-badge info">{{ count($panitiaList) }} Penugasan</span>
                </div>
                <div class="msc-table-wrapper">
                    <table class="msc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Nama Pegawai</th>
                                <th>Unit</th>
                                <th>Kepemilikan</th>
                                <th>Peran Panitia</th>
                                <th>Event Kegiatan</th>
                                <th>Program Kerja</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($panitiaList as $pItem)
                                <tr>
                                    <td style="font-weight: 700;" class="table-readable-text">{{ $pItem['nama_pegawai'] ?? '-' }}</td>
                                    <td style="color: var(--msc-text-muted);" class="table-readable-text">{{ $pItem['unit_pegawai'] ?? '-' }}</td>
                                    <td>
                                        <span class="msc-badge {{ ($pItem['is_own'] ?? false) ? 'success' : 'gray' }}">
                                            {{ $pItem['involvement_label'] ?? 'Event Rekan' }}
                                        </span>
                                    </td>
                                    <td class="table-readable-text">
                                        <span class="msc-badge primary">{{ $pItem['peran'] ?? 'Anggota' }}</span>
                                    </td>
                                    <td style="font-weight: 600;" class="table-readable-text">{{ $pItem['nama_kegiatan'] ?? '-' }}</td>
                                    <td style="color: var(--msc-text-muted);" class="table-readable-text">{{ $pItem['proker'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
</div>

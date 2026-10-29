@php
    $type = $data['type'] ?? 'unknown';
    $title = $data['title'] ?? 'Rincian Metrik Penjadwalan';
    $description = $data['description'] ?? '';
    $kpis = $data['kpis'] ?? [];
    $formula = $data['formula'] ?? null;
    $classBreakdown = $data['class_breakdown'] ?? [];
    $holidays = $data['holidays'] ?? [];
    $topEvents = $data['top_events'] ?? [];
    $priorityBreakdown = $data['priority_breakdown'] ?? [];
    $recentEvents = $data['recent_events'] ?? [];
    $conflictPairs = $data['conflict_pairs'] ?? [];
@endphp

<div class="psc-modal-container">
    <style>
        :root {
            --psc-primary: #4f46e5;
            --psc-primary-light: #eef2ff;
            --psc-success: #10b981;
            --psc-success-light: #ecfdf5;
            --psc-warning: #f59e0b;
            --psc-warning-light: #fffbeb;
            --psc-danger: #ef4444;
            --psc-danger-light: #fef2f2;
            --psc-info: #3b82f6;
            --psc-info-light: #eff6ff;
            --psc-gray-50: #f9fafb;
            --psc-gray-100: #f3f4f6;
            --psc-gray-200: #e5e7eb;
            --psc-gray-300: #d1d5db;
            --psc-gray-600: #4b5563;
            --psc-gray-700: #374151;
            --psc-gray-800: #1f2937;
            --psc-gray-900: #111827;
            --psc-card-bg: #ffffff;
            --psc-border: #e5e7eb;
            --psc-text-main: #111827;
            --psc-text-muted: #6b7280;
        }

        .dark .psc-modal-container {
            --psc-primary-light: rgba(79, 70, 229, 0.15);
            --psc-success-light: rgba(16, 185, 129, 0.15);
            --psc-warning-light: rgba(245, 158, 11, 0.15);
            --psc-danger-light: rgba(239, 68, 68, 0.15);
            --psc-info-light: rgba(59, 130, 246, 0.15);
            --psc-gray-50: #18181b;
            --psc-gray-100: #27272a;
            --psc-gray-200: #3f3f46;
            --psc-gray-300: #52525b;
            --psc-gray-600: #a1a1aa;
            --psc-gray-700: #d4d4d8;
            --psc-gray-800: #27272a;
            --psc-gray-900: #09090b;
            --psc-card-bg: #1f2937;
            --psc-border: #374151;
            --psc-text-main: #f9fafb;
            --psc-text-muted: #9ca3af;
        }

        .psc-modal-container {
            font-family: inherit;
            color: var(--psc-text-main);
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .psc-header {
            border-bottom: 1px solid var(--psc-border);
            padding-bottom: 0.75rem;
        }

        .psc-header h3 {
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0 0 0.25rem 0;
            color: var(--psc-text-main);
        }

        .psc-header p {
            font-size: 0.875rem;
            color: var(--psc-text-muted);
            margin: 0;
        }

        /* KPI Cards Grid */
        .psc-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .psc-kpi-card {
            background-color: var(--psc-card-bg);
            border: 1px solid var(--psc-border);
            border-radius: 0.75rem;
            padding: 1rem 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .psc-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .psc-kpi-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--psc-text-muted);
        }

        .psc-kpi-val {
            font-size: 1.35rem;
            font-weight: 800;
            line-height: 1.2;
        }

        .psc-kpi-val.success { color: var(--psc-success); }
        .psc-kpi-val.danger { color: var(--psc-danger); }
        .psc-kpi-val.warning { color: var(--psc-warning); }
        .psc-kpi-val.primary { color: var(--psc-primary); }
        .psc-kpi-val.info { color: var(--psc-info); }
        .psc-kpi-val.gray { color: var(--psc-text-main); }

        /* Formula Reconciliation Box */
        .psc-formula-box {
            background-color: var(--psc-gray-50);
            border: 1px solid var(--psc-border);
            border-radius: 0.75rem;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .psc-formula-title {
            font-size: 0.875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--psc-text-muted);
        }

        .psc-formula-flow {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            font-size: 1rem;
            font-weight: 600;
        }

        .psc-formula-item {
            background-color: var(--psc-card-bg);
            border: 1px solid var(--psc-border);
            padding: 0.5rem 0.85rem;
            border-radius: 0.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
        }

        .psc-formula-item span.lbl {
            font-size: 0.7rem;
            color: var(--psc-text-muted);
            font-weight: 500;
        }

        .psc-formula-item span.val {
            font-size: 1rem;
            font-weight: 700;
        }

        .psc-operator {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--psc-text-muted);
        }

        /* Section Cards */
        .psc-section-card {
            background-color: var(--psc-card-bg);
            border: 1px solid var(--psc-border);
            border-radius: 0.75rem;
            padding: 1.25rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .psc-section-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--psc-text-main);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Modern Table */
        .psc-table-wrapper {
            width: 100%;
            overflow-x: auto;
            border: 1px solid var(--psc-border);
            border-radius: 0.5rem;
        }

        .psc-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.875rem;
        }

        .psc-table th {
            background-color: var(--psc-gray-50);
            color: var(--psc-text-muted);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--psc-border);
        }

        .psc-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--psc-border);
            color: var(--psc-text-main);
            vertical-align: middle;
        }

        .psc-table tr:last-child td {
            border-bottom: none;
        }

        .psc-table tr:hover td {
            background-color: var(--psc-gray-50);
        }

        /* Status Badges */
        .psc-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.65rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .psc-badge.success { background-color: var(--psc-success-light); color: var(--psc-success); }
        .psc-badge.danger { background-color: var(--psc-danger-light); color: var(--psc-danger); }
        .psc-badge.warning { background-color: var(--psc-warning-light); color: var(--psc-warning); }
        .psc-badge.primary { background-color: var(--psc-primary-light); color: var(--psc-primary); }
        .psc-badge.info { background-color: var(--psc-info-light); color: var(--psc-info); }
        .psc-badge.gray { background-color: var(--psc-gray-100); color: var(--psc-text-muted); }

        .psc-progress-bar {
            background-color: var(--psc-gray-100);
            height: 6px;
            border-radius: 9999px;
            overflow: hidden;
            width: 100%;
            margin-top: 0.35rem;
        }

        .psc-progress-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.3s ease;
        }
    </style>

    <!-- Header -->
    <div class="psc-header">
        <h3>{{ $title }}</h3>
        <p>{{ $description }}</p>
    </div>

    <!-- KPI Summary Grid -->
    @if(!empty($kpis))
        <div class="psc-kpi-grid">
            @foreach($kpis as $kpi)
                <div class="psc-kpi-card">
                    <span class="psc-kpi-label">{{ $kpi['label'] }}</span>
                    <span class="psc-kpi-val {{ $kpi['color'] ?? 'gray' }}">{{ $kpi['value'] }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Formula Reconciliation Box (Specifically for Neraca JP / jp_balance) -->
    @if($formula)
        <div class="psc-formula-box">
            <div class="psc-formula-title">Formula Neraca & Keseimbangan Waktu Belajar</div>
            <div class="psc-formula-flow">
                <div class="psc-formula-item">
                    <span class="lbl">Modal JP (Supply)</span>
                    <span class="val" style="color: var(--psc-success);">{{ $formula['supply'] }}</span>
                </div>
                <div class="psc-operator">-</div>
                <div class="psc-formula-item">
                    <span class="lbl">Demand JP Kegiatan</span>
                    <span class="val" style="color: var(--psc-warning);">{{ $formula['demand'] }}</span>
                </div>
                <div class="psc-operator">=</div>
                <div class="psc-formula-item">
                    <span class="lbl">Neraca Selisih ({{ $formula['status'] }})</span>
                    <span class="val" style="color: var(--psc-{{ $formula['status_cls'] }});">{{ $formula['balance'] }}</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Class Breakdown Table (for hari_efektif, jp_supply, jp_kbm, jp_demand, jp_balance) -->
    @if(!empty($classBreakdown))
        <div class="psc-section-card">
            <div class="psc-section-title">
                <span>Rincian per Kelas</span>
                <span class="psc-badge info">{{ count($classBreakdown) }} Kelas</span>
            </div>
            <div class="psc-table-wrapper">
                <table class="psc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Nama Kelas</th>
                            <th>Unit</th>
                            @if($type === 'hari_efektif')
                                <th>Periode Kalender</th>
                                <th style="text-align: center;">Hari Kalender</th>
                                <th style="text-align: center;">Libur Nas.</th>
                                <th style="text-align: center;">Libur Yayasan</th>
                                <th style="text-align: center;">Hari Efektif</th>
                            @elseif($type === 'jp_supply')
                                <th style="text-align: center;">Hari Efektif</th>
                                <th style="text-align: center;">Durasi / JP</th>
                                <th style="text-align: right;">JP Tatap Muka</th>
                                <th style="text-align: right;">JP Program Inti</th>
                                <th style="text-align: right;">Total Supply</th>
                            @elseif($type === 'jp_kbm')
                                <th style="text-align: center;">Hari Efektif</th>
                                <th style="text-align: right;">Total JP KBM</th>
                                <th style="text-align: right;">Rata-rata / Hari</th>
                                <th style="text-align: right;">Rata-rata / Minggu</th>
                            @elseif($type === 'jp_demand')
                                <th style="text-align: right;">Supply JP</th>
                                <th style="text-align: right;">Demand JP</th>
                                <th style="text-align: right;">JP Beririsan</th>
                                <th style="text-align: center;">Status</th>
                            @elseif($type === 'jp_balance')
                                <th style="text-align: right;">Supply JP</th>
                                <th style="text-align: right;">Demand JP</th>
                                <th style="text-align: right;">Neraca (Selisih)</th>
                                <th style="text-align: center;">Utilisasi</th>
                                <th style="text-align: center;">Status</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($classBreakdown as $row)
                            <tr>
                                <td class="table-readable-text" style="font-weight: 700;">{{ $row['nama_kelas'] }}</td>
                                <td class="table-readable-text" style="color: var(--psc-text-muted);">{{ $row['unit'] }}</td>
                                @if($type === 'hari_efektif')
                                    <td>{{ $row['periode_range'] }}</td>
                                    <td style="text-align: center;">{{ $row['hari_kalender'] }}</td>
                                    <td style="text-align: center; color: var(--psc-danger);">{{ $row['libur_nasional'] }}</td>
                                    <td style="text-align: center; color: var(--psc-warning);">{{ $row['libur_yayasan'] }}</td>
                                    <td style="text-align: center; font-weight: 700; color: var(--psc-info);">{{ $row['hari_efektif'] }} Hari</td>
                                @elseif($type === 'jp_supply')
                                    <td style="text-align: center;">{{ $row['hari_efektif'] }}</td>
                                    <td style="text-align: center;">{{ $row['durasi_per_jp'] }}</td>
                                    <td style="text-align: right;">{{ $row['jp_kbm'] }}</td>
                                    <td style="text-align: right;">{{ $row['jp_program'] }}</td>
                                    <td style="text-align: right; font-weight: 700; color: var(--psc-success);">{{ $row['total_supply'] }}</td>
                                @elseif($type === 'jp_kbm')
                                    <td style="text-align: center;">{{ $row['hari_efektif'] }}</td>
                                    <td style="text-align: right; font-weight: 700; color: var(--psc-primary);">{{ $row['total_jp_kbm'] }}</td>
                                    <td style="text-align: right;">{{ $row['avg_jp_per_hari'] }}</td>
                                    <td style="text-align: right;">{{ $row['avg_jp_per_minggu'] }}</td>
                                @elseif($type === 'jp_demand')
                                    <td style="text-align: right; color: var(--psc-success);">{{ $row['supply_jp'] }}</td>
                                    <td style="text-align: right; font-weight: 700; color: var(--psc-warning);">{{ $row['demand_jp'] }}</td>
                                    <td style="text-align: right; color: var(--psc-danger);">{{ $row['bentrok_jp'] }}</td>
                                    <td style="text-align: center;">
                                        <span class="psc-badge {{ $row['badge_color'] }}">{{ $row['status'] }}</span>
                                    </td>
                                @elseif($type === 'jp_balance')
                                    <td style="text-align: right; color: var(--psc-success);">{{ $row['supply_jp'] }}</td>
                                    <td style="text-align: right; color: var(--psc-warning);">{{ $row['demand_jp'] }}</td>
                                    <td style="text-align: right; font-weight: 700; color: var(--psc-{{ $row['badge_color'] }});">{{ $row['selisih_jp'] }}</td>
                                    <td style="text-align: center;">{{ $row['utilisasi'] }}</td>
                                    <td style="text-align: center;">
                                        <span class="psc-badge {{ $row['badge_color'] }}">{{ $row['status'] }}</span>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Holidays List (for hari_efektif) -->
    @if(!empty($holidays))
        <div class="psc-section-card">
            <div class="psc-section-title">
                <span>Daftar Hari Libur & Foundation Board Day</span>
                <span class="psc-badge gray">{{ count($holidays) }} Hari Libur</span>
            </div>
            <div class="psc-table-wrapper">
                <table class="psc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Nama Hari Libur</th>
                            <th>Kategori</th>
                            <th>Tanggal Pelaksanaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($holidays as $h)
                            <tr>
                                <td class="table-readable-text" style="font-weight: 600;">{{ $h['nama'] }}</td>
                                <td>
                                    <span class="psc-badge {{ $h['badge_type'] }}">{{ $h['jenis'] }}</span>
                                </td>
                                <td>{{ $h['tanggal'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Top Demand Events (for jp_demand) -->
    @if(!empty($topEvents))
        <div class="psc-section-card">
            <div class="psc-section-title">
                <span>10 Event Penyerap JP Terbesar</span>
                <span class="psc-badge warning">Top Demand</span>
            </div>
            <div class="psc-table-wrapper">
                <table class="psc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Nama Event</th>
                            <th>Project & Unit</th>
                            <th>Prioritas</th>
                            <th>Kelas Sasaran</th>
                            <th>Jadwal Pelaksanaan</th>
                            <th style="text-align: right;">Demand JP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topEvents as $ev)
                            <tr>
                                <td class="table-readable-text" style="font-weight: 700;">{{ $ev['nama_kegiatan'] }}</td>
                                <td class="table-readable-text">
                                    <div style="font-weight: 600;">{{ $ev['program_kerja'] }}</div>
                                    <div style="font-size: 0.75rem; color: var(--psc-text-muted);">{{ $ev['unit'] }}</div>
                                </td>
                                <td>
                                    <span class="psc-badge primary">{{ $ev['prioritas'] }}</span>
                                </td>
                                <td class="table-readable-text">{{ $ev['target_kelas'] }}</td>
                                <td>{{ $ev['jadwal_display'] }}</td>
                                <td style="text-align: right; font-weight: 700; color: var(--psc-warning);">{{ $ev['demand_jp'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Priority Breakdown (for prioritas_events) -->
    @if(!empty($priorityBreakdown))
        <div class="psc-section-card">
            <div class="psc-section-title">
                <span>Distribusi Kategori Prioritas Penjadwalan</span>
                <span class="psc-badge info">P1 s/d P4</span>
            </div>
            <div class="psc-table-wrapper">
                <table class="psc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Prioritas</th>
                            <th>Nama Kategori</th>
                            <th style="text-align: center;">Jumlah Project</th>
                            <th style="text-align: right;">Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($priorityBreakdown as $pRow)
                            <tr>
                                <td>
                                    <span class="psc-badge {{ $pRow['color'] }}">{{ $pRow['priority'] }}</span>
                                </td>
                                <td class="table-readable-text" style="font-weight: 600;">{{ $pRow['name'] }}</td>
                                <td style="text-align: center; font-weight: 700;">{{ $pRow['count'] }}</td>
                                <td style="text-align: right;">
                                    <div style="font-weight: 600;">{{ $pRow['percentage'] }}</div>
                                    <div class="psc-progress-bar">
                                        <div class="psc-progress-fill" style="width: {{ floatval($pRow['percentage']) }}%; background-color: var(--psc-{{ $pRow['color'] }});"></div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Recent Events (for prioritas_events) -->
    @if(!empty($recentEvents))
        <div class="psc-section-card">
            <div class="psc-section-title">
                <span>Daftar Kegiatan Aktif Terjadwal</span>
            </div>
            <div class="psc-table-wrapper">
                <table class="psc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Nama Kegiatan</th>
                            <th>Project & Unit</th>
                            <th>Prioritas</th>
                            <th>Jadwal Pelaksanaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentEvents as $rEv)
                            <tr>
                                <td class="table-readable-text" style="font-weight: 700;">{{ $rEv['nama_kegiatan'] }}</td>
                                <td class="table-readable-text">
                                    <div style="font-weight: 600;">{{ $rEv['program_kerja'] }}</div>
                                    <div style="font-size: 0.75rem; color: var(--psc-text-muted);">{{ $rEv['unit'] }}</div>
                                </td>
                                <td>
                                    <span class="psc-badge primary">{{ $rEv['prioritas'] }}</span>
                                </td>
                                <td>{{ $rEv['jadwal_display'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Conflict Pairs (for jadwal_bentrok) -->
    @if(!empty($conflictPairs))
        <div class="psc-section-card">
            <div class="psc-section-title">
                <span>Pasangan Unit dengan Konflik Jadwal Terdeteksi</span>
                <span class="psc-badge danger">{{ count($conflictPairs) }} Pasangan Konflik</span>
            </div>
            <div class="psc-table-wrapper">
                <table class="psc-table table-readable-headings">
                    <thead>
                        <tr>
                            <th>Unit Pertama</th>
                            <th>Unit Kedua</th>
                            <th style="text-align: center;">Tingkat Keparahan</th>
                            <th style="text-align: center;">Total Tabrakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($conflictPairs as $cPair)
                            <tr>
                                <td class="table-readable-text" style="font-weight: 700;">{{ $cPair['unit_a'] }}</td>
                                <td class="table-readable-text" style="font-weight: 700;">{{ $cPair['unit_b'] }}</td>
                                <td style="text-align: center;">
                                    <span class="psc-badge {{ $cPair['badge'] }}">{{ $cPair['severity'] }}</span>
                                </td>
                                <td style="text-align: center; font-weight: 800; color: var(--psc-danger);">{{ $cPair['total'] }} Kali</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($type === 'jadwal_bentrok')
        <div class="psc-section-card" style="text-align: center; padding: 2.5rem 1rem;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🎉</div>
            <div style="font-size: 1.15rem; font-weight: 700; color: var(--psc-success); margin-bottom: 0.25rem;">Tidak Ada Konflik Jadwal Terdeteksi</div>
            <div style="font-size: 0.875rem; color: var(--psc-text-muted);">Seluruh jadwal kegiatan lintas unit, jenjang, dan kelas berjalan selaras tanpa benturan waktu.</div>
        </div>
    @endif
</div>

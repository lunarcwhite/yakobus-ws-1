<div class="bsc-modal-container">
    <style>
        /* Pure Vanilla CSS with CSS Custom Properties for Light & Dark Mode */
        .bsc-modal-container {
            --bsc-bg: #ffffff;
            --bsc-card-bg: #f8fafc;
            --bsc-border: #e2e8f0;
            --bsc-text-main: #0f172a;
            --bsc-text-muted: #64748b;
            
            --bsc-primary-bg: #eff6ff;
            --bsc-primary-text: #1d4ed8;
            --bsc-primary-border: #bfdbfe;
            
            --bsc-success-bg: #f0fdf4;
            --bsc-success-text: #15803d;
            --bsc-success-border: #bbf7d0;
            
            --bsc-warning-bg: #fffbeb;
            --bsc-warning-text: #b45309;
            --bsc-warning-border: #fde68a;
            
            --bsc-danger-bg: #fef2f2;
            --bsc-danger-text: #b91c1c;
            --bsc-danger-border: #fecaca;
            
            --bsc-info-bg: #f0f9ff;
            --bsc-info-text: #0369a1;
            --bsc-info-border: #bae6fd;
            
            --bsc-row-hover: #f1f5f9;
            --bsc-progress-bg: #e2e8f0;

            font-family: inherit;
            color: var(--bsc-text-main);
            display: flex;
            flex-direction: column;
            gap: 16px;
            width: 100%;
            box-sizing: border-box;
            padding-bottom: 4px;
        }

        .dark .bsc-modal-container {
            --bsc-bg: #0f172a;
            --bsc-card-bg: #1e293b;
            --bsc-border: #334155;
            --bsc-text-main: #f8fafc;
            --bsc-text-muted: #94a3b8;
            
            --bsc-primary-bg: rgba(37, 99, 235, 0.15);
            --bsc-primary-text: #60a5fa;
            --bsc-primary-border: rgba(37, 99, 235, 0.3);
            
            --bsc-success-bg: rgba(22, 163, 74, 0.15);
            --bsc-success-text: #4ade80;
            --bsc-success-border: rgba(22, 163, 74, 0.3);
            
            --bsc-warning-bg: rgba(217, 119, 6, 0.15);
            --bsc-warning-text: #fbbf24;
            --bsc-warning-border: rgba(217, 119, 6, 0.3);
            
            --bsc-danger-bg: rgba(220, 38, 38, 0.15);
            --bsc-danger-text: #f87171;
            --bsc-danger-border: rgba(220, 38, 38, 0.3);
            
            --bsc-info-bg: rgba(2, 132, 199, 0.15);
            --bsc-info-text: #38bdf8;
            --bsc-info-border: rgba(2, 132, 199, 0.3);
            
            --bsc-row-hover: #243248;
            --bsc-progress-bg: #334155;
        }

        /* Header Subtitle & Badge */
        .bsc-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--bsc-border);
        }

        .bsc-subtitle {
            font-size: 13px;
            color: var(--bsc-text-muted);
            margin: 0;
            line-height: 1.4;
            flex: 1;
            min-width: 250px;
        }

        .bsc-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 700;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            white-space: nowrap;
        }

        .bsc-badge-primary { background: var(--bsc-primary-bg); color: var(--bsc-primary-text); border: 1px solid var(--bsc-primary-border); }
        .bsc-badge-success { background: var(--bsc-success-bg); color: var(--bsc-success-text); border: 1px solid var(--bsc-success-border); }
        .bsc-badge-warning { background: var(--bsc-warning-bg); color: var(--bsc-warning-text); border: 1px solid var(--bsc-warning-border); }
        .bsc-badge-danger { background: var(--bsc-danger-bg); color: var(--bsc-danger-text); border: 1px solid var(--bsc-danger-border); }
        .bsc-badge-info { background: var(--bsc-info-bg); color: var(--bsc-info-text); border: 1px solid var(--bsc-info-border); }
        .bsc-badge-gray { background: var(--bsc-card-bg); color: var(--bsc-text-muted); border: 1px solid var(--bsc-border); }

        /* Summary KPI Cards Grid */
        .bsc-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
        }

        .bsc-kpi-card {
            background-color: var(--bsc-card-bg);
            border: 1px solid var(--bsc-border);
            border-radius: 8px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: all 0.2s ease;
        }

        .bsc-kpi-card:hover {
            border-color: var(--bsc-primary-text);
        }

        .bsc-kpi-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--bsc-text-muted);
        }

        .bsc-kpi-value {
            font-size: 15px;
            font-weight: 700;
            color: var(--bsc-text-main);
            overflow-wrap: anywhere;
            line-height: 1.2;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }

        .bsc-kpi-value.color-primary { color: var(--bsc-primary-text); }
        .bsc-kpi-value.color-success { color: var(--bsc-success-text); }
        .bsc-kpi-value.color-warning { color: var(--bsc-warning-text); }
        .bsc-kpi-value.color-danger { color: var(--bsc-danger-text); }
        .bsc-kpi-value.color-info { color: var(--bsc-info-text); }

        /* Formula Box */
        .bsc-formula-box {
            background: var(--bsc-card-bg);
            border: 1px solid var(--bsc-border);
            border-radius: 8px;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .bsc-formula-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--bsc-primary-text);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .bsc-formula-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .bsc-formula-step {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 8px;
            background: var(--bsc-bg);
            border: 1px solid var(--bsc-border);
            border-radius: 6px;
            font-size: 12px;
        }

        /* Table Styling */
        .bsc-section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--bsc-text-muted);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .bsc-table-wrapper {
            border: 1px solid var(--bsc-border);
            border-radius: 8px;
            overflow-x: auto;
            background-color: var(--bsc-bg);
            width: 100%;
        }

        .bsc-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }

        .bsc-table th {
            background-color: var(--bsc-card-bg);
            padding: 9px 12px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--bsc-text-muted);
            border-bottom: 1px solid var(--bsc-border);
            white-space: nowrap;
        }

        .bsc-table td {
            padding: 9px 12px;
            border-bottom: 1px solid var(--bsc-border);
            vertical-align: middle;
            color: var(--bsc-text-main);
        }

        .bsc-table tbody tr:last-child td {
            border-bottom: none;
        }

        .bsc-table tbody tr:hover {
            background-color: var(--bsc-row-hover);
        }

        /* Progress Bar */
        .bsc-progress-bar-bg {
            width: 100%;
            background-color: var(--bsc-progress-bg);
            border-radius: 9999px;
            height: 7px;
            overflow: hidden;
            margin-top: 4px;
        }

        .bsc-progress-bar-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.3s ease;
        }

        .fill-primary { background: linear-gradient(90deg, #3b82f6, #2563eb); }
        .fill-success { background: linear-gradient(90deg, #22c55e, #16a34a); }
        .fill-warning { background: linear-gradient(90deg, #f59e0b, #d97706); }
        .fill-danger { background: linear-gradient(90deg, #ef4444, #dc2626); }
        .fill-info { background: linear-gradient(90deg, #0284c7, #0369a1); }

        /* CTA Button */
        .bsc-footer-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 6px;
            padding-top: 12px;
            border-top: 1px solid var(--bsc-border);
        }

        .bsc-cta-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            background-color: #2563eb;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            text-decoration: none;
            transition: background-color 0.2s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .bsc-cta-button:hover {
            background-color: #1d4ed8;
            color: #ffffff;
        }

        .bsc-cta-button svg {
            width: 16px;
            height: 16px;
        }

        .bsc-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-size: 12px;
        }
    </style>

    @php
        $subtitle = $data['subtitle'] ?? '';
        $badge = $data['badge'] ?? '';
        $badgeColor = $data['badge_color'] ?? 'primary';
        $summary = $data['summary'] ?? [];
        $ctaUrl = $data['cta_url'] ?? null;
        $ctaLabel = $data['cta_label'] ?? 'Buka Halaman Terkait';
    @endphp

    <!-- Subtitle & Badge Header -->
    <div class="bsc-header-row">
        <p class="bsc-subtitle">{{ $subtitle }}</p>
        @if($badge)
            <span class="bsc-badge bsc-badge-{{ $badgeColor }}">
                {{ $badge }}
            </span>
        @endif
    </div>

    <!-- Summary KPI Cards -->
    @if(!empty($summary))
        <div class="bsc-summary-grid">
            @foreach($summary as $stat)
                <div class="bsc-kpi-card">
                    <span class="bsc-kpi-label">{{ $stat['label'] }}</span>
                    <span class="bsc-kpi-value color-{{ $stat['color'] ?? 'primary' }}">
                        {{ $stat['value'] }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Content: 1. Total Pengajuan Awal (Design) -->
    @if($key === 'design')
        @if(!empty($data['categories']))
            <div>
                <div class="bsc-section-title">Breakdown Pengajuan Awal per Kategori Item Anggaran</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Kategori Anggaran</th>
                                <th>Pengajuan Awal (Design)</th>
                                <th>Terkunci (Planning)</th>
                                <th>Selisih (Design - Planning)</th>
                                <th style="width: 20%;">Porsi dari Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['categories'] as $cat)
                                <tr>
                                    <td style="font-weight: 600;">{{ $cat['name'] }}</td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-info-text);">{{ $cat['desain'] }}</td>
                                    <td class="bsc-mono">{{ $cat['perencanaan'] }}</td>
                                    <td class="bsc-mono">
                                        <span class="bsc-badge bsc-badge-{{ $cat['selisih_color'] ?? 'gray' }}" style="font-size: 11px; padding: 2px 6px;">
                                            {{ $cat['selisih'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 2px;">
                                            <span class="bsc-mono">{{ $cat['pct'] }}%</span>
                                        </div>
                                        <div class="bsc-progress-bar-bg">
                                            <div class="bsc-progress-bar-fill fill-info" style="width: {{ min(100, $cat['pct']) }}%;"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(!empty($data['items']))
            <div>
                <div class="bsc-section-title">Top 10 Event dengan Pengajuan Desain Terbesar</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Nama Kegiatan</th>
                                <th>Project Induk</th>
                                <th>Unit</th>
                                <th>Jadwal Kegiatan</th>
                                <th>Budget Desain</th>
                                <th>Budget Planning</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['items'] as $item)
                                <tr>
                                    <td style="font-weight: 600;">{{ $item['nama'] }}</td>
                                    <td>{{ $item['proker'] }}</td>
                                    <td>{{ $item['unit'] }}</td>
                                    <td>
                                        <span class="bsc-badge bsc-badge-{{ $item['jadwal_color'] ?? 'gray' }}" style="font-size: 11px; padding: 2px 6px;">
                                            {{ $item['jadwal'] }}
                                        </span>
                                    </td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-info-text);">{{ $item['desain'] }}</td>
                                    <td class="bsc-mono">{{ $item['planning'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    <!-- Content: 2. Total Rencana Budget (Planning) -->
    @elseif($key === 'planning')
        @if(!empty($data['categories']))
            <div>
                <div class="bsc-section-title">Breakdown Alokasi Planning per Kategori Item Anggaran</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Kategori Anggaran</th>
                                <th>Alokasi Terkunci (Planning)</th>
                                <th>Dana Dicairkan (Persiapan)</th>
                                <th>Sisa Plafon</th>
                                <th style="width: 20%;">% Porsi Terhadap Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['categories'] as $cat)
                                <tr>
                                    <td style="font-weight: 600;">{{ $cat['name'] }}</td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-primary-text);">{{ $cat['perencanaan'] }}</td>
                                    <td class="bsc-mono" style="color: var(--bsc-warning-text);">{{ $cat['persiapan'] }}</td>
                                    <td class="bsc-mono" style="color: var(--bsc-success-text);">{{ $cat['sisa'] }}</td>
                                    <td>
                                        <div style="display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 2px;">
                                            <span class="bsc-mono">{{ $cat['porsi_pct'] }}%</span>
                                        </div>
                                        <div class="bsc-progress-bar-bg">
                                            <div class="bsc-progress-bar-fill fill-primary" style="width: {{ min(100, $cat['porsi_pct']) }}%;"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(!empty($data['items']))
            <div>
                <div class="bsc-section-title">Top 10 Event dengan Alokasi Planning Terbesar</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Nama Kegiatan</th>
                                <th>Project Induk</th>
                                <th>Unit</th>
                                <th>Jadwal Pelaksanaan</th>
                                <th>Budget Planning</th>
                                <th>Dana Dicairkan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['items'] as $item)
                                <tr>
                                    <td style="font-weight: 600;">{{ $item['nama'] }}</td>
                                    <td>{{ $item['proker'] }}</td>
                                    <td>{{ $item['unit'] }}</td>
                                    <td>
                                        <span class="bsc-badge bsc-badge-{{ $item['jadwal_color'] ?? 'gray' }}" style="font-size: 11px; padding: 2px 6px;">
                                            {{ $item['jadwal'] }}
                                        </span>
                                    </td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-primary-text);">{{ $item['planning'] }}</td>
                                    <td class="bsc-mono" style="color: var(--bsc-warning-text);">{{ $item['persiapan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    <!-- Content: 3. Total Dana Dicairkan (Preparation) -->
    @elseif($key === 'preparation')
        @if(!empty($data['categories']))
            <div>
                <div class="bsc-section-title">Breakdown Serapan Pencairan per Kategori Item Anggaran</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Kategori Anggaran</th>
                                <th>Planning</th>
                                <th>Dana Dicairkan</th>
                                <th>Sisa Anggaran</th>
                                <th style="width: 20%;">% Penyerapan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['categories'] as $cat)
                                <tr>
                                    <td style="font-weight: 600;">{{ $cat['name'] }}</td>
                                    <td class="bsc-mono">{{ $cat['perencanaan'] }}</td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-warning-text);">{{ $cat['persiapan'] }}</td>
                                    <td class="bsc-mono" style="color: var(--bsc-text-muted);">{{ $cat['sisa'] }}</td>
                                    <td>
                                        <div style="display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 2px;">
                                            <span class="bsc-mono">{{ $cat['pct'] }}%</span>
                                        </div>
                                        <div class="bsc-progress-bar-bg">
                                            <div class="bsc-progress-bar-fill {{ $cat['pct'] < 50 ? 'fill-info' : ($cat['pct'] < 85 ? 'fill-warning' : 'fill-danger') }}" style="width: {{ min(100, $cat['pct']) }}%;"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(!empty($data['items']))
            <div>
                <div class="bsc-section-title">10 Pencairan Anggaran Disetujui Terbaru</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Nama Kegiatan</th>
                                <th>Project Induk</th>
                                <th>Unit</th>
                                <th>Jadwal Pelaksanaan</th>
                                <th>Nominal Dicairkan</th>
                                <th>Tanggal Approval</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['items'] as $item)
                                <tr>
                                    <td style="font-weight: 600;">{{ $item['nama'] }}</td>
                                    <td>{{ $item['proker'] }}</td>
                                    <td>{{ $item['unit'] }}</td>
                                    <td>
                                        <span class="bsc-badge bsc-badge-{{ $item['jadwal_color'] ?? 'gray' }}" style="font-size: 11px; padding: 2px 6px;">
                                            {{ $item['jadwal'] }}
                                        </span>
                                    </td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-warning-text);">{{ $item['nominal'] }}</td>
                                    <td class="bsc-mono" style="color: var(--bsc-text-muted);">{{ $item['tanggal'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div style="text-align: center; padding: 20px; color: var(--bsc-text-muted); background: var(--bsc-card-bg); border-radius: 8px; border: 1px solid var(--bsc-border);">
                ✨ Belum ada pencairan anggaran operasional yang disetujui untuk filter yang dipilih.
            </div>
        @endif

    <!-- Content: 4. Total Honor & Realisasi Budget (Reporting) -->
    @elseif($key === 'reporting')
        @if(!empty($data['categories']))
            <div>
                <div class="bsc-section-title">Breakdown Realisasi LPJ per Kategori Item Anggaran</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Kategori Anggaran</th>
                                <th>Dana Dicairkan (Persiapan)</th>
                                <th>Realisasi LPJ (Reporting)</th>
                                <th>Selisih (Cair - LPJ)</th>
                                <th style="width: 20%;">% Kepatuhan LPJ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['categories'] as $cat)
                                <tr>
                                    <td style="font-weight: 600;">{{ $cat['name'] }}</td>
                                    <td class="bsc-mono">{{ $cat['persiapan'] }}</td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-success-text);">{{ $cat['pelaporan'] }}</td>
                                    <td class="bsc-mono">{{ $cat['selisih'] }}</td>
                                    <td>
                                        <div style="display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 2px;">
                                            <span class="bsc-mono">{{ $cat['pct'] }}%</span>
                                        </div>
                                        <div class="bsc-progress-bar-bg">
                                            <div class="bsc-progress-bar-fill {{ $cat['pct'] < 40 ? 'fill-danger' : ($cat['pct'] < 75 ? 'fill-warning' : 'fill-success') }}" style="width: {{ min(100, $cat['pct']) }}%;"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(!empty($data['items']))
            <div>
                <div class="bsc-section-title">10 Realisasi LPJ Disetujui Terbaru</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Nama Kegiatan</th>
                                <th>Project Induk</th>
                                <th>Unit</th>
                                <th>Periode / Frekuensi</th>
                                <th>Nominal LPJ</th>
                                <th>Tanggal Disetujui</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['items'] as $item)
                                <tr>
                                    <td style="font-weight: 600;">{{ $item['nama'] }}</td>
                                    <td>{{ $item['proker'] }}</td>
                                    <td>{{ $item['unit'] }}</td>
                                    <td class="bsc-mono">{{ $item['frekuensi'] }}</td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-success-text);">{{ $item['nominal'] }}</td>
                                    <td class="bsc-mono" style="color: var(--bsc-text-muted);">{{ $item['tanggal'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div style="text-align: center; padding: 20px; color: var(--bsc-text-muted); background: var(--bsc-card-bg); border-radius: 8px; border: 1px solid var(--bsc-border);">
                ✨ Belum ada realisasi LPJ disetujui untuk filter yang dipilih.
            </div>
        @endif

    <!-- Content: 5. Total Pengembalian (CashIn) -->
    @elseif($key === 'cash_in')
        @if(!empty($data['items']))
            <div>
                <div class="bsc-section-title">Daftar Transaksi Pengembalian Sisa Dana (Cash In)</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Nama Kegiatan</th>
                                <th>Project Induk</th>
                                <th>Unit</th>
                                <th>Metode Bayar</th>
                                <th>Nominal Dikembalikan</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['items'] as $item)
                                <tr>
                                    <td style="font-weight: 600;">{{ $item['nama'] }}</td>
                                    <td>{{ $item['proker'] }}</td>
                                    <td>{{ $item['unit'] }}</td>
                                    <td>
                                        <span class="bsc-badge bsc-badge-{{ $item['metode_color'] ?? 'success' }}" style="font-size: 11px; padding: 2px 6px;">
                                            {{ $item['metode'] }}
                                        </span>
                                    </td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-success-text);">{{ $item['nominal'] }}</td>
                                    <td class="bsc-mono" style="color: var(--bsc-text-muted);">{{ $item['tanggal'] }}</td>
                                    <td style="font-size: 12px; color: var(--bsc-text-muted);">{{ $item['keterangan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div style="text-align: center; padding: 20px; color: var(--bsc-text-muted); background: var(--bsc-card-bg); border-radius: 8px; border: 1px solid var(--bsc-border);">
                ✨ Tidak ada transaksi pengembalian sisa dana (Cash In) untuk filter yang dipilih.
            </div>
        @endif

    <!-- Content: 6. Total Penggantian Defisit (Defisit) -->
    @elseif($key === 'defisit')
        @if(!empty($data['items']))
            <div>
                <div class="bsc-section-title">Daftar Transaksi Penggantian Defisit LPJ</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Nama Kegiatan</th>
                                <th>Project Induk</th>
                                <th>Unit</th>
                                <th>Metode Pembayaran</th>
                                <th>Nominal Defisit</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['items'] as $item)
                                <tr>
                                    <td style="font-weight: 600;">{{ $item['nama'] }}</td>
                                    <td>{{ $item['proker'] }}</td>
                                    <td>{{ $item['unit'] }}</td>
                                    <td>
                                        <span class="bsc-badge bsc-badge-{{ $item['metode_color'] ?? 'danger' }}" style="font-size: 11px; padding: 2px 6px;">
                                            {{ $item['metode'] }}
                                        </span>
                                    </td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-danger-text);">{{ $item['nominal'] }}</td>
                                    <td class="bsc-mono" style="color: var(--bsc-text-muted);">{{ $item['tanggal'] }}</td>
                                    <td style="font-size: 12px; color: var(--bsc-text-muted);">{{ $item['keterangan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div style="text-align: center; padding: 20px; color: var(--bsc-text-muted); background: var(--bsc-card-bg); border-radius: 8px; border: 1px solid var(--bsc-border);">
                ✨ Tidak ada transaksi penggantian defisit untuk filter yang dipilih.
            </div>
        @endif

    <!-- Content: 7. Sisa Budget Tersedia -->
    @elseif($key === 'sisa')
        @if(!empty($data['formula']))
            <div class="bsc-formula-box">
                <div class="bsc-formula-title">
                    <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                    Formula Rekonsiliasi Arus Kas Bersih
                </div>
                <div class="bsc-formula-row">
                    <span class="bsc-formula-step">
                        <span>Pencairan Gross:</span>
                        <strong class="bsc-mono" style="color: var(--bsc-warning-text);">{{ $data['formula']['persiapan'] }}</strong>
                    </span>
                    <span>-</span>
                    <span class="bsc-formula-step">
                        <span>Cash In:</span>
                        <strong class="bsc-mono" style="color: var(--bsc-success-text);">{{ $data['formula']['cash_in'] }}</strong>
                    </span>
                    <span>+</span>
                    <span class="bsc-formula-step">
                        <span>Defisit LPJ:</span>
                        <strong class="bsc-mono" style="color: var(--bsc-danger-text);">{{ $data['formula']['defisit'] }}</strong>
                    </span>
                    <span>=</span>
                    <span class="bsc-formula-step" style="background: var(--bsc-primary-bg); border-color: var(--bsc-primary-border);">
                        <span>Dana Keluar Bersih:</span>
                        <strong class="bsc-mono" style="color: var(--bsc-primary-text);">{{ $data['formula']['keluar_bersih'] }}</strong>
                    </span>
                </div>
                <div class="bsc-formula-row" style="margin-top: 4px; padding-top: 6px; border-top: 1px dashed var(--bsc-border);">
                    <span class="bsc-formula-step">
                        <span>Total Planning:</span>
                        <strong class="bsc-mono" style="color: var(--bsc-primary-text);">{{ $data['formula']['planning'] }}</strong>
                    </span>
                    <span>-</span>
                    <span class="bsc-formula-step">
                        <span>Dana Keluar Bersih:</span>
                        <strong class="bsc-mono" style="color: var(--bsc-info-text);">{{ $data['formula']['keluar_bersih'] }}</strong>
                    </span>
                    <span>=</span>
                    <span class="bsc-formula-step" style="background: var(--bsc-warning-bg); border-color: var(--bsc-warning-border);">
                        <span>Sisa Budget Tersedia:</span>
                        <strong class="bsc-mono" style="color: var(--bsc-warning-text);">{{ $data['formula']['sisa'] }}</strong>
                    </span>
                </div>
            </div>
        @endif

        @if(!empty($data['categories']))
            <div>
                <div class="bsc-section-title">Rekonsiliasi Sisa Anggaran per Kategori Item</div>
                <div class="bsc-table-wrapper">
                    <table class="bsc-table">
                        <thead>
                            <tr>
                                <th>Kategori Anggaran</th>
                                <th>Alokasi Planning</th>
                                <th>Dana Dicairkan (Gross)</th>
                                <th>Realisasi LPJ</th>
                                <th>Sisa Budget Plafon</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['categories'] as $cat)
                                <tr>
                                    <td style="font-weight: 600;">{{ $cat['name'] }}</td>
                                    <td class="bsc-mono">{{ $cat['perencanaan'] }}</td>
                                    <td class="bsc-mono" style="color: var(--bsc-warning-text);">{{ $cat['persiapan'] }}</td>
                                    <td class="bsc-mono" style="color: var(--bsc-success-text);">{{ $cat['pelaporan'] }}</td>
                                    <td class="bsc-mono" style="font-weight: 700; color: var(--bsc-primary-text);">{{ $cat['sisa'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    <!-- Footer Action -->
    @if($ctaUrl)
        <div class="bsc-footer-actions">
            <a href="{{ $ctaUrl }}" target="_blank" class="bsc-cta-button">
                <span>{{ $ctaLabel }}</span>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                </svg>
            </a>
        </div>
    @endif
</div>

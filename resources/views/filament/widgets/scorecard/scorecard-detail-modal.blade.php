<div class="sc-modal-container">
    <style>
        /* Pure Vanilla CSS with CSS Custom Properties for Light & Dark Mode */
        .sc-modal-container {
            --sc-bg: #ffffff;
            --sc-card-bg: #f8fafc;
            --sc-border: #e2e8f0;
            --sc-text-main: #0f172a;
            --sc-text-muted: #64748b;
            
            --sc-primary-bg: #eff6ff;
            --sc-primary-text: #1d4ed8;
            --sc-primary-border: #bfdbfe;
            
            --sc-success-bg: #f0fdf4;
            --sc-success-text: #15803d;
            --sc-success-border: #bbf7d0;
            
            --sc-warning-bg: #fffbeb;
            --sc-warning-text: #b45309;
            --sc-warning-border: #fde68a;
            
            --sc-danger-bg: #fef2f2;
            --sc-danger-text: #b91c1c;
            --sc-danger-border: #fecaca;
            
            --sc-info-bg: #f0f9ff;
            --sc-info-text: #0369a1;
            --sc-info-border: #bae6fd;
            
            --sc-row-hover: #f1f5f9;
            --sc-progress-bg: #e2e8f0;

            font-family: inherit;
            color: var(--sc-text-main);
            display: flex;
            flex-direction: column;
            gap: 16px;
            width: 100%;
            box-sizing: border-box;
            padding-bottom: 4px;
        }

        .dark .sc-modal-container {
            --sc-bg: #0f172a;
            --sc-card-bg: #1e293b;
            --sc-border: #334155;
            --sc-text-main: #f8fafc;
            --sc-text-muted: #94a3b8;
            
            --sc-primary-bg: rgba(37, 99, 235, 0.15);
            --sc-primary-text: #60a5fa;
            --sc-primary-border: rgba(37, 99, 235, 0.3);
            
            --sc-success-bg: rgba(22, 163, 74, 0.15);
            --sc-success-text: #4ade80;
            --sc-success-border: rgba(22, 163, 74, 0.3);
            
            --sc-warning-bg: rgba(217, 119, 6, 0.15);
            --sc-warning-text: #fbbf24;
            --sc-warning-border: rgba(217, 119, 6, 0.3);
            
            --sc-danger-bg: rgba(220, 38, 38, 0.15);
            --sc-danger-text: #f87171;
            --sc-danger-border: rgba(220, 38, 38, 0.3);
            
            --sc-info-bg: rgba(2, 132, 199, 0.15);
            --sc-info-text: #38bdf8;
            --sc-info-border: rgba(2, 132, 199, 0.3);
            
            --sc-row-hover: #243248;
            --sc-progress-bg: #334155;
        }

        /* Header Subtitle & Badge */
        .sc-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--sc-border);
        }

        .sc-subtitle {
            font-size: 13px;
            color: var(--sc-text-muted);
            margin: 0;
            line-height: 1.4;
        }

        .sc-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .sc-badge-primary { background: var(--sc-primary-bg); color: var(--sc-primary-text); border: 1px solid var(--sc-primary-border); }
        .sc-badge-success { background: var(--sc-success-bg); color: var(--sc-success-text); border: 1px solid var(--sc-success-border); }
        .sc-badge-warning { background: var(--sc-warning-bg); color: var(--sc-warning-text); border: 1px solid var(--sc-warning-border); }
        .sc-badge-danger { background: var(--sc-danger-bg); color: var(--sc-danger-text); border: 1px solid var(--sc-danger-border); }
        .sc-badge-info { background: var(--sc-info-bg); color: var(--sc-info-text); border: 1px solid var(--sc-info-border); }
        .sc-badge-gray { background: var(--sc-card-bg); color: var(--sc-text-muted); border: 1px solid var(--sc-border); }

        /* Summary KPI Cards Grid */
        .sc-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 10px;
        }

        .sc-kpi-card {
            background-color: var(--sc-card-bg);
            border: 1px solid var(--sc-border);
            border-radius: 8px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: all 0.2s ease;
        }

        .sc-kpi-card:hover {
            border-color: var(--sc-primary-text);
        }

        .sc-kpi-card-link {
            color: inherit;
            text-decoration: none;
            cursor: pointer;
        }

        .sc-kpi-card-link:hover {
            border-color: var(--sc-success-text);
            box-shadow: 0 0 0 2px var(--sc-success-bg);
            transform: translateY(-1px);
        }

        .sc-kpi-card-link:focus-visible {
            outline: 2px solid var(--sc-primary-text);
            outline-offset: 2px;
        }

        .sc-kpi-link-hint {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            margin-top: 2px;
            color: var(--sc-primary-text);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.35px;
            text-transform: uppercase;
        }

        .sc-kpi-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--sc-text-muted);
        }

        .sc-kpi-value {
            font-size: 15px;
            font-weight: 700;
            color: var(--sc-text-main);
            overflow-wrap: anywhere;
            line-height: 1.2;
        }

        .sc-kpi-value.color-primary { color: var(--sc-primary-text); }
        .sc-kpi-value.color-success { color: var(--sc-success-text); }
        .sc-kpi-value.color-warning { color: var(--sc-warning-text); }
        .sc-kpi-value.color-danger { color: var(--sc-danger-text); }
        .sc-kpi-value.color-info { color: var(--sc-info-text); }

        /* Table Styling */
        .sc-section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--sc-text-muted);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .sc-table-wrapper {
            border: 1px solid var(--sc-border);
            border-radius: 8px;
            overflow-x: auto;
            background-color: var(--sc-bg);
            width: 100%;
        }

        .sc-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }

        .sc-table th {
            background-color: var(--sc-card-bg);
            padding: 9px 12px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--sc-text-muted);
            border-bottom: 1px solid var(--sc-border);
        }

        .sc-table td {
            padding: 9px 12px;
            border-bottom: 1px solid var(--sc-border);
            vertical-align: middle;
            color: var(--sc-text-main);
        }

        .sc-table tbody tr:last-child td {
            border-bottom: none;
        }

        .sc-table tbody tr:hover {
            background-color: var(--sc-row-hover);
        }

        .sc-row-clickable {
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .sc-row-clickable:hover td {
            background-color: rgba(37, 99, 235, 0.06) !important;
        }

        .dark .sc-row-clickable:hover td {
            background-color: rgba(96, 165, 250, 0.1) !important;
        }

        .sc-table-link {
            color: var(--sc-primary-text);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.15s ease, text-decoration 0.15s ease;
        }

        .sc-table-link:hover {
            text-decoration: underline;
        }

        .sc-btn-action {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            background-color: var(--sc-primary-bg);
            color: var(--sc-primary-text);
            border: 1px solid var(--sc-primary-border);
            text-decoration: none;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .sc-btn-action:hover {
            background-color: var(--sc-primary-text);
            color: #ffffff;
        }

        .dark .sc-btn-action {
            background-color: rgba(37, 99, 235, 0.2);
            color: #93c5fd;
            border-color: rgba(96, 165, 250, 0.3);
        }

        .dark .sc-btn-action:hover {
            background-color: #3b82f6;
            color: #ffffff;
            border-color: #3b82f6;
        }

        /* Progress Bar */
        .sc-progress-bar-bg {
            width: 100%;
            background-color: var(--sc-progress-bg);
            border-radius: 9999px;
            height: 7px;
            overflow: hidden;
            margin-top: 4px;
        }

        .sc-progress-bar-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.3s ease;
        }

        .fill-primary { background: linear-gradient(90deg, #3b82f6, #2563eb); }
        .fill-success { background: linear-gradient(90deg, #22c55e, #16a34a); }
        .fill-warning { background: linear-gradient(90deg, #f59e0b, #d97706); }
        .fill-danger { background: linear-gradient(90deg, #ef4444, #dc2626); }

        /* Distribution Cards */
        .sc-dist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .sc-dist-card {
            background-color: var(--sc-card-bg);
            border: 1px solid var(--sc-border);
            border-radius: 6px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        /* CTA Button */
        .sc-footer-actions {
            display: flex;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 6px;
            padding-top: 12px;
            border-top: 1px solid var(--sc-border);
        }

        .sc-cta-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            background-color: #2563eb;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            text-decoration: none;
            transition: background-color 0.2s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .sc-cta-button:hover {
            background-color: #1d4ed8;
            color: #ffffff;
        }

        .sc-cta-button svg {
            width: 15px;
            height: 15px;
        }

        .sc-cta-button-secondary {
            background-color: var(--sc-success-bg);
            color: var(--sc-success-text);
            border: 1px solid var(--sc-success-border);
            box-shadow: none;
        }

        .sc-cta-button-secondary:hover {
            background-color: var(--sc-success-text);
            color: #ffffff;
        }

        .sc-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-size: 12px;
        }
    </style>

    @php
        $key = $key ?? ($data['key'] ?? '');
        $subtitle = $data['subtitle'] ?? '';
        $badge = $data['badge'] ?? '';
        $badgeColor = $data['badge_color'] ?? 'primary';
        $summary = $data['summary'] ?? [];
        $ctaUrl = $data['cta_url'] ?? null;
        $ctaLabel = $data['cta_label'] ?? 'Buka Halaman Terkait';
        $secondaryCtaUrl = $data['secondary_cta_url'] ?? null;
        $secondaryCtaLabel = $data['secondary_cta_label'] ?? 'Buka Rekap Honor';
    @endphp

    <!-- Subtitle & Badge Header -->
    <div class="sc-header-row">
        <p class="sc-subtitle">{{ $subtitle }}</p>
        @if($badge)
            <span class="sc-badge sc-badge-{{ $badgeColor }}">
                {{ $badge }}
            </span>
        @endif
    </div>

    <!-- Summary KPI Cards -->
    @if(!empty($summary))
        <div class="sc-summary-grid">
            @foreach($summary as $stat)
                @php $statUrl = $stat['url'] ?? null; @endphp
                @if($statUrl)
                    <a href="{{ $statUrl }}" target="_blank" rel="noopener" class="sc-kpi-card sc-kpi-card-link"
                        title="{{ $stat['link_label'] ?? 'Buka halaman terkait' }}">
                        <span class="sc-kpi-label">{{ $stat['label'] }}</span>
                        <span class="sc-kpi-value color-{{ $stat['color'] ?? 'primary' }}">
                            {{ $stat['value'] }}
                        </span>
                        <span class="sc-kpi-link-hint">
                            {{ $stat['link_label'] ?? 'Buka halaman terkait' }} ↗
                        </span>
                    </a>
                @else
                    <div class="sc-kpi-card">
                        <span class="sc-kpi-label">{{ $stat['label'] }}</span>
                        <span class="sc-kpi-value color-{{ $stat['color'] ?? 'primary' }}">
                            {{ $stat['value'] }}
                        </span>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    <!-- Content: 1. Total Project -->
    @if($key === 'total_project')
        @if(!empty($data['distribution']))
            <div>
                <div class="sc-section-title">Distribusi Status Project per Unit / Organisasi</div>
                <div class="sc-dist-grid">
                    @foreach($data['distribution'] as $dist)
                        <div class="sc-dist-card">
                            <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600;">
                                <span>{{ $dist['nama'] }}</span>
                                <span class="sc-mono" style="color: var(--sc-primary-text);">{{ $dist['approved'] }} / {{ $dist['total'] }}</span>
                            </div>
                            <div class="sc-progress-bar-bg">
                                <div class="sc-progress-bar-fill fill-primary" style="width: {{ $dist['pct'] }}%;"></div>
                            </div>
                            <span style="font-size: 11px; color: var(--sc-text-muted);">{{ $dist['pct'] }}% Approved</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(!empty($data['items']))
            <div>
                <div class="sc-section-title">10 Project Terbaru</div>
                <div class="sc-table-wrapper">
                    <table class="sc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Nama Program Kerja</th>
                                <th>Unit</th>
                                <th>PIC</th>
                                <th>Status</th>
                                <th>Tanggal Dibuat</th>
                                <th class="table-action-heading" style="width: 5rem; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['items'] as $item)
                                <tr class="{{ !empty($item['url']) ? 'sc-row-clickable' : '' }}"
                                    @if(!empty($item['url']))
                                        x-on:click="window.open('{{ $item['url'] }}', '_blank')"
                                        title="Buka detail program kerja"
                                    @endif
                                >
                                    <td class="table-readable-text" style="font-weight: 600;">
                                        @if(!empty($item['url']))
                                            <a href="{{ $item['url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $item['nama'] }}
                                            </a>
                                        @else
                                            {{ $item['nama'] }}
                                        @endif
                                    </td>
                                    <td class="table-readable-text">
                                        @if(!empty($item['unit_url']))
                                            <a href="{{ $item['unit_url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $item['unit'] }}
                                            </a>
                                        @else
                                            {{ $item['unit'] }}
                                        @endif
                                    </td>
                                    <td class="table-readable-text">{{ $item['pic'] }}</td>
                                    <td>
                                        <span class="sc-badge sc-badge-{{ $item['status_color'] }}">
                                            {{ $item['status_label'] }}
                                        </span>
                                    </td>
                                    <td class="sc-mono" style="color: var(--sc-text-muted);">{{ $item['created_at'] }}</td>
                                    <td class="table-action-cell" style="text-align: center;" x-on:click.stop>
                                        @if(!empty($item['url']))
                                            <x-table-row-actions><a href="{{ $item['url'] }}" target="_blank" class="sc-btn-action" title="Buka di tab baru">
                                                <span>Buka</span>
                                                <span>↗</span>
                                            </a></x-table-row-actions>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    <!-- Content: 2. Approval ED & 3. Approval KU -->
    @elseif(in_array($key, ['approval_ed', 'approval_ku']))
        @if(!empty($data['items']))
            <div>
                <div class="sc-section-title">Daftar Antrean Project</div>
                <div class="sc-table-wrapper">
                    <table class="sc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Nama Program Kerja</th>
                                <th>Unit</th>
                                <th>PIC</th>
                                <th>Jadwal Kegiatan</th>
                                <th>Total Anggaran</th>
                                <th>Tanggal Diajukan</th>
                                <th class="table-action-heading" style="width: 5rem; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['items'] as $item)
                                <tr class="{{ !empty($item['url']) ? 'sc-row-clickable' : '' }}"
                                    @if(!empty($item['url']))
                                        x-on:click="window.open('{{ $item['url'] }}', '_blank')"
                                        title="Buka antrean approval"
                                    @endif
                                >
                                    <td class="table-readable-text" style="font-weight: 600;">
                                        @if(!empty($item['url']))
                                            <a href="{{ $item['url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $item['nama'] }}
                                            </a>
                                        @else
                                            {{ $item['nama'] }}
                                        @endif
                                    </td>
                                    <td class="table-readable-text">
                                        @if(!empty($item['unit_url']))
                                            <a href="{{ $item['unit_url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $item['unit'] }}
                                            </a>
                                        @else
                                            {{ $item['unit'] }}
                                        @endif
                                    </td>
                                    <td class="table-readable-text">{{ $item['pic'] }}</td>
                                    <td class="table-readable-text" style="font-size: 12px; color: var(--sc-text-muted);">
                                        {{ $item['jadwal_kegiatan'] ?? '-' }}
                                    </td>
                                    <td class="sc-mono" style="font-weight: 700; color: var(--sc-primary-text);">
                                        {{ $item['total_anggaran'] }}
                                    </td>
                                    <td class="sc-mono" style="color: var(--sc-text-muted);">{{ $item['tanggal'] }}</td>
                                    <td class="table-action-cell" style="text-align: center;" x-on:click.stop>
                                        @if(!empty($item['url']))
                                            <x-table-row-actions><a href="{{ $item['url'] }}" target="_blank" class="sc-btn-action" title="Buka review di tab baru">
                                                <span>Buka</span>
                                                <span>↗</span>
                                            </a></x-table-row-actions>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div style="text-align: center; padding: 24px; color: var(--sc-text-muted); background: var(--sc-card-bg); border-radius: 8px; border: 1px solid var(--sc-border);">
                ✨ Tidak ada antrean project yang membutuhkan approval saat ini.
            </div>
        @endif

    <!-- Content: 4. Serapan Budget -->
    @elseif($key === 'budget_pelaksanaan')
        @if(!empty($data['categories']))
            <div>
                <div class="sc-section-title">Breakdown Serapan Pencairan per Kategori Item Anggaran</div>
                <div class="sc-table-wrapper">
                    <table class="sc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Kategori Anggaran</th>
                                <th>Perencanaan (Planning)</th>
                                <th>Pencairan (Persiapan)</th>
                                <th>Realisasi LPJ (Pelaporan)</th>
                                <th style="width: 20%;">% Serapan (Cair)</th>
                                <th>Sisa Anggaran</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['categories'] as $cat)
                                <tr>
                                    <td class="table-readable-text" style="font-weight: 600;">{{ $cat['name'] }}</td>
                                    <td class="sc-mono">{{ $cat['perencanaan'] }}</td>
                                    <td class="sc-mono" style="font-weight: 700; color: var(--sc-primary-text);">{{ $cat['persiapan'] }}</td>
                                    <td class="sc-mono" style="color: var(--sc-success-text);">{{ $cat['pelaporan'] }}</td>
                                    <td>
                                        <div style="display: flex; align-items: center; justify-content: space-between; font-size: 11px; margin-bottom: 2px;">
                                            <span class="sc-mono">{{ $cat['pct'] }}%</span>
                                        </div>
                                        <div class="sc-progress-bar-bg">
                                            <div class="sc-progress-bar-fill {{ $cat['pct'] < 10 ? 'fill-danger' : ($cat['pct'] < 30 ? 'fill-warning' : 'fill-success') }}" style="width: {{ min(100, $cat['pct']) }}%;"></div>
                                        </div>
                                    </td>
                                    <td class="sc-mono" style="color: var(--sc-text-muted);">{{ $cat['sisa'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    <!-- Content: 5. Perencanaan Selesai Bulan Ini -->
    @elseif($key === 'perencanaan_selesai')
        @if(!empty($data['items']))
            <div>
                <div class="sc-section-title">Daftar Event / Aktivitas Bulan Ini</div>
                <div class="sc-table-wrapper">
                    <table class="sc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Nama Aktivitas / Kegiatan</th>
                                <th>Project Induk</th>
                                <th>Unit</th>
                                <th>PIC</th>
                                <th>Frekuensi</th>
                                <th>Jadwal Pelaksanaan</th>
                                <th>Status Perencanaan</th>
                                <th class="table-action-heading" style="width: 5rem; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['items'] as $ev)
                                <tr class="{{ !empty($ev['url']) ? 'sc-row-clickable' : '' }}"
                                    @if(!empty($ev['url']))
                                        x-on:click="window.open('{{ $ev['url'] }}', '_blank')"
                                        title="Buka detail kegiatan"
                                    @endif
                                >
                                    <td class="table-readable-text" style="font-weight: 600;">
                                        @if(!empty($ev['url']))
                                            <a href="{{ $ev['url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $ev['nama'] }}
                                            </a>
                                        @else
                                            {{ $ev['nama'] }}
                                        @endif
                                        @if(!empty($ev['sub_kegiatan']))
                                            <div style="font-size: 11px; font-weight: 400; color: var(--sc-text-muted);">{{ $ev['sub_kegiatan'] }}</div>
                                        @endif
                                    </td>
                                    <td class="table-readable-text">
                                        @if(!empty($ev['proker_url']))
                                            <a href="{{ $ev['proker_url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $ev['proker'] }}
                                            </a>
                                        @else
                                            {{ $ev['proker'] }}
                                        @endif
                                    </td>
                                    <td class="table-readable-text">
                                        @if(!empty($ev['unit_url']))
                                            <a href="{{ $ev['unit_url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $ev['unit'] }}
                                            </a>
                                        @else
                                            {{ $ev['unit'] }}
                                        @endif
                                    </td>
                                    <td class="table-readable-text" style="font-size: 12px; color: var(--sc-text-muted);">{{ $ev['pic'] ?? '-' }}</td>
                                    <td>
                                        <span class="sc-badge sc-badge-gray" style="font-size: 11px; padding: 2px 8px;">
                                            {{ $ev['frekuensi'] ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="sc-badge sc-badge-{{ $ev['tanggal_color'] ?? 'gray' }}" title="{{ $ev['tanggal_tooltip'] ?? '' }}" style="font-size: 11px; cursor: help;">
                                            {{ $ev['tanggal'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="sc-badge sc-badge-{{ $ev['status_color'] }}">
                                            {{ $ev['status_label'] }}
                                        </span>
                                    </td>
                                    <td class="table-action-cell" style="text-align: center;" x-on:click.stop>
                                        @if(!empty($ev['url']))
                                            <x-table-row-actions><a href="{{ $ev['url'] }}" target="_blank" class="sc-btn-action" title="Buka kegiatan di tab baru">
                                                <span>Buka</span>
                                                <span>↗</span>
                                            </a></x-table-row-actions>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div style="text-align: center; padding: 24px; color: var(--sc-text-muted); background: var(--sc-card-bg); border-radius: 8px; border: 1px solid var(--sc-border);">
                📅 Tidak ada jadwal event pada bulan ini.
            </div>
        @endif

    <!-- Content: 6. Realisasi Pelaporan LPJ -->
    @elseif($key === 'budget_pelaporan')
        @if(!empty($data['monthly']))
            <div>
                <div class="sc-section-title">Realisasi Pelaporan LPJ per Bulan (Tahun Ajaran Aktif)</div>
                <div class="sc-table-wrapper">
                    <table class="sc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Bulan</th>
                                <th>Perencanaan</th>
                                <th>Pencairan (Persiapan)</th>
                                <th>Realisasi LPJ</th>
                                <th style="width: 18%;">% Realisasi (Rencana)</th>
                                <th style="width: 18%;">% Kepatuhan (Cair)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['monthly'] as $m)
                                <tr style="{{ $m['is_current'] ? 'background-color: var(--sc-primary-bg); font-weight: 600;' : '' }}">
                                    <td>
                                        {{ $m['name'] }}
                                        @if($m['is_current'])
                                            <span class="sc-badge sc-badge-primary" style="font-size: 10px; padding: 1px 6px; margin-left: 4px;">Bulan Ini</span>
                                        @endif
                                    </td>
                                    <td class="sc-mono">{{ $m['perencanaan'] }}</td>
                                    <td class="sc-mono" style="color: var(--sc-primary-text);">{{ $m['persiapan'] ?? 'Rp 0' }}</td>
                                    <td class="sc-mono" style="color: var(--sc-success-text); font-weight: 700;">{{ $m['pelaporan'] }}</td>
                                    <td>
                                        <div style="display: flex; align-items: center; justify-content: space-between; font-size: 11px; margin-bottom: 2px;">
                                            <span class="sc-mono">{{ $m['pct_rencana'] ?? 0 }}%</span>
                                        </div>
                                        <div class="sc-progress-bar-bg">
                                            <div class="sc-progress-bar-fill {{ ($m['pct_rencana'] ?? 0) < 10 ? 'fill-danger' : (($m['pct_rencana'] ?? 0) < 30 ? 'fill-warning' : 'fill-success') }}" style="width: {{ min(100, $m['pct_rencana'] ?? 0) }}%;"></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; justify-content: space-between; font-size: 11px; margin-bottom: 2px;">
                                            <span class="sc-mono">{{ $m['pct_cair'] ?? 0 }}%</span>
                                        </div>
                                        <div class="sc-progress-bar-bg">
                                            <div class="sc-progress-bar-fill {{ ($m['pct_cair'] ?? 0) < 40 ? 'fill-danger' : (($m['pct_cair'] ?? 0) < 70 ? 'fill-warning' : 'fill-success') }}" style="width: {{ min(100, $m['pct_cair'] ?? 0) }}%;"></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    <!-- Content: 7. Capaian Outcome -->
    @elseif($key === 'capaian_outcome')
        @if(!empty($data['items']))
            <div>
                <div class="sc-section-title">Capaian Indikator Outcome per Program Kerja</div>
                <div class="sc-table-wrapper">
                    <table class="sc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Program Kerja</th>
                                <th>Unit</th>
                                <th>Jumlah Indikator</th>
                                <th style="width: 30%;">% Capaian Outcome</th>
                                <th class="table-action-heading" style="width: 5rem; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['items'] as $proker)
                                <tr class="{{ !empty($proker['url']) ? 'sc-row-clickable' : '' }}"
                                    @if(!empty($proker['url']))
                                        x-on:click="window.open('{{ $proker['url'] }}', '_blank')"
                                        title="Buka program kerja"
                                    @endif
                                >
                                    <td class="table-readable-text" style="font-weight: 600;">
                                        @if(!empty($proker['url']))
                                            <a href="{{ $proker['url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $proker['nama'] }}
                                            </a>
                                        @else
                                            {{ $proker['nama'] }}
                                        @endif
                                    </td>
                                    <td class="table-readable-text">
                                        @if(!empty($proker['unit_url']))
                                            <a href="{{ $proker['unit_url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $proker['unit'] }}
                                            </a>
                                        @else
                                            {{ $proker['unit'] }}
                                        @endif
                                    </td>
                                    <td class="sc-mono" style="text-align: center;">{{ $proker['indikator_count'] }}</td>
                                    <td>
                                        <div style="display: flex; align-items: center; justify-content: space-between; font-size: 11px; margin-bottom: 2px;">
                                            <span class="sc-mono" style="font-weight: 700;">{{ $proker['pct'] }}%</span>
                                        </div>
                                        <div class="sc-progress-bar-bg">
                                            <div class="sc-progress-bar-fill fill-{{ $proker['color'] }}" style="width: {{ min(100, $proker['pct']) }}%;"></div>
                                        </div>
                                    </td>
                                    <td class="table-action-cell" style="text-align: center;" x-on:click.stop>
                                        @if(!empty($proker['url']))
                                            <x-table-row-actions><a href="{{ $proker['url'] }}" target="_blank" class="sc-btn-action" title="Buka program kerja di tab baru">
                                                <span>Buka</span>
                                                <span>↗</span>
                                            </a></x-table-row-actions>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div style="text-align: center; padding: 24px; color: var(--sc-text-muted); background: var(--sc-card-bg); border-radius: 8px; border: 1px solid var(--sc-border);">
                🎯 Belum ada indikator outcome yang diinputkan pada program kerja.
            </div>
        @endif

    <!-- Content: 8. Approval Keuangan -->
    @elseif($key === 'approval_keuangan')
        @if(!empty($data['pencairan']))
            <div>
                <div class="sc-section-title">Antrean Pengajuan Pencairan Anggaran</div>
                <div class="sc-table-wrapper">
                    <table class="sc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Nama Kegiatan</th>
                                <th>Project Induk</th>
                                <th>Unit</th>
                                <th>Frekuensi</th>
                                <th>Jadwal Pelaksanaan</th>
                                <th>Nominal Dicairkan</th>
                                <th>Tanggal Pengajuan</th>
                                <th class="table-action-heading" style="width: 5rem; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['pencairan'] as $item)
                                <tr class="{{ !empty($item['url']) ? 'sc-row-clickable' : '' }}"
                                    @if(!empty($item['url']))
                                        x-on:click="window.open('{{ $item['url'] }}', '_blank')"
                                        title="Buka pengajuan pencairan"
                                    @endif
                                >
                                    <td class="table-readable-text" style="font-weight: 600;">
                                        @if(!empty($item['url']))
                                            <a href="{{ $item['url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $item['nama'] }}
                                            </a>
                                        @else
                                            {{ $item['nama'] }}
                                        @endif
                                    </td>
                                    <td class="table-readable-text">
                                        @if(!empty($item['proker_url']))
                                            <a href="{{ $item['proker_url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $item['proker'] }}
                                            </a>
                                        @else
                                            {{ $item['proker'] }}
                                        @endif
                                    </td>
                                    <td class="table-readable-text">
                                        @if(!empty($item['unit_url']))
                                            <a href="{{ $item['unit_url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $item['unit'] }}
                                            </a>
                                        @else
                                            {{ $item['unit'] }}
                                        @endif
                                    </td>
                                    <td>
                                        <span class="sc-badge sc-badge-gray" style="font-size: 11px; padding: 2px 8px;">
                                            {{ $item['frekuensi'] ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="sc-badge sc-badge-{{ $item['jadwal_color'] ?? 'gray' }}" title="{{ $item['jadwal_tooltip'] ?? '' }}" style="font-size: 11px; cursor: help;">
                                            {{ $item['jadwal'] }}
                                        </span>
                                    </td>
                                    <td class="sc-mono" style="font-weight: 700; color: var(--sc-primary-text);">{{ $item['nominal'] }}</td>
                                    <td class="sc-mono" style="color: var(--sc-text-muted);">{{ $item['tanggal'] }}</td>
                                    <td class="table-action-cell" style="text-align: center;" x-on:click.stop>
                                        @if(!empty($item['url']))
                                            <x-table-row-actions><a href="{{ $item['url'] }}" target="_blank" class="sc-btn-action" title="Buka pengajuan pencairan">
                                                <span>Buka</span>
                                                <span>↗</span>
                                            </a></x-table-row-actions>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(!empty($data['honor']))
            <div style="margin-top: 10px;">
                <div class="sc-section-title">Antrean Pengajuan Honorarium Kegiatan</div>
                <div class="sc-table-wrapper">
                    <table class="sc-table table-readable-headings">
                        <thead>
                            <tr>
                                <th>Nama Pengajar / Pelatih</th>
                                <th>Project Induk</th>
                                <th>Unit</th>
                                <th>Bulan</th>
                                <th>Total Honor</th>
                                <th class="table-action-heading" style="width: 5rem; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['honor'] as $item)
                                <tr class="{{ !empty($item['url']) ? 'sc-row-clickable' : '' }}"
                                    @if(!empty($item['url']))
                                        x-on:click="window.open('{{ $item['url'] }}', '_blank')"
                                        title="Buka pengajuan honor"
                                    @endif
                                >
                                    <td class="table-readable-text" style="font-weight: 600;">
                                        @if(!empty($item['url']))
                                            <a href="{{ $item['url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $item['nama'] }}
                                            </a>
                                        @else
                                            {{ $item['nama'] }}
                                        @endif
                                    </td>
                                    <td class="table-readable-text">{{ $item['proker'] }}</td>
                                    <td class="table-readable-text">
                                        @if(!empty($item['unit_url']))
                                            <a href="{{ $item['unit_url'] }}" target="_blank" class="sc-table-link" x-on:click.stop>
                                                {{ $item['unit'] }}
                                            </a>
                                        @else
                                            {{ $item['unit'] }}
                                        @endif
                                    </td>
                                    <td>{{ $item['bulan'] }}</td>
                                    <td class="sc-mono" style="font-weight: 700; color: var(--sc-warning-text);">{{ $item['nominal'] }}</td>
                                    <td class="table-action-cell" style="text-align: center;" x-on:click.stop>
                                        @if(!empty($item['url']))
                                            <x-table-row-actions><a href="{{ $item['url'] }}" target="_blank" class="sc-btn-action" title="Buka pengajuan honor">
                                                <span>Buka</span>
                                                <span>↗</span>
                                            </a></x-table-row-actions>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(empty($data['pencairan']) && empty($data['honor']))
            <div style="text-align: center; padding: 24px; color: var(--sc-text-muted); background: var(--sc-card-bg); border-radius: 8px; border: 1px solid var(--sc-border);">
                ✨ Tidak ada antrean pengajuan pencairan atau honor yang menunggu approval finance.
            </div>
        @endif
    @endif

    <!-- Footer Action -->
    @if($ctaUrl || $secondaryCtaUrl)
        <div class="sc-footer-actions">
            @if($secondaryCtaUrl)
                <a href="{{ $secondaryCtaUrl }}" target="_blank" rel="noopener" class="sc-cta-button sc-cta-button-secondary">
                    <span>{{ $secondaryCtaLabel }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>
            @endif
            @if($ctaUrl)
                <a href="{{ $ctaUrl }}" target="_blank" rel="noopener" class="sc-cta-button">
                    <span>{{ $ctaLabel }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>
            @endif
        </div>
    @endif
</div>

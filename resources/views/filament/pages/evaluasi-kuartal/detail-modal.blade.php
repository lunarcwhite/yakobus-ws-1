@php
    $pillar = $data['pillar'] ?? 'proposal';
    $source = $data['source_info'] ?? [];
    $stats = $data['stats'] ?? [];
    $tabs = $data['filter_tabs'] ?? [];
    $activeFilter = $data['active_filter'] ?? 'all';
    $items = $data['items'] ?? [];
@endphp

<div class="eval-modal-root" x-data="{ currentTab: '{{ $activeFilter }}' }">
    <style>
        .eval-modal-root {
            --em-bg: #ffffff;
            --em-card-bg: #f8fafc;
            --em-border: #e2e8f0;
            --em-text: #1e293b;
            --em-text-muted: #64748b;
            --em-primary: #1e40af;
            --em-primary-bg: #eff6ff;
            --em-success: #166534;
            --em-success-bg: #dcfce7;
            --em-warning: #854d0e;
            --em-warning-bg: #fef9c3;
            --em-danger: #991b1b;
            --em-danger-bg: #fee2e2;
            --em-info: #075985;
            --em-info-bg: #e0f2fe;

            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            color: var(--em-text);
            font-family: inherit;
        }

        .dark .eval-modal-root {
            --em-bg: #0f172a;
            --em-card-bg: #1e293b;
            --em-border: #334155;
            --em-text: #f8fafc;
            --em-text-muted: #94a3b8;
            --em-primary: #60a5fa;
            --em-primary-bg: rgba(37, 99, 235, 0.15);
            --em-success: #86efac;
            --em-success-bg: rgba(22, 163, 74, 0.2);
            --em-warning: #fde047;
            --em-warning-bg: rgba(217, 119, 6, 0.2);
            --em-danger: #fca5a5;
            --em-danger-bg: rgba(220, 38, 38, 0.2);
            --em-info: #7dd3fc;
            --em-info-bg: rgba(3, 105, 161, 0.2);
        }

        /* 1. Audit Source Banner */
        .eval-audit-banner {
            background-color: var(--em-primary-bg);
            border: 1px solid var(--em-border);
            border-left: 4px solid var(--em-primary);
            border-radius: 0.75rem;
            padding: 1rem 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }

        .eval-audit-banner-head {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--em-primary);
        }

        .eval-audit-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 0.75rem;
            font-size: 0.8rem;
        }

        .eval-audit-meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
        }

        .eval-audit-meta-label {
            font-weight: 600;
            color: var(--em-text-muted);
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.05em;
        }

        .eval-audit-meta-val {
            font-family: monospace;
            background: rgba(0, 0, 0, 0.04);
            padding: 0.2rem 0.4rem;
            border-radius: 0.35rem;
            color: var(--em-text);
            word-break: break-all;
        }
        .dark .eval-audit-meta-val {
            background: rgba(255, 255, 255, 0.08);
        }

        .eval-audit-formula {
            font-size: 0.8rem;
            background: rgba(0, 0, 0, 0.03);
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            border-left: 3px solid #64748b;
            color: var(--em-text);
            line-height: 1.4;
        }
        .dark .eval-audit-formula {
            background: rgba(255, 255, 255, 0.05);
        }

        /* 2. Mini KPI Stats in Modal */
        .eval-modal-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 0.75rem;
        }

        .eval-modal-stat-card {
            background-color: var(--em-card-bg);
            border: 1px solid var(--em-border);
            border-radius: 0.65rem;
            padding: 0.75rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .eval-modal-stat-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--em-text-muted);
        }

        .eval-modal-stat-val {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--em-text);
        }

        /* 3. Filter Tabs */
        .eval-modal-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            border-bottom: 1px solid var(--em-border);
            padding-bottom: 0.75rem;
        }

        .eval-tab-btn {
            background-color: var(--em-card-bg);
            border: 1px solid var(--em-border);
            color: var(--em-text-muted);
            padding: 0.35rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
        }

        .eval-tab-btn:hover {
            border-color: var(--em-primary);
            color: var(--em-primary);
        }

        .eval-tab-btn.active {
            background-color: var(--em-primary);
            border-color: var(--em-primary);
            color: #ffffff;
        }

        /* 4. Audit Table */
        .eval-modal-table-wrap {
            max-height: 480px;
            overflow-y: auto;
            border: 1px solid var(--em-border);
            border-radius: 0.75rem;
            background-color: var(--em-bg);
        }

        .eval-detail-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
            text-align: left;
            counter-reset: rowNumber;
        }

        .eval-detail-table tbody tr {
            counter-increment: rowNumber;
        }

        .eval-detail-table tbody tr td.row-num::before {
            content: counter(rowNumber);
        }

        .eval-detail-table th {
            position: sticky;
            top: 0;
            z-index: 10;
            background-color: var(--em-card-bg);
            border-bottom: 1px solid var(--em-border);
            padding: 0.65rem 0.85rem;
            font-weight: 700;
            color: var(--em-text);
        }

        .eval-detail-table td {
            padding: 0.65rem 0.85rem;
            border-bottom: 1px solid var(--em-border);
            vertical-align: top;
        }

        .eval-detail-table tr:hover td {
            background-color: rgba(0, 0, 0, 0.02);
        }
        .dark .eval-detail-table tr:hover td {
            background-color: rgba(255, 255, 255, 0.03);
        }

        .badge-status {
            display: inline-block;
            padding: 0.2rem 0.55rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .badge-status.badge-success { background: var(--em-success-bg); color: var(--em-success); }
        .badge-status.badge-warning { background: var(--em-warning-bg); color: var(--em-warning); }
        .badge-status.badge-danger { background: var(--em-danger-bg); color: var(--em-danger); }
        .badge-status.badge-info { background: var(--em-info-bg); color: var(--em-info); }
        .badge-status.badge-muted { background: rgba(100, 116, 139, 0.15); color: #64748b; }

        .text-success { color: #16a34a; }
        .text-warning { color: #d97706; }
        .text-danger { color: #dc2626; }
        .text-muted { color: #64748b; }
        .dark .text-success { color: #4ade80; }
        .dark .text-warning { color: #fbbf24; }
        .dark .text-danger { color: #f87171; }
        .dark .text-muted { color: #94a3b8; }

        .audit-reason-box {
            font-size: 0.75rem;
            color: var(--em-text-muted);
            line-height: 1.35;
            margin-top: 0.2rem;
        }

        .item-title {
            font-weight: 700;
            color: var(--em-text);
        }

        .item-sub {
            font-size: 0.72rem;
            color: var(--em-text-muted);
        }

        .eval-empty-state {
            padding: 2.5rem 1rem;
            text-align: center;
            color: var(--em-text-muted);
            font-size: 0.85rem;
        }
    </style>

    <!-- 1. AUDIT SOURCE BANNER (Darimana data berasal & kenapa muncul) -->
    <div class="eval-audit-banner">
        <div class="eval-audit-banner-head">
            <span>🔍 Transparansi & Akuntabilitas Sumber Data</span>
        </div>
        <div class="eval-audit-meta-grid">
            <div class="eval-audit-meta-item">
                <span class="eval-audit-meta-label">Tabel Database Acuan:</span>
                <span class="eval-audit-meta-val">{{ $source['tabel'] ?? '-' }}</span>
            </div>
            <div class="eval-audit-meta-item">
                <span class="eval-audit-meta-label">Kolom / Field Verifikasi:</span>
                <span class="eval-audit-meta-val">{{ $source['kolom'] ?? '-' }}</span>
            </div>
        </div>
        <div class="eval-audit-formula">
            <strong>Logika & Alasan Klasifikasi:</strong><br>
            {{ $source['rumus'] ?? '-' }}
        </div>
    </div>

    <!-- 2. MINI STATS OVERVIEW -->
    <div class="eval-modal-stats">
        @foreach($stats as $lbl => $val)
            <div class="eval-modal-stat-card">
                <span class="eval-modal-stat-label">{{ $lbl }}</span>
                <span class="eval-modal-stat-val">{{ is_numeric($val) ? number_format($val) : $val }}</span>
            </div>
        @endforeach
    </div>

    <!-- 3. FILTER TABS -->
    @if(count($tabs) > 1)
        <div class="eval-modal-tabs">
            @foreach($tabs as $tabKey => $tabLabel)
                <button type="button"
                        class="eval-tab-btn"
                        :class="{ 'active': currentTab === '{{ $tabKey }}' }"
                        x-on:click="currentTab = '{{ $tabKey }}'">
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>
    @endif

    <!-- 4. AUDIT DETAIL TABLE -->
    <div class="eval-modal-table-wrap">
        <table class="eval-detail-table">
            <thead>
                <tr>
                    <th style="width: 2.75rem; text-align: center;">No</th>
                    @if($pillar === 'proposal')
                        <th>Nama Kegiatan & Project</th>
                        <th style="width: 5.5rem;">Unit</th>
                        <th style="width: 7rem;">Tgl Event</th>
                        <th style="width: 8rem; text-align: right;">Pagu Anggaran</th>
                        <th style="width: 9rem;">Tgl Submit Proposal</th>
                        <th style="width: 8rem; text-align: center;">Status Selisih</th>
                        <th style="width: 11rem;">Status Kepatuhan</th>
                    @elseif($pillar === 'budget')
                        <th>Nama Kegiatan & Project</th>
                        <th style="width: 5.5rem;">Unit</th>
                        <th style="width: 8rem; text-align: right;">Pagu Desain</th>
                        <th style="width: 8.5rem; text-align: right;">Pagu Perencanaan</th>
                        <th style="width: 8rem; text-align: right;">Selisih</th>
                        <th style="width: 10rem;">Status Perubahan</th>
                    @elseif($pillar === 'output')
                        <th>Indikator / Output / Target</th>
                        <th>Nama Kegiatan &amp; Project</th>
                        <th style="width: 6rem;">Unit</th>
                        <th style="width: 11rem;">Realisasi / Dokumen</th>
                        <th style="width: 11rem;">Status Kepatuhan</th>
                    @elseif($pillar === 'linimasa')
                        <th>Task Checklist Linimasa</th>
                        <th>Event Pelaksanaan</th>
                        <th style="width: 6rem;">Unit</th>
                        <th style="width: 7.5rem;">Target Selesai</th>
                        <th style="width: 7.5rem;">Aktual Selesai</th>
                        <th style="width: 11rem;">Status Linimasa</th>
                    @elseif($pillar === 'lpj')
                        <th>Nama Kegiatan Selesai</th>
                        <th style="width: 6rem;">Unit</th>
                        <th style="width: 7.5rem;">Event Selesai</th>
                        <th style="width: 7.5rem;">Tenggat H+30</th>
                        <th style="width: 7.5rem;">Tgl Submit LPJ</th>
                        <th style="width: 11rem;">Status Kepatuhan</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr x-show="currentTab === 'all' || 
                                currentTab === '{{ $item['type'] ?? '' }}' || 
                                (currentTab === 'submitted' && {{ !empty($item['is_submitted']) ? 'true' : 'false' }}) ||
                                (currentTab === 'budgeted' && {{ !empty($item['is_budgeted']) ? 'true' : 'false' }})">
                        <td class="row-num" style="text-align: center; color: var(--em-text-muted);"></td>

                        @if($pillar === 'proposal')
                            <td>
                                <div class="item-title">{{ $item['nama_kegiatan'] }}</div>
                                <div class="item-sub">{{ $item['nama_proker'] }}</div>
                                <div class="audit-reason-box">💡 {{ $item['audit_reason'] }}</div>
                            </td>
                            <td><span class="badge-status badge-muted">{{ $item['unit'] }}</span></td>
                            <td>{{ $item['tgl_event'] }}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 600;">
                                {{ $item['pagu_info'] ?? '-' }}
                            </td>
                            <td>{{ $item['tgl_submit'] }}</td>
                            <td style="text-align: center; font-weight: 700;">
                                <span class="{{ ($item['type'] === 'unsubmitted_budget' || $item['type'] === 'after_event') ? 'text-danger' : ($item['type'] === 'less_than_2_weeks' ? 'text-warning' : ($item['type'] === 'more_than_2_weeks' ? 'text-success' : 'text-muted')) }}">
                                    {{ $item['diff_text'] }}
                                </span>
                            </td>
                            <td>
                                <span class="badge-status badge-{{ $item['status_color'] }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>

                        @elseif($pillar === 'budget')
                            <td>
                                <div class="item-title">{{ $item['nama_kegiatan'] }}</div>
                                <div class="item-sub">{{ $item['nama_proker'] }}</div>
                                <div class="audit-reason-box">💡 {{ $item['audit_reason'] }}</div>
                            </td>
                            <td><span class="badge-status badge-muted">{{ $item['unit'] }}</span></td>
                            <td style="text-align: right; font-family: monospace;">{{ $item['anggaran_desain'] }}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 700;">{{ $item['anggaran_perencanaan'] }}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 700;">
                                <span class="{{ str_starts_with($item['selisih_nominal'], '+') && $item['selisih_nominal'] !== '+Rp 0' ? 'text-danger' : '' }}">
                                    {{ $item['selisih_nominal'] }} ({{ $item['selisih_pct'] }})
                                </span>
                            </td>
                            <td>
                                <span class="badge-status badge-{{ $item['status_color'] }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>

                        @elseif($pillar === 'output')
                            <td>
                                <div class="item-title">{{ $item['nama_item'] }}</div>
                                <div class="item-sub">{{ $item['target_info'] }}</div>
                                <div class="audit-reason-box">💡 {{ $item['audit_reason'] }}</div>
                            </td>
                            <td>
                                <div class="item-title">{{ $item['nama_kegiatan'] }}</div>
                                <div class="item-sub">{{ $item['nama_proker'] }}</div>
                            </td>
                            <td><span class="badge-status badge-muted">{{ $item['unit'] }}</span></td>
                            <td>
                                <div style="font-weight: 600; font-family: monospace; font-size: 0.75rem;">
                                    {{ $item['realisasi_info'] }}
                                </div>
                            </td>
                            <td>
                                <span class="badge-status badge-{{ $item['status_color'] }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>

                        @elseif($pillar === 'linimasa')
                            <td>
                                <div class="item-title">{{ $item['task_name'] }}</div>
                                <div class="audit-reason-box">💡 {{ $item['audit_reason'] }}</div>
                            </td>
                            <td>{{ $item['nama_kegiatan'] }}</td>
                            <td><span class="badge-status badge-muted">{{ $item['unit'] }}</span></td>
                            <td>{{ $item['target_date'] }}</td>
                            <td>{{ $item['actual_date'] }}</td>
                            <td>
                                <span class="badge-status badge-{{ $item['status_color'] }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>

                        @elseif($pillar === 'lpj')
                            <td>
                                <div class="item-title">{{ $item['nama_kegiatan'] }}</div>
                                <div class="audit-reason-box">💡 {{ $item['audit_reason'] }}</div>
                            </td>
                            <td><span class="badge-status badge-muted">{{ $item['unit'] }}</span></td>
                            <td>{{ $item['tgl_selesai'] }}</td>
                            <td>{{ $item['tgl_deadline'] }}</td>
                            <td>{{ $item['tgl_submit'] }}</td>
                            <td>
                                <span class="badge-status badge-{{ $item['status_color'] }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="eval-empty-state">
                            Tidak ada data rekaman pada periode ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

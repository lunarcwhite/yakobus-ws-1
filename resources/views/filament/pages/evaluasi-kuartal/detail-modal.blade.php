@php
    $pillar = $data['pillar'] ?? 'proposal';
    $source = $data['source_info'] ?? [];
    $stats = $data['stats'] ?? [];
    $tabs = $data['filter_tabs'] ?? [];
    $activeFilter = $data['active_filter'] ?? 'all';
    $items = $data['items'] ?? [];
@endphp

<div class="eval-modal-root" x-data="{ currentTab: '{{ $activeFilter }}', lpjFilter: 'all' }">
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
            --em-budget-increase-text: #b45309;
            --em-budget-increase-bg: #fff7ed;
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
            --em-budget-increase-text: #fbbf24;
            --em-budget-increase-bg: rgba(217, 119, 6, 0.2);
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

        .eval-output-notice {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background-color: var(--em-info-bg);
            border: 1px solid var(--em-border);
            border-left: 4px solid var(--em-info);
            border-radius: 0.5rem;
            padding: 0.65rem 0.85rem;
            font-size: 0.8rem;
            color: var(--em-text);
            line-height: 1.4;
        }
        .eval-output-notice .notice-icon {
            font-size: 1rem;
            flex-shrink: 0;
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

        .eval-row-clickable {
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .eval-row-clickable:hover td {
            background-color: rgba(37, 99, 235, 0.06) !important;
        }

        .dark .eval-row-clickable:hover td {
            background-color: rgba(96, 165, 250, 0.1) !important;
        }

        .eval-link {
            color: var(--em-primary);
            text-decoration: none;
            transition: color 0.15s ease, text-decoration 0.15s ease;
        }

        .eval-link:hover {
            text-decoration: underline;
        }

        .eval-btn-action {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 9px;
            border-radius: 6px;
            font-size: 0.72rem;
            font-weight: 700;
            background-color: var(--em-primary-bg);
            color: var(--em-primary);
            border: 1px solid rgba(37, 99, 235, 0.25);
            text-decoration: none;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .eval-btn-action:hover {
            background-color: var(--em-primary);
            color: #ffffff;
            border-color: var(--em-primary);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .dark .eval-btn-action {
            background-color: rgba(37, 99, 235, 0.2);
            color: #93c5fd;
            border-color: rgba(96, 165, 250, 0.3);
        }

        .dark .eval-btn-action:hover {
            background-color: #3b82f6;
            color: #ffffff;
            border-color: #3b82f6;
        }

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

        .eval-lpj-filter-card {
            background-color: var(--em-card-bg);
            border: 1px solid var(--em-border);
            border-radius: 8px;
            padding: 0.6rem 0.85rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .eval-lpj-filter-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            width: 100%;
            flex-wrap: wrap;
        }

        .eval-lpj-filter-title {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--em-text);
        }

        .eval-lpj-toggle-group {
            display: inline-flex;
            background-color: var(--em-bg);
            border: 1px solid var(--em-border);
            border-radius: 8px;
            padding: 2px;
            gap: 2px;
        }

        .eval-lpj-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--em-text-muted);
            background: transparent;
            border: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .eval-lpj-btn:hover {
            color: var(--em-text);
            background-color: rgba(0, 0, 0, 0.04);
        }

        .dark .eval-lpj-btn:hover {
            background-color: rgba(255, 255, 255, 0.06);
        }

        .eval-lpj-btn.active {
            background-color: var(--em-primary);
            color: #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
        }

        .eval-lpj-btn.btn-submitted.active {
            background-color: #16a34a;
            color: #ffffff;
        }

        .eval-lpj-btn.btn-unsubmitted.active {
            background-color: #d97706;
            color: #ffffff;
        }

        .eval-lpj-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.1rem 0.45rem;
            border-radius: 9999px;
            font-size: 0.65rem;
            font-weight: 700;
            background-color: rgba(0, 0, 0, 0.07);
            color: inherit;
        }

        .dark .eval-lpj-badge {
            background-color: rgba(255, 255, 255, 0.12);
        }

        .eval-lpj-btn.active .eval-lpj-badge {
            background-color: rgba(255, 255, 255, 0.28);
            color: #ffffff;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-dot.dot-success { background-color: #22c55e; }
        .status-dot.dot-warning { background-color: #f59e0b; }
        .eval-modal-root .budget-increase-warning { color: var(--em-budget-increase-text); }
        .eval-modal-root .budget-increase-badge {
            color: var(--em-budget-increase-text);
            background-color: var(--em-budget-increase-bg);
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

    @if($pillar === 'output')
        <div class="eval-output-notice">
            <span class="notice-icon">ℹ️</span>
            <span><strong>Transparansi Sumber:</strong> Audit pilar capaian output ini secara khusus bersumber dari event/frekuensi yang telah menyelesaikan &amp; berstatus <strong>Submit Pelaksanaan</strong>.</span>
        </div>
    @endif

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

    <!-- 3.1 TOGGLE FILTER STATUS LPJ -->
    <div class="eval-lpj-filter-card">
        <div class="eval-lpj-filter-header">
            <div class="eval-lpj-filter-title">
                <svg style="width: 15px; height: 15px; color: var(--em-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span>Filter Status Penyerahan LPJ:</span>
            </div>
            <div class="eval-lpj-toggle-group">
                <button type="button"
                        class="eval-lpj-btn"
                        :class="{ 'active': lpjFilter === 'all' }"
                        x-on:click="lpjFilter = 'all'">
                    <span>Semua Data</span>
                </button>
                <button type="button"
                        class="eval-lpj-btn btn-submitted"
                        :class="{ 'active': lpjFilter === 'submitted' }"
                        x-on:click="lpjFilter = 'submitted'">
                    <span class="status-dot dot-success"></span>
                    <span>Sudah Submit LPJ</span>
                </button>
                <button type="button"
                        class="eval-lpj-btn btn-unsubmitted"
                        :class="{ 'active': lpjFilter === 'unsubmitted' }"
                        x-on:click="lpjFilter = 'unsubmitted'">
                    <span class="status-dot dot-warning"></span>
                    <span>Belum Submit LPJ</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 4. AUDIT DETAIL TABLE -->
    <div class="eval-modal-table-wrap">
        <table class="eval-detail-table table-readable-headings">
            <thead>
                <tr>
                    <th style="width: 2.75rem; text-align: center;">No</th>
                    @if($pillar === 'proposal')
                        <th>Nama Kegiatan & Project</th>
                        <th style="width: 5.5rem;">Unit</th>
                        <th style="width: 8.5rem;">PIC Event</th>
                        <th style="width: 7rem;">Tgl Event</th>
                        <th style="width: 8rem; text-align: right;">Pagu Anggaran</th>
                        <th style="width: 9rem;">Tgl Submit Proposal</th>
                        <th style="width: 8rem; text-align: center;">Status Selisih</th>
                        <th style="width: 11rem;">Status Kepatuhan</th>
                        <th class="table-action-heading" style="width: 6rem; text-align: center;">Aksi</th>
                    @elseif($pillar === 'budget')
                        <th>Nama Kegiatan & Project</th>
                        <th style="width: 5.5rem;">Unit</th>
                        <th style="width: 8.5rem;">PIC Event</th>
                        <th class="table-readable-measure" style="width: 8rem; text-align: right;">Pagu Desain</th>
                        <th class="table-readable-measure" style="width: 8.5rem; text-align: right;">Pagu Perencanaan</th>
                        <th class="table-readable-measure" style="width: 8rem; text-align: right;">Selisih</th>
                        <th style="width: 10rem;">Status Perubahan</th>
                        <th class="table-action-heading" style="width: 6rem; text-align: center;">Aksi</th>
                    @elseif($pillar === 'output')
                        <th>Indikator / Output / Target</th>
                        <th>Nama Kegiatan &amp; Project</th>
                        <th style="width: 6rem;">Unit</th>
                        <th style="width: 8.5rem;">PIC Event</th>
                        <th style="width: 11rem;">Realisasi / Dokumen</th>
                        <th style="width: 11rem;">Status Kepatuhan</th>
                        <th class="table-action-heading" style="width: 6rem; text-align: center;">Aksi</th>
                    @elseif($pillar === 'linimasa')
                        <th>Task Checklist Linimasa</th>
                        <th>Event Pelaksanaan</th>
                        <th style="width: 6rem;">Unit</th>
                        <th style="width: 8.5rem;">PIC Event</th>
                        <th style="width: 7.5rem;">Target Selesai</th>
                        <th style="width: 7.5rem;">Aktual Selesai</th>
                        <th style="width: 11rem;">Status Linimasa</th>
                        <th class="table-action-heading" style="width: 6rem; text-align: center;">Aksi</th>
                    @elseif($pillar === 'lpj')
                        <th>Nama Kegiatan Selesai</th>
                        <th style="width: 6rem;">Unit</th>
                        <th style="width: 8.5rem;">PIC Event</th>
                        <th style="width: 7.5rem;">Event Selesai</th>
                        <th class="table-readable-measure" style="width: 8.5rem; text-align: right;">Dana Dicairkan</th>
                        <th style="width: 7.5rem;">Tenggat H+30</th>
                        <th style="width: 7.5rem;">Tgl Submit LPJ</th>
                        <th style="width: 11rem;">Status Kepatuhan</th>
                        <th class="table-action-heading" style="width: 6rem; text-align: center;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr class="eval-row-clickable"
                        x-show="(currentTab === 'all' || 
                                currentTab === '{{ $item['type'] ?? '' }}' || 
                                (currentTab === 'submitted' && {{ !empty($item['is_submitted']) ? 'true' : 'false' }}) ||
                                (currentTab === 'budgeted' && {{ !empty($item['is_budgeted']) ? 'true' : 'false' }}))
                                && (lpjFilter === 'all' || 
                                    (lpjFilter === 'submitted' && {{ !empty($item['is_lpj_submitted']) ? 'true' : 'false' }}) || 
                                    (lpjFilter === 'unsubmitted' && {{ empty($item['is_lpj_submitted']) ? 'true' : 'false' }}))"
                        x-on:click="if ('{{ $item['url'] ?? '' }}') { window.open('{{ $item['url'] }}', '_blank'); }">
                        <td class="row-num" style="text-align: center; color: var(--em-text-muted);"></td>

                        @if($pillar === 'proposal')
                            <td class="table-readable-text">
                                @if(!empty($item['url']))
                                    <a href="{{ $item['url'] }}" target="_blank" class="eval-link item-title" x-on:click.stop title="Buka detail">
                                        {{ $item['nama_kegiatan'] }} ↗
                                    </a>
                                @else
                                    <div class="item-title">{{ $item['nama_kegiatan'] }}</div>
                                @endif

                                @if(!empty($item['proker_url']))
                                    <div>
                                        <a href="{{ $item['proker_url'] }}" target="_blank" class="item-sub eval-link" style="color: var(--em-text-muted);" x-on:click.stop title="Buka Program Kerja {{ $item['nama_proker'] }}">
                                            {{ $item['nama_proker'] }}
                                        </a>
                                    </div>
                                @else
                                    <div class="item-sub">{{ $item['nama_proker'] }}</div>
                                @endif
                                <div class="audit-reason-box">💡 {{ $item['audit_reason'] }}</div>
                                <div style="margin-top: 4px;">
                                    @if(!empty($item['is_lpj_submitted']))
                                        <span class="badge-status badge-success" style="font-size: 0.68rem;">✓ Sudah Submit LPJ</span>
                                    @else
                                        <span class="badge-status badge-warning" style="font-size: 0.68rem;">⏳ Belum Submit LPJ</span>
                                    @endif
                                </div>
                            </td>
                            <td class="table-readable-text">
                                @if(!empty($item['unit_url']))
                                    <a href="{{ $item['unit_url'] }}" target="_blank" class="badge-status badge-muted eval-link" x-on:click.stop title="Filter Unit {{ $item['unit'] }}">
                                        {{ $item['unit'] }}
                                    </a>
                                @else
                                    <span class="badge-status badge-muted">{{ $item['unit'] }}</span>
                                @endif
                            </td>
                            <td class="table-readable-text">{{ $item['pic_event'] ?? '-' }}</td>
                            <td>{{ $item['tgl_event'] }}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 600;" class="table-readable-measure">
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
                            <td class="table-action-cell" style="text-align: center; vertical-align: middle;">
                                @if(!empty($item['url']))
                                    <x-table-row-actions><a href="{{ $item['url'] }}" target="_blank" class="eval-btn-action" x-on:click.stop title="{{ $item['action_label'] ?? 'Buka Halaman' }}">
                                        <span>{{ $item['action_label'] ?? 'Buka' }}</span>
                                        <svg style="width: 11px; height: 11px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                    </a></x-table-row-actions>
                                @else
                                    <span style="font-size: 0.72rem; color: var(--em-text-muted);">-</span>
                                @endif
                            </td>

                        @elseif($pillar === 'budget')
                            <td class="table-readable-text">
                                @if(!empty($item['url']))
                                    <a href="{{ $item['url'] }}" target="_blank" class="eval-link item-title" x-on:click.stop title="Buka detail">
                                        {{ $item['nama_kegiatan'] }} ↗
                                    </a>
                                @else
                                    <div class="item-title">{{ $item['nama_kegiatan'] }}</div>
                                @endif

                                @if(!empty($item['proker_url']))
                                    <div>
                                        <a href="{{ $item['proker_url'] }}" target="_blank" class="item-sub eval-link" style="color: var(--em-text-muted);" x-on:click.stop title="Buka Program Kerja {{ $item['nama_proker'] }}">
                                            {{ $item['nama_proker'] }}
                                        </a>
                                    </div>
                                @else
                                    <div class="item-sub">{{ $item['nama_proker'] }}</div>
                                @endif
                                <div class="audit-reason-box">💡 {{ $item['audit_reason'] }}</div>
                                <div style="margin-top: 4px;">
                                    @if(!empty($item['is_lpj_submitted']))
                                        <span class="badge-status badge-success" style="font-size: 0.68rem;">✓ Sudah Submit LPJ</span>
                                    @else
                                        <span class="badge-status badge-warning" style="font-size: 0.68rem;">⏳ Belum Submit LPJ</span>
                                    @endif
                                </div>
                            </td>
                            <td class="table-readable-text">
                                @if(!empty($item['unit_url']))
                                    <a href="{{ $item['unit_url'] }}" target="_blank" class="badge-status badge-muted eval-link" x-on:click.stop title="Filter Unit {{ $item['unit'] }}">
                                        {{ $item['unit'] }}
                                    </a>
                                @else
                                    <span class="badge-status badge-muted">{{ $item['unit'] }}</span>
                                @endif
                            </td>
                            <td class="table-readable-text">{{ $item['pic_event'] ?? '-' }}</td>
                            <td style="text-align: right; font-family: monospace;" class="table-readable-measure">{{ $item['anggaran_desain'] }}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 700;" class="table-readable-measure">{{ $item['anggaran_perencanaan'] }}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 700;" class="table-readable-measure">
                                <span class="{{ str_starts_with($item['selisih_nominal'], '+') && $item['selisih_nominal'] !== '+Rp 0' ? 'text-warning budget-increase-warning' : '' }}">
                                    {{ $item['selisih_nominal'] }} ({{ $item['selisih_pct'] }})
                                </span>
                            </td>
                            <td>
                                <span class="badge-status badge-{{ $item['status_color'] }} {{ $item['type'] === 'increased' ? 'budget-increase-badge' : '' }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>
                            <td class="table-action-cell" style="text-align: center; vertical-align: middle;">
                                @if(!empty($item['url']))
                                    <x-table-row-actions><a href="{{ $item['url'] }}" target="_blank" class="eval-btn-action" x-on:click.stop title="{{ $item['action_label'] ?? 'Buka Halaman' }}">
                                        <span>{{ $item['action_label'] ?? 'Buka' }}</span>
                                        <svg style="width: 11px; height: 11px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                    </a></x-table-row-actions>
                                @else
                                    <span style="font-size: 0.72rem; color: var(--em-text-muted);">-</span>
                                @endif
                            </td>

                        @elseif($pillar === 'output')
                            <td class="table-readable-text">
                                @if(!empty($item['url']))
                                    <a href="{{ $item['url'] }}" target="_blank" class="eval-link item-title" x-on:click.stop title="{{ $item['action_label'] ?? 'Buka detail' }}">
                                        {{ $item['nama_item'] }} ↗
                                    </a>
                                @else
                                    <div class="item-title">{{ $item['nama_item'] }}</div>
                                @endif
                                <div class="item-sub">{{ $item['target_info'] }}</div>
                                <div class="audit-reason-box">💡 {{ $item['audit_reason'] }}</div>
                                <div style="margin-top: 4px;">
                                    @if($item['type'] === 'dihapus')
                                        <span class="badge-status badge-danger" style="font-size: 0.68rem;">🗑️ Output Dihapus dari Perencanaan</span>
                                    @elseif(!empty($item['is_lpj_submitted']))
                                        <span class="badge-status badge-success" style="font-size: 0.68rem;">✓ Sudah Submit LPJ</span>
                                    @else
                                        <span class="badge-status badge-warning" style="font-size: 0.68rem;">⏳ Belum Submit LPJ</span>
                                    @endif
                                </div>
                            </td>
                            <td class="table-readable-text">
                                @if(!empty($item['url']))
                                    <a href="{{ $item['url'] }}" target="_blank" class="eval-link item-title" x-on:click.stop title="Buka detail">
                                        {{ $item['nama_kegiatan'] }} ↗
                                    </a>
                                @else
                                    <div class="item-title">{{ $item['nama_kegiatan'] }}</div>
                                @endif

                                @if(!empty($item['proker_url']))
                                    <div>
                                        <a href="{{ $item['proker_url'] }}" target="_blank" class="item-sub eval-link" style="color: var(--em-text-muted);" x-on:click.stop title="Buka Program Kerja {{ $item['nama_proker'] }}">
                                            {{ $item['nama_proker'] }}
                                        </a>
                                    </div>
                                @else
                                    <div class="item-sub">{{ $item['nama_proker'] }}</div>
                                @endif
                            </td>
                            <td class="table-readable-text">
                                @if(!empty($item['unit_url']))
                                    <a href="{{ $item['unit_url'] }}" target="_blank" class="badge-status badge-muted eval-link" x-on:click.stop title="Filter Unit {{ $item['unit'] }}">
                                        {{ $item['unit'] }}
                                    </a>
                                @else
                                    <span class="badge-status badge-muted">{{ $item['unit'] }}</span>
                                @endif
                            </td>
                            <td class="table-readable-text">{{ $item['pic_event'] ?? '-' }}</td>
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
                            <td class="table-action-cell" style="text-align: center; vertical-align: middle;">
                                @if(!empty($item['url']))
                                    <x-table-row-actions><a href="{{ $item['url'] }}" target="_blank" class="eval-btn-action" x-on:click.stop title="{{ $item['action_label'] ?? 'Buka Halaman' }}">
                                        <span>{{ $item['action_label'] ?? 'Buka' }}</span>
                                        <svg style="width: 11px; height: 11px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                    </a></x-table-row-actions>
                                @else
                                    <span style="font-size: 0.72rem; color: var(--em-text-muted);">-</span>
                                @endif
                            </td>

                        @elseif($pillar === 'linimasa')
                            <td class="table-readable-text">
                                <div class="item-title">{{ $item['task_name'] }}</div>
                                <div class="audit-reason-box">💡 {{ $item['audit_reason'] }}</div>
                                <div style="margin-top: 4px;">
                                    @if(!empty($item['is_lpj_submitted']))
                                        <span class="badge-status badge-success" style="font-size: 0.68rem;">✓ Sudah Submit LPJ</span>
                                    @else
                                        <span class="badge-status badge-warning" style="font-size: 0.68rem;">⏳ Belum Submit LPJ</span>
                                    @endif
                                </div>
                            </td>
                            <td class="table-readable-text">
                                @if(!empty($item['url']))
                                    <a href="{{ $item['url'] }}" target="_blank" class="eval-link item-title" x-on:click.stop title="Buka detail">
                                        {{ $item['nama_kegiatan'] }} ↗
                                    </a>
                                @else
                                    <div class="item-title">{{ $item['nama_kegiatan'] }}</div>
                                @endif

                                @if(!empty($item['proker_url']))
                                    <div>
                                        <a href="{{ $item['proker_url'] }}" target="_blank" class="item-sub eval-link" style="color: var(--em-text-muted);" x-on:click.stop title="Buka Program Kerja {{ $item['nama_proker'] }}">
                                            {{ $item['nama_proker'] }}
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="table-readable-text">
                                @if(!empty($item['unit_url']))
                                    <a href="{{ $item['unit_url'] }}" target="_blank" class="badge-status badge-muted eval-link" x-on:click.stop title="Filter Unit {{ $item['unit'] }}">
                                        {{ $item['unit'] }}
                                    </a>
                                @else
                                    <span class="badge-status badge-muted">{{ $item['unit'] }}</span>
                                @endif
                            </td>
                            <td class="table-readable-text">{{ $item['pic_event'] ?? '-' }}</td>
                            <td>{{ $item['target_date'] }}</td>
                            <td>{{ $item['actual_date'] }}</td>
                            <td>
                                <span class="badge-status badge-{{ $item['status_color'] }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>
                            <td class="table-action-cell" style="text-align: center; vertical-align: middle;">
                                @if(!empty($item['url']))
                                    <x-table-row-actions><a href="{{ $item['url'] }}" target="_blank" class="eval-btn-action" x-on:click.stop title="{{ $item['action_label'] ?? 'Buka Halaman' }}">
                                        <span>{{ $item['action_label'] ?? 'Buka' }}</span>
                                        <svg style="width: 11px; height: 11px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                    </a></x-table-row-actions>
                                @else
                                    <span style="font-size: 0.72rem; color: var(--em-text-muted);">-</span>
                                @endif
                            </td>

                        @elseif($pillar === 'lpj')
                            <td class="table-readable-text">
                                @if(!empty($item['url']))
                                    <a href="{{ $item['url'] }}" target="_blank" class="eval-link item-title" x-on:click.stop title="Buka detail">
                                        {{ $item['nama_kegiatan'] }} ↗
                                    </a>
                                @else
                                    <div class="item-title">{{ $item['nama_kegiatan'] }}</div>
                                @endif

                                @if(!empty($item['proker_url']))
                                    <div>
                                        <a href="{{ $item['proker_url'] }}" target="_blank" class="item-sub eval-link" style="color: var(--em-text-muted);" x-on:click.stop title="Buka Program Kerja {{ $item['nama_proker'] }}">
                                            {{ $item['nama_proker'] }}
                                        </a>
                                    </div>
                                @endif
                                <div class="audit-reason-box">💡 {{ $item['audit_reason'] }}</div>
                                <div style="margin-top: 4px;">
                                    @if(!empty($item['is_lpj_submitted']))
                                        <span class="badge-status badge-success" style="font-size: 0.68rem;">✓ Sudah Submit LPJ</span>
                                    @else
                                        <span class="badge-status badge-danger" style="font-size: 0.68rem;">⏳ Belum Submit LPJ</span>
                                    @endif
                                </div>
                            </td>
                            <td class="table-readable-text">
                                @if(!empty($item['unit_url']))
                                    <a href="{{ $item['unit_url'] }}" target="_blank" class="badge-status badge-muted eval-link" x-on:click.stop title="Filter Unit {{ $item['unit'] }}">
                                        {{ $item['unit'] }}
                                    </a>
                                @else
                                    <span class="badge-status badge-muted">{{ $item['unit'] }}</span>
                                @endif
                            </td>
                            <td class="table-readable-text">{{ $item['pic_event'] ?? '-' }}</td>
                            <td>{{ $item['tgl_selesai'] }}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 600;" class="table-readable-measure">
                                <div>{{ $item['pencairan_nominal'] ?? '-' }}</div>
                                @if(!empty($item['pencairan_status_label']))
                                    <span class="badge-status badge-{{ $item['pencairan_status_color'] ?? 'muted' }}" style="font-size: 0.65rem;">
                                        {{ $item['pencairan_status_label'] }}
                                    </span>
                                @endif
                            </td>
                            <td>{{ $item['tgl_deadline'] }}</td>
                            <td>{{ $item['tgl_submit'] }}</td>
                            <td>
                                <span class="badge-status badge-{{ $item['status_color'] }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>
                            <td class="table-action-cell" style="text-align: center; vertical-align: middle;">
                                @if(!empty($item['url']))
                                    <x-table-row-actions><a href="{{ $item['url'] }}" target="_blank" class="eval-btn-action" x-on:click.stop title="{{ $item['action_label'] ?? 'Buka Halaman' }}">
                                        <span>{{ $item['action_label'] ?? 'Buka' }}</span>
                                        <svg style="width: 11px; height: 11px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                    </a></x-table-row-actions>
                                @else
                                    <span style="font-size: 0.72rem; color: var(--em-text-muted);">-</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="eval-empty-state">
                            Tidak ada data rekaman pada periode ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

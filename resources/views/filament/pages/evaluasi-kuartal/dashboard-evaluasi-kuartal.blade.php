<x-filament-panels::page>
    @php
        $summary = $this->summaryData;
        $rekap = $this->rekapPerUnit;
        $period = $summary['period'] ?? ['label' => 'Q1', 'start' => '', 'end' => ''];
    @endphp

    <div class="evaluasi-dashboard-wrapper">
        <!-- 1. FILTER SECTION -->
        <div class="evaluasi-filter-container">
            {{ $this->filtersForm }}
        </div>

        <!-- 2. EXECUTIVE BANNER -->
        <div class="evaluasi-banner">
            <div class="evaluasi-banner-content">
                <div class="evaluasi-banner-title">
                    <span class="evaluasi-badge-periode">{{ $period['label'] }}</span>
                    <h2>Rapor Kinerja &amp; Kepatuhan Operasional</h2>
                </div>
                <p class="evaluasi-banner-desc">
                    Evaluasi komparatif 5 pilar disiplin operasional mencakup pengajuan proposal, perubahan pagu anggaran, efektivitas output, ketepatan waktu linimasa, serta penyelesaian LPJ.
                </p>
            </div>
            <div class="evaluasi-banner-meta">
                <div class="evaluasi-meta-box">
                    <span class="meta-label">Total Kegiatan Terdaftar</span>
                    <span class="meta-value">{{ number_format($summary['total_events']) }} Event</span>
                </div>
            </div>
        </div>

        <!-- 3. FIVE KPI SCORECARD CARDS -->
        <!-- 3. FIVE KPI SCORECARD CARDS -->
        <div class="evaluasi-kpi-grid">
            <!-- CARD 1: PROPOSAL -->
            <div class="kpi-card"
                 x-on:click="$wire.mountAction('viewDetail', { key: 'proposal', filter_type: 'all', heading: 'Audit Pengajuan Proposal & Kepatuhan Anggaran', subheading: 'Audit transparansi pengajuan proposal kegiatan dan rekonsiliasi terhadap kewajiban pencairan anggaran' })"
                 title="Klik kartu untuk melihat audit rincian proposal">
                <div class="kpi-header">
                    <div class="kpi-icon icon-proposal">📝</div>
                    <span class="kpi-badge {{ $summary['proposals']['pct_more_than_2_weeks'] >= 70 ? 'badge-success' : 'badge-warning' }}">
                        {{ $summary['proposals']['pct_more_than_2_weeks'] }}% Tepat (>H-14)
                    </span>
                </div>
                <h3 class="kpi-title">Pengajuan Proposal</h3>
                <div class="kpi-main-metric">
                    <span class="metric-num">{{ $summary['proposals']['more_than_2_weeks'] }}</span>
                    <span class="metric-total">/ {{ $summary['proposals']['total'] }} Proposal Diajukan</span>
                </div>
                <div class="kpi-context-hint">
                    dari <strong>{{ $summary['total_events'] }} Event</strong> terdaftar ({{ $summary['proposals']['unsubmitted_budget'] ?? 0 }} beranggaran belum ada proposal ⚠️)
                </div>
                <div class="kpi-breakdown">
                    <div class="breakdown-row text-success"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'proposal', filter_type: 'more_than_2_weeks', heading: 'Proposal > 2 Minggu Sebelum Event' })"
                         title="Klik untuk filter proposal tepat waktu">
                        <span>> 2 Minggu Sebelum Event</span>
                        <strong>{{ $summary['proposals']['more_than_2_weeks'] }} ({{ $summary['proposals']['pct_more_than_2_weeks'] }}%)</strong>
                    </div>
                    <div class="breakdown-row text-warning"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'proposal', filter_type: 'less_than_2_weeks', heading: 'Proposal Mepet (≤ 2 Minggu)' })"
                         title="Klik untuk filter proposal mepet">
                        <span>≤ 2 Minggu (Mepet)</span>
                        <strong>{{ $summary['proposals']['less_than_2_weeks'] }} ({{ $summary['proposals']['pct_less_than_2_weeks'] }}%)</strong>
                    </div>
                    <div class="breakdown-row text-danger"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'proposal', filter_type: 'after_event', heading: 'Proposal Diajukan Pasca-Event Dimulai ⚠️' })"
                         title="Klik untuk filter proposal terlambat pasca-event">
                        <span>Pasca-Event Dimulai ⚠️</span>
                        <strong>{{ $summary['proposals']['after_event'] }} ({{ $summary['proposals']['pct_after_event'] }}%)</strong>
                    </div>
                    @if(!empty($summary['proposals']['unsubmitted_budget']))
                        <div class="breakdown-row text-danger"
                             style="border-top: 1px dashed rgba(220, 38, 38, 0.35); padding-top: 0.35rem; margin-top: 0.15rem;"
                             x-on:click.stop="$wire.mountAction('viewDetail', { key: 'proposal', filter_type: 'unsubmitted_budget', heading: 'Event Beranggaran Belum Mengajukan Proposal (Wajib Cair Dana) ⚠️' })"
                             title="Klik untuk filter event beranggaran yang belum mengajukan proposal">
                            <span>Belum Berproposal (Wajib Dana) ⚠️</span>
                            <strong>{{ $summary['proposals']['unsubmitted_budget'] }} Event</strong>
                        </div>
                    @endif
                </div>
                <div class="card-drilldown-hint">
                    <span>🔍</span> Klik untuk audit sumber data &amp; alasan
                </div>
            </div>

            <!-- CARD 2: ANGGARAN -->
            <div class="kpi-card"
                 x-on:click="$wire.mountAction('viewDetail', { key: 'budget', filter_type: 'all', heading: 'Audit Stabilitas Pagu Anggaran', subheading: 'Perbandingan pagu anggaran fase desain awal yayasan terhadap fase perencanaan berjalan' })"
                 title="Klik kartu untuk melihat audit rincian perubahan anggaran">
                <div class="kpi-header">
                    <div class="kpi-icon icon-budget">💰</div>
                    <span class="kpi-badge {{ $summary['budgets']['pct_unchanged'] >= 80 ? 'badge-success' : 'badge-info' }}">
                        {{ $summary['budgets']['pct_unchanged'] }}% Tetap
                    </span>
                </div>
                <h3 class="kpi-title">Stabilitas Anggaran</h3>
                <div class="kpi-main-metric">
                    <span class="metric-num">{{ $summary['budgets']['unchanged'] }}</span>
                    <span class="metric-total">/ {{ $summary['budgets']['total_events'] }} Event Beranggaran</span>
                </div>
                <div class="kpi-context-hint">
                    dari <strong>{{ $summary['total_events'] }} Event</strong> terdaftar ({{ $summary['budgets']['zero_budget'] ?? 0 }} kegiatan non-anggaran Rp 0)
                </div>
                <div class="kpi-breakdown">
                    <div class="breakdown-row text-muted"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'budget', filter_type: 'unchanged', heading: 'Event Pagu Anggaran Tetap' })"
                         title="Klik untuk filter pagu tetap">
                        <span>Sesuai Pagu Desain (Tetap)</span>
                        <strong>{{ $summary['budgets']['unchanged'] }} ({{ $summary['budgets']['pct_unchanged'] }}%)</strong>
                    </div>
                    <div class="breakdown-row text-warning budget-increase-warning"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'budget', filter_type: 'increased', heading: 'Event Menambah Pagu Anggaran ⚠️' })"
                         title="Planning lebih besar dari Design. Klik untuk melihat penambahan anggaran.">
                        <span>Menambah Anggaran (Planning &gt; Design)</span>
                        <strong>{{ $summary['budgets']['increased'] }} ({{ $summary['budgets']['pct_increased'] }}%)</strong>
                    </div>
                    <div class="breakdown-row text-warning"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'budget', filter_type: 'decreased', heading: 'Event Memangkas Pagu Anggaran' })"
                         title="Klik untuk filter pemangkasan anggaran">
                        <span>Memangkas Anggaran (Plan < Desain)</span>
                        <strong>{{ $summary['budgets']['decreased'] }} ({{ $summary['budgets']['pct_decreased'] }}%)</strong>
                    </div>
                    @if(!empty($summary['budgets']['zero_budget']))
                        <div class="breakdown-row text-muted"
                             style="border-top: 1px dashed rgba(148, 163, 184, 0.4); padding-top: 0.35rem; margin-top: 0.15rem;"
                             x-on:click.stop="$wire.mountAction('viewDetail', { key: 'budget', filter_type: 'zero_budget', heading: 'Kegiatan Non-Anggaran (Biaya Rp 0)' })"
                             title="Klik untuk filter kegiatan non-anggaran">
                            <span>Kegiatan Non-Anggaran (Rp 0)</span>
                            <strong>{{ $summary['budgets']['zero_budget'] }} Event</strong>
                        </div>
                    @endif
                </div>
                <div class="card-drilldown-hint">
                    <span>🔍</span> Klik untuk audit sumber data &amp; alasan
                </div>
            </div>

            <!-- CARD 3: CAPAIAN PROGRAM BERBASIS OUTPUT -->
            <div class="kpi-card"
                 x-on:click="$wire.mountAction('viewDetail', { key: 'output', filter_type: 'all', heading: 'Audit Capaian Program Berbasis Output & Partisipasi', subheading: 'Pemeriksaan tingkat kehadiran peserta, kelengkapan dokumen luaran LPJ, dan riwayat penghapusan output' })"
                 title="Klik kartu untuk melihat audit rincian capaian output & dokumen">
                <div class="kpi-header">
                    <div class="kpi-icon icon-output">🎯</div>
                    <span class="kpi-badge {{ $summary['outputs']['pct_kehadiran'] >= 80 ? 'badge-success' : ($summary['outputs']['pct_kehadiran'] >= 60 ? 'badge-warning' : 'badge-danger') }}">
                        {{ $summary['outputs']['pct_kehadiran'] }}% Kehadiran
                    </span>
                </div>
                <h3 class="kpi-title">Capaian Program Berbasis Output</h3>

                <!-- INFO SUMBER DATA SUBMIT PELAKSANAAN -->
                <div class="kpi-source-note">
                    <span class="source-icon">ℹ️</span>
                    <span>Dihitung dari event yang sudah submit pelaksanaan</span>
                </div>

                <!-- TIGA MINI-METRIK SEJAJAR -->
                <div class="kpi-mini-grid">
                    <div class="mini-metric-item" title="Tingkat kehadiran peserta pada kegiatan">
                        <span class="mini-metric-label">Kehadiran Peserta</span>
                        <span class="mini-metric-num text-success">{{ $summary['outputs']['pct_kehadiran'] }}%</span>
                        <span class="mini-metric-sub">{{ number_format($summary['outputs']['total_hadir_peserta']) }}/{{ number_format($summary['outputs']['total_target_peserta']) }} Hadir</span>
                    </div>
                    <div class="mini-metric-item" title="Output tersubmit tanpa dokumen luaran (upload file attachment)">
                        <span class="mini-metric-label">Tanpa Dokumen Luaran</span>
                        <span class="mini-metric-num {{ $summary['outputs']['unattached_outputs'] > 0 ? 'text-danger' : 'text-success' }}">{{ $summary['outputs']['pct_unattached'] }}%</span>
                        <span class="mini-metric-sub">{{ $summary['outputs']['unattached_outputs'] }}/{{ $summary['outputs']['total_lpj_outputs'] }} Output</span>
                    </div>
                    <div class="mini-metric-item" title="Output kunci yang dihapus dari perencanaan event">
                        <span class="mini-metric-label">Output Dihapus</span>
                        <span class="mini-metric-num {{ $summary['outputs']['deleted_count'] > 0 ? 'text-danger' : 'text-muted' }}">{{ $summary['outputs']['pct_deleted'] }}%</span>
                        <span class="mini-metric-sub">{{ $summary['outputs']['deleted_count'] }} Terhapus (Log)</span>
                    </div>
                </div>

                <div class="kpi-context-hint">
                    dari <strong>{{ $summary['outputs']['submitted_events_count'] ?? 0 }} Event</strong> telah submit pelaksanaan (dari {{ $summary['total_events'] }} event terdaftar)
                </div>

                <div class="kpi-breakdown">
                    <div class="breakdown-row text-success"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'output', filter_type: 'kehadiran', heading: 'Rincian Kehadiran Peserta Event' })"
                         title="Klik untuk filter kehadiran peserta">
                        <span>Kehadiran Peserta</span>
                        <strong>{{ $summary['outputs']['pct_kehadiran'] }}% ({{ number_format($summary['outputs']['total_hadir_peserta']) }} Hadir)</strong>
                    </div>
                    <div class="breakdown-row {{ $summary['outputs']['unattached_outputs'] > 0 ? 'text-danger' : 'text-success' }}"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'output', filter_type: 'tanpa_dokumen', heading: 'Output Tersubmit Tanpa Dokumen Luaran (Upload File Attachment) ⚠️' })"
                         title="Klik untuk filter output tersubmit tanpa dokumen luaran (upload file attachment)">
                        <span>Output Tersubmit Tanpa Dokumen Luaran ⚠️</span>
                        <strong>{{ $summary['outputs']['unattached_outputs'] }} Output ({{ $summary['outputs']['pct_unattached'] }}%)</strong>
                    </div>
                    <div class="breakdown-row {{ $summary['outputs']['deleted_count'] > 0 ? 'text-danger' : 'text-muted' }}"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'output', filter_type: 'dihapus', heading: 'Output Kunci Dihapus Pasca-Desain (Audit Log) ⚠️' })"
                         title="Klik untuk filter riwayat output dihapus">
                        <span>Output Dihapus (Log)</span>
                        <strong>{{ $summary['outputs']['deleted_count'] }} Output ({{ $summary['outputs']['pct_deleted'] }}%)</strong>
                    </div>
                </div>
                <div class="card-drilldown-hint">
                    <span>🔍</span> Klik untuk audit rincian capaian output &amp; dokumen
                </div>
            </div>

            <!-- CARD 4: LINIMASA -->
            <div class="kpi-card"
                 x-on:click="$wire.mountAction('viewDetail', { key: 'linimasa', filter_type: 'all', heading: 'Audit Kedisiplinan Linimasa Task Checklist', subheading: 'Penilaian kepatuhan tenggat waktu pengerjaan task linimasa berdasarkan tanggal target vs aktual selesai' })"
                 title="Klik kartu untuk melihat audit rincian kepatuhan linimasa task">
                <div class="kpi-header">
                    <div class="kpi-icon icon-linimasa">⏱️</div>
                    <span class="kpi-badge {{ $summary['linimasa']['pct_on_time'] >= 60 ? 'badge-success' : 'badge-danger' }}">
                        {{ $summary['linimasa']['pct_on_time'] }}% Selesai On-Time
                    </span>
                </div>
                <h3 class="kpi-title">Kedisiplinan Linimasa</h3>
                <div class="kpi-main-metric">
                    <span class="metric-num">{{ $summary['linimasa']['completed_on_time'] }}</span>
                    <span class="metric-total">/ {{ $summary['linimasa']['completed_tasks'] }} Task Selesai</span>
                </div>
                <div class="kpi-breakdown">
                    <div class="breakdown-row text-success"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'linimasa', filter_type: 'on_time', heading: 'Task Linimasa Selesai Tepat Waktu' })"
                         title="Klik untuk filter task on-time">
                        <span>Selesai Tepat Waktu</span>
                        <strong>{{ $summary['linimasa']['completed_on_time'] }} ({{ $summary['linimasa']['pct_on_time'] }}%)</strong>
                    </div>
                    <div class="breakdown-row text-warning"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'linimasa', filter_type: 'late', heading: 'Task Linimasa Selesai Terlambat' })"
                         title="Klik untuk filter task selesai telat">
                        <span>Selesai Terlambat</span>
                        <strong>{{ $summary['linimasa']['completed_late'] }}</strong>
                    </div>
                    <div class="breakdown-row text-danger"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'linimasa', filter_type: 'overdue', heading: 'Task Linimasa Belum Selesai & Melewati Batas Waktu (Overdue) ⚠️' })"
                         title="Klik untuk filter task overdue">
                        <span>Belum Selesai & Overdue ⚠️</span>
                        <strong>{{ $summary['linimasa']['overdue_tasks'] }} Task</strong>
                    </div>
                </div>
                <div class="card-drilldown-hint">
                    <span>🔍</span> Klik untuk audit sumber data &amp; alasan
                </div>
            </div>

            <!-- CARD 5: LPJ -->
            <div class="kpi-card"
                 x-on:click="$wire.mountAction('viewDetail', { key: 'lpj', filter_type: 'all', heading: 'Audit Kepatuhan Penyelesaian LPJ (Tenggat H+30)', subheading: 'Pemeriksaan kepatuhan penyerahan Laporan Pertanggungjawaban maksimal 30 hari kalender setelah event berakhir' })"
                 title="Klik kartu untuk melihat audit rincian kepatuhan LPJ">
                <div class="kpi-header">
                    <div class="kpi-icon icon-lpj">📄</div>
                    <span class="kpi-badge {{ $summary['lpj']['pct_on_time_submitted'] >= 75 ? 'badge-success' : 'badge-danger' }}">
                        {{ $summary['lpj']['pct_on_time_submitted'] }}% LPJ On-Time
                    </span>
                </div>
                <h3 class="kpi-title">Kepatuhan LPJ (H+30)</h3>
                <div class="kpi-main-metric">
                    <span class="metric-num">{{ $summary['lpj']['submitted_on_time'] }}</span>
                    <span class="metric-total">/ {{ $summary['lpj']['submitted_total'] }} LPJ Masuk</span>
                </div>
                <div class="kpi-context-hint">
                    dari <strong>{{ $summary['lpj']['total_ended'] ?? 0 }} Event Selesai</strong> ({{ $summary['lpj']['overdue_unsubmitted'] ?? 0 }} belum setor &amp; overdue ⚠️)
                </div>
                <div class="kpi-breakdown">
                    <div class="breakdown-row text-success"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'lpj', filter_type: 'on_time', heading: 'LPJ Diserahkan Tepat Waktu (≤ 30 Hari)' })"
                         title="Klik untuk filter LPJ on-time">
                        <span>Submit Tepat Waktu (≤ 30 hr)</span>
                        <strong>{{ $summary['lpj']['submitted_on_time'] }} ({{ $summary['lpj']['pct_on_time_submitted'] }}%)</strong>
                    </div>
                    <div class="breakdown-row text-warning"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'lpj', filter_type: 'late_submitted', heading: 'LPJ Diserahkan Terlambat (> 30 Hari)' })"
                         title="Klik untuk filter LPJ telat diserahkan">
                        <span>Submit Terlambat (> 30 hr)</span>
                        <strong>{{ $summary['lpj']['submitted_late'] }} LPJ</strong>
                    </div>
                    <div class="breakdown-row text-danger"
                         x-on:click.stop="$wire.mountAction('viewDetail', { key: 'lpj', filter_type: 'overdue_unsubmitted', heading: 'Event Selesai Belum Menyerahkan LPJ (> 30 Hari / Overdue) ⚠️' })"
                         title="Klik untuk filter LPJ belum setor">
                        <span>Belum Setor & Overdue (> 30 hr)</span>
                        <strong>{{ $summary['lpj']['overdue_unsubmitted'] }} Event</strong>
                    </div>
                </div>
                <div class="card-drilldown-hint">
                    <span>🔍</span> Klik untuk audit sumber data &amp; alasan
                </div>
            </div>
        </div>

        <!-- 4. MATRIKS KOMPARASI PER UNIT -->
        <div class="evaluasi-section-table" x-data="{ matrixGroup: @js(auth()->user()?->hasRole('KEUANGAN') ? 'lpj' : 'all') }">
            <div class="table-header-bar">
                <div class="table-header-title">
                    <span class="table-icon">🏢</span>
                    <h3>Matriks Kinerja & Kepatuhan Antar Unit Organisasi</h3>
                </div>
                <div class="table-header-sub">
                    Rekapitulasi perbandingan 5 indikator evaluasi untuk mengidentifikasi unit yang memerlukan perhatian khusus.
                </div>
            </div>

            <div class="matrix-column-picker">
                <label for="evaluasi-matrix-group">Indikator yang ditampilkan</label>
                <select id="evaluasi-matrix-group" x-model="matrixGroup">
                    <option value="lpj">Kepatuhan LPJ (H+30)</option>
                    <option value="proposal">Waktu Pengajuan Proposal</option>
                    <option value="budget">Perubahan Anggaran</option>
                    <option value="output">Capaian Berbasis Output</option>
                    <option value="linimasa">Disiplin Linimasa Task</option>
                    <option value="all">Semua indikator</option>
                </select>
                <span>Pilihan ini mengatur kolom layar. Ekspor Excel tetap memuat seluruh indikator sesuai filter data.</span>
            </div>
            <div class="table-responsive">
                <table class="evaluasi-table">
                    <thead>
                        <tr>
                            <th rowspan="2" class="th-no">No</th>
                            <th rowspan="2" class="th-unit">Unit / Divisi</th>
                            <th rowspan="2" class="th-center">Total Event</th>
                            <th data-matrix-group="proposal" x-show="matrixGroup === 'all' || matrixGroup === 'proposal'" colspan="3" class="th-group group-prop">1. Waktu Pengajuan Proposal</th>
                            <th data-matrix-group="budget" x-show="matrixGroup === 'all' || matrixGroup === 'budget'" colspan="3" class="th-group group-budget">2. Perubahan Anggaran</th>
                            <th data-matrix-group="output" x-show="matrixGroup === 'all' || matrixGroup === 'output'" colspan="3" class="th-group group-output" title="Indikator dihitung khusus dari event yang telah submit pelaksanaan">3. Capaian Berbasis Output *</th>
                            <th data-matrix-group="linimasa" x-show="matrixGroup === 'all' || matrixGroup === 'linimasa'" colspan="3" class="th-group group-lini">4. Disiplin Linimasa Task</th>
                            <th data-matrix-group="lpj" x-show="matrixGroup === 'all' || matrixGroup === 'lpj'" colspan="3" class="th-group group-lpj">5. Kepatuhan LPJ (H+30)</th>
                        </tr>
                        <tr>
                            <!-- Proposal -->
                            <th data-matrix-group="proposal" x-show="matrixGroup === 'all' || matrixGroup === 'proposal'" class="th-sub">> 2 Mgg</th>
                            <th data-matrix-group="proposal" x-show="matrixGroup === 'all' || matrixGroup === 'proposal'" class="th-sub">≤ 2 Mgg</th>
                            <th data-matrix-group="proposal" x-show="matrixGroup === 'all' || matrixGroup === 'proposal'" class="th-sub th-danger">Pasca Event</th>
                            <!-- Budget -->
                            <th data-matrix-group="budget" x-show="matrixGroup === 'all' || matrixGroup === 'budget'" class="th-sub">Tetap</th>
                            <th data-matrix-group="budget" x-show="matrixGroup === 'all' || matrixGroup === 'budget'" class="th-sub">Tambah</th>
                            <th data-matrix-group="budget" x-show="matrixGroup === 'all' || matrixGroup === 'budget'" class="th-sub">Kurang</th>
                            <!-- Output -->
                            <th data-matrix-group="output" x-show="matrixGroup === 'all' || matrixGroup === 'output'" class="th-sub">% Hadir</th>
                            <th data-matrix-group="output" x-show="matrixGroup === 'all' || matrixGroup === 'output'" class="th-sub th-danger">Tanpa Dok</th>
                            <th data-matrix-group="output" x-show="matrixGroup === 'all' || matrixGroup === 'output'" class="th-sub th-danger">Dihapus</th>
                            <!-- Linimasa -->
                            <th data-matrix-group="linimasa" x-show="matrixGroup === 'all' || matrixGroup === 'linimasa'" class="th-sub">On-Time</th>
                            <th data-matrix-group="linimasa" x-show="matrixGroup === 'all' || matrixGroup === 'linimasa'" class="th-sub">Telat</th>
                            <th data-matrix-group="linimasa" x-show="matrixGroup === 'all' || matrixGroup === 'linimasa'" class="th-sub th-danger">Overdue</th>
                            <!-- LPJ -->
                            <th data-matrix-group="lpj" x-show="matrixGroup === 'all' || matrixGroup === 'lpj'" class="th-sub">On-Time</th>
                            <th data-matrix-group="lpj" x-show="matrixGroup === 'all' || matrixGroup === 'lpj'" class="th-sub">Telat</th>
                            <th data-matrix-group="lpj" x-show="matrixGroup === 'all' || matrixGroup === 'lpj'" class="th-sub th-danger">Overdue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekap as $idx => $u)
                            <tr>
                                <td class="td-no">{{ $loop->iteration }}</td>
                                <td class="td-unit">
                                    <strong>{{ $u['nama'] }}</strong>
                                </td>
                                <td class="td-center">
                                    <span class="pill-event">{{ $u['total_event'] }}</span>
                                </td>

                                <!-- 1. Proposal -->
                                <td data-matrix-group="proposal" x-show="matrixGroup === 'all' || matrixGroup === 'proposal'" class="td-center text-success">
                                    {{ $u['prop_more_2w'] }}
                                    <small>({{ round(($u['prop_more_2w'] / max(1, $u['prop_total'])) * 100) }}%)</small>
                                </td>
                                <td data-matrix-group="proposal" x-show="matrixGroup === 'all' || matrixGroup === 'proposal'" class="td-center text-warning">
                                    {{ $u['prop_less_2w'] }}
                                </td>
                                <td data-matrix-group="proposal" x-show="matrixGroup === 'all' || matrixGroup === 'proposal'" class="td-center {{ $u['prop_after'] > 0 ? 'cell-danger' : 'text-muted' }}">
                                    <strong>{{ $u['prop_after'] }}</strong>
                                    @if($u['prop_after'] > 0)
                                        <small>({{ round(($u['prop_after'] / max(1, $u['prop_total'])) * 100) }}%)</small>
                                    @endif
                                </td>

                                <!-- 2. Budget -->
                                <td data-matrix-group="budget" x-show="matrixGroup === 'all' || matrixGroup === 'budget'" class="td-center">
                                    {{ $u['budget_tetap'] }}
                                </td>
                                <td data-matrix-group="budget" x-show="matrixGroup === 'all' || matrixGroup === 'budget'" class="td-center {{ $u['budget_tambah'] > 0 ? 'text-warning budget-increase-warning' : 'text-muted' }}">
                                    {{ $u['budget_tambah'] }}
                                </td>
                                <td data-matrix-group="budget" x-show="matrixGroup === 'all' || matrixGroup === 'budget'" class="td-center {{ $u['budget_kurang'] > 0 ? 'text-warning' : 'text-muted' }}">
                                    {{ $u['budget_kurang'] }}
                                </td>

                                <!-- 3. Output & Partisipasi -->
                                <td data-matrix-group="output" x-show="matrixGroup === 'all' || matrixGroup === 'output'" class="td-center text-success">
                                    <strong>{{ $u['output_kehadiran_pct'] }}%</strong>
                                </td>
                                <td data-matrix-group="output" x-show="matrixGroup === 'all' || matrixGroup === 'output'" class="td-center {{ $u['output_unattached'] > 0 ? 'cell-danger' : 'text-muted' }}">
                                    <strong>{{ $u['output_unattached'] }}</strong>
                                </td>
                                <td data-matrix-group="output" x-show="matrixGroup === 'all' || matrixGroup === 'output'" class="td-center {{ $u['output_deleted'] > 0 ? 'cell-danger' : 'text-muted' }}">
                                    <strong>{{ $u['output_deleted'] }}</strong>
                                </td>

                                <!-- 4. Linimasa -->
                                <td data-matrix-group="linimasa" x-show="matrixGroup === 'all' || matrixGroup === 'linimasa'" class="td-center text-success">
                                    {{ $u['tasks_on_time'] }}
                                    <small>({{ round(($u['tasks_on_time'] / max(1, $u['tasks_done'])) * 100) }}%)</small>
                                </td>
                                <td data-matrix-group="linimasa" x-show="matrixGroup === 'all' || matrixGroup === 'linimasa'" class="td-center text-warning">
                                    {{ $u['tasks_late'] }}
                                </td>
                                <td data-matrix-group="linimasa" x-show="matrixGroup === 'all' || matrixGroup === 'linimasa'" class="td-center {{ $u['tasks_overdue'] > 0 ? 'cell-danger' : 'text-muted' }}">
                                    <strong>{{ $u['tasks_overdue'] }}</strong>
                                </td>

                                <!-- 5. LPJ -->
                                <td data-matrix-group="lpj" x-show="matrixGroup === 'all' || matrixGroup === 'lpj'" class="td-center text-success">
                                    <strong>{{ $u['lpj_on_time'] }}</strong>
                                </td>
                                <td data-matrix-group="lpj" x-show="matrixGroup === 'all' || matrixGroup === 'lpj'" class="td-center text-warning">
                                    {{ $u['lpj_late_submitted'] }}
                                </td>
                                <td data-matrix-group="lpj" x-show="matrixGroup === 'all' || matrixGroup === 'lpj'" class="td-center {{ $u['lpj_overdue'] > 0 ? 'cell-danger' : 'text-muted' }}">
                                    <strong>{{ $u['lpj_overdue'] }}</strong>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="18" x-bind:colspan="matrixGroup === 'all' ? 18 : 6" class="td-empty">Tidak ada data pelaksanaan untuk kuartal ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="table-footnote">
                <span class="footnote-asterisk">*</span>
                <span><strong>Catatan Capaian Berbasis Output:</strong> Data tingkat kehadiran peserta, kelengkapan dokumen luaran, dan output dihapus dihitung khusus dari event/frekuensi yang telah berstatus <strong>Submit Pelaksanaan</strong>.</span>
            </div>
        </div>
    </div>

    <!-- VANILLA CSS (Scoped & Theme Responsive) -->
    <style>
        .matrix-column-picker {
            --matrix-picker-bg: #ffffff;
            --matrix-picker-text: #334155;
            --matrix-picker-border: #cbd5e1;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            padding: 1rem;
            color: var(--matrix-picker-text);
        }
        .dark .matrix-column-picker {
            --matrix-picker-bg: #0f172a;
            --matrix-picker-text: #e2e8f0;
            --matrix-picker-border: #475569;
        }
        .matrix-column-picker select {
            max-width: 100%;
            padding: 0.5rem 2rem 0.5rem 0.75rem;
            border: 1px solid var(--matrix-picker-border);
            border-radius: 0.5rem;
            background-color: var(--matrix-picker-bg);
            color: var(--matrix-picker-text);
        }
        .matrix-column-picker span { font-size: 0.825rem; }
        @media print {
            .matrix-column-picker { display: none; }
            .evaluasi-table [data-matrix-group] { display: table-cell !important; }
        }

        .evaluasi-dashboard-wrapper {
            --eval-budget-increase-text: #b45309;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            width: 100%;
        }

        /* Filter bar */
        .evaluasi-filter-container {
            width: 100%;
        }

        /* Banner */
        .evaluasi-banner {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #3b82f6 100%);
            color: #ffffff;
            border-radius: 1rem;
            padding: 1.5rem 2rem;
            box-shadow: 0 10px 15px -3px rgba(30, 58, 138, 0.2);
            gap: 1rem;
        }
        .evaluasi-banner-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.5rem;
        }
        .evaluasi-banner-title h2 {
            font-size: 1.35rem;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
        }
        .evaluasi-badge-periode {
            background-color: rgba(255, 255, 255, 0.25);
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .evaluasi-banner-desc {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.9);
            max-width: 48rem;
            margin: 0;
            line-height: 1.4;
        }
        .evaluasi-banner-meta {
            display: flex;
            gap: 1rem;
        }
        .evaluasi-meta-box {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(4px);
            padding: 0.75rem 1.25rem;
            border-radius: 0.75rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .meta-label {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.8);
        }
        .meta-value {
            font-size: 1.15rem;
            font-weight: 700;
        }

        /* KPI Grid */
        .evaluasi-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.25rem;
        }
        .kpi-card {
            background-color: var(--card-bg, #ffffff);
            border: 1px solid var(--border-color, #e2e8f0);
            border-radius: 0.875rem;
            padding: 1.25rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px -2px rgba(0, 0, 0, 0.12);
            border-color: #93c5fd;
        }
        .dark .kpi-card {
            background-color: #1e293b;
            border-color: #334155;
            color: #f1f5f9;
        }
        .dark .kpi-card:hover {
            border-color: #3b82f6;
        }

        .card-drilldown-hint {
            margin-top: auto;
            padding-top: 0.5rem;
            border-top: 1px dashed var(--border-color, #e2e8f0);
            font-size: 0.725rem;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 0.35rem;
            font-weight: 500;
        }
        .dark .card-drilldown-hint {
            border-color: #334155;
            color: #94a3b8;
        }
        .kpi-card:hover .card-drilldown-hint {
            color: #2563eb;
        }
        .dark .kpi-card:hover .card-drilldown-hint {
            color: #60a5fa;
        }

        .kpi-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .kpi-icon {
            font-size: 1.5rem;
            width: 2.5rem;
            height: 2.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.5rem;
            background-color: var(--icon-bg, #f1f5f9);
        }
        .dark .kpi-icon {
            background-color: #334155;
        }
        .kpi-badge {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.2rem 0.5rem;
            border-radius: 9999px;
        }
        .badge-success { background-color: #dcfce7; color: #166534; }
        .badge-warning { background-color: #fef9c3; color: #854d0e; }
        .badge-danger { background-color: #fee2e2; color: #991b1b; }
        .badge-info { background-color: #e0f2fe; color: #075985; }

        .dark .badge-success { background-color: #14532d; color: #86efac; }
        .dark .badge-warning { background-color: #713f12; color: #fde047; }
        .dark .badge-danger { background-color: #7f1d1d; color: #fca5a5; }
        .dark .badge-info { background-color: #0c4a6e; color: #7dd3fc; }

        .kpi-title {
            font-size: 0.95rem;
            font-weight: 600;
            margin: 0;
            color: var(--text-heading, #1e293b);
        }
        .dark .kpi-title { color: #f8fafc; }

        .kpi-main-metric {
            display: flex;
            align-items: baseline;
            gap: 0.35rem;
        }
        .metric-num {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--text-num, #0f172a);
        }
        .dark .metric-num { color: #ffffff; }
        .metric-total {
            font-size: 0.85rem;
            color: #64748b;
        }

        /* 3 Mini Metrics Sejajar */
        .kpi-mini-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.35rem;
            background: rgba(0, 0, 0, 0.02);
            border: 1px solid var(--border-color, #e2e8f0);
            border-radius: 0.65rem;
            padding: 0.6rem 0.4rem;
            margin-bottom: 0.25rem;
        }
        .dark .kpi-mini-grid {
            background: rgba(255, 255, 255, 0.03);
            border-color: #334155;
        }
        .mini-metric-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 0.15rem;
        }
        .mini-metric-label {
            font-size: 0.68rem;
            font-weight: 600;
            color: #64748b;
            line-height: 1.2;
        }
        .dark .mini-metric-label {
            color: #94a3b8;
        }
        .mini-metric-num {
            font-size: 1.2rem;
            font-weight: 800;
            line-height: 1.2;
        }
        .mini-metric-sub {
            font-size: 0.65rem;
            color: #64748b;
            line-height: 1.2;
        }
        .dark .mini-metric-sub {
            color: #94a3b8;
        }
        .kpi-context-hint {
            font-size: 0.725rem;
            color: #64748b;
            margin-top: -0.15rem;
            margin-bottom: 0.35rem;
            line-height: 1.35;
        }
        .dark .kpi-context-hint {
            color: #94a3b8;
        }

        .kpi-breakdown {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            border-top: 1px solid var(--border-color, #e2e8f0);
            padding-top: 0.75rem;
            font-size: 0.8rem;
        }
        .dark .kpi-breakdown { border-color: #334155; }

        .breakdown-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            padding: 0.2rem 0.35rem;
            border-radius: 0.375rem;
            transition: background-color 0.15s ease;
        }
        .breakdown-row:hover {
            background-color: #f1f5f9;
        }
        .dark .breakdown-row:hover {
            background-color: #334155;
        }
        .text-success { color: #16a34a; }
        .text-warning { color: #d97706; }
        .text-danger { color: #dc2626; }
        .text-primary { color: #2563eb; }
        .text-muted { color: #64748b; }

        .dark .text-success { color: #4ade80; }
        .dark .text-warning { color: #fbbf24; }
        .dark .text-danger { color: #f87171; }
        .dark .text-primary { color: #60a5fa; }
        .dark .text-muted { color: #94a3b8; }

        .dark .evaluasi-dashboard-wrapper {
            --eval-budget-increase-text: #fbbf24;
        }
        .evaluasi-dashboard-wrapper .budget-increase-warning {
            color: var(--eval-budget-increase-text);
        }

        /* Table Section */
        .evaluasi-section-table {
            background-color: var(--card-bg, #ffffff);
            border: 1px solid var(--border-color, #e2e8f0);
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
        }
        .dark .evaluasi-section-table {
            background-color: #1e293b;
            border-color: #334155;
        }

        .table-header-bar {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border-color, #e2e8f0);
        }
        .dark .table-header-bar { border-color: #334155; }

        .table-header-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .table-header-title h3 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0;
            color: var(--text-heading, #1e293b);
        }
        .dark .table-header-title h3 { color: #f8fafc; }
        .table-header-sub {
            font-size: 0.825rem;
            color: #64748b;
            margin-top: 0.25rem;
        }
        .dark .table-header-sub { color: #94a3b8; }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        .evaluasi-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.825rem;
            text-align: left;
        }
        .evaluasi-table th {
            padding: 0.6rem 0.75rem;
            border: 1px solid #cbd5e1;
            font-weight: 600;
        }
        .dark .evaluasi-table th {
            border-color: #475569;
        }

        .th-no { width: 3rem; text-align: center; background-color: #f8fafc; }
        .th-unit { width: 10rem; background-color: #f8fafc; }
        .th-center { text-align: center; background-color: #f8fafc; }

        .dark .th-no, .dark .th-unit, .dark .th-center {
            background-color: #0f172a;
            color: #f1f5f9;
        }

        .th-group {
            text-align: center;
            font-size: 0.8rem;
            color: #ffffff;
        }
        .group-prop { background-color: #1e40af; }
        .group-budget { background-color: #0d9488; }
        .group-output { background-color: #d97706; }
        .group-lini { background-color: #4f46e5; }
        .group-lpj { background-color: #b91c1c; }

        .th-sub {
            background-color: #f1f5f9;
            font-size: 0.75rem;
            text-align: center;
            color: #334155;
        }
        .dark .th-sub {
            background-color: #1e293b;
            color: #cbd5e1;
        }
        .th-danger { color: #dc2626 !important; font-weight: 700; }
        .dark .th-danger { color: #f87171 !important; }

        .evaluasi-table td {
            padding: 0.6rem 0.75rem;
            border: 1px solid #e2e8f0;
        }
        .dark .evaluasi-table td {
            border-color: #334155;
        }
        .evaluasi-table tr:hover {
            background-color: #f8fafc;
        }
        .dark .evaluasi-table tr:hover {
            background-color: #334155;
        }

        .td-no { text-align: center; color: #64748b; }
        .td-unit { font-weight: 600; }
        .td-center { text-align: center; }
        .pill-event {
            background-color: #e2e8f0;
            padding: 0.15rem 0.5rem;
            border-radius: 0.375rem;
            font-weight: 600;
        }
        .dark .pill-event {
            background-color: #475569;
            color: #f8fafc;
        }
        .cell-danger {
            background-color: #fef2f2;
            color: #b91c1c;
        }
        .dark .cell-danger {
            background-color: rgba(185, 28, 28, 0.2);
            color: #fca5a5;
        }
        .td-empty {
            text-align: center;
            padding: 2rem;
            color: #94a3b8;
        }

        .kpi-source-note {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.715rem;
            font-weight: 500;
            color: #0369a1;
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 0.375rem;
            padding: 0.2rem 0.5rem;
            margin-top: -0.25rem;
            margin-bottom: 0.35rem;
            width: fit-content;
            line-height: 1.25;
        }
        .dark .kpi-source-note {
            color: #7dd3fc;
            background-color: rgba(3, 105, 161, 0.2);
            border-color: rgba(56, 189, 248, 0.3);
        }
        .kpi-source-note .source-icon {
            font-size: 0.8rem;
            line-height: 1;
        }

        .table-footnote {
            display: flex;
            align-items: flex-start;
            gap: 0.35rem;
            margin-top: 0.75rem;
            font-size: 0.75rem;
            color: #64748b;
            line-height: 1.4;
            padding: 0.5rem 0.75rem;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
        }
        .dark .table-footnote {
            color: #94a3b8;
            background-color: #1e293b;
            border-color: #334155;
        }
        .table-footnote .footnote-asterisk {
            color: #d97706;
            font-weight: 700;
            font-size: 0.85rem;
        }
        .dark .table-footnote .footnote-asterisk {
            color: #fbbf24;
        }
    </style>
</x-filament-panels::page>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekap Project</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 35px;
        }

        .header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .header p {
            color: #666;
            font-size: 14px;
        }

        /* Filter Section */
        .filter-section {
            --filter-bg: #f8fafc;
            --filter-text: #333;
            --filter-muted: #475569;
            --filter-border: #e2e8f0;
            --filter-input-bg: #fff;
            --filter-hover-border: #94a3b8;
            --filter-focus: #667eea;
            background: var(--filter-bg);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 30px;
            border: 2px solid var(--filter-border);
        }

        .dark .filter-section {
            --filter-bg: #1e293b;
            --filter-text: #f1f5f9;
            --filter-muted: #cbd5e1;
            --filter-border: #475569;
            --filter-input-bg: #0f172a;
            --filter-hover-border: #94a3b8;
            --filter-focus: #a5b4fc;
            color-scheme: dark;
        }

        .filter-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--filter-text);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--filter-text);
            font-weight: 600;
            font-size: 14px;
        }

        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--filter-border);
            border-radius: 8px;
            font-size: 14px;
            color: var(--filter-text);
            background-color: var(--filter-input-bg);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .form-group select:hover {
            border-color: var(--filter-hover-border);
        }

        .form-group select:focus {
            outline: none;
            border-color: var(--filter-focus);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .filter-section small {
            display: block;
            margin-top: 8px;
            color: var(--filter-muted);
            line-height: 1.5;
        }

        .btn-container {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
        }

        .icon {
            width: 18px;
            height: 18px;
        }

        /* Preview Section */
        .preview-section {
            margin-top: 30px;
        }

        .preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }

        .preview-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
        }

        .data-count {
            background: #667eea;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        /* Budget Summary Cards */
        .budget-summary-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .budget-summary-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px 20px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .budget-summary-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
        }

        .budget-summary-card.card-total {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            border: none;
            color: #ffffff;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.25);
        }

        .budget-summary-card.card-total:hover {
            box-shadow: 0 8px 24px rgba(79, 70, 229, 0.35);
        }

        .budget-summary-card.card-spp {
            background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%);
            border-left: 4px solid #10b981;
        }

        .budget-summary-card.card-bos {
            background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);
            border-left: 4px solid #f59e0b;
        }

        .budget-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .budget-card-title {
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
        }

        .card-total .budget-card-title {
            color: rgba(255, 255, 255, 0.9);
        }

        .budget-card-badge {
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
            white-space: nowrap;
        }

        .budget-card-icon-pill {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 6px;
        }

        .card-spp .budget-card-icon-pill {
            background: #d1fae5;
            color: #065f46;
        }

        .card-bos .budget-card-icon-pill {
            background: #fef3c7;
            color: #92400e;
        }

        .budget-card-value {
            font-size: 22px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
            line-height: 1.2;
        }

        .card-total .budget-card-value {
            color: #ffffff;
            font-size: 24px;
        }

        .card-spp .budget-card-value {
            color: #047857;
        }

        .card-bos .budget-card-value {
            color: #b45309;
        }

        .budget-card-subtext {
            font-size: 12px;
            color: #94a3b8;
        }

        .card-total .budget-card-subtext {
            color: rgba(255, 255, 255, 0.85);
        }

        /* Table Styles */
        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        thead th {
            padding: 14px 12px;
            text-align: left;
            font-weight: 600;
            white-space: nowrap;
        }

        tbody tr {
            border-bottom: 1px solid #e2e8f0;
            transition: background 0.2s;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        tbody td {
            padding: 12px;
            color: #475569;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #94a3b8;
            font-style: italic;
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .btn-container {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }

            .budget-summary-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>📊 Cetak Rekap Project</h1>
            <p>Yayasan Santo Yakobus</p>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-title">
                <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z">
                    </path>
                </svg>
                Filter Data
            </div>

            <form id="filterForm" method="GET" action="{{ route('program-kerja.cetak-rekap') }}">
                <div class="filter-grid">
                    <div class="form-group">
                        <label for="organization">Unit / Divisi</label>
                        <select name="organization" id="organization">
                            @if (Auth::user()->hasRole(['UNIT', 'KEPALA_UNIT']))
                            <option value="{{ Auth::user()->id_organization }}" selected>
                                {{ $organizations->first()->nama_organization }}
                            </option>
                            @else
                            <option value="all" {{ $filterOrganization == 'all' ? 'selected' : '' }}>Semua Unit/division
                            </option>
                            @foreach ($organizations as $org)
                            <option value="{{ $org->id }}"
                                {{ $filterOrganization == $org->id ? 'selected' : '' }}>
                                {{ $org->nama_organization }}
                            </option>
                            @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="tahun_ajaran">Tahun Ajaran</label>
                        <select name="tahun_ajaran" id="tahun_ajaran">
                            <option value="all" {{ $filterTahunAjaran == 'all' ? 'selected' : '' }}>Semua Tahun Ajaran</option>
                            @foreach ($tahunAjarans as $tahun)
                            <option value="{{ $tahun->id }}" {{ $filterTahunAjaran == $tahun->id ? 'selected' : '' }}>
                                {{ $tahun->tahun_pelajaran }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                <div class="form-group">
                    <label for="status_approval">Status Approval</label>
                    <select name="status_approval" id="status_approval">
                        <option value="all" {{ $filterStatus == 'all' ? 'selected' : '' }}>Semua Status</option>
                        @foreach ($statusApproval as $value => $label)
                        <option value="{{ $value }}" {{ $filterStatus == $value ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="budget_filter">Filter Sumber / Tipe Budget</label>
                    <select name="budget_filter" id="budget_filter">
                        <option value="exclude_all" {{ ($filterBudgetFilter ?? 'exclude_all') == 'exclude_all' ? 'selected' : '' }}>Bukan Dana BOS, Bukan Project Investasi</option>
                        <option value="exclude_bos" {{ ($filterBudgetFilter ?? '') == 'exclude_bos' ? 'selected' : '' }}>Kecualikan Dana BOS</option>
                        <option value="exclude_investasi" {{ ($filterBudgetFilter ?? '') == 'exclude_investasi' ? 'selected' : '' }}>Kecualikan Project Investasi</option>
                        <option value="show_all" {{ ($filterBudgetFilter ?? '') == 'show_all' ? 'selected' : '' }}>Tampilkan Semua (SPP, BOS & Investasi)</option>
                        <option value="only_bos" {{ ($filterBudgetFilter ?? '') == 'only_bos' ? 'selected' : '' }}>BOS / non-investasi</option>
                        <option value="only_investasi" {{ ($filterBudgetFilter ?? '') == 'only_investasi' ? 'selected' : '' }}>Investasi / non-BOS</option>
                        <option value="only_bos_investasi" {{ ($filterBudgetFilter ?? '') == 'only_bos_investasi' ? 'selected' : '' }}>BOS / investasi</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="investasi">Tampilkan Investasi?</label>
                    <select name="investasi" id="investasi">
                        <option value="all" {{ $filterInvestasi == 'all' ? 'selected' : '' }}>Semua Project</option>
                        <option value="non-investasi" {{ $filterInvestasi == 'non-investasi' ? 'selected' : '' }}>Hanya Project Non-Investasi</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="budget_phase">Fase Budget</label>
                    <select name="budget_phase" id="budget_phase">
                        <option value="design" {{ $filterBudgetPhase == 'design' ? 'selected' : '' }}>Design</option>
                        <option value="planning" {{ $filterBudgetPhase == 'planning' ? 'selected' : '' }}>Planning</option>
                        <option value="preparation" {{ $filterBudgetPhase == 'preparation' ? 'selected' : '' }}>Preparation</option>
                        <option value="realisasi" {{ in_array($filterBudgetPhase, ['realisasi', 'reporting']) ? 'selected' : '' }}>Reporting</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="detail_level">Tingkat Rincian</label>
                    <select name="detail_level" id="detail_level">
                        @foreach(\App\Services\Budget\RekapBudgetDetails::LEVELS as $value => $label)
                            <option value="{{ $value }}" @selected($detailLevel === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small>Event dan frekuensi tampil bertingkat di bawah Project. PDF dan sheet utama Excel mengikuti susunan ini; sheet kedua Excel menyediakan transaksi dasar.</small>
                </div>
                <div class="form-group">
                    <label for="only_budgeted">Hanya yang Beranggaran?</label>
                    <select name="only_budgeted" id="only_budgeted">
                        <option value="0" {{ ($filterOnlyBudgeted ?? '0') == '0' ? 'selected' : '' }}>Semua Project</option>
                        <option value="1" {{ ($filterOnlyBudgeted ?? '') == '1' ? 'selected' : '' }}>Hanya Project dengan Event Berbudget</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="strict_planning">Approved Planning</label>
                    <select name="strict_planning" id="strict_planning">
                        <option value="0" @selected(!$strictPlanning)>Seluruh Planning sesuai filter</option>
                        <option value="1" @selected($strictPlanning)>Hanya proposal disetujui</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="approved_preparation">Approved Preparation</label>
                    <select name="approved_preparation" id="approved_preparation">
                        <option value="0" @selected(!$approvedPreparation)>Tanpa syarat Approved Finance untuk operasional</option>
                        <option value="1" @selected($approvedPreparation)>Operasional Approved Finance</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="approved_reporting">Approved Reporting</label>
                    <select name="approved_reporting" id="approved_reporting">
                        <option value="0" @selected(!$approvedReporting)>Tanpa syarat Approved Finance</option>
                        <option value="1" @selected($approvedReporting)>Hanya Approved Finance</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="selisih_budget">Selisih Design vs Planning</label>
                    <select name="selisih_budget" id="selisih_budget">
                        <option value="0" @selected(!$selisihBudget)>Semua event sesuai filter</option>
                        <option value="1" @selected($selisihBudget)>Hanya event dengan selisih Design / Planning</option>
                    </select>
                    <small>Memakai filter sumber dana dan Approved Planning. Honor rutin non-event dikecualikan; honor ekskur mengikuti project terpilih.</small>
                </div>
            </div>

        <div class="btn-container">
            <button type="button" class="btn btn-secondary" onclick="resetForm()">
                <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                    </path>
                </svg>
                Reset
            </button>
            <button type="submit" class="btn btn-primary">
                <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                Terapkan Filter
            </button>
            <button type="button" class="btn btn-success" onclick="cetakPDF()">
                <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                    </path>
                </svg>
                Cetak PDF
            </button>
            <button type="button" class="btn btn-success" onclick="exportExcel()">
                <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                    </path>
                </svg>
                Export Excel
            </button>
        </div>
        </form>
    </div>

    @php
    $idSpp = \App\Models\SumberDana::where('slug', 'spp')->value('id');
    $idBos = \App\Models\SumberDana::where('slug', 'bos')->value('id');

    $totalBudget = 0;
    $totalSpp = 0;
    $totalBos = 0;

    foreach ($programKerjas as $item) {
        if (isset($item->has_custom_budget) && $item->has_custom_budget) {
            $totalAnggaranBaris = $item->custom_total_budget;
            $valSpp = $item->custom_val_spp;
            $valBos = $item->custom_val_bos;
        } else {
            $anggaran = $item->anggaranProgramKerja;
            $totalAnggaranBaris = $anggaran ? $anggaran->sum('total_budget_line') : 0;
            $valSpp = $anggaran ? $anggaran->filter(fn($a) => $a->id_sumber_dana == $idSpp || is_null($a->id_sumber_dana))->sum('total_budget_line') : 0;
            $valBos = $anggaran ? $anggaran->where('id_sumber_dana', $idBos)->sum('total_budget_line') : 0;
        }

        $totalBudget += $totalAnggaranBaris;
        $totalSpp += $valSpp;
        $totalBos += $valBos;
    }

    $displayUnit = !Auth::user()->hasRole(['UNIT', 'KEPALA_UNIT'])
        ? 'Semua Unit/Divisi'
        : (Auth::user()->organization->nama_organization ?? 'Unit Terkait');
    @endphp

    <!-- Preview Section -->
    <div class="preview-section">
        <div class="preview-header">
            <div class="preview-title">Preview Data</div>
            <div class="data-count">{{ $programKerjas->count() }} Data</div>
        </div>

        <!-- Informasi Total Budget (Dibawah Kalimat Preview Data) -->
        @php
            $totalBudget = $subTotalSemuaProject;
            $totalSpp = $totalSppSemuaProject;
            $totalBos = $totalBosSemuaProject;
            $isPreparation = ($filterBudgetPhase ?? 'all') === 'preparation';
            $isReporting = in_array(($filterBudgetPhase ?? 'all'), ['realisasi', 'reporting']);
            $hasExtraHonor = ($isPreparation || $isReporting) && ($unitHonors ?? 0) > 0;
            $displayTotalBudget = $hasExtraHonor ? ($totalBudget + $unitHonors) : $totalBudget;
            $displayTotalSpp = $hasExtraHonor ? ($totalSpp + $unitHonors) : $totalSpp;
        @endphp
        <div class="budget-summary-container">
            @if($isPreparation)
                <div class="budget-summary-card">
                    <div>Cash Sudah Diambil (Non-Honor): {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($recordedDisbursements['cash_taken']) }}</div>
                    <div>Sudah Ditransfer (Catatan Finance, Non-Honor): {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($recordedDisbursements['transfer_recorded']) }}</div>
                    <div>Pembayaran operasional Approved Finance; honor tetap pengajuan. Transfer memakai tanggal pembayaran Finance, tanpa syarat unggah bukti.</div>
                </div>
            @endif
            <div class="budget-summary-card card-total">
                <div class="budget-card-header">
                    <span class="budget-card-title">
                        @if($isPreparation)
                            Total Cash Diambil &amp; Pengajuan Non-Cash/Honor (Preparation)
                        @elseif($isReporting)
                            Total Honor &amp; Realisasi LPJ (Reporting)
                        @else
                            Total Budget Project
                        @endif
                    </span>
                    <span class="budget-card-badge">{{ $displayUnit }}</span>
                </div>
                <div class="budget-card-value">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($displayTotalBudget, false) }}</div>
                <div class="budget-card-subtext">
                    @if($hasExtraHonor)
                        {{ $programKerjas->count() }} Project (Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBudget, false) }}) + Honor Unit (Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($unitHonors, false) }})
                    @else
                        {{ $programKerjas->count() }} Project Terdata
                    @endif
                </div>
            </div>

            <div class="budget-summary-card card-spp">
                <div class="budget-card-header">
                    <span class="budget-card-title">Sumber Bukan BOS</span>
                    <span class="budget-card-icon-pill">SPP</span>
                </div>
                <div class="budget-card-value">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($displayTotalSpp, false) }}</div>
                <div class="budget-card-subtext">Sumber bukan BOS sesuai filter aktif</div>
            </div>

            <div class="budget-summary-card card-bos">
                <div class="budget-card-header">
                    <span class="budget-card-title">Dana BOS</span>
                    <span class="budget-card-icon-pill">BOS</span>
                </div>
                <div class="budget-card-value">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBos, false) }}</div>
                <div class="budget-card-subtext">Alokasi Dana BOS Pemerintah</div>
            </div>
        </div>

        @include('budget.rekap-phase-breakdown')
        @php
            $recapProjects = isset($recapDetails) ? $recapDetails['projects']->keyBy('id') : collect();
        @endphp
        @include('budget.rekap-hierarchy')
        @include('filament.widgets.anggaran.budget-reconciliation', [
            'summary' => $budgetReconciliation,
            'scope' => 'Ringkasan Design/Planning untuk project, tahun, unit, status dan sumber/kategori sesuai filter cetak. Total fase terpilih pada tabel utama mengikuti pilihan fase.',
        ])
        <p style="font-size: 12px; line-height: 1.6; margin-bottom: 16px;">
            Planning: {{ ($strictPlanning ?? false) ? 'hanya proposal disetujui (Approved Planning aktif)' : 'data terkini sesuai filter aktif' }}.
            Preparation: Cash mengikuti pengambilan; non-Cash mengikuti rincian pengajuan sesuai filter; pengajuan honor selain ditolak Finance.
            Reporting: realisasi LPJ dan pengajuan honor {{ ($approvedReporting ?? true) ? 'Approved Finance' : 'selain ditolak Finance sesuai filter aktif' }}; honor bukan realisasi nota.
            Sisa dihitung minimum nol dari Planning dikurangi Preparation bersih setelah Cash In dan Defisit; bukan saldo kas.
        </p>
        @if(isset($totalCashIn) || isset($totalDefisit) || isset($unitHonors))
        <div class="reconciliation-box" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 24px; margin-bottom: 24px; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                <div style="font-weight: 700; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                    <span>Rekonsiliasi Arus Kas &amp; Sisa Anggaran</span>
                    <span style="font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 9999px; background: #e0e7ff; color: #4338ca;">Sinkron Scorecard Dashboard</span>
                </div>
                <div style="font-size: 12px; color: #64748b; font-weight: 500;">
                    Fase: <strong>{{ strtoupper(($filterBudgetPhase ?? 'ALL / PLANNING') === 'realisasi' ? 'reporting' : ($filterBudgetPhase ?? 'ALL / PLANNING')) }}</strong>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
                <div style="background: #f8fafc; border-radius: 8px; padding: 10px 14px; border: 1px solid #e2e8f0;">
                    <span style="display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; color: #64748b;">Subtotal Project</span>
                    <span style="display: block; font-size: 15px; font-weight: 700; color: #1e293b; margin-top: 2px;">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBudget, false) }}</span>
                    <span style="display: block; font-size: 10.5px; color: #64748b; margin-top: 4px; line-height: 1.3;">Akumulasi RAB Project (sudah termasuk honor kegiatan &amp; narasumber)</span>
                </div>
                @if(($unitHonors ?? 0) > 0)
                <div style="background: #f8fafc; border-radius: 8px; padding: 10px 14px; border: 1px solid #e2e8f0;" title="Honor non-event rutin bulanan (Bina Prestasi Akademik, Non-Akademik & Pendalaman Materi) sesuai cakupan fase dan filter approval. Di luar honor kegiatan/narasumber yang sudah melekat di Subtotal Project.">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 4px;">
                        <span style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #4f46e5;">Honor Terpusat (Bina Prestasi &amp; PM)</span>
                        <span style="font-size: 10px; cursor: help; color: #4338ca; background: #e0e7ff; border-radius: 9999px; padding: 1px 6px; font-weight: 600;" title="Honor rutin bulanan non-event (Bina Prestasi Akademik, Non-Akademik & Pendalaman Materi) unit SMP & SMA sesuai cakupan fase dan filter approval. Honor kegiatan lainnya sudah melekat di Subtotal Project.">Non-Event</span>
                    </div>
                    <span style="display: block; font-size: 15px; font-weight: 700; color: #4f46e5; margin-top: 2px;">+ Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($unitHonors, false) }}</span>
                    <span style="display: block; font-size: 10.5px; color: #64748b; margin-top: 4px; line-height: 1.3;">Rutin bulanan disetujui Keuangan (di luar RAB project)</span>
                </div>
                @endif
                @if($isPreparation)
                <div style="background: #eff6ff; border-radius: 8px; padding: 10px 14px; border: 1px solid #bfdbfe;">
                    <span style="display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; color: #1d4ed8;">Total Pencairan (Gross)</span>
                    <span style="display: block; font-size: 15px; font-weight: 700; color: #1e40af; margin-top: 2px;">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($displayTotalBudget, false) }}</span>
                    <span style="display: block; font-size: 10.5px; color: #1d4ed8; margin-top: 4px; line-height: 1.3;">Pencairan project + honor terpusat unit</span>
                </div>
                @endif
                @if(($totalCashIn ?? 0) > 0)
                <div style="background: #f0fdf4; border-radius: 8px; padding: 10px 14px; border: 1px solid #bbf7d0;">
                    <span style="display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; color: #166534;">Total Cash In</span>
                    <span style="display: block; font-size: 15px; font-weight: 700; color: #15803d; margin-top: 2px;">- Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalCashIn, false) }}</span>
                    <span style="display: block; font-size: 10.5px; color: #166534; margin-top: 4px; line-height: 1.3;">Pengembalian sisa dana panitia kegiatan</span>
                </div>
                @endif
                @if(($totalDefisit ?? 0) > 0)
                <div style="background: #fef2f2; border-radius: 8px; padding: 10px 14px; border: 1px solid #fecaca;">
                    <span style="display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; color: #991b1b;">Total Defisit</span>
                    <span style="display: block; font-size: 15px; font-weight: 700; color: #b91c1c; margin-top: 2px;">+ Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalDefisit, false) }}</span>
                    <span style="display: block; font-size: 10.5px; color: #991b1b; margin-top: 4px; line-height: 1.3;">Klaim penggantian kelebihan biaya LPJ</span>
                </div>
                @endif
                <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border-radius: 8px; padding: 10px 14px; border: 1px solid #cbd5e1;">
                    <span style="display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #334155;">
                        @if(($filterBudgetPhase ?? 'all') === 'preparation')
                            Preparation Bersih:
                        @elseif(in_array(($filterBudgetPhase ?? 'all'), ['realisasi', 'reporting']))
                            Total Realisasi Bersih:
                        @else
                            Sisa Budget Tersedia:
                        @endif
                    </span>
                    <span style="display: block; font-size: 16px; font-weight: 800; color: #0f172a; margin-top: 2px;">
                        @if(($filterBudgetPhase ?? 'all') === 'preparation')
                            Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($danaKeluarBersih, false) }}
                        @elseif(in_array(($filterBudgetPhase ?? 'all'), ['realisasi', 'reporting']))
                            Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah(max(0, $totalBudget + ($unitHonors ?? 0)), false) }}
                        @else
                            Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($sisaBudgetTersedia ?? max(0, ($totalPlanningSemuaProject ?? $totalBudget) - ($danaKeluarBersih ?? 0)), false) }}
                        @endif
                    </span>
                    <span style="display: block; font-size: 10.5px; color: #475569; margin-top: 4px; line-height: 1.3;">
                        @if(($filterBudgetPhase ?? 'all') === 'preparation')
                            Total pencairan bersih setelah cash in &amp; defisit
                        @elseif(in_array(($filterBudgetPhase ?? 'all'), ['realisasi', 'reporting']))
                            Akumulasi realisasi LPJ + honor terpusat
                        @else
                            Sisa plafon yayasan setelah dikurangi realisasi &amp; honor
                        @endif
                    </span>
                </div>
            </div>
            <div style="margin-top: 14px; padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #6366f1; border-radius: 6px; font-size: 11.5px; color: #334155; line-height: 1.5;">
                <strong style="color: #4338ca;">ℹ️ Penjelasan Komponen Honor:</strong>
                Honorarium narasumber, juri lomba, pembicara seminar, pelatih kegiatan, dan transport/fee panitia <strong>sudah melekat di dalam Subtotal Project</strong> pada masing-masing RAB program kerja. Kolom <strong>Honor Terpusat (Bina Prestasi &amp; PM)</strong> secara khusus mencatat alokasi honor rutin bulanan non-event unit (SMP &amp; SMA) yang diajukan terpusat per bulan dan telah disetujui Keuangan.
            </div>
        </div>
        @endif

        <div class="table-container">
            <table class="recap-project-table table-readable-headings">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th style="width: 120px;">Unit / Divisi</th>
                        <th>Project</th>
                        <th>Budget Project (sesuai filter)</th>
                        <th>Sumber Bukan BOS</th>
                        <th>Dana BOS</th>
                        <th style="width: 100px;">Tanggal Mulai</th>
                        <th style="width: 100px;">Tanggal Selesai</th>
                        <th style="width: 120px;">PIC Project</th>
                        <!-- <th style="width: 120px;">Aktor (RACI)</th> -->
                    </tr>
                </thead>
                <tbody>
                    @php
                    $no = 1;
                    @endphp

                    @forelse($programKerjas as $index => $programKerja)
                    @php
                    $viewUrl = \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $programKerja->id]);
                    @endphp
                    <tr data-recap-level="project" data-project-id="{{ $programKerja->id }}" class="clickable-row" onclick="window.location.href='{{ $viewUrl }}'" style="cursor: pointer;">
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $programKerja->organization->nama_organization ?? '-' }}</td>
                        <td>
                            <a href="{{ $viewUrl }}" style="color: #667eea; text-decoration: none; font-weight: 600;" onclick="event.stopPropagation();">{{ $programKerja->nama_program_kerja }}</a>
                        </td>

                        @php
                        if (isset($programKerja->has_custom_budget) && $programKerja->has_custom_budget) {
                            $totalAnggaranBaris = $programKerja->custom_total_budget;
                            $valSpp = $programKerja->custom_val_spp;
                            $valBos = $programKerja->custom_val_bos;
                        } else {
                            $anggaran = $programKerja->anggaranProgramKerja; // Cache collection
                            $totalAnggaranBaris = $anggaran->sum('total_budget_line');

                            $valSpp = $anggaran->filter(fn($item) => $item->id_sumber_dana == $idSpp || is_null($item->id_sumber_dana))->sum('total_budget_line');
                            $valBos = $anggaran->where('id_sumber_dana', $idBos)->sum('total_budget_line');
                        }
                        @endphp

                        <td>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalAnggaranBaris, false) }}</td>
                        <td>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($valSpp, false) }}</td>
                        <td>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($valBos, false) }}</td>

                        <td class="text-center">
                            {{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}
                        </td>
                        <td class="text-center">
                            {{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}
                        </td>
                        <td>{{ App\Utils\Formater\ProgramKerjaPicPicker::get($programKerja) }}</td>
                        <!-- <td>
                            @php
                            $raciText = $programKerja->aktor->groupBy('darci.darci')
                            ->reject(fn($items, $key) => $key == '' || $key == 'Unknown')
                            ->map(function ($aktors) {
                            $darciName = $aktors->first()->darci->nama_darci ?? 'Unknown';
                            return $aktors->count() . ' ' . $darciName;
                            })->implode(', ');
                            @endphp
                            {{ $raciText ?: '-' }}
                        </td> -->
                    </tr>
                    @if(isset($recapDetails))
                        @include('budget.rekap-project-detail-rows', ['project' => $recapProjects[$programKerja->id]])
                    @endif
                    @empty
                    <tr>
                        <td colspan="9" class="text-center">Tidak ada data untuk ditampilkan</td>
                    </tr>
                    @endforelse

                    @php
                    $displayUnit = $selectedOrganizationLabel ?? '—';
                    @endphp
                    <tr>
                        <td colspan="3" class="text-right"><strong>SUBTOTAL PROJECT</strong></td>
                        <td><strong>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBudget, false) }}</strong></td>
                        <td><strong>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalSpp, false) }}</strong></td>
                        <td><strong>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBos, false) }}</strong></td>
                        <td colspan="3"></td>
                    </tr>
                    @if($hasExtraHonor)
                    <tr style="background-color: #f8fafc;">
                        <td colspan="3" class="text-right"><strong>HONOR TERPUSAT UNIT (BINA PRESTASI &amp; PM)</strong></td>
                        <td><strong style="color: #4f46e5;">+ Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($unitHonors, false) }}</strong></td>
                        <td><strong style="color: #4f46e5;">+ Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($unitHonors, false) }}</strong></td>
                        <td><strong>Rp 0</strong></td>
                        <td colspan="3"><span style="font-size: 11px; color: #64748b; font-style: italic;">Honor rutin bulanan non-event (SMP &amp; SMA) sesuai cakupan fase dan filter approval &mdash; di luar RAB project</span></td>
                    </tr>
                    @include('budget.rekap-central-detail-rows')
                    <tr style="background-color: #f1f5f9; font-size: 13.5px;">
                        <td colspan="3" class="text-right">
                            <strong>
                                @if($isPreparation)
                                    TOTAL CASH DIAMBIL &amp; PENGAJUAN NON-CASH/HONOR (PREPARATION)
                                @else
                                    TOTAL HONOR &amp; REALISASI LPJ (REPORTING)
                                @endif
                            </strong>
                        </td>
                        <td><strong style="color: #0f172a;">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($displayTotalBudget, false) }}</strong></td>
                        <td><strong style="color: #0f172a;">Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($displayTotalSpp, false) }}</strong></td>
                        <td><strong>Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBos, false) }}</strong></td>
                        <td colspan="3"></td>
                    </tr>
                    @endif
                    <tr>
                        <td colspan="9" class="text-right">
                            <strong>
                                @if($hasExtraHonor)
                                    Total {{ $isPreparation ? 'pencairan dan pengajuan honor' : 'honor dan realisasi LPJ' }} {{ $displayUnit }} : Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($displayTotalBudget, false) }}
                                @else
                                    Total project budget {{ $displayUnit }} : Rp {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($totalBudget, false) }}
                                @endif
                            </strong>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    </div>

    <script>
        function resetForm() {
            window.location.href = "{{ route('program-kerja.cetak-rekap') }}";
        }

        function getExportUrl(format) {
            const form = document.getElementById('filterForm');
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            params.set('cetak', format);
            const url = new URL(form.action, window.location.origin);
            url.search = params.toString();
            return url.toString();
        }

        function cetakPDF() {
            window.open(getExportUrl('pdf'), '_blank');
        }

        function exportExcel() {
            window.open(getExportUrl('excel'), '_blank');
        }
    </script>
</body>

</html>

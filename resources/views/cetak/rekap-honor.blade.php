<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekap Honor</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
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
            color: #1e3a8a;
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
            background: #f8fafc;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 30px;
            border: 2px solid #e2e8f0;
        }

        .filter-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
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
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            color: #333;
            background-color: #fff;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .form-group select:hover {
            border-color: #cbd5e1;
        }

        .form-group select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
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
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.4);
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
            background: #3b82f6;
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

        .budget-summary-card.card-fee {
            background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%);
            border-left: 4px solid #10b981;
        }

        .budget-summary-card.card-transport {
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

        .card-fee .budget-card-icon-pill {
            background: #d1fae5;
            color: #065f46;
        }

        .card-transport .budget-card-icon-pill {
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

        .card-fee .budget-card-value {
            color: #047857;
        }

        .card-transport .budget-card-value {
            color: #b45309;
        }

        .budget-card-subtext {
            font-size: 12px;
            color: #94a3b8;
        }

        .card-total .budget-card-subtext {
            color: rgba(255, 255, 255, 0.85);
        }

        .reconciliation-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px 24px;
            margin-bottom: 24px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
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
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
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
            vertical-align: middle;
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
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>📊 Cetak Rekap Honor</h1>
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

            <form id="filterForm" method="GET" action="{{ route('honor.cetak-rekap') }}">
                <div class="filter-grid">
                    <div class="form-group">
                        <label for="format">Format Rekap</label>
                        <select name="format" id="format">
                            <option value="per-kegiatan" {{ $filterFormat === 'per-kegiatan' ? 'selected' : '' }}>Per Kegiatan</option>
                            <option value="per-individu" {{ $filterFormat === 'per-individu' ? 'selected' : '' }}>Per Individu</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="organization">Unit / Divisi</label>
                        <select name="organization" id="organization">
                            @if (!Auth::user()->hasRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN']))
                            <option value="{{ Auth::user()->id_organization }}" selected>
                                {{ $organizations->first()->nama_organization }}
                            </option>
                            @else
                            <option value="all" {{ $filterOrganization == 'all' ? 'selected' : '' }}>Semua Unit/Divisi</option>
                            @foreach ($organizations as $org)
                            <option value="{{ $org->id }}" {{ $filterOrganization == $org->id ? 'selected' : '' }}>
                                {{ $org->nama_organization }}
                            </option>
                            @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="bulan">Bulan</label>
                        <select name="bulan" id="bulan">
                            <option value="all" {{ $filterBulan == 'all' ? 'selected' : '' }}>Semua Bulan</option>
                            @foreach (\App\Enums\Bulan::getOptions() as $value => $label)
                            <option value="{{ $value }}" {{ $filterBulan == $value ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status">Status Approval</label>
                        <select name="status" id="status">
                            <option value="all_active" {{ ($filterStatus ?? 'all_active') === 'all_active' ? 'selected' : '' }}>Semua (Pending & Approved)</option>
                            <option value="not_rejected_finance" {{ ($filterStatus ?? '') === 'not_rejected_finance' ? 'selected' : '' }}>Semua Pengajuan selain Ditolak Finance</option>
                            <option value="approved_finance" {{ ($filterStatus ?? '') === 'approved_finance' ? 'selected' : '' }}>Hanya Approved Keuangan</option>
                            <option value="pending_finance" {{ ($filterStatus ?? '') === 'pending_finance' ? 'selected' : '' }}>Menunggu Approval Keuangan (Pending)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="in_out">Kategori (IN / OUT)</label>
                        <select name="in_out" id="in_out">
                            <option value="all" {{ ($filterInOut ?? 'all') === 'all' ? 'selected' : '' }}>Semua (IN & OUT)</option>
                            <option value="IN" {{ ($filterInOut ?? '') === 'IN' ? 'selected' : '' }}>Hanya IN (Internal)</option>
                            <option value="OUT" {{ ($filterInOut ?? '') === 'OUT' ? 'selected' : '' }}>Hanya OUT (Eksternal)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="source">Tipe / Sumber</label>
                        <select name="source" id="source">
                            @foreach ($sumberOptions as $val => $lbl)
                            <option value="{{ $val }}" {{ ($filterSource ?? 'all') === $val ? 'selected' : '' }}>
                                {{ $lbl }}
                            </option>
                            @endforeach
                        </select>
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
                </div>
            </form>
        </div>

        <!-- Preview Section -->
        <div class="preview-section">
            <div class="preview-header">
                <div class="preview-title">Preview Data</div>
                <div class="data-count">{{ $records->count() }} Record</div>
            </div>

            @php
            $displayGrandTotalAll = $grandTotalAll ?? $records->sum('grand_total');
            $displayGrandTotalHonor = $grandTotalHonor ?? $records->sum('total_fee');
            $displayGrandTotalTransport = $grandTotalTransport ?? $records->sum('total_transport');
            $displayTotalIn = $totalIn ?? $records->filter(fn($r) => str_contains($r->in_out ?? '', 'IN'))->sum('grand_total');
            $displayTotalOut = $totalOut ?? $records->filter(fn($r) => str_contains($r->in_out ?? '', 'OUT'))->sum('grand_total');
            $displayTotalPenerimaCount = $totalPenerimaCount ?? ($filterFormat === 'per-individu' ? $records->count() : $records->sum('jumlah_penerima'));
            $displayCountIn = $countIn ?? $records->filter(fn($r) => str_contains($r->in_out ?? '', 'IN'))->count();
            $displayCountOut = $countOut ?? $records->filter(fn($r) => str_contains($r->in_out ?? '', 'OUT'))->count();
            $displayApprovedFinance = $totalApprovedFinance ?? $displayGrandTotalAll;
            $displayPendingFinance = $totalPendingFinance ?? 0;
            $displayCountApprovedFinance = $countApprovedFinance ?? $records->count();
            $displayCountPendingFinance = $countPendingFinance ?? 0;
            $displayAveragePerPenerima = $averagePerPenerima ?? ($displayTotalPenerimaCount > 0 ? round($displayGrandTotalAll / $displayTotalPenerimaCount) : 0);
            $displayUnit = $selectedOrganizationName ?? (!Auth::user()->hasRole(['UNIT', 'KEPALA_UNIT']) ? 'Semua Unit/Divisi' : (Auth::user()->organization->nama_organization ?? 'Unit Terkait'));
            @endphp

            <!-- Top Summary Cards (Summarizer) -->
            <div class="budget-summary-container">
                <div class="budget-summary-card card-total">
                    <div class="budget-card-header">
                        <span class="budget-card-title">Total Biaya Honor (Grand Total)</span>
                        <span class="budget-card-badge">{{ $displayUnit }}</span>
                    </div>
                    <div class="budget-card-value">Rp {{ number_format($displayGrandTotalAll, 0, ',', '.') }}</div>
                    <div class="budget-card-subtext">
                        @if($filterFormat === 'per-individu')
                            {{ $records->count() }} Individu (Rp {{ number_format($displayGrandTotalHonor, 0, ',', '.') }} Fee + Rp {{ number_format($displayGrandTotalTransport, 0, ',', '.') }} Transport)
                        @else
                            {{ $records->count() }} Kegiatan ({{ $displayTotalPenerimaCount }} Penerima) • Rp {{ number_format($displayGrandTotalHonor, 0, ',', '.') }} Fee + Rp {{ number_format($displayGrandTotalTransport, 0, ',', '.') }} Transport
                        @endif
                    </div>
                </div>

                <div class="budget-summary-card card-fee">
                    <div class="budget-card-header">
                        <span class="budget-card-title">Total Honor (Fee)</span>
                        <span class="budget-card-icon-pill">FEE</span>
                    </div>
                    <div class="budget-card-value">Rp {{ number_format($displayGrandTotalHonor, 0, ',', '.') }}</div>
                    <div class="budget-card-subtext">Akumulasi Honorarium / Jasa Narasumber &amp; Juri</div>
                </div>

                <div class="budget-summary-card card-transport">
                    <div class="budget-card-header">
                        <span class="budget-card-title">Total Biaya Transport</span>
                        <span class="budget-card-icon-pill">TRANSPORT</span>
                    </div>
                    <div class="budget-card-value">Rp {{ number_format($displayGrandTotalTransport, 0, ',', '.') }}</div>
                    <div class="budget-card-subtext">Akumulasi Alokasi Biaya Transportasi</div>
                </div>
            </div>

            <!-- Rekapitulasi Distribusi & Kategori Honor (Sinkron Scorecard & Pengajuan) -->
            <div class="reconciliation-box">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                    <div style="font-weight: 700; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                        <span>Distribusi &amp; Kategori Biaya Honor</span>
                        <span style="font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 9999px; background: #e0e7ff; color: #4338ca;">Sinkron Pengajuan Honor</span>
                    </div>
                    <div style="font-size: 12px; color: #64748b; font-weight: 500;">
                        Format: <strong>{{ strtoupper(str_replace('-', ' ', $filterFormat)) }}</strong> | Bulan: <strong>{{ strtoupper($filterBulan != 'all' ? \App\Enums\Bulan::fromInt((int)$filterBulan) : 'SEMUA BULAN') }}</strong>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
                    <div style="background: #f0fdf4; border-radius: 8px; padding: 10px 14px; border: 1px solid #bbf7d0;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 4px;">
                            <span style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #166534;">Honor Internal (IN)</span>
                            <span style="font-size: 10px; color: #166534; background: #dcfce7; border-radius: 9999px; padding: 1px 6px; font-weight: 600;">Internal</span>
                        </div>
                        <span style="display: block; font-size: 15px; font-weight: 700; color: #15803d; margin-top: 2px;">Rp {{ number_format($displayTotalIn, 0, ',', '.') }}</span>
                        <span style="display: block; font-size: 10.5px; color: #166534; margin-top: 4px; line-height: 1.3;">{{ $displayCountIn }} orang • Guru &amp; pegawai internal yayasan</span>
                    </div>

                    <div style="background: #eff6ff; border-radius: 8px; padding: 10px 14px; border: 1px solid #bfdbfe;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 4px;">
                            <span style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #1d4ed8;">Honor Eksternal (OUT)</span>
                            <span style="font-size: 10px; color: #1d4ed8; background: #dbeafe; border-radius: 9999px; padding: 1px 6px; font-weight: 600;">Eksternal</span>
                        </div>
                        <span style="display: block; font-size: 15px; font-weight: 700; color: #1e40af; margin-top: 2px;">Rp {{ number_format($displayTotalOut, 0, ',', '.') }}</span>
                        <span style="display: block; font-size: 10.5px; color: #1d4ed8; margin-top: 4px; line-height: 1.3;">{{ $displayCountOut }} orang • Pelatih, juri &amp; narasumber luar</span>
                    </div>

                    <div style="background: #f8fafc; border-radius: 8px; padding: 10px 14px; border: 1px solid #e2e8f0;">
                        <span style="display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; color: #64748b;">Total Penerima Honor</span>
                        <span style="display: block; font-size: 15px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ $displayTotalPenerimaCount }} Orang</span>
                        <span style="display: block; font-size: 10.5px; color: #64748b; margin-top: 4px; line-height: 1.3;">Akumulasi individu penerima honorarium</span>
                    </div>

                    @if(($displayApprovedFinance ?? 0) > 0)
                    <div style="background: #ecfdf5; border-radius: 8px; padding: 10px 14px; border: 1px solid #a7f3d0;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 4px;">
                            <span style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #047857;">Approved Keuangan</span>
                            <span style="font-size: 10px; color: #047857; background: #d1fae5; border-radius: 9999px; padding: 1px 6px; font-weight: 600;">Approved</span>
                        </div>
                        <span style="display: block; font-size: 15px; font-weight: 700; color: #065f46; margin-top: 2px;">Rp {{ number_format($displayApprovedFinance, 0, ',', '.') }}</span>
                        <span style="display: block; font-size: 10.5px; color: #047857; margin-top: 4px; line-height: 1.3;">{{ $displayCountApprovedFinance }} pengajuan telah disetujui Finance</span>
                    </div>
                    @endif

                    @if(($displayPendingFinance ?? 0) > 0)
                    <div style="background: #fffbeb; border-radius: 8px; padding: 10px 14px; border: 1px solid #fde68a;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 4px;">
                            <span style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #b45309;">Pending Keuangan</span>
                            <span style="font-size: 10px; color: #b45309; background: #fef3c7; border-radius: 9999px; padding: 1px 6px; font-weight: 600;">Pending</span>
                        </div>
                        <span style="display: block; font-size: 15px; font-weight: 700; color: #92400e; margin-top: 2px;">Rp {{ number_format($displayPendingFinance, 0, ',', '.') }}</span>
                        <span style="display: block; font-size: 10.5px; color: #b45309; margin-top: 4px; line-height: 1.3;">{{ $displayCountPendingFinance }} pengajuan menunggu verifikasi Finance</span>
                    </div>
                    @endif

                    <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border-radius: 8px; padding: 10px 14px; border: 1px solid #cbd5e1;">
                        <span style="display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #334155;">Rata-Rata Diterima:</span>
                        <span style="display: block; font-size: 16px; font-weight: 800; color: #0f172a; margin-top: 2px;">Rp {{ number_format($displayAveragePerPenerima, 0, ',', '.') }}</span>
                        <span style="display: block; font-size: 10.5px; color: #475569; margin-top: 4px; line-height: 1.3;">Rata-rata honor per individu penerima</span>
                    </div>
                </div>

                <div style="margin-top: 14px; padding: 10px 14px; background: #eff6ff; border-left: 4px solid #3b82f6; border-radius: 6px; font-size: 11px; color: #1e40af; line-height: 1.4;">
                    <strong>ℹ Penjelasan Komponen Honor:</strong> Rekapitulasi honor mencakup akumulasi honorarium (fee narasumber, juri lomba, pembicara seminar, pelatih kegiatan/ekskur) serta biaya transport baik untuk tenaga pendidik/kependidikan internal (IN) maupun eksternal (OUT). Data di atas disinkronkan secara realtime sesuai filter unit, bulan, status approval, kategori, dan sumber yang dipilih.
                </div>
            </div>

            <div class="table-container">
                @if($filterFormat === 'per-individu')
                <table>
                    <thead>
                        <tr>
                            <th style="width: 50px;" class="text-center">No</th>
                            <th>Unit / Divisi</th>
                            <th>Nama Pegawai</th>
                            <th style="width: 90px;" class="text-center">IN / OUT</th>
                            <th style="width: 120px;" class="text-center">Bulan</th>
                            <th>Daftar Kegiatan</th>
                            <th style="width: 150px;" class="text-right">Total Honor</th>
                            <th style="width: 150px;" class="text-right">Total Transport</th>
                            <th style="width: 150px;" class="text-right">Grand Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                        $grandTotalHonor = 0;
                        $grandTotalTransport = 0;
                        $grandTotalAll = 0;
                        @endphp
                        @forelse($records as $index => $record)
                        @php
                        $grandTotalHonor += $record->total_fee;
                        $grandTotalTransport += $record->total_transport;
                        $grandTotalAll += $record->grand_total;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $record->unit ?? '-' }}</td>
                            <td><strong>{{ !empty($record->nama_employee) ? strtoupper($record->nama_employee) : '-' }}</strong></td>
                            <td class="text-center">
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-weight: 600; font-size: 11px; background-color: {{ $record->in_out === 'IN' ? '#dcfce7; color: #166534;' : ($record->in_out === 'OUT' ? '#e0f2fe; color: #075985;' : '#fef3c7; color: #92400e;') }}">
                                    {{ $record->in_out ?? '-' }}
                                </span>
                            </td>
                            <td class="text-center">{{ \App\Enums\Bulan::fromInt((int)$record->bulan) }}</td>
                            <td>
                                {{ $record->kegiatan_list ?? '-' }}
                                @if(!empty($record->source_list) && $record->source_list !== '-')
                                <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                    <span style="display: inline-block; padding: 1px 6px; border-radius: 3px; background-color: #f1f5f9; border: 1px solid #cbd5e1;">{{ $record->source_list }}</span>
                                </div>
                                @endif
                            </td>
                            <td class="text-right">Rp {{ number_format($record->total_fee, 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($record->total_transport, 0, ',', '.') }}</td>
                            <td class="text-right" style="font-weight: bold; color: #1e3a8a;">Rp {{ number_format($record->grand_total, 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="no-data">Tidak ada data untuk ditampilkan</td>
                        </tr>
                        @endforelse
                        @if($records->isNotEmpty())
                        <tr style="background-color: #f1f5f9; font-weight: bold;">
                            <td colspan="6" class="text-right">TOTAL</td>
                            <td class="text-right">Rp {{ number_format($grandTotalHonor, 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($grandTotalTransport, 0, ',', '.') }}</td>
                            <td class="text-right" style="color: #1e3a8a;">Rp {{ number_format($grandTotalAll, 0, ',', '.') }}</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
                @else
                <!-- Per Kegiatan -->
                <table>
                    <thead>
                        <tr>
                            <th style="width: 50px;" class="text-center">No</th>
                            <th>Unit / Divisi</th>
                            <th>Nama Event</th>
                            <th style="width: 90px;" class="text-center">IN / OUT</th>
                            <th style="width: 120px;" class="text-center">Tanggal</th>
                            <th style="width: 80px;" class="text-center">Jml Orang</th>
                            <th>Penerima Honor</th>
                            <th style="width: 150px;" class="text-right">Total Honor</th>
                            <th style="width: 150px;" class="text-right">Total Transport</th>
                            <th style="width: 150px;" class="text-right">Grand Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                        $grandTotalHonor = 0;
                        $grandTotalTransport = 0;
                        $grandTotalAll = 0;
                        @endphp
                        @forelse($records as $index => $record)
                        @php
                        $grandTotalHonor += $record->total_fee;
                        $grandTotalTransport += $record->total_transport;
                        $grandTotalAll += $record->grand_total;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $record->unit ?? '-' }}</td>
                            <td>
                                <strong>{{ $record->kegiatan ?? '-' }}</strong>
                                @if(!empty($record->source) && $record->source !== '-')
                                <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                    <span style="display: inline-block; padding: 1px 6px; border-radius: 3px; background-color: #f1f5f9; border: 1px solid #cbd5e1;">{{ $record->source }}</span>
                                </div>
                                @endif
                            </td>
                            <td class="text-center">
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-weight: 600; font-size: 11px; background-color: {{ $record->in_out === 'IN' ? '#dcfce7; color: #166534;' : ($record->in_out === 'OUT' ? '#e0f2fe; color: #075985;' : '#fef3c7; color: #92400e;') }}">
                                    {{ $record->in_out ?? '-' }}
                                </span>
                            </td>
                            <td class="text-center">{{ $record->tanggal}}</td>
                            <td class="text-center">{{ $record->jumlah_penerima ?? 0 }}</td>
                            <td>{{ !empty($record->penerima_list) ? strtoupper($record->penerima_list) : '-' }}</td>
                            <td class="text-right">Rp {{ number_format($record->total_fee, 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($record->total_transport, 0, ',', '.') }}</td>
                            <td class="text-right" style="font-weight: bold; color: #1e3a8a;">Rp {{ number_format($record->grand_total, 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="no-data">Tidak ada data untuk ditampilkan</td>
                        </tr>
                        @endforelse
                        @if($records->isNotEmpty())
                        <tr style="background-color: #f1f5f9; font-weight: bold;">
                            <td colspan="7" class="text-right">TOTAL</td>
                            <td class="text-right">Rp {{ number_format($grandTotalHonor, 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($grandTotalTransport, 0, ',', '.') }}</td>
                            <td class="text-right" style="color: #1e3a8a;">Rp {{ number_format($grandTotalAll, 0, ',', '.') }}</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>

    <script>
        function resetForm() {
            window.location.href = "{{ route('honor.cetak-rekap') }}";
        }

        function getExportUrl(format) {
            const form = document.getElementById('filterForm');
            const url = new URL(form.action);
            const formData = new FormData(form);

            for (const [key, value] of formData.entries()) {
                if (value !== '') {
                    url.searchParams.set(key, value);
                }
            }

            url.searchParams.set('cetak', format);
            return url.toString();
        }

        function cetakPDF() {
            window.open(getExportUrl('pdf'), '_blank');
        }
    </script>
</body>

</html>

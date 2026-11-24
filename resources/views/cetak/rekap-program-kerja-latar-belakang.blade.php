<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekap Latar Belakang Project</title>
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
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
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
            vertical-align: top;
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
            <h1>📊 Cetak Rekap Latar Belakang & Kebutuhan Isu Project</h1>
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

            <form id="filterForm" method="GET" action="{{ route('program-kerja.cetak-rekap-latar-belakang') }}">
                <div class="filter-grid">
                    <div class="form-group">
                        <label for="organization">Unit / Divisi</label>
                        <select name="organization" id="organization">
                            <option value="all" {{ $filterOrganization == 'all' ? 'selected' : '' }}>Semua Unit/Divisi yang Dapat Diakses
                            </option>
                            @foreach ($organizations as $org)
                            <option value="{{ $org->id }}"
                                {{ $filterOrganization == $org->id ? 'selected' : '' }}>
                                {{ $org->nama_organization }}
                            </option>
                            @endforeach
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
                        <label for="kategori_outcome">Kategori Outcome</label>
                        <select name="kategori_outcome" id="kategori_outcome">
                            <option value="all" {{ $filterKategoriOutcome == 'all' ? 'selected' : '' }}>Semua Kategori Outcome</option>
                            @foreach ($kategoriOutcomes as $kat)
                            <option value="{{ $kat->id }}" {{ $filterKategoriOutcome == $kat->id ? 'selected' : '' }}>
                                {{ $kat->kategori_outcome }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="show_outcome">Tampilkan Kategori & Outcome di Kolom Baru?</label>
                        <select name="show_outcome" id="show_outcome">
                            <option value="0" {{ !$showOutcome ? 'selected' : '' }}>Tidak (Sembunyikan)</option>
                            <option value="1" {{ $showOutcome ? 'selected' : '' }}>Ya (Tampilkan Kolom Kategori & Outcome)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="show_status_approval">Tampilkan Status Approval di Kolom Baru?</label>
                        <select name="show_status_approval" id="show_status_approval">
                            <option value="0" {{ !$showStatusApproval ? 'selected' : '' }}>Tidak (Sembunyikan)</option>
                            <option value="1" {{ $showStatusApproval ? 'selected' : '' }}>Ya (Tampilkan Kolom Status)</option>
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

        <!-- Preview Section -->
        <div class="preview-section">
            <div class="preview-header">
                <div class="preview-title">Preview Data</div>
                <div class="data-count">{{ $programKerjas->count() }} Data</div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th style="width: 130px;">Unit / Divisi</th>
                            <th style="width: 220px;">Project</th>
                            @if($showOutcome)
                            <th style="width: 140px;">Kategori Outcome</th>
                            <th style="width: 220px;">Outcome</th>
                            @endif
                            <th>Latar Belakang Kebutuhan Isu</th>
                            <th style="width: 110px;">Tanggal Mulai</th>
                            <th style="width: 110px;">Tanggal Selesai</th>
                            <th style="width: 130px;">PIC Project</th>
                            @if($showStatusApproval)
                            <th style="width: 150px;">Status Approval</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @php
                        $filteredPrograms = $programKerjas;
                        @endphp

                        @forelse($filteredPrograms as $index => $programKerja)
                        @php
                        $viewUrl = \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $programKerja->id]);
                        @endphp
                        <tr class="clickable-row" onclick="window.location.href='{{ $viewUrl }}'" style="cursor: pointer;">
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $programKerja->organization->nama_organization ?? '-' }}</td>
                            <td>
                                <a href="{{ $viewUrl }}" style="color: #667eea; text-decoration: none; font-weight: 600;" onclick="event.stopPropagation();"><strong>{{ $programKerja->nama_program_kerja }}</strong></a>
                            </td>
                            @if($showOutcome)
                            <td>{{ $programKerja->kategoriOutcome->kategori_outcome ?? '-' }}</td>
                            <td style="white-space: pre-line; text-align: left;">{!! nl2br(e(App\Utils\Formater\OutcomeFormatter::format($programKerja))) !!}</td>
                            @endif
                            <td style="white-space: pre-line; text-align: justify; text-align-last: left;">{{ $programKerja->latar_belakang_kebutuhan_isu ?? '-' }}</td>
                            <td class="text-center">
                                {{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}
                            </td>
                            <td class="text-center">
                                {{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}
                            </td>
                            <td style="white-space: pre-line;">{{ App\Utils\Formater\ProgramKerjaPicPicker::getWithNewline($programKerja) ?? '-' }}</td>
                            @if($showStatusApproval)
                            <td>
                                <span style="display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;
                                    @if($programKerja->status_approval?->getColor() === 'success') background-color: #d1fae5; color: #065f46;
                                    @elseif($programKerja->status_approval?->getColor() === 'danger') background-color: #fee2e2; color: #991b1b;
                                    @elseif($programKerja->status_approval?->getColor() === 'info') background-color: #e0f2fe; color: #075985;
                                    @else background-color: #f3f4f6; color: #374151; @endif">
                                    {{ $programKerja->status_approval?->getLabel() ?? '-' }}
                                </span>
                            </td>
                            @endif
                        </tr>
                        @empty
                        @php
                            $colspan = 7 + ($showOutcome ? 2 : 0) + ($showStatusApproval ? 1 : 0);
                        @endphp
                        <tr>
                            <td colspan="{{ $colspan }}" class="text-center">Tidak ada data untuk ditampilkan</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function resetForm() {
            window.location.href = "{{ route('program-kerja.cetak-rekap-latar-belakang') }}";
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

        function exportExcel() {
            window.open(getExportUrl('excel'), '_blank');
        }
    </script>
</body>

</html>

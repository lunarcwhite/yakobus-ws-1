<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekap Program Kerja</title>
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
        }

        .text-center {
            text-align: center;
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
            <h1>📊 Cetak Rekap Program Kerja</h1>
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
                            <option value="all" {{ $filterOrganization == 'all' ? 'selected' : '' }}>Semua Unit
                            </option>
                            @foreach ($organizations as $org)
                                <option value="{{ $org->id }}"
                                    {{ $filterOrganization == $org->id ? 'selected' : '' }}>
                                    {{ $org->nama_organization }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- <div class="form-group">
                        <label for="tahun_ajaran">Tahun Ajaran</label>
                        <select name="tahun_ajaran" id="tahun_ajaran">
                            <option value="all" {{ $filterTahunAjaran == 'all' ? 'selected' : '' }}>Semua Tahun Ajaran</option>
                            @foreach ($tahunAjarans as $tahun)
                                <option value="{{ $tahun->id }}" {{ $filterTahunAjaran == $tahun->id ? 'selected' : '' }}>
                                    {{ $tahun->tahun_pelajaran }}
                                </option>
                            @endforeach
                        </select>
                    </div> --}}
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
                <div class="data-count">{{ $programKerjas->count() }} Data</div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th style="width: 120px;">Unit / Divisi</th>
                            <th>Project</th>
                            <th>Budget Project</th>
                            <th style="width: 100px;">Tanggal Mulai</th>
                            <th style="width: 100px;">Tanggal Selesai</th>
                            <th style="width: 150px;">Sasaran Peserta</th>
                            <th style="width: 120px;">PIC Project</th>
                            <th style="width: 120px;">Aktor (RACI)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($programKerjas as $index => $programKerja)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>{{ $programKerja->organization->nama_organization ?? '-' }}</td>
                                <td>{{ $programKerja->nama_program_kerja }}</td>
                                @php
                                    $formatBudget = 'Rp ' . number_format($programKerja->anggaranProgramKerja->sum('total_budget_line'), 0, ',', '.');
                                @endphp
                                <td>{{ $formatBudget }}</td>
                                <td class="text-center">
                                    {{ $programKerja->tanggal_mulai_rentang_program
                                        ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d/m/Y')
                                        : '-' }}
                                </td>
                                <td class="text-center">
                                    {{ $programKerja->tanggal_selesai_rentang_program
                                        ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d/m/Y')
                                        : '-' }}
                                </td>
                                <td>
                                    @if ($programKerja->sasaranPeserta->isNotEmpty())
                                        @foreach ($programKerja->sasaranPeserta as $sasaran)
                                            {{ $sasaran->jumlah_peserta }}
                                            {{ $sasaran->satuanPeserta->satuan_peserta ?? '' }}
                                            {{ $sasaran->jenjang->jenjang ?? '' }}{{ !$loop->last ? ',' : '' }}
                                        @endforeach
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $pic = $programKerja->aktor->where('id_peran', 16)->first();
                                    @endphp
                                    {{ $pic && $pic->employee ? $pic->employee->nama : '-' }}
                                </td>
                                <td>
                                    @php
                                        $raciGroups = $programKerja->aktor->groupBy(function ($item) {
                                            return $item->darci->darci ?? 'Unknown';
                                        });

                                        $raciText = [];
                                        foreach ($raciGroups as $darciCode => $aktors) {
                                            if ($darciCode != 'Unknown') {
                                                $darciName = $aktors->first()->darci->nama_darci ?? $darciCode;
                                                $raciText[] = $aktors->count() . ' ' . $darciName;
                                            }
                                        }
                                    @endphp
                                    {{ implode(', ', $raciText) ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="no-data">
                                    <svg style="width: 48px; height: 48px; margin-bottom: 10px; opacity: 0.3;"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4">
                                        </path>
                                    </svg>
                                    <br>
                                    Tidak ada data untuk ditampilkan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function resetForm() {
            document.getElementById('organization').value = 'all';
            document.getElementById('status_approval').value = 'all';
            // document.getElementById('tahun_ajaran').value = 'all';
            document.getElementById('filterForm').submit();
        }

        function cetakPDF() {
            const form = document.getElementById('filterForm');
            const organization = document.getElementById('organization').value;
            const statusApproval = document.getElementById('status_approval').value;
            // const tahunAjaran = document.getElementById('tahun_ajaran').value;

            // Buat URL dengan parameter cetak=pdf
            const url = new URL(form.action);
            url.searchParams.set('organization', organization);
            url.searchParams.set('status_approval', statusApproval);
            // url.searchParams.set('tahun_ajaran', tahunAjaran);
            url.searchParams.set('cetak', 'pdf');

            // Buka di tab baru
            window.open(url.toString(), '_blank');
        }
    </script>
</body>

</html>

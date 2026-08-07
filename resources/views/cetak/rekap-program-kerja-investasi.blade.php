<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Project Investasi</title>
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

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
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

        tbody tr.main-row {
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
            transition: background 0.2s;
        }

        tbody tr.main-row:hover {
            background: #f8fafc;
        }

        tbody td {
            padding: 12px;
            color: #475569;
        }

        /* Nested Seamless Budget Table Styling */
        .budget-row {
            background-color: #fafafa;
        }

        /* Apply border to the row wrapping the subtable, not the internal cells */
        .budget-row.last-budget-row {
            border-bottom: 2px solid #cbd5e1;
        }

        .sub-table {
            width: 100%;
            border-collapse: collapse;
        }

        .sub-table thead th {
            padding: 10px 12px;
            font-weight: 600;
            color: #334155;
            font-size: 12px;
            background: #f1f5f9;
            /* Distinct header for sub-table */
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }

        .sub-table tbody td {
            padding: 10px 12px;
            font-size: 12px;
            border-bottom: 1px solid #f1f5f9;
            background: #fafafa;
        }

        .sub-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Create visual indentation on the first column of the sub-table */
        .indent-col {
            padding-left: 60px !important;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>📊 Cetak Project Investasi</h1>
            <p>Yayasan Santo Yakobus</p>
        </div>

        <div class="filter-section">
            <div class="filter-title">
                <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                </svg>
                Filter Data
            </div>

            <form id="filterForm" method="GET" action="{{ route('program-kerja.cetak-investasi') }}">
                <div class="filter-grid">
                    <div class="form-group">
                        <label for="organization">Unit / Divisi</label>
                        <select name="organization" id="organization">
                            @if (!Auth::user()->hasRole(['PLH', 'SUPER_ADMIN']))
                            <option value="{{ Auth::user()->id_organization }}" selected>
                                {{ $organizations->first()->nama_organization }}
                            </option>
                            @else
                            <option value="all" {{ $filterOrganization == 'all' ? 'selected' : '' }}>Semua Unit/division</option>
                            @foreach ($organizations as $org)
                            <option value="{{ $org->id }}" {{ $filterOrganization == $org->id ? 'selected' : '' }}>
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
                        <label for="budget_phase">Fase Budget</label>
                        <select name="budget_phase" id="budget_phase">
                            <option value="all" {{ $filterBudgetPhase == 'all' ? 'selected' : '' }}>Semua / Active Budget</option>
                            <option value="design" {{ $filterBudgetPhase == 'design' ? 'selected' : '' }}>Desain (Design)</option>
                            <option value="planning" {{ $filterBudgetPhase == 'planning' ? 'selected' : '' }}>Perencanaan (Planning)</option>
                            <option value="preparation" {{ $filterBudgetPhase == 'preparation' ? 'selected' : '' }}>Persiapan (Preparation)</option>
                            <option value="execution" {{ $filterBudgetPhase == 'execution' ? 'selected' : '' }}>Pelaksanaan (Execution)</option>
                            <option value="realisasi" {{ $filterBudgetPhase == 'realisasi' ? 'selected' : '' }}>Realisasi (Reporting)</option>
                        </select>
                    </div>
                </div>

                <div class="btn-container">
                    <button type="button" class="btn btn-secondary" onclick="resetForm()">
                        Reset
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Terapkan Filter
                    </button>
                    <button type="button" class="btn btn-success" onclick="cetakPDF()">
                        Cetak PDF
                    </button>
                    <button type="button" class="btn btn-success" onclick="exportExcel()">
                        Export Excel
                    </button>
                </div>
            </form>
        </div>

        <div class="preview-section">
            <div class="preview-header">
                <div class="preview-title">Preview Data</div>
                @if (Auth::user()->hasRole(['PLH', 'SUPER_ADMIN']))
                <div class="data-count">{{ $programKerjas->count() }} Data</div>
                @else
                <div class="data-count">{{ $programKerjas->where('id_organization', Auth::user()->id_organization)->count() }} Data</div>
                @endif
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th style="width: 120px;">Unit / Divisi</th>
                            <th>Project</th>
                            <th>Budget Project</th>
                            <th>SPP / Uang Kegiatan</th>
                            <th>Dana Bos</th>
                            <th style="width: 100px;">Tanggal Mulai</th>
                            <th style="width: 100px;">Tanggal Selesai</th>
                            <th style="width: 120px;">PIC Project</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                        $totalBudget = 0;
                        $totalSpp = 0;
                        $totalBos = 0;
                        $idSpp = \App\Models\SumberDana::where('slug', 'spp')->value('id');
                        $idBos = \App\Models\SumberDana::where('slug', 'bos')->value('id');

                        $filteredPrograms = Auth::user()->hasRole(['PLH', 'SUPER_ADMIN'])
                        ? $programKerjas
                        : $programKerjas->where('id_organization', Auth::user()->id_organization);

                        $no = 1;
                        @endphp

                        @forelse($filteredPrograms as $index => $programKerja)
                        @php
                        $viewUrl = \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $programKerja->id]);
                        @endphp
                        <tr class="main-row clickable-row" @if($programKerja->anggaranProgramKerja->isNotEmpty()) style="border-bottom: none; cursor: pointer;" @else style="cursor: pointer;" @endif onclick="window.location.href='{{ $viewUrl }}'">
                            <td class="text-center">{{ Auth::user()->hasRole(['PLH', 'SUPER_ADMIN']) ? ($index + 1) : $no++ }}</td>
                            <td>{{ $programKerja->organization->nama_organization ?? '-' }}</td>
                            <td>
                                <a href="{{ $viewUrl }}" style="color: #667eea; text-decoration: none; font-weight: 600;" onclick="event.stopPropagation();"><strong>{{ $programKerja->nama_program_kerja }}</strong></a>
                            </td>

                            @php
                            $anggaran = (isset($filterBudgetPhase) && $filterBudgetPhase === 'design')
                                ? $programKerja->updateAnggaranProgramKerja
                                : $programKerja->anggaranProgramKerja;

                            if (isset($programKerja->has_custom_budget) && $programKerja->has_custom_budget) {
                                $totalAnggaranBaris = $programKerja->custom_total_budget;
                                $valSpp = $programKerja->custom_val_spp;
                                $valBos = $programKerja->custom_val_bos;
                            } else {
                                $totalAnggaranBaris = $anggaran->sum('total_budget_line');
                                $valSpp = $anggaran->filter(fn($item) => $item->id_sumber_dana == $idSpp || is_null($item->id_sumber_dana))->sum('total_budget_line');
                                $valBos = $anggaran->where('id_sumber_dana', $idBos)->sum('total_budget_line');
                            }

                            $totalBudget += $totalAnggaranBaris;
                            $totalSpp += $valSpp;
                            $totalBos += $valBos;
                            @endphp

                            <td>Rp {{ number_format($totalAnggaranBaris, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($valSpp, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($valBos, 0, ',', '.') }}</td>

                            <td class="text-center">
                                {{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}
                            </td>
                            <td class="text-center">
                                {{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}
                            </td>
                            <td>{{ App\Utils\Formater\ProgramKerjaPicPicker::get($programKerja) }}</td>
                        </tr>

                        @if($anggaran->isNotEmpty())
                        <tr class="budget-row last-budget-row">
                            <td colspan="9" style="padding: 0; margin: 0;">
                                <table class="sub-table">
                                    <thead>
                                        <tr>
                                            <th class="indent-col" style="width: 25%;">Budget item</th>
                                            <th style="width: 15%;">Rate</th>
                                            <th style="width: 15%;">Sumber dana</th>
                                            <th style="width: 15%;">Keterangan</th>
                                            <th class="text-center" style="width: 5%;">Qty</th>
                                            <th class="text-center" style="width: 5%;">Freq</th>
                                            <th class="text-center" style="width: 5%;">Vol</th>
                                            <th class="text-right" style="width: 15%;">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($anggaran as $item)
                                        <tr>
                                            <td class="indent-col">{{ $item->itemAnggaran->nama_item_anggaran ?? 'Item' }}</td>
                                            <td>Rp {{ number_format($item->harga_satuan, 0, ',', '.') }} / {{ $item->satuanKuantitas->satuan_kuantitas ?? 'satuan' }}</td>
                                            <td>{{ $item->sumberDana->sumber_dana ?? '-' }}</td>
                                            <td>{{ $item->keterangan ?? '-' }}</td>
                                            <td class="text-center">{{ $item->q1_kuantitas ?? 1 }} {{ $item->satuanKuantitas->satuan_kuantitas ?? '-' }}</td>
                                            <td class="text-center">{{ $item->q2_frekuensi ?? 1 }} {{ $item->satuanFrekuensi->satuan_frekuensi  ?? '-'}}</td>
                                            <td class="text-center">{{ $item->q3_volume ?? 1 }} {{ $item->satuanVolume->satuan_volume ?? '-'}}</td>
                                            <td class="text-right"><strong>Rp {{ number_format($item->total_budget_line, 0, ',', '.') }}</strong></td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                        @endif

                        @empty
                        <tr>
                            <td colspan="9" class="text-center">Tidak ada data untuk ditampilkan</td>
                        </tr>
                        @endforelse

                        @php
                        $displayUnit = Auth::user()->hasRole(['PLH', 'SUPER_ADMIN'])
                        ? 'semua unit/division'
                        : (Auth::user()->organization->nama_organization ?? 'Unit Tidak Diketahui');
                        @endphp
                        <tr>
                            <td colspan="3" class="text-right"><strong>TOTAL</strong></td>
                            <td class="text-right"><strong>Rp {{ number_format($totalBudget, 0, ',', '.') }}</strong></td>
                            <td class="text-right"><strong>Rp {{ number_format($totalSpp, 0, ',', '.') }}</strong></td>
                            <td class="text-right"><strong>Rp {{ number_format($totalBos, 0, ',', '.') }}</strong></td>
                            <td colspan="3"></td>
                        </tr>
                        <tr>
                            <td colspan="9" class="text-right">
                                <strong style="font-size: 16px;">Total project budget {{ $displayUnit }} : Rp {{ number_format($totalBudget, 0, ',', '.') }}</strong>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function resetForm() {
            document.getElementById('organization').value = 'all';
            document.getElementById('status_approval').value = 'all';
            document.getElementById('budget_phase').value = 'all';
            document.getElementById('filterForm').submit();
        }

        function cetakPDF() {
            const form = document.getElementById('filterForm');
            const organization = document.getElementById('organization').value;
            const statusApproval = document.getElementById('status_approval').value;
            const budgetPhase = document.getElementById('budget_phase').value;

            // Buat URL dengan parameter cetak=pdf
            const url = new URL(form.action);
            url.searchParams.set('organization', organization);
            url.searchParams.set('status_approval', statusApproval);
            url.searchParams.set('budget_phase', budgetPhase);
            url.searchParams.set('cetak', 'pdf');

            // Buka di tab baru
            window.open(url.toString(), '_blank');
        }

        function exportExcel() {
            const form = document.getElementById('filterForm');
            const organization = document.getElementById('organization').value;
            const statusApproval = document.getElementById('status_approval').value;
            const budgetPhase = document.getElementById('budget_phase').value;

            // Buat URL dengan parameter cetak=excel
            const url = new URL(form.action);
            url.searchParams.set('organization', organization);
            url.searchParams.set('status_approval', statusApproval);
            url.searchParams.set('budget_phase', budgetPhase);
            url.searchParams.set('cetak', 'excel');

            // Buka di tab baru / trigger download
            window.open(url.toString(), '_blank');
        }
    </script>
</body>

</html>
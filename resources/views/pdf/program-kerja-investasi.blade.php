<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Rekap PROJECT Santo Yakobus</title>
    <style>
        /* Modern Reset */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-size: 9pt;
            color: #000;
            line-height: 1.5;
            padding: 30px;
        }

        /* ================= HEADER ================= */
        .header {
            display: flex;
            align-items: center;
            border-bottom: 3px double #000000;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .header img {
            width: 80px;
            height: auto;
            margin-right: 20px;
        }

        .header-text {
            flex: 1;
            text-align: center;
        }

        .header-text h3 {
            font-size: 16pt;
            color: #000000;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .header-text h4 {
            font-size: 11pt;
            color: #000;
            margin-top: 2px;
        }

        .header-text p {
            font-size: 10pt;
            font-weight: bold;
            color: #000000;
            margin-top: 5px;
        }

        /* ================= TABLE DATA ================= */
        table.main-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table.main-table th {
            background-color: #ffffff;
            color: #000000;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 9pt;
            padding: 10px 5px;
            border: 1px solid #000000;
        }

        table.main-table td {
            padding: 8px 6px;
            border: 1px solid #000000;
            font-size: 8.5pt;
            word-wrap: break-word;
        }

        /* Zebra Striping only for main rows */
        table.main-table tbody tr.project-row:nth-child(4n-3) {
            background-color: #fafafa;
        }

        /* ================= SEAMLESS SUB-TABLE ================= */
        table.sub-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
        }

        table.sub-table th {
            background-color: #f2f2f2;
            /* Distinct background to separate from parent row */
            color: #000000;
            font-size: 8pt;
            padding: 6px;
            border-bottom: 1px solid #000000;
            border-left: 1px solid #000000;
            border-top: 1px solid #000000;
            /* Dashed line to show it's an extension */
            text-transform: capitalize;
            font-weight: bold;
        }

        table.sub-table td {
            padding: 6px;
            border-bottom: 1px solid #000000;
            border-left: 1px solid #000000;
            font-size: 8pt;
        }

        /* Remove outer borders so it fuses with the parent TD */
        table.sub-table th:first-child,
        table.sub-table td:first-child {
            border-left: none;
            padding-left: 40px;
            /* Visual indent instead of margins */
        }

        table.sub-table th:last-child,
        table.sub-table td:last-child {
            border-right: none;
        }

        table.sub-table tr:last-child td {
            border-bottom: none;
            /* Let the parent td handle the bottom-most border */
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .col-no {
            width: 5px;
        }

        .col-unit {
            width: 25px;
        }

        .col-project {
            width: 260px;
        }

        .col-budget {
            width: 100px;
        }

        .col-date {
            width: 75px;
        }

        .col-pic {
            width: 100px;
        }

        /* ================= SIGNATURE SECTION ================= */
        .signature-container {
            margin-top: 50px;
            page-break-inside: avoid;
        }

        .signature-date {
            text-align: right;
            margin-bottom: 15px;
            font-size: 12pt;
            font-style: italic;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-table th {
            background-color: #f2f2f2;
            border: 1px solid #000000;
            padding: 8px;
            font-size: 9pt;
            text-transform: uppercase;
            color: #000000;
        }

        .signature-table td {
            border: 1px solid #000000;
            height: 80px;
            vertical-align: bottom;
            padding: 10px;
            text-align: center;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }

        @media print {
            body {
                padding: 0;
            }

            .header {
                border-bottom-color: #000;
            }

            table.main-table th {
                background-color: #eee !important;
                color: #000 !important;
                border: 1px solid #000;
            }

            table.main-table td {
                border: 1px solid #000;
            }

            table.sub-table th {
                background-color: #ddd !important;
                color: #000 !important;
            }

            .signature-table th,
            .signature-table td {
                border: 1px solid #000;
            }
        }
    </style>
</head>

<body>

    <div class="header">
        <img src="{{ public_path('ico/logoyakobus-bw.png') }}" alt="Logo">
        <div class="header-text">
            <h3>YAYASAN SANTO YAKOBUS</h3>
            <h4>PROJECT INVESTASI</h4>
            <p>TAHUN AJARAN: {{ $tahunAjaran }}</p>
        </div>
    </div>

    <table class="main-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-unit">Unit / Divisi</th>
                <th class="col-project">Project</th>
                <th class="col-budget">Budget Project</th>
                <th class="col-budget">SPP (seluruh non-BOS)</th>
                <th class="col-budget">Dana Bos</th>
                <th class="col-date">Mulai</th>
                <th class="col-date">Selesai</th>
                <th>PIC Project</th>
            </tr>
        </thead>
        <tbody>
            @php
            $totalBudget = 0;
            $totalSpp = 0;
            $totalBos = 0;
            $idSpp = \App\Models\SumberDana::where('slug', 'spp')->value('id');
            $idBos = \App\Models\SumberDana::where('slug', 'bos')->value('id');
            @endphp

            @forelse($programKerjas as $index => $programKerja)
            @php
            $itemsAnggaran = (isset($filterBudgetPhase) && $filterBudgetPhase === 'design')
                ? $programKerja->updateAnggaranProgramKerja
                : $programKerja->anggaranProgramKerja;

            if (isset($programKerja->has_custom_budget) && $programKerja->has_custom_budget) {
                $subTotalBaris = $programKerja->custom_total_budget;
                $valSpp = $programKerja->custom_val_spp;
                $valBos = $programKerja->custom_val_bos;
            } else {
                $subTotalBaris = $itemsAnggaran->sum('total_budget_line');
                $valSpp = $itemsAnggaran->filter(fn($item) => $item->id_sumber_dana == $idSpp || is_null($item->id_sumber_dana))->sum('total_budget_line');
                $valBos = $itemsAnggaran->where('id_sumber_dana', $idBos)->sum('total_budget_line');
            }
            $totalBudget += $subTotalBaris;
            $hasBudget = $itemsAnggaran->isNotEmpty();
            $totalSpp += $valSpp;
            $totalBos += $valBos;
            @endphp

            <tr class="project-row">
                <td class="text-center" @if($hasBudget) style="border-bottom: none;" @endif>{{ $index + 1 }}</td>
                <td class="text-center" @if($hasBudget) style="border-bottom: none;" @endif>{{ $programKerja->organization->nama_organization ?? '-' }}</td>
                <td class="text-left" @if($hasBudget) style="border-bottom: none;" @endif><strong>{{ $programKerja->nama_program_kerja }}</strong></td>

                <td class="text-right" @if($hasBudget) style="border-bottom: none;" @endif>Rp {{ number_format($subTotalBaris, 0, ',', '.') }}</td>
                <td class="text-right" @if($hasBudget) style="border-bottom: none;" @endif>Rp {{ number_format($valSpp, 0, ',', '.') }}</td>
                <td class="text-right" @if($hasBudget) style="border-bottom: none;" @endif>Rp {{ number_format($valBos, 0, ',', '.') }}</td>

                <td class="text-center" @if($hasBudget) style="border-bottom: none;" @endif>{{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}</td>
                <td class="text-center" @if($hasBudget) style="border-bottom: none;" @endif>{{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}</td>
                <td class="text-left" style="font-size: 8.5pt; @if($hasBudget) border-bottom: none; @endif">{{ App\Utils\Formater\ProgramKerjaPicPicker::get($programKerja) }}</td>
            </tr>

            @if($hasBudget)
            <tr>
                <td colspan="9" style="padding: 0; border-top: none;">
                    <table class="sub-table">
                        <thead>
                            <tr>
                                <th class="text-left" style="width: 25%;">BUDGET ITEM</th>
                                <th class="text-left" style="width: 15%;">RATE</th>
                                <th class="text-left" style="width: 15%;">SUMBER DANA</th>
                                <th class="text-left" style="width: 15%;">KETERANGAN</th>
                                <th class="text-center" style="width: 5%;">QTY</th>
                                <th class="text-center" style="width: 5%;">FREQ</th>
                                <th class="text-center" style="width: 5%;">VOL</th>
                                <th class="text-right" style="width: 15%;">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($itemsAnggaran as $item)
                            <tr>
                                <td>{{ $item->itemAnggaran->nama_item_anggaran ?? 'Item' }}</td>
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
            $displayUnit = auth()->user()->hasRole(['PLH', 'SUPER_ADMIN'])
            ? 'semua unit/division'
            : "unit/division " . (auth()->user()->organization->nama_organization ?? '-');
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
                    <strong>Total Project Budget {{ $displayUnit }} : Rp {{ number_format($totalBudget, 0, ',', '.') }}</strong>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="signature-container">
        <p class="signature-date">Jakarta, {{ now()->translatedFormat('d F Y') }}</p>
        <table class="signature-table">
            <thead>
                <tr>
                    <th colspan="3">Lembar Persetujuan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div style="margin-bottom: 60px;">Disetujui Oleh,</div>
                        <div class="signature-name">( .................................... )</div>
                        <div style="font-size: 8pt; margin-top: 5px;">EXECUTIVE DIRECTOR</div>
                    </td>
                    <td>
                        <div style="margin-bottom: 60px;">Disetujui Oleh,</div>
                        <div class="signature-name">( .................................... )</div>
                        <div style="font-size: 8pt; margin-top: 5px;">PENGURUS BIDANG PENDIDIKAN</div>
                    </td>
                    <td>
                        <div style="margin-bottom: 60px;">Disetujui Oleh,</div>
                        <div class="signature-name">( .................................... )</div>
                        <div style="font-size: 8pt; margin-top: 5px;">KETUA PENGURUS</div>
                    </td>
                </tr>
            </tbody>
        </table>
    <div style="margin-top: 30px; border: 1px solid #000000; border-radius: 4px; padding: 12px; font-size: 7.5pt; color: #000000; page-break-inside: avoid;">
        <strong style="display: block; font-size: 8pt; margin-bottom: 6px; text-transform: uppercase; color: #000000;">Keterangan Sumber & Pengecualian Anggaran:</strong>
        <ul style="list-style-type: disc; margin-left: 15px; line-height: 1.4;">
            <li><strong>Sumber Anggaran (Fase: {{ strtoupper($filterBudgetPhase ?? 'ALL / ACTIVE') }}):</strong> 
                @if(($filterBudgetPhase ?? 'all') === 'all')
                    Anggaran diambil dari data aktif saat ini (tabel <code>anggaran_program_kerja</code>).
                @elseif($filterBudgetPhase === 'design')
                    Anggaran diambil dari data backup awal fase desain (tabel <code>update_anggaran_program_kerja</code>) atau otomatis menggunakan data aktif jika backup kosong.
                @elseif($filterBudgetPhase === 'planning')
                    Anggaran diambil dari perencanaan aktif (tabel <code>anggaran_program_kerja</code>).
                @elseif($filterBudgetPhase === 'execution')
                    Anggaran dihitung berdasarkan pengeluaran/penggunaan dana (tabel <code>penggunaan_anggaran</code>).
                @elseif($filterBudgetPhase === 'realisasi')
                    Anggaran dihitung berdasarkan laporan realisasi akhir (tabel <code>realisasi_anggaran</code>).
                @endif
            </li>
            <li><strong>SPP:</strong> Seluruh non-BOS, termasuk donasi dan sumber belum diisi. Total investasi sudah mencakup SPP dan BOS; jangan menambahkan total BOS sekali lagi.</li>
            <li><strong>Dana BOS:</strong> Menghitung baris anggaran bersumber dana dengan slug 'bos'.</li>
            <li><strong>Pengecualian:</strong> Project yang telah dihapus (deleted) tidak dihitung. Hanya menampilkan project kategori investasi.</li>
        </ul>
    </div>

</body>

</html>

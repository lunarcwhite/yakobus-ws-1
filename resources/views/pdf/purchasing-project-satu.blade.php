<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Purchasing Project</title>
    <style>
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

        .header {
            display: flex;
            align-items: center;
            border-bottom: 3px double #000;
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
            color: #000;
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
            color: #000;
            margin-top: 5px;
        }

        table.main-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table.main-table th {
            background-color: #f2f2f2;
            color: #000;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 9pt;
            padding: 10px 5px;
            border: 1px solid #000;
        }

        table.main-table td {
            padding: 8px 6px;
            border: 1px solid #000;
            font-size: 8.5pt;
            word-wrap: break-word;
            color: #000;
        }

        table.sub-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
        }

        table.sub-table th {
            background-color: #f2f2f2;
            color: #000;
            font-size: 8pt;
            padding: 6px;
            border-bottom: 1px solid #000;
            border-left: 1px solid #000;
            border-top: 1px solid #000;
            text-transform: capitalize;
            font-weight: bold;
        }

        table.sub-table td {
            padding: 6px;
            border-bottom: 1px solid #000;
            border-left: 1px solid #000;
            font-size: 8pt;
            color: #000;
        }

        table.sub-table th:first-child,
        table.sub-table td:first-child {
            border-left: none;
            padding-left: 40px;
        }

        table.sub-table th:last-child,
        table.sub-table td:last-child {
            border-right: none;
        }

        table.sub-table tr:last-child td {
            border-bottom: none;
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

        .label-col {
            width: 200px;
            font-weight: bold;
            background-color: #f2f2f2;
            color: #000;
        }

        @media print {
            body {
                padding: 0;
            }

            table.main-table th {
                background-color: #eee !important;
                color: #000 !important;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <img src="{{ public_path('ico/logoyakobus-bw.png') }}" alt="Logo">
        <div class="header-text">
            <h3>YAYASAN SANTO YAKOBUS</h3>
            <h4>DETAIL PURCHASING PROJECT</h4>
        </div>
    </div>

    {{-- Informasi Project --}}
    <table class="main-table">
        <tr>
            <td class="label-col">Nama Project</td>
            <td><strong>{{ $record->nama_program_kerja }}</strong></td>
        </tr>
        <tr>
            <td class="label-col">Unit / Divisi</td>
            <td>{{ $record->organization->nama_organization ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label-col">Status Investasi</td>
            <td>{{ $record->programKerjaInvestasi ? 'Investasi' : 'Non-Investasi' }}</td>
        </tr>
        <tr>
            <td class="label-col">Tahun Ajaran</td>
            <td>{{ $record->tahunPelajaran->tahun_pelajaran ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label-col">Tanggal Mulai</td>
            <td>{{ $record->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($record->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}</td>
        </tr>
        <tr>
            <td class="label-col">Tanggal Selesai</td>
            <td>{{ $record->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($record->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}</td>
        </tr>
        <tr>
            <td class="label-col">Status Approval</td>
            <td>{{ $record->status_approval->getLabel() ?? '-' }}</td>
        </tr>
    </table>

    {{-- Anggaran Project --}}
    <h4 style="margin: 20px 0 10px;">Rincian Anggaran</h4>
    <table class="main-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Item Anggaran</th>
                <th>Rate</th>
                <th>Sumber Dana</th>
                <th>Keterangan</th>
                <th class="text-center">QTY</th>
                <th class="text-center">FREQ</th>
                <th class="text-center">VOL</th>
                <th class="text-right">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; $grandTotal = 0; @endphp
            @forelse($record->anggaranProgramKerja as $item)
            @php $grandTotal += $item->total_budget_line; @endphp
            <tr>
                <td class="text-center">{{ $no++ }}</td>
                <td>{{ $item->itemAnggaran->nama_item_anggaran ?? '-' }}</td>
                <td>Rp {{ number_format($item->harga_satuan, 0, ',', '.') }} / {{ $item->satuanKuantitas->satuan_kuantitas ?? 'satuan' }}</td>
                <td>{{ $item->sumberDana->sumber_dana ?? '-' }}</td>
                <td>{{ $item->keterangan ?? '-' }}</td>
                <td class="text-center">{{ $item->q1_kuantitas ?? 1 }} {{ $item->satuanKuantitas->satuan_kuantitas ?? '-' }}</td>
                <td class="text-center">{{ $item->q2_frekuensi ?? 1 }} {{ $item->satuanFrekuensi->satuan_frekuensi ?? '-' }}</td>
                <td class="text-center">{{ $item->q3_volume ?? 1 }} {{ $item->satuanVolume->satuan_volume ?? '-' }}</td>
                <td class="text-right">Rp {{ number_format($item->total_budget_line, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center">Belum ada data anggaran</td>
            </tr>
            @endforelse
            <tr>
                <td colspan="8" class="text-right"><strong>TOTAL ANGGARAN PROJECT</strong></td>
                <td class="text-right"><strong>Rp {{ number_format($grandTotal, 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    <div style="margin-top: 50px; page-break-inside: avoid;">
        <p style="text-align: right; margin-bottom: 15px; font-size: 12pt; font-style: italic;">
            Jakarta, {{ now()->translatedFormat('d F Y') }}
        </p>
        <!-- <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 40%; text-align: center; padding: 10px; border: 1px solid #000; height: 100px; vertical-align: bottom;">
                    <div style="margin-bottom: 60px;">Mengetahui,</div>
                    <div style="font-weight: bold; text-decoration: underline; text-transform: uppercase;">( .................................... )</div>
                    <div style="font-size: 8pt; margin-top: 5px;">PURCHASING</div>
                </td>
                <td style="width: 60%;"></td>
            </tr>
        </table> -->
    </div>
</body>

</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget - {{ $project->nama_program_kerja }}</title>
    <style>
        body {
            font-size: 14px;
            padding: 20px;
            color: #000;
        }

        /* Excel-like Table Styling */
        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 20px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px 8px;
            text-align: left;
            vertical-align: middle;
        }

        .thick-border {
            border: 2px solid #000 !important;
        }

        /* Utility Classes */
        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .font-bold {
            font-weight: bold;
        }

        .flex-between {
            display: flex;
            justify-content: space-between;
        }

        /* Top Left Badge */
        .badge-keuangan {
            border: 2px solid #000;
            display: inline-block;
            padding: 4px 60px 4px 4px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        /* Header Information Table */
        .header-info-table th {
            width: 250px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .header-info-table th,
        .header-info-table td {
            border: 2px solid #000;
        }

        /* Main Budget Table */
        .budget-table {
            border: 2px solid #000;
        }

        .budget-table th {
            text-align: center;
            font-weight: bold;
        }

    </style>
</head>
<body>

    <div class="badge-keuangan">BAGIAN KEUANGAN</div>

    <table class="header-info-table">
        <tr>
            <th>PROGRAM</th>
            <td class="font-bold">{{ $project->nama_program_kerja }}</td>
        </tr>
        <tr>
            <th>EVENT</th>
            <td class="font-bold">{{ $event->nama_kegiatan }}</td>
        </tr>
        <tr>
            <th>RENTANG PELAKSANAAN KEGIATAN</th>
            <td class="font-bold">
                {{ \Carbon\Carbon::parse($event->tanggal_mulai_kegiatan)->translatedFormat('d F Y') }} -
                {{ \Carbon\Carbon::parse($event->tanggal_selesai_kegiatan)->translatedFormat('d F Y') }}
            </td>
        </tr>
        <tr>
            <th>KODE PROKER</th>
            <td class="font-bold">{{ $project->kode_program_kerja }}</td>
        </tr>
    </table>

    <table class="budget-table">
        <thead>
            <tr>
                <th colspan="11" style="text-align: left; border-bottom: 2px solid #000;">ANGGARAN</th>
            </tr>
            <tr>
                <th colspan="2" rowspan="2">KETERANGAN</th>
                <th colspan="2">KUANTITAS</th>
                <th colspan="2">FREKUENSI</th>
                <th colspan="2">VOLUME</th>
                <th rowspan="2">H_SATUAN</th>
                <th rowspan="2">SUMBER DANA</th>
                <th rowspan="2">JUMLAH</th>

            </tr>
            <tr>
                <th>Q1</th>
                <th>SATUAN</th>
                <th>Q2</th>
                <th>SATUAN</th>
                <th>Q3</th>
                <th>SATUAN</th>
            </tr>
        </thead>
        <tbody>
            @php $total = 0; @endphp
            @forelse($anggarans as $anggaran)
            @php $total += $anggaran->total_budget_line; @endphp
            <tr>
                <td style="width: 15%;">{{ $anggaran->itemAnggaran->nama_item_anggaran ?? '-' }}</td>
                <td style="width: 25%;">{{ $anggaran->keterangan ?? '-' }}</td>

                <td class="text-center">{{ $anggaran->q1_kuantitas ?? 1 }}</td>
                <td class="text-center">{{ $anggaran->satuanKuantitas->satuan_kuantitas ?? '-' }}</td>

                <td class="text-center">{{ $anggaran->q2_frekuensi ?? 1 }}</td>
                <td class="text-center">{{ $anggaran->satuanFrekuensi->satuan_frekuensi ?? '-' }}</td>

                <td class="text-center">{{ $anggaran->q3_volume ?? 1 }}</td>
                <td class="text-center">{{ $anggaran->satuanVolume->satuan_volume ?? '-' }}</td>

                <td>
                    <div class="flex-between">
                        <span>Rp</span>
                        <span>{{ number_format($anggaran->harga_satuan, 0, ',', '.') }}</span>
                    </div>
                </td>
                <td>{{ $anggaran->sumberDana->sumber_dana ?? 'Tunai' }}</td>

                <td>
                    <div class="flex-between">
                        <span>Rp</span>
                        <span>{{ number_format($anggaran->total_budget_line, 0, ',', '.') }}</span>
                    </div>
                </td>

            </tr>
            @empty
            <tr>
                <td colspan="11" class="text-center">Belum ada data anggaran yang diinput.</td>
            </tr>
            @endforelse

            @for($i = 0; $i < 5; $i++) <tr>
                <td>&nbsp;</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                </tr>
                @endfor
        </tbody>
        <tfoot>
            <tr class="thick-border">
                <td colspan="9" class="font-bold">TOTAL</td>
                <td colspan="2" class="font-bold">
                    <div class="flex-between" style="width: 50%;">
                        <span>Rp</span>
                        <span>{{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                </td>
            </tr>
        </tfoot>
    </table>

</body>
</html>

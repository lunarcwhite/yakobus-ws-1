<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Anggaran Program</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 20px;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #000;
            margin: 0;
            padding: 0;
            background-color: #fff;
        }

        /* Top Header Card */
        .header-card-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px 0;
            margin-bottom: 20px;
            margin-left: -10px;
            margin-right: -10px;
        }

        .card-cell {
            background-color: #fff;
            border: 1px solid #000;
            border-radius: 4px;
            padding: 10px 12px;
            vertical-align: top;
        }

        .card-label {
            font-size: 9px;
            font-weight: bold;
            color: #000;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .card-value {
            font-size: 13px;
            font-weight: bold;
            color: #000;
        }

        .card-value.highlight {
            color: #000;
            font-weight: bold;
        }

        .font-mono {
            font-family: 'Courier New', Courier, monospace;
        }

        /* Main Table Styling */
        .main-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
        }

        .main-table th {
            background-color: #f2f2f2;
            color: #000;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 0.5px;
            border: 1px solid #000;
            padding: 6px 4px;
        }

        .main-table td {
            border: 1px solid #000;
            padding: 6px 4px;
            vertical-align: middle;
            font-size: 10px;
            color: #000;
        }

        /* Zebra Stripe Rows */
        .main-table tbody tr:nth-child(even) {
            background-color: #fafafa;
        }

        /* Title / Main Table Header */
        .header-title-row th {
            background-color: #e5e5e5;
            color: #000;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
            padding: 8px;
            border: 1px solid #000;
            border-bottom: 2px solid #000;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-bold {
            font-weight: bold;
        }

        .currency {
            white-space: nowrap;
        }

        /* Footer styling */
        .main-table tfoot tr td {
            background-color: #f2f2f2;
            border-top: 2px solid #000;
            border: 1px solid #000;
            padding: 8px 6px;
            font-size: 11px;
            color: #000;
        }
    </style>
</head>
<body>

    <!-- Tabel Informasi Program (Bagian Atas) -->
    <table class="header-card-table">
        <tr>
            <td class="card-cell">
                <div class="card-label">Program</div>
                <div class="card-value">{{ $record->nama_program_kerja ?? '-' }}</div>
            </td>
            <td class="card-cell" style="width: 25%;">
                <div class="card-label">Kode Program</div>
                <div class="card-value font-mono">{{ $record->kode_program_kerja ?? '-' }}</div>
            </td>
            <td class="card-cell" style="width: 25%;">
                <div class="card-label">Anggaran</div>
                <div class="card-value highlight">Rp{{ number_format($record->updateAnggaranProgramKerja->sum('total'), 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <!-- Tabel Detail Anggaran -->
    <table class="main-table">
        <thead>
            <tr class="header-title-row">
                <th colspan="11" class="text-center" style="padding: 8px;">ANGGARAN DETAIL</th>
            </tr>

            <tr class="header-blue">
                <th colspan="2" rowspan="2" style="width: 38%;">KETERANGAN</th>
                <th colspan="2" style="width: 12%;">KUANTITAS</th>
                <th colspan="2" style="width: 12%;">FREKUENSI</th>
                <th colspan="2" style="width: 12%;">VOLUME</th>
                <th rowspan="2" style="width: 10%;">HARGA<br>SATUAN</th>
                <th rowspan="2" style="width: 11%;">JUMLAH</th>
                <th rowspan="2" style="width: 10%;">JENIS<br>BAYAR</th>
            </tr>

            <tr class="header-blue">
                <th style="width: 5%;">Q1</th>
                <th style="width: 7%;">SATUAN</th>
                <th style="width: 5%;">Q2</th>
                <th style="width: 7%;">SATUAN</th>
                <th style="width: 5%;">Q3</th>
                <th style="width: 7%;">SATUAN</th>
            </tr>
        </thead>
        <tbody>
            @php
            $totalAnggaran = 0;
            @endphp

            @forelse($record->updateAnggaranProgramKerja as $item)
            @php
            $totalAnggaran += $item->total;
            @endphp
            <tr>
                <td>
                    <div style="font-weight: bold; color: #000;">{{ $item->itemAnggaran->nama_item_anggaran ?? 'Item' }}</div>
                </td>
                <td>
                    <div style="color: #000;">{{ $item->keterangan }}</div>
                </td>
                
                <!-- Kuantitas -->
                <td class="text-center">{{ $item->q1_kuantitas }}</td>
                <td class="text-center">{{ $item->satuanKuantitas->satuan_kuantitas ?? '-' }}</td>

                <!-- Frekuensi -->
                <td class="text-center">{{ $item->q2_frekuensi }}</td>
                <td class="text-center">{{ $item->satuanFrekuensi->satuan_frekuensi ?? '-' }}</td>

                <!-- Volume -->
                <td class="text-center">{{ $item->q3_volume }}</td>
                <td class="text-center">{{ $item->satuanVolume->satuan_volume ?? '-' }}</td>

                <!-- Harga Satuan -->
                <td class="text-right currency">
                    Rp{{ number_format($item->harga_satuan, 0, ',', '.') }}
                </td>

                <!-- Jumlah Total Item -->
                <td class="text-right currency text-bold" style="color: #000;">
                    Rp{{ number_format($item->total, 0, ',', '.') }}
                </td>

                <!-- Jenis Pembayaran -->
                <td class="text-center">
                    {{ $item->jenis_pembayaran }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="11" class="text-center">Belum ada data anggaran.</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="9" class="text-bold">Total</td>
                <td class="text-right text-bold currency" style="color: #000; font-size: 11px;">
                    Rp{{ number_format($totalAnggaran, 0, ',', '.') }}
                </td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <script type="text/php">
        if ( isset($pdf) ) {
            $script = "this.print({bUI: true, bSilent: false, bShrinkToFit: true});";
            $pdf->get_cpdf()->addJS($script);
        }
    </script>

</body>
</html>

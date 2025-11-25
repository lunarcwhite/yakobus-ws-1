<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cetak Anggaran Program</title>

    <style>
        body {

            font-family: Arial, sans-serif;

            font-size: 11px;

        }



        /* Layout untuk Header Informasi Atas */

        .info-table {

            width: 100%;

            margin-bottom: 20px;

            border-collapse: collapse;

        }



        .info-table td {

            padding: 5px;

        }



        .label-cell {


            /* Sesuai gambar baris Program */

            font-weight: bold;

            width: 150px;

        }



        .label-blue {



            font-weight: bold;

        }



        /* Layout Utama Tabel Anggaran */

        .main-table {

            width: 100%;

            border-collapse: collapse;

            border: 1px solid black;

        }



        .main-table th,

        .main-table td {

            border: 1px solid black;

            padding: 4px;

        }



        /* Styling Header Biru */

        .header-blue {



            text-align: center;

            font-weight: bold;

            text-transform: uppercase;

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



        /* Utility untuk mata uang agar rapi */

        .currency {

            white-space: nowrap;

        }

    </style>

</head>

<body>



    <!-- Tabel Informasi Program (Bagian Atas) -->

    <table class="info-table">

        <tr>

            <td class="label-cell">Program</td>

            <td style="background-color: #f0f0f0;">{{ $record->nama_program_kerja ?? '-' }}</td>

        </tr>

        <tr>

            <td class="label-blue">Kode Program</td>

            <td style="background-color: #e0e0e0;">{{ $record->kode_program_kerja ?? '-' }}</td>

        </tr>

        <tr>

            <td class="label-blue">Anggaran</td>

            <!-- Hitung total anggaran dari relasi -->

            <td style="background-color: #f0f0f0;">Rp{{ number_format($record->updateAnggaranProgramKerja->sum('total'), 0, ',', '.') }}</td>

        </tr>

    </table>



    <!-- Tabel Detail Anggaran (Sesuai Gambar) -->

    <table class="main-table">

        <thead>

            <tr>

                <th colspan="11" class="header-blue" style="padding: 10px;">ANGGARAN</th>

            </tr>



            <tr class="header-blue">

                <th colspan="2" rowspan="2" style="width: 35%;">KETERANGAN</th>



                <th colspan="2">KUANTITAS</th>

                <th colspan="2">FREKUENSI</th>

                <th colspan="2">VOLUME</th>



                <th rowspan="2" style="width: 10%;">HARGA SATUAN</th>

                <th rowspan="2" style="width: 10%;">JUMLAH</th>

                <th rowspan="2" style="width: 10%;">JENIS<br>PEMBAYARAN</th>

            </tr>



            <tr class="header-blue">

                <th style="">Q1</th>

                <th style="">SATUAN</th>

                <th style="">Q2</th>

                <th style="">SATUAN</th>

                <th style="">Q3</th>

                <th style="">SATUAN</th>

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

                    {{ $item->itemAnggaran->nama_item_anggaran ?? 'Item' }}

                </td>



                <td>

                    {{ $item->keterangan }}

                </td>

                <!-- Kuantitas -->

                <td class="text-center">{{ $item->q1_kuantitas }}</td>

                <td class="text-center">{{ $item->satuanKuantitas->satuan_kuantitas }}</td>



                <!-- Frekuensi -->

                <td class="text-center">{{ $item->q2_frekuensi }}</td>

                <td class="text-center">{{ $item->satuanFrekuensi->satuan_frekuensi }}</td>



                <!-- Volume -->

                <td class="text-center">{{ $item->q3_volume }}</td>

                <td class="text-center">{{ $item->satuanVolume->satuan_volume }}</td>



                <!-- Harga Satuan -->

                <td class="text-right currency">

                    Rp{{ number_format($item->harga_satuan, 0, ',', '.') }}

                </td>



                <!-- Jumlah Total Item -->

                <td class="text-right currency">

                    Rp{{ number_format($item->total, 0, ',', '.') }}

                </td>



                <!-- Jenis Pembayaran -->

                <td class="text-center">

                    {{ $item->jenis_pembayaran }}

                </td>

            </tr>

            @empty

            <tr>

                <td colspan="10" class="text-center">Belum ada data anggaran.</td>

            </tr>

            @endforelse

        </tbody>

        <tfoot>

            <tr>

                <td colspan="9" class="text-bold">Total</td>

                <td class="text-right text-bold currency">

                    Rp{{ number_format($totalAnggaran, 0, ',', '.') }}

                </td>

                <td></td>

            </tr>

        </tfoot>

    </table>



    <script type="text/php">

        if ( isset($pdf) ) {

            // This JS runs inside the PDF Viewer, not the browser HTML

            $script = "this.print({bUI: true, bSilent: false, bShrinkToFit: true});";

            $pdf->get_cpdf()->addJS($script);

        }

    </script>



</body>

</html>

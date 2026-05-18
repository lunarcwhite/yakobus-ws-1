<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Group Cek {{ $record->no_cek }}</title>
    <style>
        @page {
            margin: 30px;
        }

        body {
            font-family: sans-serif;
            font-size: 11px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid black;
            padding: 4px;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .font-bold {
            font-weight: bold;
        }

        .header {
            margin-bottom: 20px;
            font-weight: bold;
        }

        .info-table {
            width: 50%;
            border: none;
            margin-bottom: 10px;
        }

        .info-table td {
            border: none;
            padding: 2px;
        }

        .signatures {
            margin-top: 30px;
            width: 100%;
            text-align: center;
            border-collapse: collapse;
        }

        .signatures th,
        .signatures td {
            border: 1px solid black;
            padding: 5px;
        }

        .title {
            text-align: center;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .red-box {
            background-color: red;
            color: black;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="header">YAYASAN ST. YAKOBUS</div>

    <div class="title">BUKTI PENGELUARAN TUNAI KAS/BANK</div>

    <table class="info-table">
        <tr>
            <td width="150">NO. BUKTI</td>
            <td width="10">:</td>
            <td>{{ $record->no_cek }}</td>
        </tr>
        <tr>
            <td>TANGGAL</td>
            <td>:</td>
            <td>{{ $record->tanggal ? \Carbon\Carbon::parse($record->tanggal)->translatedFormat('j F Y') : '-' }}</td>
        </tr>
        <tr>
            <td>DIBAYAR KEPADA</td>
            <td>:</td>
            <td>TUNAI</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th width="30">NO</th>
                <th>KODE</th>
                <th>PROGRAM</th>
                <th>Event</th>
                <th>URAIAN</th>
                <th>JUMLAH</th>
                <th width="50">UNIT</th>
            </tr>
        </thead>
        <tbody>
            @php $total = 0; @endphp
            @foreach($record->pengajuanPencairanAnggaran as $index => $pengajuan)
            @php
            // dd($pengajuan);
            $kode = $record->no_cek . '.' . str_pad($index + 1, 2, '0', STR_PAD_LEFT);

            if ($pengajuan->id_tgl_frekuensi) {
            $program = $pengajuan->tanggalFrekuensiPelaksanaanProject->tanggalPelaksanaanKegiatan->programKerja->nama_program_kerja ?? '-';
            $event = $pengajuan->tanggalFrekuensiPelaksanaanProject->nama_sub_kegiatan ?? $pengajuan->tanggalFrekuensiPelaksanaanProject->tanggalPelaksanaanKegiatan->nama_kegiatan ?? '-';
            $unit = $pengajuan->tanggalFrekuensiPelaksanaanProject->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization ?? '-';
            } else if ($pengajuan->id_tanggal_pelaksanaan_kegiatan) {
            $program = $pengajuan->tanggalPelaksanaanKegiatan->programKerja->nama_program_kerja ?? '-';
            $event = $pengajuan->tanggalPelaksanaanKegiatan->nama_kegiatan ?? '-';
            $unit = $pengajuan->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization ?? '-';
            } else {
            $program = '-';
            $event = '-';
            $unit = '-';
            }

            // $uraian = $pengajuan->rincianItemPencairanAnggaran->anggaranProgramKerja->itemAnggaran->kategoriItemAnggaran->nama_kategori_item_anggaran;
            $uraian = '';

            $jumlah = $pengajuan->total_pencairan;
            $total += $jumlah;
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $kode }}</td>
                <td>{{ $program }}</td>
                <td>{{ $event }}</td>
                <td>{{ $uraian }}</td>
                <td class="text-right">Rp{{ number_format($jumlah, 0, ',', '.') }}</td>
                <td class="text-center">{{ $unit }}</td>
            </tr>
            @endforeach

            @php
            $emptyRows = max(0, 6 - $record->pengajuanPencairanAnggaran->count());
            @endphp
            @for($i = 0; $i < $emptyRows; $i++)
                <tr>
                <td>&nbsp;</td>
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
            <tr>
                <td colspan="5" class="text-center font-bold">TOTAL JUMLAH</td>
                <td class="text-right font-bold">Rp{{ number_format($total, 0, ',', '.') }}</td>
                <td></td>
            </tr>
            <tr>
                <td colspan="5" class="text-center font-bold">TERBILANG RUPIAH</td>
                <td colspan="2" class="font-bold">{{ strtoupper(\App\Utils\FormatTerbilang::make($total)) }} RUPIAH</td>
            </tr>
        </tfoot>
    </table>

    <table class="signatures" style="margin-top: 20px;">
        <tr>
            <th colspan="2" width="30%">YAYASAN</th>
            <th width="20%">Kabid Keu</th>
            <th width="20%">Dibuat Oleh</th>
            <th width="15%">No. Cek Giro</th>
            <th width="15%" style="border: none; border-bottom: 0;">Yang Menerima,</th>
        </tr>
        <tr>
            <td width="15%" class="text-center">Ketua</td>
            <td width="15%" class="text-center">Bendahara</td>
            <td></td>
            <td></td>
            <td></td>
            <td style="border: none;"></td>
        </tr>
        <tr>
            <td style="height: 60px;"></td>
            <td></td>
            <td></td>
            <td></td>
            <td>{{ $record->no_cek }}</td>
            <!-- <td class="text-center red-box"></td> -->
            <td style="border: none;"></td>
        </tr>
        <tr>
            <td class="text-center">Judo Suwidji</td>
            <td class="text-center">Dianawati Sugiarto</td>
            <td class="text-center">Juliana Chen</td>
            <td></td>
            <td></td>
            <!-- <td class="text-center red-box" style="border-top: none;">ER 593722</td> -->
            <td style="border: none;"></td>
        </tr>
    </table>
</body>

</html>
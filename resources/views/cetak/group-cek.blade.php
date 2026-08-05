<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Group Cek {{ $record->no_cek }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 25px;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #000;
            margin: 0;
            padding: 0;
            background-color: #fff;
        }

        .header {
            font-weight: bold;
            font-size: 13px;
            color: #000;
            margin-bottom: 5px;
            letter-spacing: 0.5px;
        }

        .title {
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 15px;
            letter-spacing: 1px;
            color: #000;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            display: inline-block;
            width: 100%;
        }

        /* Info Table */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .info-table td {
            border: none;
            padding: 4px 0;
            font-size: 11px;
            vertical-align: top;
        }

        .info-label {
            font-weight: bold;
            width: 130px;
            color: #000;
        }

        .info-separator {
            width: 15px;
            text-align: center;
        }

        .info-value {
            color: #000;
            font-weight: bold;
        }

        /* Main Table */
        .main-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            border: 1px solid #000;
        }

        .main-table th {
            background-color: #fff;
            color: #000;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
            border: 1px solid #000;
            padding: 8px 6px;
        }

        .main-table td {
            border: 1px solid #000;
            padding: 7px 6px;
            font-size: 11px;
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

        /* Signatures */
        .signatures-container {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .signatures-table {
            width: 100%;
            margin-top: 25px;
            border-collapse: collapse;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .signatures-table tr,
        .signatures-table td,
        .signatures-table th {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .signatures-table th {
            background-color: #fff;
            color: #000;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            border: 1px solid #000;
            padding: 6px;
            text-align: center;
        }

        .signatures-table td {
            border: 1px solid #000;
            padding: 6px;
            text-align: center;
            vertical-align: bottom;
            font-size: 11px;
        }

        .signature-space {
            height: 50px;
        }

        .signature-name {
            font-weight: bold;
            color: #000;
        }
    </style>
</head>

<body>
    <div class="header">YAYASAN SANTO YAKOBUS</div>

    <div class="title">BUKTI PENGELUARAN CASH KAS/BANK</div>

    <table class="info-table" style="width: 50%;">
        <tr>
            <td class="info-label">NO. BUKTI</td>
            <td class="info-separator">:</td>
            <td class="info-value">{{ $record->no_cek }}</td>
        </tr>
        <tr>
            <td class="info-label">TANGGAL</td>
            <td class="info-separator">:</td>
            <td class="info-value">{{ $record->tanggal ? \Carbon\Carbon::parse($record->tanggal)->translatedFormat('j F Y') : '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">DIBAYAR KEPADA</td>
            <td class="info-separator">:</td>
            <td class="info-value">CASH</td>
        </tr>
    </table>

    <table class="main-table">
        <thead>
            <tr>
                <th width="4%">NO</th>
                <th width="15%">KODE</th>
                <th width="25%">PROJECT</th>
                <th width="20%">Event</th>
                <th width="18%">URAIAN</th>
                <th width="10%">JUMLAH</th>
                <th width="8%">UNIT</th>
            </tr>
        </thead>
        <tbody>
            @php $total = 0; @endphp
            @foreach($record->pengajuanPencairanAnggaran as $index => $pengajuan)
            @php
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

            $uraianItems = [];
            if ($pengajuan->rincianItemPencairanAnggaran) {
            foreach ($pengajuan->rincianItemPencairanAnggaran as $rincian) {
            $katName = $rincian->anggaranProgramKerja->itemAnggaran->kategoriItemAnggaran->nama_kategori_item_anggaran ?? '';
            $ket = $rincian->keterangan ?? '';
            if ($katName) {
            $uraianItems[] = $ket ? "{$katName} ({$ket})" : $katName;
            }
            }
            }
            $uraian = count($uraianItems) > 0 ? implode(', ', $uraianItems) : '-';
            $jumlah = $pengajuan->total_pencairan;
            $total += $jumlah;
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="font-bold">{{ $kode }}</td>
                <td>{{ $program }}</td>
                <td>{{ $event }}</td>
                <td>{{ $uraian }}</td>
                <td class="text-right font-bold">Rp{{ number_format($jumlah, 0, ',', '.') }}</td>
                <td class="text-center font-bold">{{ $unit }}</td>
            </tr>
            @endforeach

            @php
            $emptyRows = max(0, 6 - $record->pengajuanPencairanAnggaran->count());
            @endphp
            @for($i = 0; $i < $emptyRows; $i++)
                <tr>
                <td class="text-center">&nbsp;</td>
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
                <td colspan="5" class="text-center font-bold" style="background-color: #fff; padding: 10px;">TOTAL JUMLAH</td>
                <td class="text-right" style="padding: 10px; font-size: 13px; font-weight: bold;">Rp {{ number_format($total, 0, ',', '.') }}</td>
                <td style="background-color: #fff;"></td>
            </tr>
            <tr>
                <td colspan="5" class="text-center font-bold" style="padding: 10px;">TERBILANG RUPIAH</td>
                <td colspan="2" class="font-bold" style="padding: 10px; text-transform: uppercase;">{{ strtoupper(\App\Utils\Formater\FormatTerbilang::make($total)) }} RUPIAH</td>
            </tr>
        </tfoot>
    </table>

    <div class="signatures-container">
        <table class="signatures-table">
            <thead>
                <tr>
                    <th colspan="2" width="40%">YAYASAN</th>
                    <th width="20%">Pelaksana Harian (ED)</th>
                    <th width="20%">Dibuat Oleh</th>
                    <th width="20%">No. Cek Giro</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td width="20%" style="font-weight: bold; border-bottom: none;">Ketua</td>
                    <td width="20%" style="font-weight: bold; border-bottom: none;">Bendahara</td>
                    <td rowspan="2" class="signature-space"></td>
                    <td rowspan="2" class="signature-space"></td>
                    <td rowspan="2" class="signature-space font-bold" style="vertical-align: middle;">{{ $record->no_cek }}</td>
                </tr>
                <tr>
                    <td class="signature-space"></td>
                    <td class="signature-space"></td>
                </tr>
                <tr>
                    <td class="signature-name">Judo Suwidji</td>
                    <td class="signature-name">Dianawati Sugiarto</td>
                    <td class="signature-name">Juliana Chen</td>
                    <td class="signature-name">Theresia Emi</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
</body>

</html>
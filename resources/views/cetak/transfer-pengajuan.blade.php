<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Transfer Pengajuan {{ $record->id }}</title>
    <style>
        @page {
            size: a5 landscape;
            margin: 15px;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #000;
            margin: 0;
            padding: 0;
            background-color: #fff;
        }

        .header {
            font-weight: bold;
            font-size: 12px;
            color: #000;
            margin-bottom: 3px;
            letter-spacing: 0.5px;
        }

        .title {
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 1px;
            color: #000;
            margin-bottom: 12px;
            border-bottom: 2px solid #000;
            padding-bottom: 4px;
            display: inline-block;
            width: 100%;
        }

        /* Info Table */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .info-table td {
            border: none;
            padding: 2px 0;
            font-size: 10px;
            vertical-align: top;
        }

        .info-label {
            font-weight: bold;
            width: 120px;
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
            margin-top: 5px;
            border: 1px solid #000;
        }

        .main-table th {
            background-color: #fff;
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
            padding: 5px 4px;
            font-size: 10px;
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
            margin-top: 15px;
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
            font-size: 9px;
            text-transform: uppercase;
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
        }

        .signatures-table td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            vertical-align: bottom;
            font-size: 10px;
        }

        .signature-space {
            height: 40px;
        }

        .signature-name {
            font-weight: bold;
            color: #000;
        }
    </style>
</head>

<body>
    <div class="header">YAYASAN SANTO YAKOBUS</div>

    <div class="title">BUKTI PENGELUARAN TRANSFER KAS/BANK</div>

    @php
    $bankSumber = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->pengajuanAnggaranTransfer->bank_sumber ?? 'BANK';
    $tanggalTransfer = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->pengajuanAnggaranTransfer->tanggal_pembayaran ?? $record->tanggal_dibutuhkan;
    $bulan = \Carbon\Carbon::parse($tanggalTransfer)->format('m');
    $tahun = \Carbon\Carbon::parse($tanggalTransfer)->format('Y');
    $noBukti = str_pad($record->id, 3, '0', STR_PAD_LEFT) . '/' . $bankSumber . '/' . $bulan . '/' . $tahun;
    $atasNama = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->atas_nama ?? '-';
    $namaBank = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->nama_bank ?? '-';
    $noRekening = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->no_rekening ?? '-';

    if ($record->id_tgl_frekuensi) {
    $program = $record->tanggalFrekuensiPelaksanaanProject->tanggalPelaksanaanKegiatan->programKerja->nama_program_kerja ?? '-';
    $event = $record->tanggalFrekuensiPelaksanaanProject->nama_sub_kegiatan ?? $record->tanggalFrekuensiPelaksanaanProject->tanggalPelaksanaanKegiatan->nama_kegiatan ?? '-';
    $unit = $record->tanggalFrekuensiPelaksanaanProject->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization ?? '-';
    } else if ($record->id_tanggal_pelaksanaan_kegiatan) {
    $program = $record->tanggalPelaksanaanKegiatan->programKerja->nama_program_kerja ?? '-';
    $event = $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? '-';
    $unit = $record->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization ?? '-';
    } else {
    $program = '-';
    $event = '-';
    $unit = '-';
    }
    $uraianItems = [];
    if ($record->rincianItemPencairanAnggaran) {
    foreach ($record->rincianItemPencairanAnggaran as $rincian) {
    $katName = $rincian->anggaranProgramKerja->itemAnggaran->kategoriItemAnggaran->nama_kategori_item_anggaran ?? '';
    $ket = $rincian->keterangan ?? '';
    if ($katName) {
    $uraianItems[] = $ket ? "{$katName} ({$ket})" : $katName;
    }
    }
    }
    $uraian = count($uraianItems) > 0 ? implode(', ', $uraianItems) : '-';
    $jumlah = $record->total_pencairan ?? 0;
    @endphp

    <table class="info-table">
        <tr>
            <td class="info-label">NO. BUKTI</td>
            <td class="info-separator">:</td>
            <td class="info-value">{{ $noBukti }}</td>
        </tr>
        <tr>
            <td class="info-label">TANGGAL</td>
            <td class="info-separator">:</td>
            <td class="info-value">{{ \Carbon\Carbon::parse($tanggalTransfer)->translatedFormat('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="info-label">DIBAYAR KEPADA</td>
            <td class="info-separator">:</td>
            <td class="info-value">{{ $atasNama }} ({{ $namaBank }} - {{ $noRekening }})</td>
        </tr>
        <tr>
            <td class="info-label">BANK SUMBER</td>
            <td class="info-separator">:</td>
            <td class="info-value">{{ $bankSumber }}</td>
        </tr>
    </table>

    <table class="main-table">
        <thead>
            <tr>
                <th width="4%">NO</th>
                <th width="15%">KODE</th>
                <th width="23%">PROJECT</th>
                <th width="18%">Event</th>
                <th width="20%">URAIAN</th>
                <th width="12%">JUMLAH</th>
                <th width="8%">UNIT</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1</td>
                <td class="font-bold">{{ $noBukti }}</td>
                <td>{{ $program }}</td>
                <td>{{ $event }}</td>
                <td>{{ $uraian }}</td>
                <td class="text-right font-bold">Rp{{ number_format($jumlah, 0, ',', '.') }}</td>
                <td class="text-center font-bold">{{ $unit }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-center font-bold" style="background-color: #fff; padding: 6px;">TOTAL JUMLAH</td>
                <td class="text-right" style="padding: 10px; font-size: 13px; font-weight: bold;">Rp{{ number_format($jumlah, 0, ',', '.') }}</td>
                <td style="background-color: #fff;"></td>
            </tr>
            <tr>
                <td colspan="5" class="text-center font-bold" style="padding: 6px;">TERBILANG RUPIAH</td>
                <td colspan="2" class="font-bold" style="padding: 6px; text-transform: uppercase;">{{ \App\Utils\Formater\FormatTerbilang::make($jumlah) }} RUPIAH</td>
            </tr>
        </tfoot>
    </table>


    <div class="signatures-container">
        <table class="signatures-table">
            <thead>
                <tr>
                    <th colspan="2" width="40%">YAYASAN</th>
                    <th width="30%">Executive Director</th>
                    <th width="30%">Dibuat Oleh</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td width="20%" style="font-weight: bold; border-bottom: none;">Ketua</td>
                    <td width="20%" style="font-weight: bold; border-bottom: none;">Bendahara</td>
                    <td rowspan="2" class="signature-space"></td>
                    <td rowspan="2" class="signature-space"></td>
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
                </tr>
            </tbody>
        </table>
    </div>
</body>

</html>
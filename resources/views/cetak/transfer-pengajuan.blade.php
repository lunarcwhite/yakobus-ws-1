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
            color: #1e293b;
            margin: 0;
            padding: 0;
            background-color: #fff;
        }

        .header {
            font-weight: bold;
            font-size: 12px;
            color: #0f172a;
            margin-bottom: 3px;
            letter-spacing: 0.5px;
        }

        .title {
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 1px;
            color: #0f172a;
            margin-bottom: 12px;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 4px;
            display: inline-block;
            width: 100%;
        }

        /* Info Table */
        .info-table {
            width: 50%;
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
            color: #475569;
        }

        .info-separator {
            width: 15px;
            text-align: center;
        }

        .info-value {
            color: #0f172a;
            font-weight: bold;
        }

        /* Main Table */
        .main-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            border: 1px solid #cbd5e1;
        }

        .main-table th {
            background-color: #1e293b;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 0.5px;
            border: 1px solid #334155;
            padding: 6px 4px;
        }

        .main-table td {
            border: 1px solid #cbd5e1;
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
        .signatures-table {
            width: 100%;
            margin-top: 15px;
            border-collapse: collapse;
        }

        .signatures-table th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
            border: 1px solid #cbd5e1;
            padding: 5px;
            text-align: center;
        }

        .signatures-table td {
            border: 1px solid #cbd5e1;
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
            color: #0f172a;
        }
    </style>
</head>

<body>
    <div class="header">YAYASAN ST. YAKOBUS</div>
    
    <div class="title">BUKTI PENGELUARAN TRANSFER KAS/BANK</div>
    
    @php
        $bankSumber = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->pengajuanAnggaranTransfer->bank_sumber ?? 'BANK';
        $tanggalTransfer = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->pengajuanAnggaranTransfer->tanggal_pembayaran ?? $record->tanggal_dibutuhkan;
        $bulan = \Carbon\Carbon::parse($tanggalTransfer)->format('m');
        $tahun = \Carbon\Carbon::parse($tanggalTransfer)->format('Y');
        $noBukti = str_pad($record->id, 3, '0', STR_PAD_LEFT) . '/' . $bankSumber . '/' . $bulan . '/' . $tahun;
        $atasNama = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->atas_nama ?? '-';
        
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
            <td class="info-value">{{ $atasNama }}</td>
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
                <th width="23%">PROGRAM</th>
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
                <td class="text-center font-bold" style="color: #64748b;">{{ $unit }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-center font-bold" style="background-color: #f1f5f9; padding: 6px;">TOTAL JUMLAH</td>
                <td class="text-right font-bold" style="background-color: #f1f5f9; color: #0284c7; padding: 6px;">Rp{{ number_format($jumlah, 0, ',', '.') }}</td>
                <td style="background-color: #f1f5f9;"></td>
            </tr>
            <tr>
                <td colspan="5" class="text-center font-bold" style="background-color: #f8fafc; padding: 6px;">TERBILANG RUPIAH</td>
                <td colspan="2" class="font-bold" style="background-color: #f8fafc; padding: 6px; text-transform: uppercase; color: #0f172a;">{{ \App\Utils\Formater\FormatTerbilang::make($jumlah) }} RUPIAH</td>
            </tr>
        </tfoot>
    </table>
    
    <table class="signatures-table">
        <thead>
            <tr>
                <th colspan="2" width="35%">YAYASAN</th>
                <th width="25%">Kabid Keu</th>
                <th width="25%">Dibuat Oleh</th>
                <th width="15%" style="border: none; background-color: transparent;">Yang Menerima,</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td width="17.5%" style="font-weight: bold; background-color: #f8fafc; border-bottom: none;">Ketua</td>
                <td width="17.5%" style="font-weight: bold; background-color: #f8fafc; border-bottom: none;">Bendahara</td>
                <td rowspan="2" class="signature-space"></td>
                <td rowspan="2" class="signature-space"></td>
                <td rowspan="2" style="border: none; vertical-align: bottom;" class="signature-space"></td>
            </tr>
            <tr>
                <td class="signature-space"></td>
                <td class="signature-space"></td>
            </tr>
            <tr>
                <td class="signature-name">Judo Suwidji</td>
                <td class="signature-name">Dianawati Sugiarto</td>
                <td class="signature-name">Juliana Chen</td>
                <td class="signature-name">&nbsp;</td>
                <td style="border: none; text-align: center;" class="font-bold">( .................... )</td>
            </tr>
        </tbody>
    </table>
</body>
</html>

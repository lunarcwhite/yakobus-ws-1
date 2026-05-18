<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transfer Pengajuan {{ $record->id }}</title>
    <style>
        @page { margin: 20px; }
        body { font-family: sans-serif; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid black; padding: 4px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .header { margin-bottom: 15px; font-weight: bold; font-size: 11px; }
        .info-table { width: 60%; border: none; margin-bottom: 10px; }
        .info-table td { border: none; padding: 2px; }
        .signatures { margin-top: 20px; width: 100%; text-align: center; border-collapse: collapse; }
        .signatures th, .signatures td { border: 1px solid black; padding: 5px; }
        .title { text-align: center; font-weight: bold; text-decoration: underline; margin-bottom: 15px; font-size: 12px; }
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
        
        // As per the image structure: Uraian can be from keterangan_kebutuhan_anggaran
        $uraian = $record->keterangan_kebutuhan_anggaran ?? '-';
        $jumlah = $record->total_pencairan ?? 0;
    @endphp

    <table class="info-table">
        <tr>
            <td width="120">NO. BUKTI</td>
            <td width="10">:</td>
            <td>{{ $noBukti }}</td>
        </tr>
        <tr>
            <td>TANGGAL</td>
            <td>:</td>
            <td>{{ \Carbon\Carbon::parse($tanggalTransfer)->translatedFormat('d/m/Y') }}</td>
        </tr>
        <tr>
            <td>DIBAYAR KEPADA</td>
            <td>:</td>
            <td>{{ $atasNama }}</td>
        </tr>
        <tr>
            <td>BANK SUMBER</td>
            <td>:</td>
            <td>{{ $bankSumber }}</td>
        </tr>
    </table>
    
    <table>
        <thead>
            <tr>
                <th width="20">NO</th>
                <th width="80">KODE</th>
                <th>PROGRAM</th>
                <th>Event</th>
                <th>URAIAN</th>
                <th>JUMLAH</th>
                <th width="40">UNIT</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1</td>
                <td>{{ $noBukti }}</td>
                <td>{{ $program }}</td>
                <td>{{ $event }}</td>
                <td>{{ $uraian }}</td>
                <td class="text-right">Rp{{ number_format($jumlah, 0, ',', '.') }}</td>
                <td class="text-center">{{ $unit }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-center font-bold">TOTAL JUMLAH</td>
                <td class="text-right font-bold">Rp{{ number_format($jumlah, 0, ',', '.') }}</td>
                <td></td>
            </tr>
            <tr>
                <td colspan="5" class="text-center font-bold">TERBILANG RUPIAH</td>
                <td colspan="2" class="font-bold" style="text-transform: uppercase;">{{ \App\Utils\FormatTerbilang::make($jumlah) }} RUPIAH</td>
            </tr>
        </tfoot>
    </table>
    
    <table class="signatures" style="margin-top: 15px;">
        <tr>
            <th colspan="2" width="35%">YAYASAN</th>
            <th width="25%">Kabid Keu</th>
            <th width="25%">Dibuat Oleh</th>
            <th width="15%" style="border: none; border-bottom: 0;">Yang Menerima,</th>
        </tr>
        <tr>
            <td width="17.5%" class="text-center">Ketua</td>
            <td width="17.5%" class="text-center">Bendahara</td>
            <td></td>
            <td></td>
            <td style="border: none;"></td>
        </tr>
        <tr>
            <td style="height: 50px;"></td>
            <td></td>
            <td></td>
            <td></td>
            <td style="border: none;"></td>
        </tr>
        <tr>
            <td class="text-center">Judo Suwidji</td>
            <td class="text-center">Dianawati Sugiarto</td>
            <td class="text-center">Juliana Chen</td>
            <td></td>
            <td style="border: none;"></td>
        </tr>
    </table>
</body>
</html>

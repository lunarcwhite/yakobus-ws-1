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
            color: #1e293b;
            margin: 0;
            padding: 0;
            background-color: #fff;
        }

        .header {
            font-weight: bold;
            font-size: 13px;
            color: #0f172a;
            margin-bottom: 5px;
            letter-spacing: 0.5px;
        }

        .title {
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 15px;
            letter-spacing: 1px;
            color: #0f172a;
            margin-bottom: 20px;
            border-bottom: 2px solid #0f172a;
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
            margin-top: 10px;
            border: 1px solid #cbd5e1;
        }

        .main-table th {
            background-color: #1e293b;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
            border: 1px solid #334155;
            padding: 8px 6px;
        }

        .main-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 6px;
            font-size: 11px;
        }

        .main-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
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
            margin-top: 25px;
            border-collapse: collapse;
        }

        .signatures-table th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            border: 1px solid #cbd5e1;
            padding: 6px;
            text-align: center;
        }

        .signatures-table td {
            border: 1px solid #cbd5e1;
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
            color: #0f172a;
        }
    </style>
</head>

<body>
    <div class="header">YAYASAN ST. YAKOBUS</div>

    <div class="title">BUKTI PENGELUARAN TUNAI KAS/BANK</div>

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
            <td class="info-value">TUNAI</td>
        </tr>
    </table>

    <table class="main-table">
        <thead>
            <tr>
                <th width="4%">NO</th>
                <th width="15%">KODE</th>
                <th width="25%">PROGRAM</th>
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
                <td class="text-center font-bold" style="color: #64748b;">{{ $unit }}</td>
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
                <td colspan="5" class="text-center font-bold" style="background-color: #f1f5f9; padding: 10px;">TOTAL JUMLAH</td>
                <td class="text-right font-bold" style="background-color: #f1f5f9; color: #0284c7; padding: 10px;">Rp{{ number_format($total, 0, ',', '.') }}</td>
                <td style="background-color: #f1f5f9;"></td>
            </tr>
            <tr>
                <td colspan="5" class="text-center font-bold" style="background-color: #f8fafc; padding: 10px;">TERBILANG RUPIAH</td>
                <td colspan="2" class="font-bold" style="background-color: #f8fafc; padding: 10px; text-transform: uppercase; color: #0f172a;">{{ strtoupper(\App\Utils\Formater\FormatTerbilang::make($total)) }} RUPIAH</td>
            </tr>
        </tfoot>
    </table>

    <table class="signatures-table">
        <thead>
            <tr>
                <th colspan="2" width="30%">YAYASAN</th>
                <th width="20%">Kabid Keu</th>
                <th width="20%">Dibuat Oleh</th>
                <th width="15%">No. Cek Giro</th>
                <th width="15%" style="border: none; background-color: transparent;">Yang Menerima,</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td width="15%" style="font-weight: bold; background-color: #f8fafc; border-bottom: none;">Ketua</td>
                <td width="15%" style="font-weight: bold; background-color: #f8fafc; border-bottom: none;">Bendahara</td>
                <td rowspan="2" class="signature-space"></td>
                <td rowspan="2" class="signature-space"></td>
                <td rowspan="2" class="signature-space font-bold" style="vertical-align: middle;">{{ $record->no_cek }}</td>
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
                <td style="background-color: #f8fafc;"></td>
                <td style="border: none; text-align: center;" class="font-bold">( .................... )</td>
            </tr>
        </tbody>
    </table>
</body>

</html>
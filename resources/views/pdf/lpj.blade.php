<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 15px 20px;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 9.5px;
            color: #000;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        .header-table td {
            border: 1px solid #000;
            padding: 5px 8px;
            vertical-align: middle;
        }

        .header-left {
            font-weight: bold;
            font-size: 11px;
            width: 70%;
        }

        .header-right {
            width: 30%;
            text-align: right;
            font-size: 8.5px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: -1px;
        }

        .info-table td {
            border: 1px solid #000;
            padding: 3px 5px;
            vertical-align: top;
            font-size: 9px;
        }

        .info-label {
            font-weight: bold;
            width: 25%;
            text-transform: uppercase;
        }

        .info-value {
            width: 75%;
        }

        .section-banner {
            border: 1px solid #000;
            text-align: center;
            font-weight: bold;
            padding: 4px;
            background-color: #ffffff;
            letter-spacing: 1px;
            font-size: 10px;
            margin-bottom: -1px;
            text-transform: uppercase;
        }

        .budget-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: -1px;
        }

        .budget-table th,
        .budget-table td {
            border: 1px solid #000;
            padding: 3px 4px;
            font-size: 8.5px;
        }

        .budget-table th {
            text-align: center;
            font-weight: bold;
            background-color: #ffffff;
            text-transform: uppercase;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }

        .summary-wrapper {
            width: 100%;
            margin-top: 0;
            margin-bottom: 10px;
        }

        .summary-table {
            width: 40%;
            margin-left: auto;
            margin-top: 0;
            border-collapse: collapse;
        }

        .summary-table td {
            border: 1px solid #000;
            padding: 3px 5px;
            font-size: 8.5px;
        }

        .summary-label {
            font-weight: bold;
            text-transform: uppercase;
            width: 40%;
        }

        .summary-value {
            text-align: right;
            width: 60%;
        }

        .date-section {
            font-size: 9.5px;
            font-weight: bold;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        .signature-table td {
            border: 1px solid #000;
            width: 33.33%;
            text-align: center;
            vertical-align: bottom;
            height: 80px;
            padding-bottom: 5px;
            font-size: 8.5px;
        }

        .signature-title {
            vertical-align: top !important;
            height: auto !important;
            font-weight: bold;
            text-transform: uppercase;
            padding: 3px;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }
    </style>
</head>

<body>

    <table class="header-table">
        <tr>
            <td class="header-left">
                YAYASAN SANTO YAKOBUS<br>
                LAPORAN KEGIATAN
            </td>
            <td class="header-right">
                Dicetak pada: {{ now()->translatedFormat('d/m/Y H:i:s') }}
            </td>
        </tr>
    </table>

    @php
        ['start' => $scheduleStart, 'end' => $scheduleEnd] = \App\Utils\Event\DisplayJadwalPelaksanaan::getDetailSchedule($record);
    @endphp
    <table class="info-table">
        <tr>
            <td class="info-label">PROJECT</td>
            <td class="info-value">{{ $record->tanggalPelaksanaanKegiatan->programKerja->nama_program_kerja ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">EVENT</td>
            <td class="info-value">
                {{ $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? '-' }}
                @if($record->nama_sub_kegiatan)
                - {{ $record->nama_sub_kegiatan }}
                @endif
            </td>
        </tr>
        <tr>
            <td class="info-label">BULAN</td>
            <td class="info-value">{{ $scheduleStart ? \Carbon\Carbon::parse($scheduleStart)->translatedFormat('F Y') : '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">UNIT/DIVISI</td>
            <td class="info-value">{{ $record->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">RENTANG PELAKSANAAN KEGIATAN</td>
            <td class="info-value">
                {{ $scheduleStart ? \Carbon\Carbon::parse($scheduleStart)->translatedFormat('d F Y') : '-' }}
                s.d.
                {{ $scheduleEnd ? \Carbon\Carbon::parse($scheduleEnd)->translatedFormat('d F Y') : '-' }}
            </td>
        </tr>
        <tr>
            <td class="info-label">LOKASI KEGIATAN</td>
            <td class="info-value">{{ $record->lokasi_kegiatan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">KETERCAPAIAN OUTPUT</td>
            <td class="info-value">{{ $ketercapaianOutput }}</td>
        </tr>
        <tr>
            <td class="info-label">KETERCAPAIAN TUJUAN</td>
            <td class="info-value">{{ $ketercapaianTujuan }}</td>
        </tr>
        <tr>
            <td class="info-label">KEHADIRAN PESERTA</td>
            <td class="info-value">{{ $kehadiranPeserta }}</td>
        </tr>
        <tr>
            <td class="info-label">KEHADIRAN PANITIA</td>
            <td class="info-value">{{ $kehadiranPanitia }}</td>
        </tr>
        @if($hasRundown ?? false)
        <tr>
            <td class="info-label">KESESUAIAN RUNDOWN</td>
            <td class="info-value">{{ $kesesuaianRundown }}</td>
        </tr>
        @endif
        <tr>
            <td class="info-label">PENYAMPAIAN MATERI</td>
            <td class="info-value">{{ $penyampaianMateri }}</td>
        </tr>
    </table>

    <div class="section-banner">REALISASI BUDGET</div>

    <table class="budget-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 12%;">KATEGORI</th>
                <th rowspan="2" style="width: 15%;">KETERANGAN</th>
                <th rowspan="2" style="width: 10%;">NOTA</th>
                <th colspan="2" style="width: 13%;">KUANTITAS</th>
                <th colspan="2" style="width: 13%;">FREKUENSI</th>
                <th colspan="2" style="width: 13%;">VOLUME</th>
                <th rowspan="2" style="width: 11%;">H_SATUAN</th>
                <th rowspan="2" style="width: 13%;">JUMLAH</th>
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
            @forelse($record->realisasiAnggaran as $item)
            <tr>
                <td style="width: 12%;">{{ $item->itemAnggaran->kategoriItemAnggaran->nama_kategori_item_anggaran ?? '-' }}</td>
                <td style="width: 15%;">
                    {{ $item->keterangan ?? '-' }}
                    @if($item->id_pencairan_anggaran)
                    <br><span style="font-size: 7.5px; color: #0284c7; font-weight: bold;">[Auto-Sync Transfer]</span>
                    @endif
                </td>
                <td style="width: 10%;">{{ $item->notaRealisasiAnggaran->nama_nota ?? '-' }}</td>
                <td class="text-center">{{ $item->q1_kuantitas ?? 0 }}</td>
                <td class="text-center">{{ $item->satuanKuantitas->satuan_kuantitas ?? '-' }}</td>
                <td class="text-center">{{ $item->q2_frekuensi ?? 0 }}</td>
                <td class="text-center">{{ $item->satuanFrekuensi->satuan_frekuensi ?? '-' }}</td>
                <td class="text-center">{{ $item->q3_volume ?? 0 }}</td>
                <td class="text-center">{{ $item->satuanVolume->satuan_volume ?? '-' }}</td>
                <td class="text-right">Rp {{ number_format($item->harga_satuan ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($item->total ?? 0, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="11" class="text-center" style="font-style: italic;">Tidak ada realisasi anggaran</td>
            </tr>
            @endforelse
            <tr>
                <td colspan="9" class="text-right" style="font-weight: bold;">TOTAL</td>
                <td colspan="2" class="text-right" style="font-weight: bold;">Rp {{ number_format($record->realisasiAnggaran->sum('total'), 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="summary-wrapper">
        <table class="summary-table">
            <tr>
                <td class="summary-label">BUDGET</td>
                <td class="summary-value">Rp {{ number_format($totalAnggaran, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="summary-label">REALISASI</td>
                <td class="summary-value">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="summary-label">SURPLUS / DEFISIT</td>
                <td class="summary-value" style="font-weight: bold; color: #000;">
                    @if($diff < 0)
                        Rp -{{ number_format(abs($diff), 0, ',', '.') }}
                        @else
                        Rp {{ number_format($diff, 0, ',', '.') }}
                        @endif
                        </td>
            </tr>
        </table>
    </div>

    <!-- <div class="date-section">
        JAKARTA, {{ now()->translatedFormat('d F Y') }}
    </div>

    <table class="signature-table">
        <tr>
            <td class="signature-title">DIBUAT OLEH,</td>
            <td class="signature-title" colspan="2">DISETUJUI OLEH,</td>
        </tr>
        <tr>
            <td>
                <br><br><br><br>
                <div class="signature-name">{{ $record->employee->nama ?? '....................................' }}</div>
                <div>PIC EVENT</div>
            </td>
            <td>
                <br><br><br><br>
                <div class="signature-name">{{ $record->tanggalPelaksanaanKegiatan->programKerja->organization->kepalaUnit->employee->nama ?? '....................................' }}</div>
                <div>KEPALA UNIT/DIVISI</div>
            </td>
            <td>
                <br><br><br><br>
                <div class="signature-name">Juliana Chen</div>
                <div>PELAKSANA HARIAN (ED)</div>
            </td>
        </tr>
    </table> -->

</body>

</html>

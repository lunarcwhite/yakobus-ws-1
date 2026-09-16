<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Rekap Honor Santo Yakobus</title>
    <style>
        /* Modern Reset */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            font-size: 9pt;
            color: #000;
            line-height: 1.5;
            padding: 30px;
        }

        /* ================= HEADER ================= */
        .header {
            display: flex;
            align-items: center;
            border-bottom: 3px double #000000;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .header img {
            width: 80px;
            height: auto;
            margin-right: 20px;
        }

        .header-text {
            flex: 1;
            text-align: center;
        }

        .header-text h3 {
            font-size: 16pt;
            color: #000000;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .header-text h4 {
            font-size: 11pt;
            color: #000;
            margin-top: 2px;
        }

        .header-text p {
            font-size: 10pt;
            font-weight: bold;
            color: #000000;
            margin-top: 5px;
        }

        /* ================= TABLE DATA ================= */
        table.main-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table.main-table th {
            background-color: #f2f2f2;
            color: #000000;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 9pt;
            padding: 10px 5px;
            border: 1px solid #000000;
        }

        table.main-table td {
            padding: 8px 6px;
            border: 1px solid #000000;
            font-size: 8.5pt;
            word-wrap: break-word;
            vertical-align: middle;
            color: #000000;
        }

        /* Zebra Striping */
        table.main-table tbody tr:nth-child(even) {
            background-color: #fafafa;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .col-no {
            width: 30px;
        }

        .col-unit {
            width: 120px;
        }

        .col-amount {
            width: 110px;
        }

        .col-date {
            width: 85px;
        }

        .col-qty {
            width: 50px;
        }

        /* ================= SIGNATURE SECTION ================= */
        .signature-container {
            margin-top: 50px;
            page-break-inside: avoid;
        }

        .signature-date {
            text-align: right;
            margin-bottom: 15px;
            font-size: 12pt;
            font-style: italic;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-table th {
            background-color: #f2f2f2;
            border: 1px solid #000000;
            padding: 8px;
            font-size: 9pt;
            text-transform: uppercase;
            color: #000000;
        }

        .signature-table td {
            border: 1px solid #000000;
            height: 80px;
            /* Ruang tanda tangan */
            vertical-align: bottom;
            padding: 10px;
            text-align: center;
            color: #000000;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }

        @media print {
            body {
                padding: 0;
            }

            .header {
                border-bottom-color: #000;
            }

            table.main-table th {
                background-color: #eee !important;
                color: #000 !important;
                border: 1px solid #000;
            }

            table.main-table td {
                border: 1px solid #000;
            }

            .signature-table th,
            .signature-table td {
                border: 1px solid #000;
            }
        }
    </style>
</head>

<body>

    <div class="header">
        <img src="{{ public_path('ico/logoyakobus-bw.png') }}" alt="Logo">
        <div class="header-text">
            <h3>YAYASAN SANTO YAKOBUS</h3>
            <h4>REKAPITULASI LAPORAN HONOR {{ $format === 'per-individu' ? 'PER INDIVIDU' : 'PER KEGIATAN' }}</h4>
            <p>UNIT: {{ $unit }} | BULAN: {{ $bulan }} | STATUS: {{ $status ?? 'Semua' }} | KATEGORI: {{ $in_out ?? 'Semua' }} | TIPE: {{ $sumber ?? 'Semua' }}</p>
        </div>
    </div>

    @if($format === 'per-individu')
        <table class="main-table">
            <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th class="col-unit">Unit / Divisi</th>
                    <th>Nama Pegawai</th>
                    <th class="col-qty text-center">IN / OUT</th>
                    <th class="col-date">Bulan</th>
                    <th>Daftar Kegiatan</th>
                    <th class="col-amount text-right">Total Honor</th>
                    <th class="col-amount text-right">Total Transport</th>
                    <th class="col-amount text-right">Grand Total</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalHonor = 0;
                    $totalTransport = 0;
                    $totalAll = 0;
                @endphp
                @forelse($records as $index => $record)
                    @php
                        $totalHonor += $record->total_fee;
                        $totalTransport += $record->total_transport;
                        $totalAll += $record->grand_total;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $record->unit ?? '-' }}</td>
                        <td class="text-left" style="font-weight: bold;">{{ !empty($record->nama_employee) ? strtoupper($record->nama_employee) : '-' }}</td>
                        <td class="text-center" style="font-weight: bold;">{{ $record->in_out ?? '-' }}</td>
                        <td class="text-center">{{ \App\Enums\Bulan::fromInt((int)$record->bulan) }}</td>
                        <td class="text-left">
                            {{ $record->kegiatan_list ?? '-' }}
                            @if(!empty($record->source_list) && $record->source_list !== '-')
                                <br><span style="font-size: 8px; color: #555;">Tipe: {{ $record->source_list }}</span>
                            @endif
                        </td>
                        <td class="text-right">Rp {{ number_format($record->total_fee, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($record->total_transport, 0, ',', '.') }}</td>
                        <td class="text-right" style="font-weight: bold;">Rp {{ number_format($record->grand_total, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">Tidak ada data untuk ditampilkan</td>
                    </tr>
                @endforelse
                @if($records->isNotEmpty())
                    <tr style="font-weight: bold;">
                        <td colspan="6" class="text-right">TOTAL</td>
                        <td class="text-right">Rp {{ number_format($totalHonor, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($totalTransport, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($totalAll, 0, ',', '.') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    @else
        <!-- Per Kegiatan -->
        <table class="main-table">
            <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th class="col-unit">Unit / Divisi</th>
                    <th>Nama Event</th>
                    <th class="col-qty text-center">IN / OUT</th>
                    <th class="col-date">Tanggal</th>
                    <th class="col-qty">Jml Orang</th>
                    <th>Penerima Honor</th>
                    <th class="col-amount text-right">Total Honor</th>
                    <th class="col-amount text-right">Total Transport</th>
                    <th class="col-amount text-right">Grand Total</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalHonor = 0;
                    $totalTransport = 0;
                    $totalAll = 0;
                @endphp
                @forelse($records as $index => $record)
                    @php
                        $totalHonor += $record->total_fee;
                        $totalTransport += $record->total_transport;
                        $totalAll += $record->grand_total;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $record->unit ?? '-' }}</td>
                        <td class="text-left" style="font-weight: bold;">
                            {{ $record->kegiatan ?? '-' }}
                            @if(!empty($record->source) && $record->source !== '-')
                                <br><span style="font-size: 8px; font-weight: normal; color: #555;">Tipe: {{ $record->source }}</span>
                            @endif
                        </td>
                        <td class="text-center" style="font-weight: bold;">{{ $record->in_out ?? '-' }}</td>
                        <td class="text-center">{{ $record->tanggal }}</td>
                        <td class="text-center">{{ $record->jumlah_penerima ?? 0 }}</td>
                        <td class="text-left">{{ !empty($record->penerima_list) ? strtoupper($record->penerima_list) : '-' }}</td>
                        <td class="text-right">Rp {{ number_format($record->total_fee, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($record->total_transport, 0, ',', '.') }}</td>
                        <td class="text-right" style="font-weight: bold;">Rp {{ number_format($record->grand_total, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center">Tidak ada data untuk ditampilkan</td>
                    </tr>
                @endforelse
                @if($records->isNotEmpty())
                    <tr style="font-weight: bold;">
                        <td colspan="7" class="text-right">TOTAL</td>
                        <td class="text-right">Rp {{ number_format($totalHonor, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($totalTransport, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($totalAll, 0, ',', '.') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    @endif

    <div class="signature-container">
        <p class="signature-date">Jakarta, {{ now()->translatedFormat('d F Y') }}</p>
        <table class="signature-table">
            <thead>
                <tr>
                    <th colspan="3">Lembar Persetujuan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div style="margin-bottom: 60px;">Disetujui Oleh,</div>
                        <div class="signature-name">( .................................... )</div>
                        <div style="font-size: 8pt; margin-top: 5px;">EXECUTIVE DIRECTOR</div>
                    </td>
                    <td>
                        <div style="margin-bottom: 60px;">Disetujui Oleh,</div>
                        <div class="signature-name">( .................................... )</div>
                        <div style="font-size: 8pt; margin-top: 5px;">PENGURUS BIDANG PENDIDIKAN</div>
                    </td>
                    <td>
                        <div style="margin-bottom: 60px;">Disetujui Oleh,</div>
                        <div class="signature-name">( .................................... )</div>
                        <div style="font-size: 8pt; margin-top: 5px;">KETUA PENGURUS</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

</body>

</html>

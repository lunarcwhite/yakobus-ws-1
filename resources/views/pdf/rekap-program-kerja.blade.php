<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Rekap PROJECT Santo Yakobus</title>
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
            color: #333;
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
            color: #555;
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
            margin-bottom: 30px;
            table-layout: fixed;
            /* Menjaga layout konsisten */
        }

        table.main-table th {
            background-color: #ffffff;
            color: #000000;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10pt;
            padding: 10px 5px;
            border: 1px solid #000000;
        }

        table.main-table td {
            padding: 8px 6px;
            border: 1px solid #000000;
            font-size: 10pt;
            word-wrap: break-word;
            vertical-align: top;
        }

        /* Zebra Striping */
        table.main-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        Column Widths .col-no {
            width: 8px;
        }

        .col-unit {
            width: 80px;
        }

        .col-date {
            width: 75px;
        }

        .col-pic {
            width: 100px;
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
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 8px;
            font-size: 9pt;
            text-transform: uppercase;
        }

        .signature-table td {
            border: 1px solid #cbd5e1;
            height: 80px;
            /* Ruang tanda tangan */
            vertical-align: bottom;
            padding: 10px;
            text-align: center;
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
        <img src="{{ public_path('ico/logoyakobus.png') }}" alt="Logo">
        <div class="header-text">
            <h3>YAYASAN SANTO YAKOBUS</h3>
            <h4>REKAPITULASI PROJECT</h4>
            <p>TAHUN AJARAN: {{ $tahunAjaran }}</p>
        </div>
    </div>

    <table class="main-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-unit">Unit / Divisi</th>
                <th>Project</th>
                <th>Budget Project</th>
                <th class="col-date">Tanggal Mulai</th>
                <th class="col-date">Tanggal Selesai</th>
                <th>Sasaran Peserta</th>
                <th class="col-pic">PIC Project</th>
                <th style="width: 120px;">Aktor (RACI)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($programKerjas as $index => $programKerja)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $programKerja->organization->nama_organization }}</td>
                    <td class="text-left">{{ $programKerja->nama_program_kerja }}</td>
                    @php
                        $formatBudget =
                            'Rp ' .
                            number_format($programKerja->anggaranProgramKerja->sum('total_budget_line'), 0, ',', '.');

                    @endphp
                    <td class="text-center">{{ $formatBudget }}</td>
                    <td class="text-center">
                        {{ $programKerja->tanggal_mulai_rentang_program
                            ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d/m/Y')
                            : '-' }}
                    </td>
                    <td class="text-center">
                        {{ $programKerja->tanggal_selesai_rentang_program
                            ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d/m/Y')
                            : '-' }}
                    </td>
                    <td class="text-left">
                        @if ($programKerja->sasaranPeserta->isNotEmpty())
                            @foreach ($programKerja->sasaranPeserta as $sasaran)
                                {{ $sasaran->jumlah_peserta }} {{ $sasaran->satuanPeserta->satuan_peserta ?? '' }}
                                {{ $sasaran->jenjang->jenjang ?? '' }}{{ !$loop->last ? ',' : '' }}
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-left">
                        @php
                            $pic = $programKerja->aktor->where('id_peran', 16)->first();
                        @endphp
                        {{ $pic && $pic->employee ? $pic->employee->nama : '-' }}
                    </td>
                    <td class="text-left" style="font-size: 10pt; color: #444;">
                        @php
                            $raciGroups = $programKerja->aktor->groupBy(function ($item) {
                                return $item->darci->darci ?? 'Unknown';
                            });

                            $raciText = [];
                            foreach ($raciGroups as $darciCode => $aktors) {
                                if ($darciCode != 'Unknown') {
                                    $darciName = $aktors->first()->darci->nama_darci ?? $darciCode;
                                    $raciText[] = $aktors->count() . ' ' . $darciName;
                                }
                            }
                        @endphp
                        {{ implode(', ', $raciText) ?: '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Tidak ada data untuk ditampilkan</td>
                </tr>
            @endforelse
        </tbody>
    </table>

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

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Rekap Latar Belakang Project Santo Yakobus</title>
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
            margin-bottom: 15px;
        }

        table.main-table th {
            background-color: #ffffff;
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

        .text-right {
            text-align: right;
        }

        .col-no {
            width: 30px;
        }

        .col-unit {
            width: 100px;
        }

        .col-project {
            width: 180px;
        }

        .col-kategori-outcome {
            width: 80px;
        }

        .col-outcome {
            width: 140px;
        }

        .col-isu {
            /* Takes remaining space */
        }

        .col-date {
            width: 75px;
        }

        .col-pic {
            width: 110px;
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
            <h4>REKAPITULASI LATAR BELAKANG & KEBUTUHAN ISU PROJECT</h4>
            <p>TAHUN AJARAN: {{ $tahunAjaran }}</p>
        </div>
    </div>

    <table class="main-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-unit">Unit / Divisi</th>
                <th class="col-project">Project</th>
                @if($showOutcome ?? false)
                <th class="col-kategori-outcome">Kategori Outcome</th>
                <th class="col-outcome">Outcome</th>
                @endif
                <th class="col-isu">Latar Belakang Kebutuhan Isu</th>
                <th class="col-date">Mulai</th>
                <th class="col-date">Selesai</th>
                <th class="col-pic">PIC Project</th>
                @if($showStatusApproval ?? false)
                <th style="width: 100px;">Status Approval</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($programKerjas as $index => $programKerja)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="text-center">{{ $programKerja->organization->nama_organization ?? '-' }}</td>
                <td class="text-left"><strong>{{ $programKerja->nama_program_kerja }}</strong></td>
                @if($showOutcome ?? false)
                <td class="text-left" style="font-size: 8pt;">{{ $programKerja->kategoriOutcome->kategori_outcome ?? '-' }}</td>
                <td class="text-left" style="font-size: 8pt; white-space: pre-line;">{!! nl2br(e(App\Utils\Formater\OutcomeFormatter::format($programKerja))) !!}</td>
                @endif
                <td class="text-left" style="white-space: pre-line; text-align: left;">{{ $programKerja->latar_belakang_kebutuhan_isu ?? '-' }}</td>
                <td class="text-center">{{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}</td>
                <td class="text-center">{{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}</td>
                <td class="text-left" style="white-space: pre-line; font-size: 8.5pt;">{{ App\Utils\Formater\ProgramKerjaPicPicker::getWithNewline($programKerja) ?? '-' }}</td>
                @if($showStatusApproval ?? false)
                <td class="text-center" style="font-size: 8pt;">{{ $programKerja->status_approval?->getLabel() ?? '-' }}</td>
                @endif
            </tr>
            @empty
            @php
                $colspan = 7 + (($showOutcome ?? false) ? 2 : 0) + (($showStatusApproval ?? false) ? 1 : 0);
            @endphp
            <tr>
                <td colspan="{{ $colspan }}" class="text-center">Tidak ada data untuk ditampilkan</td>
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

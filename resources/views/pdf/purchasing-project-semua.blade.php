<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Rekap Purchasing Project</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-size: 9pt;
            color: #000;
            line-height: 1.5;
            padding: 30px;
        }

        .header {
            display: flex;
            align-items: center;
            border-bottom: 3px double #000;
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
            color: #000;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .header-text h4 {
            font-size: 11pt;
            color: #000;
            margin-top: 2px;
        }

        table.main-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table.main-table th {
            background-color: #f2f2f2;
            color: #000;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 9pt;
            padding: 10px 5px;
            border: 1px solid #000;
        }

        table.main-table td {
            padding: 8px 6px;
            border: 1px solid #000;
            font-size: 8.5pt;
            word-wrap: break-word;
            color: #000;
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
            width: 5px;
        }

        .col-unit {
            width: 70px;
        }

        .col-project {
            width: 200px;
        }

        .col-budget {
            width: 90px;
        }

        .col-investasi {
            width: 60px;
        }

        .col-date {
            width: 60px;
        }

        @media print {
            body {
                padding: 0;
            }

            table.main-table th {
                background-color: #eee !important;
                color: #000 !important;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <img src="{{ public_path('ico/logoyakobus-bw.png') }}" alt="Logo">
        <div class="header-text">
            <h3>YAYASAN SANTO YAKOBUS</h3>
            <h4>REKAP PURCHASING PROJECT</h4>
            <p>(GA + YAYASAN + PROJECT INVESTASI)</p>
        </div>
    </div>

    <table class="main-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-unit">Unit / Divisi</th>
                <th class="col-project">Nama Project</th>
                <th class="col-investasi">Investasi</th>
                <th class="col-budget">Budget</th>
                <th class="col-date">Mulai</th>
                <th class="col-date">Selesai</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; $grandTotal = 0; @endphp
            @forelse($programKerjas as $programKerja)
            @php $grandTotal += $programKerja->total_budget_raw; @endphp
            <tr>
                <td class="text-center">{{ $no++ }}</td>
                <td>{{ $programKerja->organization->nama_organization ?? '-' }}</td>
                <td class="text-left"><strong>{{ $programKerja->nama_program_kerja }}</strong></td>
                <td class="text-center">{{ $programKerja->programKerjaInvestasi ? 'Ya' : 'Tidak' }}</td>
                <td class="text-right">{{ $programKerja->total_budget}}</td>
                <td class="text-center">{{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}</td>
                <td class="text-center">{{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center">Tidak ada data untuk ditampilkan</td>
            </tr>
            @endforelse
            <tr>
                <td colspan="4" class="text-right"><strong>TOTAL ANGGARAN</strong></td>
                <td class="text-right"><strong>Rp {{ number_format($grandTotal, 0, ',', '.') }}</strong></td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

    <div style="margin-top: 50px; page-break-inside: avoid;">
        <p style="text-align: right; margin-bottom: 15px; font-size: 12pt; font-style: italic;">
            Jakarta, {{ now()->translatedFormat('d F Y') }}
        </p>
        <!-- <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 40%; text-align: center; padding: 10px; border: 1px solid #000; height: 100px; vertical-align: bottom;">
                    <div style="margin-bottom: 60px;">Mengetahui,</div>
                    <div style="font-weight: bold; text-decoration: underline; text-transform: uppercase;">( .................................... )</div>
                    <div style="font-size: 8pt; margin-top: 5px;">PURCHASING</div>
                </td>
                <td style="width: 60%;"></td>
            </tr>
        </table> -->
    </div>
</body>

</html>
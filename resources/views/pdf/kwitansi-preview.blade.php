<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Kwitansi</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 13px;
            color: #000;
            margin: 0;
            padding: 0;
            background-color: #fff;
        }

        .container {
            width: 100%;
            height: 100%;
            padding: 10px; /* Minimal padding for web preview to look centered */
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .title {
            font-weight: bold;
            font-size: 18px;
            text-transform: uppercase;
            margin-bottom: 4px;
            letter-spacing: 1px;
        }

        .address {
            font-size: 11px;
            line-height: 1.4;
            color: #000;
        }

        .divider {
            border-top: 2px solid #000;
            border-bottom: 1px solid #000;
            height: 4px;
            margin-bottom: 20px;
            width: 100%;
        }

        /* Content Table */
        .content-table {
            width: 100%;
            border-collapse: collapse;
        }

        .content-table td {
            vertical-align: bottom;
            padding-bottom: 10px;
            padding-top: 6px;
            line-height: 1.4;
        }

        .label-col {
            width: 160px;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 12px;
            white-space: nowrap;
        }

        .separator-col {
            width: 20px;
            text-align: center;
            font-weight: bold;
        }

        .value-col {
            font-size: 13px;
            font-style: italic; /* Classic italic typewriter feel for inputs */
            border-bottom: 1px dotted #000;
            padding-left: 5px;
            word-break: break-all;
        }

        .amount-text-box {
            font-weight: bold;
        }

        /* Footer */
        .footer-table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
        }

        .amount-box {
            border: 2px solid #000;
            background-color: #f2f2f2;
            padding: 8px 15px;
            font-weight: bold;
            font-size: 15px;
            display: inline-block;
        }

        .signature-area {
            text-align: center;
            width: 250px;
            float: right;
        }

        .signature-date {
            margin: 0 0 50px 0;
            font-size: 12px;
            font-style: normal;
        }

        .signature-line {
            font-weight: bold;
            font-size: 13px;
            text-transform: uppercase; /* Capitalized signature name */
        }
    </style>
</head>

<body>
    <div class="container">
        <table class="header-table">
            <tr>
                <td style="vertical-align: top; text-align: left;">
                    <div class="title">YAYASAN SANTO YAKOBUS</div>
                    <div class="address">
                        Jl. Pegangsaan Dua Km. 3,5<br>
                        Kelapa Gading - Jakarta Utara<br>
                        14250
                    </div>
                </td>
                <td style="vertical-align: top; text-align: right; padding-right: 5px;">
                    <img width="95px" src="{{ asset('images/santoyakobuskwitansilogo-bw.png') }}" alt="Logo">
                </td>
            </tr>
        </table>

        <div class="divider"></div>

        <table class="content-table">
            <tr>
                <td class="label-col">No. Kwitansi</td>
                <td class="separator-col">:</td>
                <td class="value-col">{{ trim($record->no_kwitansi ?? '-') }}</td>
            </tr>
            <tr>
                <td class="label-col">Sudah terima dari</td>
                <td class="separator-col">:</td>
                <td class="value-col">Yayasan Santo Yakobus</td>
            </tr>
            <tr>
                <td class="label-col">Banyaknya Uang</td>
                <td class="separator-col">:</td>
                <td class="value-col">
                    <div class="amount-text-box">
                        {{ trim($amountText) == 'RUPIAH' || trim($amountText) == ' RUPIAH' ? '-' : trim($amountText) }}
                    </div>
                </td>
            </tr>
            <tr>
                <td class="label-col">Untuk pembayaran</td>
                <td class="separator-col">:</td>
                <td class="value-col">{{ trim($description) }}</td>
            </tr>
        </table>

        <table class="footer-table">
            <tr>
                <td style="vertical-align: bottom;">
                    <div class="amount-box">
                        Rp{{ number_format($record->pengajuanAnggaranDiambil->anggaran ?? 0, 0, ',', '.') }},00
                    </div>
                </td>
                <td style="text-align: right; vertical-align: bottom;">
                    <div class="signature-area">
                        <p class="signature-date">Jakarta, {{ $tanggalDiambil != '-' ? \Carbon\Carbon::parse($tanggalDiambil)->translatedFormat('d F Y') : '-' }}</p>
                        <div class="signature-line">( {{ strtoupper(trim($record->pengajuanAnggaranDiambil->nama_yang_mengambil ?? '')) }} )</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>

</html>

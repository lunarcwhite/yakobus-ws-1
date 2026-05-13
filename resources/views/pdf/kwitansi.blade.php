<!DOCTYPE html>
<html>

<head>
    <title>Kwitansi</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 14px;
            color: #000;
            margin: 0;
            padding: 0;
        }

        .container {
            width: 100%;
            padding: 20px;
        }

        .header-table {
            width: 100%;
            margin-bottom: 15px;
        }

        .title {
            font-weight: bold;
            font-size: 16px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .address {
            font-weight: bold;
            font-size: 14px;
            line-height: 1.4;
        }

        .divider {
            border-bottom: 2px solid #000;
            margin-bottom: 25px;
            width: 100%;
        }

        /* Content Table */
        .content-table {
            width: 100%;
            border-collapse: collapse;
        }

        .content-table td {
            vertical-align: top;
            padding-bottom: 12px;
            line-height: 1.4;
        }

        .label-col {
            width: 160px;
            white-space: nowrap;
        }

        .separator-col {
            width: 20px;
            text-align: center;
        }

        .value-col {
            font-size: 14px;
        }

        .amount-text-box {
            font-weight: bold;
        }

        /* Footer */
        .footer-table {
            width: 100%;
            margin-top: 40px;
        }

        .amount-box {
            border: 2px solid #000;
            padding: 8px 15px;
            font-weight: bold;
            font-size: 14px;
            display: inline-block;
        }

        .signature-area {
            text-align: center;
            width: 350px;
        }

        .signature-line {
            margin-top: 60px;
        }
    </style>
</head>

<body>
    <div class="container">
        <table class="header-table">
            <tr>
                <td style="vertical-align: top; text-align: left;">
                    <div class="title">YAYASAN ST. YAKOBUS</div>
                    <div class="address">
                        Jl. Pegangsaan Dua Km. 3,5<br>
                        Kelapa Gading-Jakarta Utara<br>
                        14250
                    </div>
                </td>
                <td style="vertical-align: top; text-align: right;">
                    <img width="110px" src="{{ public_path('images/santoyakobuskwitansilogo.png') }}" alt="Logo">
                </td>
            </tr>
        </table>

        <div class="divider"></div>

        <table class="content-table">
            <tr>
                <td class="label-col">No. Kwitansi</td>
                <td class="separator-col">:</td>
                <td class="value-col">{{ $noKwitansi }}</td>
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
                        {{ $amountText == ' RUPIAH' ? '-' : $amountText}}
                    </div>
                </td>
            </tr>
            <tr>
                <td class="label-col">Untuk pembayaran</td>
                <td class="separator-col">:</td>
                <td class="value-col">{{ $description }}</td>
            </tr>
        </table>

        <table class="footer-table">
            <tr>
                <td style="vertical-align: bottom;">
                    <div class="amount-box">
                        Rp{{ number_format($amountNumber, 0, ',', '.') }},00
                    </div>
                </td>
                <td style="text-align: right; vertical-align: bottom;">
                    <div style="float: right;">
                        <div class="signature-area">
                            <p style="margin: 0;">Jakarta, {{ $tanggalDiambil != '-' ? \Carbon\Carbon::parse($tanggalDiambil)->format('d F Y') : '-' }}</p>
                            <div class="signature-line">( {{ $namaYangMengambil }} )</div>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>

</html>
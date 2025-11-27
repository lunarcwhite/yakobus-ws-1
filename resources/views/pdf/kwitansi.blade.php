<!DOCTYPE html>
<html>
<head>
    <title>Kwitansi</title>
    <style>
        * {
            box-sizing: border-box;
            /* outline: 1px solid blue; */
        }

        body {

            font-size: 14px;
            color: #000;
        }

        .container {
            font-family: monospace;
            width: 100%;
            padding: 20px;
        }

        .header-table {
            width: 100%;
            margin-bottom: 5px;
        }

        .title {
            font-weight: bold;
            font-size: 18px;
            text-transform: uppercase;
        }

        .address {
            /* font-weight: bold; */
            font-size: 14px;
        }

        .logo-text {
            margin-left: 20em;
            height: auto;
        }

        .divider {
            border-bottom: 3px solid #000;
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
            padding-bottom: 10px;
        }

        .label-col {
            width: 140px;
            white-space: nowrap;
        }

        .separator-col {
            width: 20px;
            text-align: center;
        }

        .value-col {
            font-family: monospace;
            /* Typewriter look */
            font-size: 15px;
        }

        .amount-text-box {
            /* font-style: italic; */
            font-weight: bold;
        }

        /* Footer */
        .footer-table {
            width: 100%;
            margin-top: 50px;
        }

        .amount-box {
            border: 2px solid #000;
            padding: 10px 20px;
            font-weight: bold;
            font-size: 14px;
            display: inline-block;
            box-shadow: 3px 3px 0 #000;
            /* Simulated shadow */
        }

        .signature-area {
            text-align: center;
            width: 250px;
        }

        .signature-line {
            /* border-bottom: 1px solid #000;
            padding-bottom: 5px;
            font-weight: bold; */
        }

    </style>
</head>
<body>

    {{--
    <script type="text/php">
        if ( isset($pdf) ) {
            $script = "this.print({bUI: true, bSilent: false, bShrinkToFit: true});";
            $pdf->get_cpdf()->addJS($script);
        }
    </script> --}}

    <div class="container">


        <table class="header-table">
            <tr>
                <td style="align-items: center;">
                    <div class="title">YAYASAN ST. YAKOBUS</div>
                    <div class="address">
                        Jl. Pegangsaan Dua Km. 3,5<br>
                        Kelapa Gading-Jakarta Utara<br>
                        14250
                    </div>
                </td>
                <td style="align-items: center;">

                    <div class="logo-text">
                        <img width="120px" src="{{ public_path('images/santoyakobuskwitansilogo.png') }}" alt="">
                    </div>
                </td>
            </tr>
        </table>

        <div class="divider"></div>


        <table class="content-table">
            <tr>
                <td class="label-col">No. Kwitansi</td>
                <td class="separator-col">:</td>
                <td class="value-col">{{ $record->no_kwitansi ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label-col">Sudah terima dari</td>
                <td class="separator-col">:</td>
                <td class="value-col" style="text-transform: uppercase;">
                    {{ $record->pengajuanAnggaranDiambil->nama_yang_mengambil ?? '-' }}
                </td>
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
                <td class="value-col">
                    {{ $description }}
                </td>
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
                    <div style="float: right;">
                        <div class="signature-area">
                            <p style="margin-bottom: 70px;">Jakarta, {{ $tanggalDiambil != '-' ? \Carbon\Carbon::parse($tanggalDiambil)->format('d F Y') : '-' }}
                            </p>
                            <div class="signature-line">( {{ $record->pengajuanAnggaranDiambil->nama_yang_mengambil ?? '' }} )</div>
                        </div>
                    </div>
                </td>
            </tr>
        </table>

    </div>
</body>
</html>

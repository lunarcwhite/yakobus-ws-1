<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Kwitansi Pengeluaran Kas/Bank (Defisit)</title>
    <style>
        * { box-sizing: border-box; }

        @page {
            size: a4 portrait;
            margin: 35px 25px 25px 25px;
        }

        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            margin: 0;
            padding: 0;
            background-color: #fff;
        }

        .page-break { page-break-after: always; }

        .rangkap {
            width: 100%;
            position: relative;
            height: 131mm;
            box-sizing: border-box;
            overflow: hidden;
        }

        .rangkap--bottom {
            padding-top: 70px;
        }

        .rangkap-label {
            position: absolute;
            bottom: 8px;
            right: 0;
            font-size: 11px;
            font-weight: bold;
            color: #000;
        }

        /* Kwitansi body styles */
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .title { font-weight: bold; font-size: 16px; text-transform: uppercase; margin-bottom: 3px; letter-spacing: 1px; }
        .address { font-size: 10px; line-height: 1.3; color: #000; }
        .divider { border-top: 2px solid #000; border-bottom: 1px solid #000; height: 4px; margin-bottom: 10px; width: 100%; }
        .content-table { width: 100%; border-collapse: collapse; }
        .content-table td { vertical-align: bottom; padding-bottom: 6px; padding-top: 4px; line-height: 1.3; }
        .label-col { width: 150px; font-weight: bold; text-transform: uppercase; font-size: 11px; white-space: nowrap; }
        .separator-col { width: 18px; text-align: center; font-weight: bold; }
        .value-col { font-size: 12px; font-style: italic; border-bottom: 1px dotted #000; padding-left: 5px; word-break: break-all; }
        .amount-text-box { font-weight: bold; }
        .footer-table { width: 100%; margin-top: 18px; border-collapse: collapse; }
        .amount-box { border: 2px solid #000; background-color: #f2f2f2; padding: 5px 10px; font-weight: bold; font-size: 13px; display: inline-block; }
        .signature-area { text-align: center; width: 300px; float: right; }
        .signature-date { margin: 12px 0 48px 0; font-size: 11px; }
        .signature-line { font-weight: bold; font-size: 12px; text-transform: uppercase; white-space: nowrap; }
    </style>
</head>
<body>

@php
    $isEmptyAmount = trim($amountText) == 'RUPIAH' || trim($amountText) == ' RUPIAH';
    $renderedAmountText = $isEmptyAmount ? '-' : trim($amountText);
    $renderedDate = $tanggalPembayaran != '-'
        ? \Carbon\Carbon::parse($tanggalPembayaran)->translatedFormat('d F Y')
        : '-';
@endphp

@foreach (['hal-1', 'hal-2', 'hal-3'] as $i => $label)
    @if ($i == 2)
        <div class="page-break"></div>
    @endif

    @php
        $isTop = ($i == 0 || $i == 2);
    @endphp

    <div class="rangkap {{ $isTop ? 'rangkap--top' : 'rangkap--bottom' }}">
        <div class="rangkap-label">{{ $label }}</div>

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
                    <img width="80px" src="{{ public_path('images/santoyakobuskwitansilogo-bw.png') }}" alt="Logo">
                </td>
            </tr>
        </table>

        <div class="divider"></div>

        <table class="content-table">
            <tr>
                <td class="label-col">No. Kwitansi</td>
                <td class="separator-col">:</td>
                <td class="value-col">{{ trim($noKwitansi) }}</td>
            </tr>
            <tr>
                <td class="label-col">Sudah terima dari</td>
                <td class="separator-col">:</td>
                <td class="value-col">{{ trim($diterimaDari) }}</td>
            </tr>
            <tr>
                <td class="label-col">Banyaknya Uang</td>
                <td class="separator-col">:</td>
                <td class="value-col">
                    <div class="amount-text-box">{{ $renderedAmountText }}</div>
                </td>
            </tr>
            <tr>
                <td class="label-col">Untuk pembayaran</td>
                <td class="separator-col">:</td>
                <td class="value-col">{{ trim($description) }}</td>
            </tr>
            @if (!empty($transferInfo))
            <tr>
                <td class="label-col">Via Transfer</td>
                <td class="separator-col">:</td>
                <td class="value-col">{{ trim($transferInfo) }}</td>
            </tr>
            @endif
        </table>

        <table class="footer-table">
            <tr>
                <td style="vertical-align: bottom;">
                    <div class="amount-box">
                        Rp{{ number_format($amountNumber, 0, ',', '.') }},00
                    </div>
                </td>
                <td style="text-align: right; vertical-align: bottom;">
                    <div class="signature-area">
                        <p class="signature-date">Jakarta, {{ $renderedDate }}</p>
                        <div class="signature-line">( {{ strtoupper(trim($namaPic)) }} )</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

@endforeach

</body>
</html>

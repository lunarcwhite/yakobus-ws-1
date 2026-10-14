<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Bukti Penerimaan {{ $record->no_bukti }}</title>
    <style>
        @page {
            size: a5 landscape;
            margin: 20px;
        }

        body {
            font-family: Courier, monospace;
            font-size: 10px;
            color: #000;
            margin: 0;
            padding: 0;
            background-color: #fff;
            line-height: 1.2;
        }

        .header-title-container {
            width: 100%;
            margin-bottom: 10px;
        }

        .yayasan-name {
            font-size: 11px;
            font-weight: bold;
            text-align: left;
            margin-bottom: 5px;
        }

        .main-title {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .meta-table td {
            padding: 2px 0;
            font-size: 10px;
            vertical-align: top;
        }

        .meta-label {
            width: 180px;
            text-transform: uppercase;
        }

        .meta-separator {
            width: 20px;
            text-align: center;
        }

        .meta-value {
            font-weight: normal;
        }

        .main-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0px;
        }

        .main-table th {
            border: 1px solid #000;
            padding: 4px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 10px;
        }

        .main-table td {
            border: 1px solid #000;
            padding: 4px;
            font-size: 10px;
            vertical-align: middle;
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: -1px;
            /* Overlap border to match double line */
        }

        .totals-table td {
            border: 1px solid #000;
            padding: 4px;
            font-size: 10px;
            vertical-align: middle;
        }

        .footer-section {
            width: 100%;
            margin-top: 15px;
        }

        .signature-table {
            width: 60%;
            border-collapse: collapse;
            float: left;
        }

        .signature-table th {
            border: 1px solid #000;
            padding: 4px;
            text-align: center;
            font-weight: normal;
            background-color: #fff;
            width: 25%;
        }

        .signature-table td {
            border: 1px solid #000;
            height: 45px;
        }

        .right-signature-container {
            width: 35%;
            float: right;
            text-align: right;
            padding-top: 5px;
        }

        .right-signature-date {
            margin-bottom: 5px;
            font-size: 10px;
        }

        .right-signature-title {
            margin-bottom: 45px;
            font-size: 10px;
            padding-right: 20px;
        }

        .right-signature-name {
            font-size: 10px;
            padding-right: 20px;
        }
    </style>
</head>

<body>

    <div class="header-title-container">
        <div class="yayasan-name">YAYASAN SANTO YAKOBUS</div>
        <div class="main-title">BUKTI PENERIMAAN KAS/BANK</div>
    </div>

    @php
    // Determine payment source (TUNAI, TRANSFER, or TUNAI/TRANSFER)
    $paymentMethods = $record->cashIns->map(function ($cashIn) {
        $jenis = \App\Enums\JenisPengembalian::fromValue($cashIn->jenis_pengembalian);
        if ($jenis?->isCash()) {
            return 'TUNAI';
        }
        if ($jenis?->isTransfer()) {
            return 'TRANSFER';
        }
        return null;
    })->filter()->unique();

    if ($paymentMethods->count() > 1) {
        $diterimaDari = 'TUNAI/TRANSFER';
    } elseif ($paymentMethods->count() === 1) {
        $diterimaDari = $paymentMethods->first();
    } else {
        $diterimaDari = '-';
    }

    // Format Date
    $tanggalBukti = \Carbon\Carbon::parse($record->tanggal)->translatedFormat('d F Y');
    $tahunBukti = \Carbon\Carbon::parse($record->tanggal)->format('Y');
    @endphp

    <table class="meta-table">
        <tr>
            <td class="meta-label">NO. BUKTI PENERIMAAN</td>
            <td class="meta-separator">:</td>
            <td class="meta-value">{{ $record->no_bukti }}</td>
        </tr>
        <tr>
            <td class="meta-label">TANGGAL</td>
            <td class="meta-separator">:</td>
            <td class="meta-value">{{ $tanggalBukti }}</td>
        </tr>
        <tr>
            <td class="meta-label">DITERIMA DARI</td>
            <td class="meta-separator">:</td>
            <td class="meta-value">{{ $diterimaDari }}</td>
        </tr>
    </table>

    <table class="main-table">
        <thead>
            <tr>
                <th style="width: 5%;">NO</th>
                <th style="width: 45%; text-align: left;">PROJECT</th>
                <th style="width: 30%; text-align: left;">EVENT</th>
                <th style="width: 15%; text-align: right;">JUMLAH</th>
                <th style="width: 5%; text-align: center;">UNIT</th>
            </tr>
        </thead>
        <tbody>
            @php
            $totalSum = 0;
            $maxRows = 6;
            $rowCount = count($record->cashIns);
            @endphp
            @foreach($record->cashIns as $index => $cashIn)
            @php
            $amount = (float) $cashIn->jumlah_yang_dikembalikan;
            $totalSum += $amount;

            $project = $cashIn->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja ?? '-';
            $event = $cashIn->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? '-';
            $unit = $cashIn->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->organization?->nama_organization ?? '-';
            @endphp
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td style="text-align: left;">{{ $project }}</td>
                <td style="text-align: left;">{{ $event }}</td>
                <td style="text-align: right;">Rp{{ number_format($amount, 0, ',', '.') }}</td>
                <td style="text-align: center;">{{ $unit }}</td>
            </tr>
            @endforeach

            {{-- Filler Rows to match layout --}}
            @for($i = $rowCount; $i < $maxRows; $i++)
                <tr>
                <td style="text-align: center; height: 18px;">&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                </tr>
                @endfor
        </tbody>
    </table>

    @php
    $terbilangWords = strtoupper(\App\Utils\Formater\FormatTerbilang::make($totalSum)) . ' RUPIAH';
    @endphp

    <table class="totals-table">
        <tr>
            <td style="width: 80%; text-align: right; font-weight: bold; border-right: none; text-transform: uppercase;">TOTAL JUMLAH</td>
            <td style="width: 15%; text-align: right; font-weight: bold; border-left: none;">Rp{{ number_format($totalSum, 0, ',', '.') }}</td>
            <td style="width: 5%; border-left: none;">&nbsp;</td>
        </tr>
        <tr>
            <td style="text-align: right; font-weight: bold; border-right: none; text-transform: uppercase; vertical-align: top;">TERBILANG RUPIAH</td>
            <td colspan="2" style="border-left: none; text-align: left; font-weight: bold; font-style: italic;">
                {{ $terbilangWords }}
            </td>
        </tr>
    </table>

    <div class="footer-section">
        <table class="signature-table">
            <thead>
                <tr>
                    <th>Direksi</th>
                    <th>Posting</th>
                    <th>Dibuat Oleh</th>
                    <th>No Cek Penerimaan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
            </tbody>
        </table>

        <div class="right-signature-container">
            <div class="right-signature-date">...... {{ $tahunBukti }}</div>
            <div class="right-signature-title">Yang Menerima,</div>
            <div class="right-signature-name">....................</div>
        </div>
    </div>

</body>

</html>
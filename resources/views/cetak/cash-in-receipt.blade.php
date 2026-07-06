<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Bukti Pengembalian Cash In #{{ $record->id }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 30px;
        }

        body {
            font-family: Courier, monospace;
            font-size: 11px;
            color: #000;
            margin: 0;
            padding: 0;
            background-color: #fff;
            line-height: 1.2;
        }

        .header-title-container {
            width: 100%;
            margin-bottom: 20px;
        }

        .yayasan-name {
            font-size: 12px;
            font-weight: bold;
            text-align: left;
            margin-bottom: 10px;
        }

        .main-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .meta-table td {
            padding: 3px 0;
            font-size: 11px;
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
            padding: 5px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 11px;
        }

        .main-table td {
            border: 1px solid #000;
            padding: 5px;
            font-size: 11px;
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
            padding: 5px;
            font-size: 11px;
            vertical-align: middle;
        }

        .footer-section {
            width: 100%;
            margin-top: 25px;
        }

        .signature-table {
            width: 60%;
            border-collapse: collapse;
            float: left;
        }

        .signature-table th {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            font-weight: normal;
            background-color: #fff;
            width: 25%;
        }

        .signature-table td {
            border: 1px solid #000;
            height: 70px;
        }

        .right-signature-container {
            width: 35%;
            float: right;
            text-align: right;
            padding-top: 5px;
        }

        .right-signature-date {
            margin-bottom: 10px;
            font-size: 11px;
        }

        .right-signature-title {
            margin-bottom: 60px;
            font-size: 11px;
            padding-right: 20px;
        }

        .right-signature-name {
            font-size: 11px;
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
    $isCash = $record->jenis_pengembalian === \App\Enums\JenisPengembalian::CASH;
    $diterimaDari = $isCash ? 'TUNAI' : 'TRANSFER';

    // Check if there is an associated BuktiPenerimaan
    $noBukti = $record->buktiPenerimaan?->no_bukti ?? '-';

    // Date of refund
    $tanggalRefund = $record->tanggal_pengembalian ?: $record->created_at;
    $tanggalFormatted = \Carbon\Carbon::parse($tanggalRefund)->translatedFormat('d F Y');
    $tahunFormatted = \Carbon\Carbon::parse($tanggalRefund)->format('Y');

    $project = $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja ?? '-';
    $event = $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? '-';
    $unit = $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->organization?->nama_organization ?? '-';
    $rekening = $record->transferCashIn?->rekening_tujuan ?? '';
    $amount = (float) $record->jumlah_yang_dikembalikan;
    @endphp

    <table class="meta-table">
        <tr>
            <td class="meta-label">NO. BUKTI PENERIMAAN</td>
            <td class="meta-separator">:</td>
            <td class="meta-value">{{ $noBukti }}</td>
        </tr>
        <tr>
            <td class="meta-label">TANGGAL</td>
            <td class="meta-separator">:</td>
            <td class="meta-value">{{ $tanggalFormatted }}</td>
        </tr>
        <tr>
            <td class="meta-label">DITERIMA DARI</td>
            <td class="meta-separator">:</td>
            <td class="meta-value">{{ $diterimaDari }}</td>
        </tr>
        @if(!$isCash && $record->transferCashIn)
        <tr>
            <td class="meta-label">REKENING TUJUAN</td>
            <td class="meta-separator">:</td>
            <td class="meta-value">
                {{ $record->transferCashIn->nama_bank ?? '-' }} - 
                {{ $record->transferCashIn->rekening_tujuan ?? '-' }} 
                (a.n. {{ $record->transferCashIn->atas_nama ?? '-' }})
            </td>
        </tr>
        @endif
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
            <tr>
                <td style="text-align: center;">1</td>
                <td style="text-align: left;">{{ $project }}</td>
                <td style="text-align: left;">{{ $event }}</td>
                <td style="text-align: right;">Rp{{ number_format($amount, 0, ',', '.') }}</td>
                <td style="text-align: center;">{{ $unit }}</td>
            </tr>

            {{-- Filler Rows to match layout (11 blank rows to make it 12 total rows) --}}
            @for($i = 1; $i < 12; $i++)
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
    $terbilangWords = strtoupper(\App\Utils\Formater\FormatTerbilang::make($amount)) . ' RUPIAH';
    @endphp

    <table class="totals-table">
        <tr>
            <td style="width: 80%; text-align: right; font-weight: bold; border-right: none; text-transform: uppercase;">TOTAL JUMLAH</td>
            <td style="width: 15%; text-align: right; font-weight: bold; border-left: none;">Rp{{ number_format($amount, 0, ',', '.') }}</td>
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
            <div class="right-signature-date">...... {{ $tahunFormatted }}</div>
            <div class="right-signature-title">Yang Menerima,</div>
            <div class="right-signature-name">....................</div>
        </div>
    </div>

</body>

</html>
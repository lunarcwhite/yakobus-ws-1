<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.4;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
        }

        .header h1 {
            margin: 0;
            text-transform: uppercase;
            font-size: 18px;
        }

        .header p {
            margin: 5px 0 0;
            color: #666;
        }

        .master-row {
            background-color: #f3f4f6;
            padding: 10px;
            margin-top: 20px;
            border-left: 4px solid #2563eb;
            font-weight: bold;
        }

        .master-info {
            display: table;
            width: 100%;
        }

        .master-info div {
            display: table-cell;
        }

        .child-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            margin-bottom: 20px;
        }

        .child-table th {
            background-color: #e5e7eb;
            text-align: center;
            padding: 8px;
            border: 1px solid #d1d5db;
            font-size: 11px;
        }

        .child-table td {
            padding: 8px;
            border: 1px solid #d1d5db;
            font-size: 11px;
            vertical-align: top;
        }

        .badge {
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-siap {
            background-color: #d1fae5;
            color: #065f46;
        }

        .badge-belum {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 10px;
            color: #999;
            padding: 10px 0;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>Daftar Kebutuhan Event</h1>
        <h2>{{ $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? 'Event' }}</h2>
        <h4>{{ $record->nama_sub_kegiatan ?? '' }}</h4>
    </div>

    @foreach($record->kebutuhanEventPersiapan as $master)
    <div class="master-row">
        <div class="master-info">
            <div style="width: 60%;">Penyedia: {{ $master->penyedia_kebutuhan }}</div>
            <div style="width: 40%; text-align: right;">Tanggal Dibutuhkan: {{ \Carbon\Carbon::parse($master->tanggal_mulai_dibutuhkan)->format('d F Y') }}</div>
        </div>
    </div>

    <table class="child-table">
        <thead>
            <tr>
                <th style="width: 10%;">Jumlah</th>
                <th style="width: 50%;">Item Kebutuhan</th>
                <th style="width: 20%;">Durasi</th>
                <th style="width: 20%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($master->rincianKebutuhanEventPersiapan as $child)
            <tr>
                <td style="text-align: center;">{{ $child->jumlah }}</td>
                <td>{!! nl2br(e($child->item_kebutuhan)) !!}</td>
                <td style="text-align: center;">{{ $child->durasi }} Hari</td>
                <td style="text-align: center;">
                    @if($child->status_kesiapan)
                    <span class="badge badge-siap">Siap</span>
                    @else
                    <span class="badge badge-belum">Belum siap</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" style="text-align: center; font-style: italic;">Tidak ada rincian kebutuhan</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @endforeach

    <div class="footer">
        Dicetak pada: {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>

</html>
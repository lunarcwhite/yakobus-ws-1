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
            border-left: 4px solid #10b981;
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
            text-align: left;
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

        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 10px;
            color: #999;
            padding: 10px 0;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>Rundown Event</h1>
        <h2>{{ $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? 'Event' }}</h2>
        <h4>{{ $record->nama_sub_kegiatan ?? '' }}</h4>
    </div>

    @foreach($record->rundownPersiapan as $master)
    <div class="master-row">
        <div class="master-info">
            <div style="width: 50%;">Tanggal: {{ \Carbon\Carbon::parse($master->tanggal)->format('l, d F Y') }}</div>
            <div style="width: 50%; text-align: right; font-weight: normal; font-style: italic;">
                {{ $master->keterangan ?: '' }}
            </div>
        </div>
    </div>

    <table class="child-table">
        <thead>
            <tr>
                <th style="width: 15%;">Waktu</th>
                <th style="width: 45%;">Aktivitas</th>
                <th style="width: 20%;">PIC</th>
                <th style="width: 20%;">Lokasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($master->rundownEventPersiapan as $child)
            <tr>
                <td style="text-align: center;">
                    {{ \Carbon\Carbon::parse($child->jam_mulai)->format('H:i') }} -
                    {{ \Carbon\Carbon::parse($child->jam_selesai)->format('H:i') }}
                </td>
                <td>
                    <strong>{{ $child->aktivitas }}</strong>
                    @if($child->daftarMateriPersiapan)
                    <br><small>Materi: {{ $child->daftarMateriPersiapan->materi }}</small>
                    @endif
                </td>
                <td>{{ $child->PIC }}</td>
                <td>{{ $child->lokasi }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" style="text-align: center; font-style: italic;">Tidak ada aktivitas rundown</td>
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
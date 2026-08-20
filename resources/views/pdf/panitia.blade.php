<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .header h1 {
            margin: 0;
            text-transform: uppercase;
            font-size: 16px;
            letter-spacing: 0.5px;
        }

        .header h2 {
            margin: 4px 0 2px;
            font-size: 14px;
            color: #1f2937;
        }

        .header h4 {
            margin: 2px 0 0;
            font-size: 12px;
            font-weight: normal;
            color: #4b5563;
        }

        .meta-box {
            width: 100%;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 15px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table td {
            padding: 2px 4px;
            font-size: 10.5px;
        }

        .meta-label {
            width: 18%;
            font-weight: bold;
            color: #475569;
        }

        .meta-colon {
            width: 2%;
            text-align: center;
        }

        .meta-value {
            width: 30%;
            color: #1e293b;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            margin-bottom: 15px;
        }

        .data-table th {
            background-color: #f1f5f9;
            color: #1e293b;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .data-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            font-size: 10.5px;
            vertical-align: top;
        }

        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .text-center {
            text-align: center;
        }

        .actor-list {
            margin: 0;
            padding-left: 16px;
        }

        .actor-list li {
            margin-bottom: 2px;
        }

        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 9px;
            color: #94a3b8;
            padding: 8px 0;
            border-top: 1px solid #e2e8f0;
        }

        .summary-badge {
            display: inline-block;
            background-color: #dcfce7;
            color: #166534;
            padding: 2px 8px;
            border-radius: 12px;
            font-weight: bold;
            font-size: 10px;
        }

        .checkbox-box {
            width: 14px;
            height: 14px;
            border: 1.5px solid #334155;
            border-radius: 2px;
            display: inline-block;
            vertical-align: middle;
            text-align: center;
            line-height: 12px;
            font-size: 11px;
            font-weight: bold;
            color: #15803d;
        }

        .ttd-box {
            min-height: 18px;
            font-size: 9px;
            color: #475569;
            padding-top: 2px;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>Susunan Panitia Event</h1>
        <h2>{{ $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? 'Event' }}</h2>
        @if(!empty($record->nama_sub_kegiatan))
            <h4>Sub-kegiatan: {{ $record->nama_sub_kegiatan }}</h4>
        @endif
    </div>

    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td class="meta-label">Unit Organisasi</td>
                <td class="meta-colon">:</td>
                <td class="meta-value">{{ $record->tanggalPelaksanaanKegiatan->programKerja->organization->nama_organization ?? '-' }}</td>
                <td class="meta-label">PIC Event</td>
                <td class="meta-colon">:</td>
                <td class="meta-value">{{ $record->employee->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Tanggal Pelaksanaan</td>
                <td class="meta-colon">:</td>
                <td class="meta-value">
                    @if($record->tanggal_mulai && $record->tanggal_selesai)
                        {{ \Carbon\Carbon::parse($record->tanggal_mulai)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($record->tanggal_selesai)->format('d M Y') }}
                    @elseif($record->tanggal_mulai)
                        {{ \Carbon\Carbon::parse($record->tanggal_mulai)->format('d M Y') }}
                    @else
                        -
                    @endif
                </td>
                <td class="meta-label">Total Peran</td>
                <td class="meta-colon">:</td>
                <td class="meta-value">
                    <span class="summary-badge">{{ $record->panitiaEventPersiapan->count() }} Peran</span>
                </td>
            </tr>
        </table>
    </div>

    @php
        $panitias = $record->panitiaEventPersiapan;
        $formatKehadiran = $formatKehadiran ?? 'none';
        $globalAktorIndex = 0;
    @endphp

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                @if($formatKehadiran === 'checklist')
                    <th style="width: 20%;">Peran Panitia</th>
                    <th style="width: 25%;">Anggota / Aktor</th>
                    <th style="width: 15%;" class="text-center">Kehadiran</th>
                    <th style="width: 35%;">Deskripsi Tugas</th>
                @elseif($formatKehadiran === 'ttd')
                    <th style="width: 18%;">Peran Panitia</th>
                    <th style="width: 22%;">Anggota / Aktor</th>
                    <th style="width: 25%;">Tanda Tangan / Paraf</th>
                    <th style="width: 30%;">Deskripsi Tugas</th>
                @else
                    <th style="width: 25%;">Peran Panitia</th>
                    <th style="width: 30%;">Anggota / Aktor</th>
                    <th style="width: 40%;">Deskripsi Tugas</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($panitias as $index => $item)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td><strong>{{ $item->peranPanitia->peran_panitia ?? '-' }}</strong></td>
                <td>
                    @if($item->aktorPanitiaPersiapan->isNotEmpty())
                        <ul class="actor-list">
                            @foreach($item->aktorPanitiaPersiapan as $aktor)
                                <li>{{ $aktor->employee->nama ?? '-' }}</li>
                            @endforeach
                        </ul>
                    @else
                        <span style="color: #94a3b8; font-style: italic;">Belum ada anggota</span>
                    @endif
                </td>
                @if($formatKehadiran === 'checklist')
                    <td class="text-center">
                        @if($item->aktorPanitiaPersiapan->isNotEmpty())
                            @foreach($item->aktorPanitiaPersiapan as $aktor)
                                <div style="margin-bottom: 4px;">
                                    <div class="checkbox-box">
                                        @if($aktor->kehadiran)
                                            &#10003;
                                        @else
                                            &nbsp;
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                @elseif($formatKehadiran === 'ttd')
                    <td>
                        @if($item->aktorPanitiaPersiapan->isNotEmpty())
                            @foreach($item->aktorPanitiaPersiapan as $aktor)
                                @php $globalAktorIndex++; @endphp
                                <div class="ttd-box" style="margin-bottom: 4px; {{ $globalAktorIndex % 2 === 1 ? 'text-align: left; padding-left: 2px;' : 'text-align: right; padding-right: 8px;' }}">
                                    {{ $globalAktorIndex }}. ............................
                                </div>
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                @endif
                <td>{!! nl2br(e($item->tugas ?: '-')) !!}</td>
            </tr>
            @empty
            <tr>
                <td colspan="{{ $formatKehadiran !== 'none' ? 5 : 4 }}" class="text-center" style="font-style: italic; color: #64748b; padding: 12px;">
                    Belum ada data susunan panitia.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak dari Sistem Yakobus pada: {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>

</html>

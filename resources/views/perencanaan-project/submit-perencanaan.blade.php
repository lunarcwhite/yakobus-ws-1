<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview Perencanaan Project</title>
    <style>
        /* Base Print-Friendly Styles */
        body {
            /* font-family: Arial, sans-serif; */
            background-color: #ffffff;
            color: #000000;
            margin: 0;
            padding: 40px;
        }

        .preview-container {
            max-width: 900px;
            margin: 0 auto;
        }

        h2 {
            font-size: 1.5rem;
            text-align: center;
            margin-top: 0;
            margin-bottom: 30px;
            text-transform: uppercase;
        }

        /* Standard Table Structure */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            font-size: 14px;
        }

        th,
        td {
            border: 1px solid #000000;
            padding: 8px 12px;
            vertical-align: top;
        }

        th {
            background-color: #F2F2F2;
            text-align: left;
            font-weight: bold;
        }

        /* Utility Classes */
        .header-col {
            width: 30%;
            background-color: #F2F2F2;
            font-weight: bold;
        }

        .data-col {
            width: 70%;
        }

        .w-50 {
            width: 50%;
        }

        .text-center {
            text-align: center;
        }

        ul.materi-list {
            margin: 0;
            padding-left: 20px;
        }
    </style>
</head>

<body>

    <div class="preview-container">
        <h2>Perencanaan Project & Event</h2>

        <table>
            <tbody>
                <tr>
                    <td class="header-col">Nama Project</td>
                    <td class="data-col">{{ $project->nama_program_kerja ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="header-col">Nama Event</td>
                    <td class="data-col">{{ $event->nama_kegiatan ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="header-col">PIC</td>
                    <td class="data-col">{{ $event->employee->nama ?? 'Belum ada PIC' }}</td>
                </tr>
                <tr>
                    <td class="header-col">Anggaran</td>
                    <td class="data-col">Rp {{ number_format($totalAnggaran, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <table>
            <thead>
                <tr>
                    <th class="data-col">Sasaran Peserta Event</th>
                    <th class="header-col text-center">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @forelse($event->sasaranPeserta as $peserta)
                <tr>
                    <td>{{ $peserta->jenjang->jenjang ?? 'Jenjang' }}</td>
                    <td class="text-center">{{ $peserta->jumlah_peserta ?? 0 }}</td>
                </tr>
                @empty
                <tr>
                    <td style="font-style: italic;">Belum ada sasaran peserta</td>
                    <td class="text-center">0</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <table>
            <thead>
                <tr>
                    <th colspan="2">Waktu Pelaksanaan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="header-col">Mulai</td>
                    <td class="data-col">{{ \Carbon\Carbon::parse($event->tanggal_mulai_kegiatan)->translatedFormat('d F Y') }} {{ \Carbon\Carbon::parse($event->jam_mulai)->format('H:i') }}</td>
                </tr>
                <tr>
                    <td class="header-col">Selesai</td>
                    <td class="data-col">{{ \Carbon\Carbon::parse($event->tanggal_selesai_kegiatan)->translatedFormat('d F Y') }} {{ \Carbon\Carbon::parse($event->jam_selesai)->format('H:i') }}</td>
                </tr>
                <tr>
                    <td class="header-col">Jumlah Hari Pelaksanaan</td>
                    <td class="data-col">{{ $jumlahHari }} Hari</td>
                </tr>
            </tbody>
        </table>

        <table>
            <thead>
                <tr>
                    <th colspan="2">Materi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="header-col">
                        Jumlah Materi
                    </td>
                    <td class="data-col">
                        @if($event->daftarMateri->isNotEmpty())
                        <span> {{ $event->daftarMateri->count() }}</span>
                        @else
                        <span> 0 </span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <table>
            <thead>
                <tr>
                    <th colspan="2">Sumber Daya Manusia (SDM)</th>
                </tr>
                <tr>
                    <th class="w-50">Peran</th>
                    <th class="w-50 text-center">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>PIC</td>
                    <td class="text-center">{{ $event->employee ? 1 : 0 }}</td>
                </tr>
                <tr>
                    <td>Panitia</td>
                    <td class="text-center">{{ $jumlahPanitia }}</td>
                </tr>
            </tbody>
        </table>

        <table>
            <thead>
                <tr>
                    <th colspan="2">Tempat Pelaksanaan</th>
                </tr>
                <tr>
                    <th class="w-50">Lokasi</th>
                    <th class="w-50 text-center">Jumlah Ruang</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $event->lokasi_kegiatan ?? '-' }}</td>
                    <td class="text-center">-</td>
                </tr>
            </tbody>
        </table>

    </div>

</body>

</html>
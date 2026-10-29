<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Export Project</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
            /* Margin tipis untuk menghemat ruang */
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 9px;
            /* Ukuran font kecil agar muat banyak */
            line-height: 1.2;
            color: #111;
        }

        h1 {
            font-size: 14px;
            text-align: center;
            margin-top: 0;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        h2 {
            font-size: 10px;
            background-color: #2c3e50;
            color: #ffffff;
            padding: 4px 6px;
            margin: 8px 0 4px 0;
            border-radius: 2px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
            table-layout: fixed;
            /* Menjaga lebar tabel tetap presisi */
        }

        th,
        td {
            border: 1px solid #bdc3c7;
            padding: 4px;
            vertical-align: top;
            word-wrap: break-word;
        }

        th {
            background-color: #ecf0f1;
            font-weight: bold;
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .bg-gray {
            background-color: #f9f9f9;
        }

        .font-bold {
            font-weight: bold;
        }

        .badge {
            display: inline-block;
            background: #e0e0e0;
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 8px;
        }

        /* Specific column widths untuk layout informasi */
        .info-table th {
            width: 15%;
        }

        .info-table td {
            width: 35%;
        }
    </style>
</head>

<body>
    @foreach($groupedProgramKerja as $unitName => $records)

    <h1 style="background-color: #34495e; color: white; padding: 10px; text-align: center;">
        UNIT / DIVISI: {{ $unitName }}
    </h1>

    @foreach($records as $record)

    <h1>Detail Project: {{ $record->nama_program_kerja ?? '-' }}</h1>

    <h2>1. INFORMASI PROJECT</h2>
    <table class="info-table">
        <tr>
            <th>Nama Project</th>
            <td>{{ $record->nama_program_kerja ?? '-' }}</td>
            <th>PIC Project</th>
            <td>{{ $record->pic_project ?? 'Belum ada PIC project' }}</td>
        </tr>
        <tr>
            <th>Tahun Ajaran</th>
            <td>{{ $record->tahunPelajaran->tahun_pelajaran ?? '-' }}</td>
            <th>Unit/Division</th>
            <td>{{ $record->organization->nama_organization ?? '-' }}</td>
        </tr>
        <tr>
            <th>Kategori Project</th>
            <td>{{ $record->kategoriProgramKerja->kategori_program_kerja ?? '-' }}</td>
            <th>Unit Terlibat</th>
            <td>{{ $record->programOrganization->isNotEmpty() ? $record->programOrganization->pluck('nama_organization')->join(', ') : '-' }}</td>
        </tr>
        <tr>
            <th>Kriteria Peserta</th>
            <td>{{ $record->kriteria_sasaran_peserta ?? '-' }}</td>
            <th>Status | Draft</th>
            <td>
                @php
                $statusEnum = $record->status_approval;
                $statusLabel = $statusEnum ? $statusEnum->getLabel() : '-';
                @endphp

                <span>
                    {{ $statusLabel }}
                </span> |
                <span class="badge">{{ $record->isComplete() ? 'Lengkap' : 'Belum Lengkap' }}</span>
            </td>
        </tr>
        <tr>
            <th>Kategori Outcome</th>
            <td>{{ $record->kategoriOutcome->kategori_outcome ?? '-' }}</td>
            <th>Tujuan Strategis</th>
            <td>{{ $record->tujuanStrategis->tujuan_strategis ?? '-' }}</td>
        </tr>
        <tr>
            <th>Kebutuhan / Isu</th>
            <td colspan="3">{{ $record->latar_belakang_kebutuhan_isu ?? '-' }}</td>
        </tr>
        <tr>
            <th>Konteks</th>
            <td colspan="3">{{ $record->latar_belakang_konteks ?? '-' }}</td>
        </tr>
    </table>

    <h2>2. OUTCOME</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 30%">Outcome</th>
                <th style="width: 35%">Indikator Outcome</th>
                <th style="width: 35%">Output Kunci</th>
            </tr>
        </thead>
        <tbody>
            @forelse($record->outcome ?? [] as $out)
            <tr>
                <td>{{ $out->outcome ?? '-' }}</td>
                <td>
                    <ul style="margin: 0; padding-left: 12px;">
                        @forelse($out->indikatorOutcome ?? [] as $ind)
                        <li>{{ $ind->indikator_outcome ?? '-' }}</li>
                        @empty
                        <li><em>Tidak ada indikator</em></li>
                        @endforelse
                    </ul>
                </td>
                <td>
                    <ul style="margin: 0; padding-left: 12px;">
                        @forelse($out->outputOutcome ?? [] as $op)
                        <li>{{ $op->output_kunci ?? '-' }}</li>
                        @empty
                        <li><em>Tidak ada output</em></li>
                        @endforelse
                    </ul>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="text-center text-muted">Project tidak memiliki outcome</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <h2>3. TANGGAL PELAKSANAAN PROJECT</h2>
    <table>
        <tr>
            <th style="width: 15%">Project Start Date</th>
            <td style="width: 35%">{{ \Carbon\Carbon::parse($record->tanggal_mulai_rentang_program)->translatedFormat('d F Y') ?? '-' }}</td>
            <th style="width: 15%">Project End Date</th>
            <td style="width: 35%">{{ \Carbon\Carbon::parse($record->tanggal_selesai_rentang_program)->translatedFormat('d F Y') ?? '-' }}</td>
        </tr>
    </table>
    <table>
        <thead>
            <tr>
                <th style="width: 25%">Nama Event / Kegiatan</th>
                <th style="width: 25%">Jadwal Pelaksanaan</th>
                <th style="width: 15%">Waktu</th>
                <th style="width: 35%">Sasaran Peserta</th>
            </tr>
        </thead>
        <tbody>
            @forelse($record->tanggalPelaksanaanKegiatan ?? [] as $kegiatan)
            <tr>
                <td>
                    <strong>{{ $kegiatan->nama_kegiatan ?? '-' }}</strong><br>
                    <span style="font-size: 8px;">Frekuensi: {{ $kegiatan->frekuensi->getLabel() ?? '-' }}</span>
                </td>
                <td>
                    Mulai: {{ \Carbon\Carbon::parse($kegiatan->tanggal_mulai_kegiatan)->translatedFormat('d M Y') ?? '-' }}<br>
                    Selesai: {{ \Carbon\Carbon::parse($kegiatan->tanggal_selesai_kegiatan)->translatedFormat('d M Y') ?? '-' }}
                </td>
                <td>
                    {{ $kegiatan->jam_mulai ?? '-' }} s/d {{ $kegiatan->jam_selesai ?? '-' }}
                </td>
                <td>
                    <ul style="margin: 0; padding-left: 12px;">
                        @forelse($kegiatan->sasaranPeserta ?? [] as $peserta)
                        <li>{{ $peserta->jenjang->jenjang ?? '-' }} ({{ $peserta->jumlah_peserta ?? 0 }} org)</li>
                        @empty
                        <li><em>Tidak ada peserta</em></li>
                        @endforelse
                    </ul>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center">Project tidak memiliki tanggal pelaksanaan event</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <h2>4. PROJECT PHASE</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 20%">Phase</th>
                <th style="width: 40%">Activity</th>
                <th style="width: 40%">Activity Output</th>
            </tr>
        </thead>
        <tbody>
            @forelse($record->faseProgramKerja ?? [] as $fase)
            @php
            $activities = $fase->aktivitasKunci ?? [];
            $rowspan = count($activities) > 0 ? count($activities) : 1;
            @endphp

            @forelse($activities as $index => $ak)
            <tr>
                @if($index === 0)
                <td rowspan="{{ $rowspan }}" class="font-bold bg-gray">{{ $fase->faseAktifitas->fase ?? 'Phase' }}</td>
                @endif
                <td>{{ $ak->aktivitas_kunci ?? '-' }}</td>
                <td>{{ $ak->output_kunci ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td class="font-bold bg-gray">{{ $fase->faseAktifitas->fase ?? 'Phase' }}</td>
                <td colspan="2"><em>Phase ini tidak memiliki activity</em></td>
            </tr>
            @endforelse
            @empty
            <tr>
                <td colspan="3" class="text-center">Project tidak memiliki phase</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <h2>5. RACI (Aktor)</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 25%">Nama Pegawai</th>
                <th style="width: 10%">RACI</th>
                <th style="width: 20%">Peran</th>
                <th style="width: 20%">Unit/Division</th>
                <th style="width: 25%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($record->aktor ?? [] as $aktor)
            <tr>
                <td>{{ $aktor->employee->nama ?? '-' }}</td>
                <td class="text-center font-bold">{{ $aktor->darci->darci ?? '-' }}</td>
                <td>{{ $aktor->peran->peran ?? '-' }}</td>
                <td>{{ $aktor->unit_bagian_terkait ?? '-' }}</td>
                <td>{{ $aktor->keterangan ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center">Project ini tidak memiliki aktor (RACI)</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <h2>6. PROJECT BUDGET — PLANNING (SEMUA SUMBER)</h2>
    <table>
        <tr>
            <th style="width: 25%">Total Budget</th>
            <td style="width: 25%" class="font-bold">{{ $record->total_budget ?? $record['total_budget'] ?? 'Rp 0' }}</td>
            <th style="width: 25%">Maximum Budget Limit</th>
            <td style="width: 25%" class="font-bold">{{ ($record->max_anggaran ?? 0) > 0 ? 'Rp ' . number_format($record->max_anggaran, 0, ',', '.') : 'Tidak dibatasi' }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width: 20%">Kegiatan / Kategori</th>
                <th style="width: 20%">Item Budget</th>
                <th style="width: 10%">Sumber Dana</th>
                <th style="width: 15%">Q1 / Q2 / Q3</th>
                <th style="width: 15%">Rate</th>
                <th style="width: 20%" class="text-right">Total (Rp)</th>
            </tr>
        </thead>
        <tbody>
            {{-- Ambil data dari object record atau array record jika digabungkan secara manual di controller --}}
            @forelse($record->budgetGroupedTanggalPelaksanaanKegiatan ?? $record['budgetGroupedTanggalPelaksanaanKegiatan'] ?? [] as $budgetGroup)
            <tr>
                <td colspan="6" class="font-bold bg-gray" style="text-transform: uppercase;">
                    {{-- Gunakan kurung siku [' '] karena ini array --}}
                    {{ $budgetGroup['nama_kegiatan'] ?? '-' }}
                </td>
            </tr>
            @foreach($budgetGroup['budgetCategories'] ?? [] as $cat)
            @foreach($cat['items'] ?? [] as $item)
            <tr>
                <td style="padding-left: 15px;">{{ $cat['nama_kategori'] ?? '-' }}</td>
                <td>
                    {{ $item['nama_item_anggaran'] ?? '-' }}<br>
                    <span style="font-size: 8px; color: #555;">{{ $item['keterangan'] ?? '' }}</span>
                </td>
                <td>{{ $item['sumber_dana'] ?? '-' }}</td>
                <td>
                    {{ $item['qty'] ?? '-' }} / <br>
                    {{ $item['freq'] ?? '-' }} / <br>
                    {{ $item['vol'] ?? '-' }}
                </td>
                {{-- harga_satuan dicetak langsung karena sudah berupa string "Rp 150.000 / kelas" --}}
                <td>{{ $item['harga_satuan'] ?? '-' }}</td>
                {{-- total_budget_line masih berupa angka float, jadi pakai number_format --}}
                <td class="text-right font-bold">{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($item['total_budget_line'] ?? 0) }}</td>
            </tr>
            @endforeach
            @endforeach
            @empty
            <tr>
                <td colspan="6" class="text-center">Project tidak memiliki budget</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    <hr style="margin: 20px 0; border: 2px solid #ccc;">
    @endforeach

    <div style="page-break-after: always;"></div>

    @endforeach

</body>

</html>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 15px 20px;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 8.5px;
            color: #000;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .header-table td {
            border: 1px solid #000;
            padding: 4px 8px;
            vertical-align: middle;
        }

        .header-left {
            font-weight: bold;
            font-size: 11px;
            width: 70%;
        }

        .header-right {
            width: 30%;
            text-align: right;
            font-size: 8.5px;
        }

        .section-title {
            font-weight: bold;
            font-size: 9.5px;
            margin-top: 8px;
            margin-bottom: 3px;
            text-transform: uppercase;
            border-bottom: 1.5px solid #000;
            padding-bottom: 1px;
            page-break-after: avoid;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            page-break-inside: auto;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #333;
            padding: 3px 5px;
            font-size: 8.5px;
            text-align: left;
            vertical-align: top;
        }

        .data-table th {
            font-weight: bold;
            background-color: #f2f2f2;
            text-transform: uppercase;
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .group-header {
            font-weight: bold;
            background-color: #e6e6e6;
        }
    </style>
</head>

<body>

    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td class="header-left">
                LAPORAN KONSOLIDASI PROJECT: {{ strtoupper($record->nama_program_kerja) }}
            </td>
            <td class="header-right">
                Unit/Divisi: {{ $record->organization?->nama_organization ?? '-' }}<br>
                Tanggal Cetak: {{ date('d F Y') }}
            </td>
        </tr>
    </table>

    <!-- 1. INFORMASI PROJECT -->
    <div class="section-title">1. Informasi Project</div>
    <table class="data-table">
        <tr>
            <th style="width: 25%;">Nama Project</th>
            <th style="width: 25%;">Tanggal Mulai</th>
            <th style="width: 25%;">Tanggal Selesai</th>
            <th style="width: 25%;">PIC Project</th>
        </tr>
        <tr>
            <td>{{ $record->nama_program_kerja }}</td>
            <td>{{ \Carbon\Carbon::parse($record->tanggal_mulai_program_kerja)->format('d F Y') }}</td>
            <td>{{ \Carbon\Carbon::parse($record->tanggal_selesai_program_kerja)->format('d F Y') }}</td>
            <td>
                @php
                $picActors = \App\Utils\Formater\ProgramKerjaPicPicker::getPicAktor($record);
                @endphp
                @if($picActors->isNotEmpty())
                @foreach($picActors as $aktor)
                - {{ $aktor->employee?->nama }}<br>
                @endforeach
                @else
                -
                @endif
            </td>
        </tr>
    </table>

    <!-- 2. INDIKATOR OUTCOME -->
    <div class="section-title">2. Indikator Outcome</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 30%;">Outcome</th>
                <th style="width: 30%;">Indikator Outcome</th>
                <th style="width: 25%;">Aktual</th>
                <th style="width: 15%;">Lampiran</th>
            </tr>
        </thead>
        <tbody>
            @if($record->outcome->isNotEmpty())
            @foreach($record->outcome as $out)
            @if($out->indikatorOutcome->isNotEmpty())
            @foreach($out->indikatorOutcome as $index => $ind)
            <tr>
                @if($index === 0)
                <td rowspan="{{ $out->indikatorOutcome->count() }}"><strong>{{ $out->outcome }}</strong></td>
                @endif
                <td>{{ $ind->indikator_outcome }}</td>
                <td>{{ $ind->aktual ?? '-' }}</td>
                <td class="text-center">{{ $ind->attachment ? 'Ada' : '-' }}</td>
            </tr>
            @endforeach
            @else
            <tr>
                <td><strong>{{ $out->outcome }}</strong></td>
                <td colspan="3" class="text-center">Belum ada indikator</td>
            </tr>
            @endif
            @endforeach
            @else
            <tr>
                <td colspan="4" class="text-center">Tidak ada data outcome</td>
            </tr>
            @endif
        </tbody>
    </table>

    <!-- 3. JADWAL & EVENT -->
    <div class="section-title">3. Jadwal & Event</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Nama Event</th>
                <th>Frekuensi</th>
                <th>Planned Date</th>
                <th>Actual Date</th>
            </tr>
        </thead>
        <tbody>
            @if($record->tanggalPelaksanaanKegiatan->isNotEmpty())
            @foreach($record->tanggalPelaksanaanKegiatan as $event)
            @php
            $desain = $event->tanggalPelaksanaanKegiatanDesain;
            $plannedMulai = $desain?->tanggal_mulai_kegiatan ?? $event->tanggal_mulai_kegiatan;
            $plannedSelesai = $desain?->tanggal_selesai_kegiatan ?? $event->tanggal_selesai_kegiatan;
            $planned = ($plannedMulai && $plannedSelesai)
            ? \Carbon\Carbon::parse($plannedMulai)->format('d M Y') . ' - ' . \Carbon\Carbon::parse($plannedSelesai)->format('d M Y')
            : '-';

            $actuals = \App\Utils\Event\DisplayJadwalPelaksanaan::fetch($event);
            @endphp
            <tr>
                <td>{{ $event->nama_kegiatan }}</td>
                <td class="text-center">{{ $event->frekuensi?->getLabel() ?? '-' }}</td>
                <td class="text-center">{{ $planned }}</td>
                <td>
                    @foreach($actuals as $act)
                    - {{ $act }}<br>
                    @endforeach
                </td>
            </tr>
            @endforeach
            @else
            <tr>
                <td colspan="4" class="text-center">Tidak ada data jadwal event</td>
            </tr>
            @endif
        </tbody>
    </table>

    <!-- 4. PROJECT BUDGET -->
    <div class="section-title">4. Planned Budget</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Item Budget</th>
                <th>Kuantitas (Q1)</th>
                <th>Frekuensi (Q2)</th>
                <th>Volume (Q3)</th>
                <th>Harga Satuan</th>
                <th>Sumber Dana</th>
                <th>Total Budget</th>
            </tr>
        </thead>
        <tbody>
            @php
            $groupedBudget = $record->anggaranProgramKerja->groupBy(fn($item) => $item->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Lain-lain');
            $grandTotalBudget = 0;
            @endphp
            @if($groupedBudget->isNotEmpty())
            @foreach($groupedBudget as $eventGroup => $budgets)
            <tr class="group-header">
                <td colspan="7">Kegiatan: {{ $eventGroup }}</td>
            </tr>
            @foreach($budgets as $budget)
            @php
            $grandTotalBudget += $budget->total_budget_line;
            @endphp
            <tr>
                <td>
                    {{ $budget->itemAnggaran?->nama_item_anggaran }}<br>
                    <span style="font-size: 8px; color: #555;">{{ $budget->keterangan }}</span>
                </td>
                <td class="text-center">{{ $budget->q1_kuantitas }} {{ $budget->satuanKuantitas?->satuan_kuantitas }}</td>
                <td class="text-center">{{ $budget->q2_frekuensi }} {{ $budget->satuanFrekuensi?->satuan_frekuensi }}</td>
                <td class="text-center">{{ $budget->q3_volume }} {{ $budget->satuanVolume?->satuan_volume }}</td>
                <td class="text-right">Rp {{ number_format($budget->harga_satuan, 0, ',', '.') }}</td>
                <td class="text-center"><span class="badge">{{ $budget->sumberDana?->sumber_dana }}</span></td>
                <td class="text-right">Rp {{ number_format($budget->total_budget_line, 0, ',', '.') }}</td>
            </tr>
            @endforeach
            @endforeach
            <tr style="font-weight: bold; background-color: #f2f2f2;">
                <td colspan="6" class="text-right">TOTAL BUDGET PROJECT:</td>
                <td class="text-right">Rp {{ number_format($grandTotalBudget, 0, ',', '.') }}</td>
            </tr>
            @else
            <tr>
                <td colspan="7" class="text-center">Tidak ada data budget</td>
            </tr>
            @endif
        </tbody>
    </table>

    <!-- 5. EVALUASI & LPJ EVENT -->
    <div class="section-title">5. Pelaksanaan Event</div>
    @php
    $hasAnyRundown = false;
    foreach ($record->tanggalFrekuensiPelaksanaanProject as $freqCheck) {
        $hasLinimasaRundown = $freqCheck->linimasaProgramKerja()
            ->whereIn('kegiatan', ['Validasi daftar rundown', 'Membuat daftar rundown'])
            ->exists();
        if ($hasLinimasaRundown && $freqCheck->rundownEventPersiapan->count() > 0) {
            $hasAnyRundown = true;
            break;
        }
    }
    $colSpanVal = $hasAnyRundown ? 8 : 7;
    @endphp
    <table class="data-table">
        <thead>
            <tr>
                <th>Jadwal Pelaksanaan</th>
                <th>Ketercapaian Output</th>
                <th>Ketercapaian Tujuan</th>
                <th>Kehadiran Peserta</th>
                <th>Kehadiran Panitia</th>
                @if($hasAnyRundown)
                <th>Kesesuaian Rundown</th>
                @endif
                <th>Penyampaian Materi</th>
                <th>Ketepatan Waktu Linimasa</th>
            </tr>
        </thead>
        <tbody>
            @php
            $groupedLpj = $record->tanggalFrekuensiPelaksanaanProject->groupBy(fn($item) => $item->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Lain-lain');
            @endphp
            @if($groupedLpj->isNotEmpty())
            @foreach($groupedLpj as $eventGroup => $frekuensis)
            <tr class="group-header">
                <td colspan="{{ $colSpanVal }}">Kegiatan: {{ $eventGroup }}</td>
            </tr>
            @foreach($frekuensis as $freq)
            @php
            // Outputs
            $targetOutputs = \App\Models\KegiatanOutputKunci::where('id_tgl_event', $freq->id_tanggal_pelaksanaan_kegiatan)->with('outputOutcome')->get();
            $outputDetails = [];
            foreach ($freq->outputKunciFrekuensiKegiatan as $item) {
            $isNew = true;
            foreach ($targetOutputs as $target) {
            if (\App\Utils\Event\OutputKunciHelper::isMatch($item, $target)) {
            $isNew = false;
            break;
            }
            }
            $outputDetails[] = ($item->aktual ?? '-') . ' ' . ($item->output_kunci ?? '') . ($isNew ? ' (Baru)' : '');
            }
            $outputStr = !empty($outputDetails) ? implode(', ', $outputDetails) : '-';

            // Tujuans
            $targetTujuan = \App\Models\TujuanEvent::where('id_tanggal_pelaksanaan_kegiatan', $freq->id_tanggal_pelaksanaan_kegiatan)->get();
            $tujuanDetails = [];
            foreach ($freq->tujuanEventFrekuensi as $item) {
            $isNew = true;
            foreach ($targetTujuan as $target) {
            if ($target->target === $item->target && $target->tujuan_event === $item->tujuan_event) {
            $isNew = false;
            break;
            }
            }
            $tujuanDetails[] = ($item->aktual ?? '-') . ' ' . ($item->tujuan_event ?? '') . ($isNew ? ' (Baru)' : '');
            }
            $tujuanStr = !empty($tujuanDetails) ? implode(', ', $tujuanDetails) : '-';

            // Peserta
            $targetPeserta = $freq->rincianPeserta ? $freq->rincianPeserta->count() : 0;
            $hadirPeserta = $freq->rincianPeserta ? $freq->rincianPeserta->where('kehadiran', 1)->count() : 0;

            if ($targetPeserta === 0 && $freq->sasaranPeserta && $freq->sasaranPeserta->isNotEmpty()) {
                $targetPeserta = (int) $freq->sasaranPeserta->sum('jumlah_peserta');
                $hadirPeserta = (int) $freq->sasaranPeserta->sum(fn($s) => $s->realisasi_peserta ?? 0);
            }

            $persenPeserta = $targetPeserta > 0 ? round(($hadirPeserta / $targetPeserta) * 100) : 0;
            $pesertaStr = $targetPeserta > 0 ? "{$hadirPeserta} Peserta ({$persenPeserta}%)" : '0 Peserta (0%)';

            // Panitia
            $totalPanitia = $freq->aktorPanitia->count();
            $hadirPanitia = $freq->aktorPanitia->where('kehadiran', 1)->count();
            $panitiaStr = "{$hadirPanitia}/{$totalPanitia} Panitia";

            // Rundown
            $hasFreqLinimasaRundown = $freq->linimasaProgramKerja()
                ->whereIn('kegiatan', ['Validasi daftar rundown', 'Membuat daftar rundown'])
                ->exists();
            $totalRundown = $freq->rundownEventPersiapan->count();
            $terlaksana = 0;
            if ($hasFreqLinimasaRundown && $totalRundown > 0) {
                foreach ($freq->rundownEventPersiapan as $item) {
                    if ($item->aktual_mulai && $item->aktual_selesai) {
                        $terlaksana++;
                    }
                }
                $rundownStr = "{$terlaksana}/{$totalRundown} Agenda";
            } else {
                $rundownStr = '-';
            }

            // Materi
            $materiTersampaikan = $freq->rundownEventPersiapan->filter(fn($item) => (bool) $item->materi_tersampaikan)->count();
            $totalMateri = $freq->daftarMateriPersiapan ? $freq->daftarMateriPersiapan->count() : 0;
            if ($totalMateri === 0) {
                $totalMateri = $freq->rundownEventPersiapan->whereNotNull('id_daftar_materi_persiapan')->count();
            }
            if ($totalMateri === 0) {
                $totalMateri = $materiTersampaikan;
            } else {
                $totalMateri = max($totalMateri, $materiTersampaikan);
            }
            $persenMateri = $totalMateri > 0 ? min(100, round(($materiTersampaikan / $totalMateri) * 100)) : 0;
            $materiStr = "{$materiTersampaikan} Materi ({$persenMateri}%)";

            // Linimasa
            $linimasas = $freq->linimasaProgramKerja;
            $totalL = $linimasas->count();
            $onTime = 0;
            foreach ($linimasas as $task) {
            if ($task->status == 1 && $task->aktual_selesai && $task->rencana_selesai) {
            if (\Carbon\Carbon::parse($task->aktual_selesai)->startOfDay()->lte(\Carbon\Carbon::parse($task->rencana_selesai)->startOfDay())) {
            $onTime++;
            }
            }
            }
            $percentL = $totalL > 0 ? round(($onTime / $totalL) * 100) : 0;
            $linimasaStr = $totalL > 0 ? "{$onTime}/{$totalL} ({$percentL}%)" : '0/0 (0%)';
            @endphp
            <tr>
                <td>{{ \Carbon\Carbon::parse($freq->tanggal_mulai)->format('d M Y') }} - {{ \Carbon\Carbon::parse($freq->tanggal_selesai)->format('d M Y') }}</td>
                <td>{{ $outputStr }}</td>
                <td>{{ $tujuanStr }}</td>
                <td class="text-center">{{ $pesertaStr }}</td>
                <td class="text-center">{{ $panitiaStr }}</td>
                @if($hasAnyRundown)
                <td class="text-center">{{ $rundownStr }}</td>
                @endif
                <td class="text-center">{{ $materiStr }}</td>
                <td class="text-center">{{ $linimasaStr }}</td>
            </tr>
            @endforeach
            @endforeach
            @else
            <tr>
                <td colspan="{{ $colSpanVal }}" class="text-center">Tidak ada data LPJ</td>
            </tr>
            @endif
        </tbody>
    </table>

    <!-- 6. Actual Budget -->
    <div class="section-title">6. Actual Budget</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Nota</th>
                <th>Kategori</th>
                <th>Item Budget</th>
                <th>Keterangan</th>
                <th>Q1</th>
                <th>Satuan</th>
                <th>Q2</th>
                <th>Satuan</th>
                <th>Q3</th>
                <th>Satuan</th>
                <th>Harga Satuan</th>
                <th>Total Realisasi</th>
            </tr>
        </thead>
        <tbody>
            @php
            $groupedRealisasi = $record->realisasiAnggaran->groupBy('id_tgl_frekuensi');
            $grandTotalRealisasi = 0;
            @endphp
            @if($groupedRealisasi->isNotEmpty())
            @foreach($groupedRealisasi as $tglFrekuensiId => $realisasias)
            @php
            $first = $realisasias->first();
            $event = $first->tanggalFrekuensi?->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? '-';
            $tglMulai = $first->tanggalFrekuensi?->tanggal_mulai ? \Carbon\Carbon::parse($first->tanggalFrekuensi->tanggal_mulai)->format('d M Y') : '';
            $tglSelesai = $first->tanggalFrekuensi?->tanggal_selesai ? \Carbon\Carbon::parse($first->tanggalFrekuensi->tanggal_selesai)->format('d M Y') : '';
            $jadwal = ($tglMulai && $tglSelesai) ? " ({$tglMulai} - {$tglSelesai})" : "";
            $groupLabel = "{$event}{$jadwal}";
            @endphp
            <tr class="group-header">
                <td colspan="12">Kegiatan: {{ $groupLabel }}</td>
            </tr>
            @foreach($realisasias as $realisasi)
            @php
            $grandTotalRealisasi += $realisasi->total;
            @endphp
            <tr>
                <td>{{ $realisasi->notaRealisasiAnggaran?->nama_nota ?? '-' }}</td>
                <td>{{ $realisasi->itemAnggaran?->kategoriItemAnggaran?->nama_kategori_item_anggaran ?? '-' }}</td>
                <td>{{ $realisasi->itemAnggaran?->nama_item_anggaran ?? '-' }}</td>
                <td>{{ $realisasi->keterangan ?? '-' }}</td>
                <td class="text-center">{{ $realisasi->q1_kuantitas }}</td>
                <td>{{ $realisasi->satuanKuantitas?->satuan_kuantitas ?? '-' }}</td>
                <td class="text-center">{{ $realisasi->q2_frekuensi }}</td>
                <td>{{ $realisasi->satuanFrekuensi?->satuan_frekuensi ?? '-' }}</td>
                <td class="text-center">{{ $realisasi->q3_volume }}</td>
                <td>{{ $realisasi->satuanVolume?->satuan_volume ?? '-' }}</td>
                <td class="text-right">Rp {{ number_format($realisasi->harga_satuan, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($realisasi->total, 0, ',', '.') }}</td>
            </tr>
            @endforeach
            @endforeach
            @php
            $totalAnggaranProject = \App\Models\AnggaranProgramKerja::where('id_program_kerja', $record->id)->sum('total_budget_line');
            $diffProject = $totalAnggaranProject - $grandTotalRealisasi;
            @endphp
            <tr style="font-weight: bold; background-color: #f2f2f2;">
                <td colspan="11" class="text-right">TOTAL ANGGARAN PROJECT:</td>
                <td class="text-right">Rp {{ number_format($totalAnggaranProject, 0, ',', '.') }}</td>
            </tr>
            <tr style="font-weight: bold; background-color: #f2f2f2;">
                <td colspan="11" class="text-right">TOTAL REALISASI PROJECT:</td>
                <td class="text-right">Rp {{ number_format($grandTotalRealisasi, 0, ',', '.') }}</td>
            </tr>
            <tr style="font-weight: bold; background-color: #f2f2f2; color: #000;">
                <td colspan="11" class="text-right">SURPLUS / DEFISIT:</td>
                <td class="text-right">Rp {{ number_format($diffProject, 0, ',', '.') }}</td>
            </tr>
            @else
            <tr>
                <td colspan="12" class="text-center">Tidak ada data realisasi anggaran</td>
            </tr>
            @endif
        </tbody>
    </table>

    <!-- 7. Feedback & Refleksi Program Kerja -->
    <div class="section-title">7. Feedback & Refleksi Program Kerja</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 65%;">Feedback</th>
                <th style="width: 15%;">Dibuat Oleh</th>
                <th style="width: 15%;">Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @if($record->feedbackRefleksiProgramKerja && $record->feedbackRefleksiProgramKerja->isNotEmpty())
                @foreach($record->feedbackRefleksiProgramKerja as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{!! nl2br(e($item->feedback)) !!}</td>
                    <td>{{ $item->creator?->name ?? '-' }}</td>
                    <td class="text-center">{{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->format('d M Y H:i') : '-' }}</td>
                </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="4" class="text-center">Belum ada feedback / refleksi</td>
                </tr>
            @endif
        </tbody>
    </table>

</body>

</html>
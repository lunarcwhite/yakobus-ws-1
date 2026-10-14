<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\RealisasiAnggaran;
use App\Models\AnggaranProgramKerja;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\Database\QueryUtils;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CetakLpjController extends Controller
{
    public function cetak($id)
    {
        $query = TanggalFrekuensiPelaksanaanProject::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization.kepalaUnit.employee',
            'employee',
            'outputKunciFrekuensiKegiatan',
            'tujuanEventFrekuensi',
            'rincianPeserta',
            'sasaranPeserta.jenjang',
            'aktorPanitia',
            'rundownEventPersiapan',
            'daftarMateriPersiapan',
            'realisasiAnggaran.itemAnggaran.kategoriItemAnggaran',
            'realisasiAnggaran.notaRealisasiAnggaran',
            'realisasiAnggaran.satuanKuantitas',
            'realisasiAnggaran.satuanFrekuensi',
            'realisasiAnggaran.satuanVolume',
        ]);

        $record = QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja')
            ->where('id', $id)
            ->firstOrFail();

        // Calculate Ketercapaian Output
        $targetOutputs = \App\Models\KegiatanOutputKunci::where('id_tgl_event', $record->id_tanggal_pelaksanaan_kegiatan)
            ->with('outputOutcome')
            ->get();

        $outputDetails = [];
        foreach ($record->outputKunciFrekuensiKegiatan as $item) {
            $isNew = true;
            foreach ($targetOutputs as $target) {
                if (\App\Utils\Event\OutputKunciHelper::isMatch($item, $target)) {
                    $isNew = false;
                    break;
                }
            }

            $label = ($item->aktual ?? '-') . ' ' . ($item->output_kunci ?? '');
            if ($isNew) {
                $label .= ' (Baru)';
            }
            $outputDetails[] = $label;
        }
        $ketercapaianOutput = !empty($outputDetails) ? implode(', ', $outputDetails) : '-';

        // Calculate Ketercapaian Tujuan
        $targetTujuan = \App\Models\TujuanEvent::where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan)->get();

        $tujuanDetails = [];
        foreach ($record->tujuanEventFrekuensi as $item) {
            $isNew = true;
            foreach ($targetTujuan as $target) {
                if ($target->target === $item->target && 
                    $target->tujuan_event === $item->tujuan_event) {
                    $isNew = false;
                    break;
                }
            }

            $label = ($item->aktual ?? '-') . ' ' . ($item->tujuan_event ?? '');
            if ($isNew) {
                $label .= ' (Baru)';
            }
            $tujuanDetails[] = $label;
        }
        $ketercapaianTujuan = !empty($tujuanDetails) ? implode(', ', $tujuanDetails) : '-';

        // Calculate Kehadiran Peserta
        $targetPeserta = $record->rincianPeserta ? $record->rincianPeserta->count() : 0;
        $hadirPeserta = $record->rincianPeserta ? $record->rincianPeserta->where('kehadiran', 1)->count() : 0;

        if ($targetPeserta === 0 && $record->sasaranPeserta && $record->sasaranPeserta->isNotEmpty()) {
            $targetPeserta = (int) $record->sasaranPeserta->sum('jumlah_peserta');
            $hadirPeserta = (int) $record->sasaranPeserta->sum(fn($s) => $s->realisasi_peserta ?? 0);
            $persenPeserta = $targetPeserta > 0 ? round(($hadirPeserta / $targetPeserta) * 100) : 0;

            $breakdown = $record->sasaranPeserta->map(function ($s) {
                $jenjangName = $s->jenjang?->jenjang ?? 'Peserta';
                $real = $s->realisasi_peserta ?? 0;
                $target = $s->jumlah_peserta ?? 0;
                return "{$jenjangName}: {$real}/{$target}";
            })->filter()->implode(', ');

            $kehadiranPeserta = $targetPeserta > 0
                ? ("{$hadirPeserta} Peserta hadir ({$persenPeserta}% Hadir)" . (!empty($breakdown) ? " [{$breakdown}]" : ''))
                : '0 Peserta hadir (0% Hadir)';
        } else {
            $persenPeserta = $targetPeserta > 0 ? round(($hadirPeserta / $targetPeserta) * 100) : 0;
            $kehadiranPeserta = $targetPeserta > 0 ? "{$hadirPeserta} Peserta hadir ({$persenPeserta}% Hadir)" : '0 Peserta hadir (0% Hadir)';
        }

        // Calculate Kehadiran Panitia
        $totalPanitia = $record->aktorPanitia->count();
        $hadirPanitia = $record->aktorPanitia->where('kehadiran', 1)->count();
        $kehadiranPanitia = "{$hadirPanitia}/{$totalPanitia} Panitia hadir";

        // Calculate Kesesuaian Rundown
        $hasLinimasaRundown = $record->linimasaProgramKerja()
            ->whereIn('kegiatan', ['Validasi daftar rundown', 'Membuat daftar rundown'])
            ->exists();
        $totalRundown = $record->rundownEventPersiapan->count();
        $hasRundown = $hasLinimasaRundown && ($totalRundown > 0);

        $kesesuaianRundown = null;
        if ($hasRundown) {
            $terlaksana = 0;
            foreach ($record->rundownEventPersiapan as $item) {
                if ($item->aktual_mulai && $item->aktual_selesai) {
                    $terlaksana++;
                }
            }
            $kesesuaianRundown = "{$terlaksana}/{$totalRundown} Agenda terlaksana";
        }

        // Calculate Penyampaian Materi
        $materiTersampaikan = $record->rundownEventPersiapan->filter(fn($item) => (bool) $item->materi_tersampaikan)->count();
        $totalMateri = $record->daftarMateriPersiapan->count();
        if ($totalMateri === 0) {
            $totalMateri = $record->rundownEventPersiapan->whereNotNull('id_daftar_materi_persiapan')->count();
        }
        if ($totalMateri === 0) {
            $totalMateri = $materiTersampaikan;
        } else {
            $totalMateri = max($totalMateri, $materiTersampaikan);
        }
        $persenMateri = $totalMateri > 0 ? min(100, round(($materiTersampaikan / $totalMateri) * 100)) : 0;
        $penyampaianMateri = "{$materiTersampaikan} materi tersampaikan ({$persenMateri}% materi tersampaikan)";

        // Calculate Anggaran, Realisasi, Surplus/Defisit
        $totalRealisasi = (float) $record->realisasiAnggaran->sum('total');
        $totalAnggaran = LpjBudgetHelper::calculateTotalAnggaran($record);
        $diff = $totalAnggaran - $totalRealisasi;

        $pdf = Pdf::loadView('pdf.lpj', [
            'record' => $record,
            'ketercapaianOutput' => $ketercapaianOutput,
            'ketercapaianTujuan' => $ketercapaianTujuan,
            'kehadiranPeserta' => $kehadiranPeserta,
            'kehadiranPanitia' => $kehadiranPanitia,
            'hasRundown' => $hasRundown,
            'kesesuaianRundown' => $kesesuaianRundown,
            'penyampaianMateri' => $penyampaianMateri,
            'totalRealisasi' => $totalRealisasi,
            'totalAnggaran' => $totalAnggaran,
            'diff' => $diff,
            'title' => 'Laporan Pertanggungjawaban (LPJ) Event',
        ]);

        $pdf->setPaper('a4', 'landscape');

        $eventName = $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? $id;
        $filename = 'LPJ-Event-' . str_replace([' ', '/', '\\'], '-', $eventName) . '.pdf';

        return $pdf->stream($filename);
    }
}

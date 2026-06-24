<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\RealisasiAnggaran;
use App\Models\AnggaranProgramKerja;
use App\Utils\Budget\LpjBudgetHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CetakLpjController extends Controller
{
    public function cetak($id)
    {
        $record = TanggalFrekuensiPelaksanaanProject::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization.kepalaUnit.employee',
            'employee',
            'outputKunciFrekuensiKegiatan',
            'tujuanEventFrekuensi',
            'rincianPeserta',
            'aktorPanitia',
            'rundownEventPersiapan',
            'realisasiAnggaran.itemAnggaran.kategoriItemAnggaran',
            'realisasiAnggaran.satuanKuantitas',
            'realisasiAnggaran.satuanFrekuensi',
            'realisasiAnggaran.satuanVolume',
        ])->findOrFail($id);

        // Calculate Ketercapaian Output
        $outputKunciList = $record->outputKunciFrekuensiKegiatan->map(function ($item) {
            return ($item->aktual ?? '-') . ' ' . ($item->output_kunci ?? '');
        })->filter()->implode(', ');
        $ketercapaianOutput = $outputKunciList ?: '-';

        // Calculate Ketercapaian Tujuan
        $tujuanList = $record->tujuanEventFrekuensi->map(function ($item) {
            return ($item->aktual ?? '-') . ' ' . ($item->tujuan_event ?? '');
        })->filter()->implode(', ');
        $ketercapaianTujuan = $tujuanList ?: '-';

        // Calculate Kehadiran Peserta
        $targetPeserta = $record->rincianPeserta->count();
        $hadirPeserta = $record->rincianPeserta->where('kehadiran', 1)->count();
        $persenPeserta = $targetPeserta > 0 ? round(($hadirPeserta / $targetPeserta) * 100) : 0;
        $kehadiranPeserta = $targetPeserta > 0 ? "{$hadirPeserta} Peserta hadir ({$persenPeserta}% Hadir)" : '0 Peserta hadir (0% Hadir)';

        // Calculate Kehadiran Panitia
        $hadirPanitia = $record->aktorPanitia->where('kehadiran', 1)->count();
        $kehadiranPanitia = "{$hadirPanitia} Panitia hadir";

        // Calculate Kesesuaian Pelaksanaan
        $totalRundown = $record->rundownEventPersiapan->count();
        $tepatWaktu = 0;
        foreach ($record->rundownEventPersiapan as $item) {
            if ($item->aktual_mulai && $item->jam_mulai) {
                if (strtotime($item->aktual_mulai) <= strtotime($item->jam_mulai)) {
                    $tepatWaktu++;
                }
            }
        }
        $persenTepatWaktu = $totalRundown > 0 ? round(($tepatWaktu / $totalRundown) * 100) : 0;
        $kesesuaianPelaksanaan = "{$tepatWaktu} Aktivitas terlaksana tepat waktu ({$persenTepatWaktu}% tepat waktu)";

        // Calculate Penyampaian Materi
        $totalMateri = $record->rundownEventPersiapan->whereNotNull('id_daftar_materi_persiapan')->count();
        $materiTersampaikan = $record->rundownEventPersiapan->where('materi_tersampaikan', 1)->count();
        $persenMateri = $totalMateri > 0 ? round(($materiTersampaikan / $totalMateri) * 100) : 0;
        $penyampaianMateri = "{$materiTersampaikan} materi tersampaikan ({$persenMateri}% materi tersampaikan)";

        // Calculate Anggaran, Realisasi, Surplus/Defisit
        $totalRealisasi = (float) $record->realisasiAnggaran->sum('total');
        $totalAnggaran = (float) LpjBudgetHelper::calculateAnggaranTersedia($record);
        $diff = $totalAnggaran - $totalRealisasi;

        $pdf = Pdf::loadView('pdf.lpj', [
            'record' => $record,
            'ketercapaianOutput' => $ketercapaianOutput,
            'ketercapaianTujuan' => $ketercapaianTujuan,
            'kehadiranPeserta' => $kehadiranPeserta,
            'kehadiranPanitia' => $kehadiranPanitia,
            'kesesuaianPelaksanaan' => $kesesuaianPelaksanaan,
            'penyampaianMateri' => $penyampaianMateri,
            'totalRealisasi' => $totalRealisasi,
            'totalAnggaran' => $totalAnggaran,
            'diff' => $diff,
            'title' => 'Laporan Pertanggungjawaban (LPJ) Event',
        ]);

        $pdf->setPaper('a4', 'landscape');

        $filename = 'LPJ-Event-' . str_replace(' ', '-', $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? $id) . '.pdf';

        return $pdf->stream($filename);
    }
}

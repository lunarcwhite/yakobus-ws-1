<?php

namespace App\Utils\Event;

use App\Models\AktorPanitiaFrekuensiPersiapan;
use App\Models\AktorSdmEventFrekuensiPersiapan;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\RundownEventFrekuensiPersiapan;
use App\Models\TanggalFrekuensiPelaksanaanProject;

class PelaksanaanDetailHelper
{
    public static function getPenyampaianMateriLabel(TanggalFrekuensiPelaksanaanProject $record): string
    {
        $rundown = $record->rundownEventPersiapan;
        $tersampaikan = $rundown->filter(fn ($item) => (bool) $item->materi_tersampaikan)->count();
        $total = $record->daftarMateriPersiapan->count();

        if ($total === 0) {
            $total = $rundown->whereNotNull('id_daftar_materi_persiapan')->count();
        }

        return self::formatPenyampaianMateri($tersampaikan, max($total, $tersampaikan));
    }

    public static function formatPenyampaianMateri(int $tersampaikan, int $total): string
    {
        $persentase = $total > 0 ? round($tersampaikan / $total * 100) : 0;

        return "{$tersampaikan}/{$total} materi ({$persentase}%)";
    }

    /**
     * Mengambil seluruh rincian data detail pelaksanaan event (Peserta, Panitia, SDM, Rundown).
     */
    public static function getDetailData(TanggalFrekuensiPelaksanaanProject $record): array
    {
        return [
            'peserta' => self::getPesertaDetail($record),
            'panitia' => self::getPanitiaDetail($record),
            'sdm' => self::getSdmDetail($record),
            'rundown' => self::getRundownDetail($record),
        ];
    }

    /**
     * Rincian data peserta dan bukti kehadiran.
     */
    public static function getPesertaDetail(TanggalFrekuensiPelaksanaanProject $record): array
    {
        $items = RincianPesertaEventFrekuensi::query()
            ->where('id_tgl_frekuensi', $record->id)
            ->with('kategoriAktor')
            ->orderBy('id_kategori_aktor')
            ->orderBy('nama_peserta')
            ->get();

        $total = $items->count();
        $hadir = $items->filter(fn($p) => (bool) $p->kehadiran)->count();
        $tidakHadir = $total - $hadir;
        $persentase = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;

        return [
            'items' => $items,
            'total' => $total,
            'hadir' => $hadir,
            'tidak_hadir' => $tidakHadir,
            'persentase' => $persentase,
            'bukti_kehadiran' => $record->bukti_kehadiran,
        ];
    }

    /**
     * Rincian data anggota panitia dan perannya.
     */
    public static function getPanitiaDetail(TanggalFrekuensiPelaksanaanProject $record): array
    {
        $items = AktorPanitiaFrekuensiPersiapan::query()
            ->join('panitia_event_frekuensi_persiapans', 'aktor_panitia_frekuensi_persiapans.id_panitia_frekuensi_persiapan', '=', 'panitia_event_frekuensi_persiapans.id')
            ->join('peran_panitias', 'panitia_event_frekuensi_persiapans.id_peran_panitia', '=', 'peran_panitias.id')
            ->where('panitia_event_frekuensi_persiapans.id_tgl_frekuensi', $record->id)
            ->select([
                'aktor_panitia_frekuensi_persiapans.*',
                'peran_panitias.peran_panitia as nama_peran',
                'panitia_event_frekuensi_persiapans.tugas as tugas_panitia',
            ])
            ->with('employee')
            ->orderBy('peran_panitias.peran_panitia')
            ->get();

        $total = $items->count();
        $hadir = $items->filter(fn($p) => (bool) $p->kehadiran)->count();
        $tidakHadir = $total - $hadir;
        $persentase = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;

        return [
            'items' => $items,
            'total' => $total,
            'hadir' => $hadir,
            'tidak_hadir' => $tidakHadir,
            'persentase' => $persentase,
        ];
    }

    /**
     * Rincian data personil SDM non-panitia.
     */
    public static function getSdmDetail(TanggalFrekuensiPelaksanaanProject $record): array
    {
        $items = AktorSdmEventFrekuensiPersiapan::query()
            ->join('daftar_sdm_event_frekuensi_persiapans', 'aktor_sdm_event_frekuensi_persiapans.id_daftar_sdm_frekuensi_persiapan', '=', 'daftar_sdm_event_frekuensi_persiapans.id')
            ->where('daftar_sdm_event_frekuensi_persiapans.id_tgl_frekuensi', $record->id)
            ->select([
                'aktor_sdm_event_frekuensi_persiapans.*',
                'daftar_sdm_event_frekuensi_persiapans.peran as nama_peran',
                'daftar_sdm_event_frekuensi_persiapans.tugas as tugas_sdm',
            ])
            ->orderBy('daftar_sdm_event_frekuensi_persiapans.peran')
            ->orderBy('aktor_sdm_event_frekuensi_persiapans.nama')
            ->get();

        $total = $items->count();
        $hadir = $items->filter(fn($s) => (bool) $s->kehadiran)->count();
        $tidakHadir = $total - $hadir;
        $persentase = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;

        return [
            'items' => $items,
            'total' => $total,
            'hadir' => $hadir,
            'tidak_hadir' => $tidakHadir,
            'persentase' => $persentase,
        ];
    }

    /**
     * Rincian susunan rundown acara dan status materi tersampaikan.
     */
    public static function getRundownDetail(TanggalFrekuensiPelaksanaanProject $record): array
    {
        $items = RundownEventFrekuensiPersiapan::query()
            ->join('rundown_tanggal_frekuensi_persiapans', 'rundown_event_frekuensi_persiapans.id_tanggal_rundown_persiapan', '=', 'rundown_tanggal_frekuensi_persiapans.id')
            ->where('rundown_tanggal_frekuensi_persiapans.id_tgl_frekuensi', $record->id)
            ->select([
                'rundown_event_frekuensi_persiapans.*',
                'rundown_tanggal_frekuensi_persiapans.tanggal as tanggal_rundown',
            ])
            ->with('daftarMateriPersiapan')
            ->orderBy('rundown_tanggal_frekuensi_persiapans.tanggal')
            ->orderBy('rundown_event_frekuensi_persiapans.jam_mulai')
            ->get();

        $total = $items->count();
        $tersampaikan = $items->filter(fn($r) => (bool) $r->materi_tersampaikan)->count();
        $belumTersampaikan = $total - $tersampaikan;
        $persentase = $total > 0 ? round(($tersampaikan / $total) * 100, 1) : 0;

        return [
            'items' => $items,
            'total' => $total,
            'tersampaikan' => $tersampaikan,
            'belum_tersampaikan' => $belumTersampaikan,
            'persentase' => $persentase,
        ];
    }
}

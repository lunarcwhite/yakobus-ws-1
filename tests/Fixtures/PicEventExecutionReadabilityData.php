<?php

namespace Tests\Fixtures;

final class PicEventExecutionReadabilityData
{
    public const NAME = 'Penanggung Jawab Pelaksanaan Kegiatan Pengembangan Kompetensi Peserta Didik Lintas Unit';
    public const TASK = 'Mendampingi seluruh peserta, mengoordinasikan perlengkapan kegiatan dan memastikan dokumentasi pelaksanaan tersimpan lengkap.';
    public const REFERENCE = 'REFERENSIABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    public static function data(): array
    {
        return [
            'peserta' => ['total' => 1, 'hadir' => 1, 'tidak_hadir' => 0, 'persentase' => 100, 'items' => [(object) [
                'nama_peserta' => self::NAME, 'kategoriAktor' => (object) ['kategori' => self::REFERENCE],
                'jenjang' => 'Jenjang Pendidikan Menengah', 'unit' => self::NAME, 'kehadiran' => true,
            ]]],
            'panitia' => ['total' => 1, 'hadir' => 1, 'tidak_hadir' => 0, 'persentase' => 100, 'items' => [(object) [
                'employee' => (object) ['nama' => self::NAME, 'nik' => null],
                'nama_peran' => self::REFERENCE, 'tugas_panitia' => self::TASK,
                'sumber' => 'Internal', 'kehadiran' => true,
            ]]],
            'sdm' => ['total' => 1, 'hadir' => 0, 'tidak_hadir' => 1, 'persentase' => 0, 'items' => [(object) [
                'nama' => self::NAME, 'nama_peran' => self::REFERENCE,
                'tugas_sdm' => self::TASK, 'sumber' => 'Eksternal', 'kehadiran' => false,
            ]]],
            'rundown' => ['total' => 1, 'tersampaikan' => 1, 'belum_tersampaikan' => 0, 'persentase' => 100, 'items' => [(object) [
                'tanggal_rundown' => '2026-10-23', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00',
                'aktual_tanggal' => null, 'aktual_mulai' => null, 'aktual_selesai' => null,
                'aktivitas' => self::TASK, 'PIC' => self::NAME, 'lokasi' => self::NAME,
                'daftarMateriPersiapan' => (object) ['materi' => self::REFERENCE], 'materi_tersampaikan' => true,
            ]]],
        ];
    }
}

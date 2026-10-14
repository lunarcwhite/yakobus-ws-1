<?php

namespace Database\Seeders;

use App\Models\StatusWarnaKegiatan;
use Illuminate\Database\Seeder;

class StatusWarnaKegiatanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statuses = [
            [
                'status' => 'MERAH - Blocking',
                'kode_hex' => '#F4CCCC',
                'makna' => 'Kegiatan benar-benar memblokir atau menggantikan JP kelas/jenjang.',
                'masuk_grid' => 'Ya',
                'dihitung_sebagai_hari_terdampak' => 'Ya',
                'contoh' => 'Field trip satu kelas, event full-class/full-grade.',
                'cara_baca' => 'alarm utama. Ini yang dipakai untuk membaca hari belajar yang benar-benar terdampak.',
            ],
            [
                'status' => 'BIRU - Routine / Embedded / Academic Replacement',
                'kode_hex' => '#D9EAF7',
                'makna' => 'Kegiatan memang terjadi di jam belajar, tetapi merupakan agenda rutin atau pengganti pembelajaran yang sah.',
                'masuk_grid' => 'Ya',
                'dihitung_sebagai_hari_terdampak' => 'Tidak sebagai alarm merah',
                'contoh' => 'Refleksi, upacara, PH/asesmen yang memang terjadwal.',
                'cara_baca' => 'tetap terlihat karena memang terjadi, tetapi jangan dibaca sebagai masalah.',
            ],
            [
                'status' => 'KUNING - Perlu Detail',
                'kode_hex' => '#FFF2CC',
                'makna' => 'Ada potensi benturan, tetapi peserta/kelas/sesi aktual belum cukup spesifik.',
                'masuk_grid' => 'Ya, sebagai warning',
                'dihitung_sebagai_hari_terdampak' => 'Belum',
                'contoh' => 'Bimbingan klasikal tanpa target kelas, program dengan beberapa sesi tetapi tanggal sesi belum rinci.',
                'cara_baca' => 'perlu dikonfirmasi sebelum masuk perhitungan dampak.',
            ],
            [
                'status' => 'ABU-ABU - False Conflict',
                'kode_hex' => '#E7E6E6',
                'makna' => 'Secara data overlap, tetapi tidak memblokir seluruh kelas.',
                'masuk_grid' => 'Tidak di grid utama',
                'dihitung_sebagai_hari_terdampak' => 'Tidak',
                'contoh' => 'Pendampingan individual, kegiatan staf, program window yang tidak berarti kegiatan berlangsung setiap hari.',
                'cara_baca' => 'tidak mengotori kalender utama; tetap disimpan di tabel audit untuk transparansi.',
            ],
        ];

        foreach ($statuses as $item) {
            StatusWarnaKegiatan::updateOrCreate(
                ['status' => $item['status']],
                $item
            );
        }
    }
}

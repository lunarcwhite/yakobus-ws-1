<?php

namespace Database\Seeders;

use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

class MessageTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        MessageTemplate::updateOrCreate(
            ['code' => 'notifikasi_pengambilan_dana'],
            [
                'name' => 'Notifikasi Pengambilan Dana via WA',
                'body' => "Halo *{{nama_pic}}*,\n\nDana untuk pengajuan *{{nama_pengajuan}}* sebesar *Rp {{nominal}}* sudah dapat diambil di *{{lokasi}}*.\n\nSilakan menemui *{{kontak_person}}*.\n\nTerima kasih.",
                'is_active' => true,
            ]
        );

        MessageTemplate::updateOrCreate(
            ['code' => 'notifikasi_transfer_berhasil'],
            [
                'name' => 'Notifikasi Transfer Berhasil via WA',
                'body' => "Halo *{{nama_pic}}*,\n\nDana untuk pengajuan *{{nama_pengajuan}}* sebesar *Rp {{nominal}}* telah berhasil ditransfer ke rekening *{{bank}} - {{rekening}} ({{atas_nama}})*.\n\nTerima kasih.",
                'is_active' => true,
            ]
        );
    }
}

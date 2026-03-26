<?php

namespace Database\Seeders;

use App\Models\SumberDana;
use Illuminate\Database\Seeder;

class SumberDanaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            ['sumber_dana' => 'SPP / Uang Kegiatan'],
            ['sumber_dana' => 'Dana BOS']
        ];

        SumberDana::insert($data);
    }
}

<?php

namespace Database\Seeders;

use App\Models\AnggaranProgramKerja;
use App\Models\SumberDana;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class InsertSumberDanaToAnggaranSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sumberDanaDefault = SumberDana::orderBy('id', 'asc')->value('id');

        if ($sumberDanaDefault) {
            AnggaranProgramKerja::query()->update([
                'id_sumber_dana' => $sumberDanaDefault
            ]);
        } else {
            $this->command->warn("Data Sumber Dana tidak ditemukan. Seeder dilewati.");
        }
    }
}

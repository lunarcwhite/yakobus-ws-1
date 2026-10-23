<?php

namespace Tests\Fixtures;

use App\Filament\Resources\Kelas\Tables\KelasTable;
use App\Models\Kelas;
use Filament\Tables\Table;

class KepalaUnitKelasReadabilityComponent extends TableActionsComponent
{
    public const NAME = 'Kelas Pengembangan Kompetensi Peserta Didik Semester Pertama Lintas Jenjang';

    public function table(Table $table): Table
    {
        return KelasTable::configure($table)->query(Kelas::query())->records(fn () => collect([
            '1' => (new Kelas)->setRawAttributes([
                'id' => 1, 'nama_kelas' => self::NAME, 'jumlah_peserta_didik' => 32,
                'jumlah_jp_per_minggu' => 40, 'durasi_per_jp' => 35, 'created_at' => '2026-10-23 08:00:00',
            ]),
            '2' => (new Kelas)->setRawAttributes([
                'id' => 2, 'nama_kelas' => 'REFERENSIABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ',
                'jumlah_peserta_didik' => 28, 'jumlah_jp_per_minggu' => 36, 'durasi_per_jp' => 40,
            ]),
        ]));
    }
}

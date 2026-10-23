<?php

namespace Tests\Fixtures;

use App\Filament\Resources\PengajuanPencairanAnggarans\RelationManagers\PengajuanAnggaranDiambilRelationManager;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanPencairanAnggaran;
use Filament\Tables\Table;

/** Production cash-detail columns and actions; records remain in memory. */
class PicEventCashReadabilityComponent extends TableActionsComponent
{
    public const DESCRIPTION = 'Pengambilan dana untuk penyediaan perlengkapan kegiatan pengembangan kompetensi peserta didik lintas unit, termasuk dokumentasi dan kebutuhan pelaksanaan seluruh rangkaian kegiatan.';

    public function table(Table $table): Table
    {
        $manager = new PengajuanAnggaranDiambilRelationManager;
        $manager->ownerRecord = (new PengajuanPencairanAnggaran)->setRawAttributes(['id' => 20, 'jenis_pencairan_anggaran' => 'Cash']);

        return $manager->table($table)
            ->headerActions([])
            ->query(PengajuanAnggaranDiambil::query())
            ->records(fn () => collect([
                '1' => (new PengajuanAnggaranDiambil)->setRawAttributes([
                    'id' => 1, 'tanggal_diambil' => '2026-10-23',
                    'nama_yang_mengambil' => 'Penanggung Jawab Event Pengembangan Kompetensi Peserta Didik',
                    'jumlah_anggaran_yang_diambil' => 1250000,
                    'no_kwitansi' => 'KWITANSIABCDEFGHIJKLMNOPQRSTUVWXYZ01234567890123456789',
                    'keterangan' => self::DESCRIPTION,
                ]),
                '2' => (new PengajuanAnggaranDiambil)->setRawAttributes([
                    'id' => 2, 'tanggal_diambil' => '2026-10-23',
                    'nama_yang_mengambil' => 'PIC Event Kedua',
                    'jumlah_anggaran_yang_diambil' => 250000,
                    'no_kwitansi' => 'KWT-002', 'keterangan' => self::DESCRIPTION,
                ]),
            ]));
    }
}

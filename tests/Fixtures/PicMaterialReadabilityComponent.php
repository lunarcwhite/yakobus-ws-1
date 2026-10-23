<?php

namespace Tests\Fixtures;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\DaftarMateriEventFrekuensiRelationManager;
use App\Models\DaftarMateriEventFrekuensiPersiapan;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Filament\Tables\Table;

/** Real PIC material columns and actions, with in-memory records only. */
class PicMaterialReadabilityComponent extends TableActionsComponent
{
    public const MATERIAL = 'Materi pendampingan peserta didik dan pengembangan kompetensi lintas unit untuk pelaksanaan kegiatan semester pertama';

    public const DESCRIPTION = 'Rincian tugas PIC harus tetap terbaca lengkap pada tabel tanpa dipotong menjadi lima puluh karakter atau hanya disediakan melalui tooltip.';

    public function table(Table $table): Table
    {
        $manager = new DaftarMateriEventFrekuensiRelationManager;
        $manager->ownerRecord = (new TanggalFrekuensiPelaksanaanProject)->setRawAttributes(['id' => 30, 'id_employee' => 7]);

        return $manager->table($table)
            ->query(DaftarMateriEventFrekuensiPersiapan::query())
            ->records(fn () => collect([
                '1' => (new DaftarMateriEventFrekuensiPersiapan)->setRawAttributes([
                    'id' => 1, 'materi' => self::MATERIAL, 'deskripsi' => self::DESCRIPTION, 'attachment' => 'materi/pic.pdf',
                ]),
                '2' => (new DaftarMateriEventFrekuensiPersiapan)->setRawAttributes([
                    'id' => 2, 'materi' => 'Referensi tanpa spasi ABCDEFGHIJKLMNOPQRSTUVWXYZ012345678901234567890123456789',
                    'deskripsi' => self::DESCRIPTION, 'attachment' => null,
                ]),
            ]));
    }
}

<?php

use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Tests\Fixtures\ReadableTableComponent;

it('merges Tipe into Kegiatan / Ekskul column in ApprovalHonorKeuangan', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => count(array_intersect((array) $roles, ['SUPER_ADMIN', 'KEUANGAN'])) > 0);
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => count(array_intersect((array) $roles, ['SUPER_ADMIN', 'KEUANGAN'])) > 0);
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $user->setRelation('organization', (new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit Test']));
    $this->actingAs($user);

    $component = new ReadableTableComponent;
    $table = Table::make($component);
    $page = new ApprovalHonorKeuangan;
    $table = $page->table($table);

    // 1. Column 'kegiatan' exists
    $kegiatanCol = $table->getColumn('kegiatan');
    expect($kegiatanCol)->toBeInstanceOf(TextColumn::class)
        ->and($kegiatanCol->getLabel())->toBe('Kegiatan / Ekskul');

    // 2. Separate column 'source' is no longer in table columns
    expect($table->getColumn('source'))->toBeNull();

    // 3. Test description includes mapped Tipe for each source type
    $sources = [
        'Ekskur' => 'Ekskul',
        'Bina Prestasi Akademik' => 'Binpres Akademik',
        'Bina Prestasi Non-Akademik' => 'Binpres Non-Akademik',
        'Pendalaman Materi' => 'Pendalaman Materi',
        'Non-Ekskur' => 'Non-Ekskur / Event',
    ];

    foreach ($sources as $source => $expectedLabel) {
        $record = (new PengajuanHonor)->setRawAttributes([
            'id' => rand(100, 999),
            'kegiatan' => 'Aktivitas ' . $source,
            'source' => $source,
        ]);
        $kegiatanCol->record($record);

        $description = $kegiatanCol->getDescriptionBelow();
        expect($description)->toContain($expectedLabel);
    }
});

<?php

use App\Filament\Resources\RekapHonorPerOrangs\Pages\ListRekapHonorPerOrangs;
use App\Filament\Resources\RekapHonorPerOrangs\Tables\RekapHonorPerOrangsTable;
use App\Models\Organization;
use App\Models\RekapHonorPerOrang;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

it('merges Unit and IN / OUT columns into Nama column in RekapHonorPerOrangsTable', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => count(array_intersect((array) $roles, ['SUPER_ADMIN', 'KEUANGAN'])) > 0);
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => count(array_intersect((array) $roles, ['SUPER_ADMIN', 'KEUANGAN'])) > 0);
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $user->setRelation('organization', (new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit Test']));
    $this->actingAs($user);

    $page = new ListRekapHonorPerOrangs;
    $table = Table::make($page);
    $table = RekapHonorPerOrangsTable::configure($table);

    // 1. Column 'nama' exists
    $namaCol = $table->getColumn('nama');
    expect($namaCol)->toBeInstanceOf(TextColumn::class)
        ->and($namaCol->getLabel())->toBe('Nama');

    // 2. Separate columns 'unit_list' and 'in_out' are no longer present
    expect($table->getColumn('unit_list'))->toBeNull()
        ->and($table->getColumn('in_out'))->toBeNull();

    // 3. Test description includes both unit and in_out separated by bullet
    $recordBoth = (new RekapHonorPerOrang)->setRawAttributes([
        'id' => 1,
        'nama' => 'ANDI WIJAYA',
    ]);
    // Mock accessors unit_list and in_out
    $recordBoth->setRelation('pengajuanHonor', collect());
    $recordBoth->setRelation('organization', (new Organization)->setRawAttributes(['id' => 2, 'nama_organization' => 'SMP']));
    $recordBoth->setRelation('employee', null);
    $recordBoth->id_employee = 10; // makes in_out return 'IN'
    
    $namaCol->record($recordBoth);
    expect($namaCol->getDescriptionBelow())->toBe('SMP • IN');

    // 4. Test when in_out is '-' and unit is available
    $recordUnitOnly = (new RekapHonorPerOrang)->setRawAttributes([
        'id' => 2,
        'nama' => 'BUDI SANTOSO',
    ]);
    $recordUnitOnly->setRelation('pengajuanHonor', collect());
    $recordUnitOnly->setRelation('organization', (new Organization)->setRawAttributes(['id' => 3, 'nama_organization' => 'SMA']));
    $recordUnitOnly->setRelation('employee', null);
    // id_employee is null, pelatih_id is null, employee is null -> in_out returns '-'
    
    $namaCol->record($recordUnitOnly);
    expect($namaCol->getDescriptionBelow())->toBe('SMA');

    // 5. Test when neither unit nor in_out is valid
    $recordNone = (new RekapHonorPerOrang)->setRawAttributes([
        'id' => 3,
        'nama' => 'EMPTY PERSON',
    ]);
    $recordNone->setRelation('pengajuanHonor', collect());
    $recordNone->setRelation('organization', null);

    $namaCol->record($recordNone);
    expect($namaCol->getDescriptionBelow())->toBeNull();
});

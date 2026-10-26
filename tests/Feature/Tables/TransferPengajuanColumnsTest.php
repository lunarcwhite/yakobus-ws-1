<?php

use App\Filament\Pages\Anggaran\TransferPengajuan;
use App\Models\IfJenisPengajuanPencairanAnggaranIsTransfer;
use App\Models\Organization;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Tests\Fixtures\ReadableTableComponent;

it('configures TransferPengajuan table with compact Unit and Info Transfer columns', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => count(array_intersect((array) $roles, ['SUPER_ADMIN', 'KEUANGAN'])) > 0);
    $user->shouldReceive('hasAnyRole')->andReturnUsing(fn ($roles) => count(array_intersect((array) $roles, ['SUPER_ADMIN', 'KEUANGAN'])) > 0);
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $user->setRelation('organization', (new Organization)->setRawAttributes(['id' => 1, 'nama_organization' => 'Unit Test']));
    $this->actingAs($user);

    $component = new ReadableTableComponent;
    $table = Table::make($component);
    $page = new TransferPengajuan;
    $table = $page->table($table);

    // 1. Column Unit
    $unitCol = $table->getColumn('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization');
    expect($unitCol)->toBeInstanceOf(TextColumn::class)
        ->and($unitCol->getLabel())->toBe('Unit');

    // 2. Column Info Transfer
    $transferCol = $table->getColumn('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank');
    expect($transferCol)->toBeInstanceOf(TextColumn::class)
        ->and($transferCol->getLabel())->toBe('Info Transfer');

    // 3. Test closure execution on transfer record (compact format: Bank - NoRekening on line 1, a.n. Nama on line 2)
    $transferRecord = (new IfJenisPengajuanPencairanAnggaranIsTransfer)->setRawAttributes([
        'nama_bank' => 'BCA',
        'no_rekening' => '65682092',
        'atas_nama' => 'CHRISTINE DJAYA SAPUTRA',
    ]);
    $pencairanTransfer = (new PengajuanPencairanAnggaran)->setRawAttributes(['id' => 101]);
    $pencairanTransfer->setRelation('ifJenisPengajuanPencairanAnggaranIsTransfer', $transferRecord);

    $transferCol->record($pencairanTransfer);
    $transferCol->state('BCA');

    expect($transferCol->formatState('BCA'))->toBe('BCA - 65682092')
        ->and($transferCol->getDescriptionBelow())->toBe('a.n. CHRISTINE DJAYA SAPUTRA');

    // 4. Test scientific notation handling
    $transferSci = (new IfJenisPengajuanPencairanAnggaranIsTransfer)->setRawAttributes([
        'nama_bank' => 'MANDIRI',
        'no_rekening' => '1.25e12',
        'atas_nama' => 'a.n. VERONICA',
    ]);
    $pencairanSci = (new PengajuanPencairanAnggaran)->setRawAttributes(['id' => 102]);
    $pencairanSci->setRelation('ifJenisPengajuanPencairanAnggaranIsTransfer', $transferSci);

    $transferCol->record($pencairanSci);
    $transferCol->state('MANDIRI');

    expect($transferCol->formatState('MANDIRI'))->toBe('MANDIRI - 1250000000000')
        ->and($transferCol->getDescriptionBelow())->toBe('a.n. VERONICA');

    // 5. Test Cash pengajuan (null transfer relation)
    $pencairanCash = (new PengajuanPencairanAnggaran)->setRawAttributes(['id' => 103]);
    $pencairanCash->setRelation('ifJenisPengajuanPencairanAnggaranIsTransfer', null);

    $transferCol->record($pencairanCash);
    $transferCol->state(null);

    expect($transferCol->formatState(null))->toBe('Cash')
        ->and($transferCol->getDescriptionBelow())->toBeNull();
});

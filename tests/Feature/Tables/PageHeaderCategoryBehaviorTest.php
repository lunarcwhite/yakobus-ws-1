<?php

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\PengajuanPencairanAnggarans\Pages\ViewPengajuanPencairanAnggaran;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPelaksanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Schemas\Schema;
use Livewire\Livewire;
use Tests\Fixtures\CategorizedHeaderActionsPage;

it('evaluates actual approval availability and hides an empty category', function (bool $canApprove, StatusApprovalPencairanAnggaran $status) {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->with('KEUANGAN', 'SUPER_ADMIN')->andReturn($canApprove);
    $this->actingAs($user);
    $page = new ViewPengajuanPencairanAnggaran;
    $record = new PengajuanPencairanAnggaran(['status_approval' => $status]);
    $page->record = $record;
    $page->cacheInteractsWithHeaderActions();
    $group = collect($page->getCachedHeaderActions())->first(fn ($action) => $action instanceof ActionGroup);
    $group->record($record);
    $available = $canApprove && $status === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE;

    expect($group->isVisible())->toBe($available);
    foreach (['approve', 'reject'] as $name) {
        $action = $page->getAction($name)->record($record);
        expect($action->isVisible())->toBe($available)
            ->and($action->isConfirmationRequired())->toBeTrue();
    }
})->with([true, false])->with(StatusApprovalPencairanAnggaran::cases());

it('renders actual grouped approval and mounts the original transfer and rejection schemas', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->with('KEUANGAN', 'SUPER_ADMIN')->andReturnTrue();
    $this->actingAs($user);

    $test = Livewire::test(CategorizedHeaderActionsPage::class)
        ->assertSee('Persetujuan')
        ->assertSee('Panduan halaman ini')
        ->mountAction('approve')
        ->assertActionMounted('approve')
        ->assertFormFieldExists('bank_sumber', checkFieldUsing: fn ($field): bool => $field->isRequired())
        ->assertFormFieldExists('tanggal_pembayaran', checkFieldUsing: fn ($field): bool => $field->isRequired());
    $test->unmountAction()
        ->mountAction('reject')
        ->assertActionMounted('reject')
        ->assertFormFieldExists('catatan', checkFieldUsing: fn ($field): bool => $field->isRequired());
    $test->unmountAction();
    Livewire::test(CategorizedHeaderActionsPage::class, [
        'approvalStatus' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
    ])
        ->assertDontSee('Persetujuan')
        ->assertSee('Panduan halaman ini');
});

it('calls original grouped disbursement handlers with their record and rejection reason', function (string $decision) {
    $user = Mockery::mock(User::class)->makePartial();
    $user->id = 7;
    $user->shouldReceive('hasRole')->with('KEUANGAN', 'SUPER_ADMIN')->andReturnTrue();
    $this->actingAs($user);
    $record = Mockery::mock(PengajuanPencairanAnggaran::class)->makePartial();
    $record->forceFill([
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
    ]);
    $record->setRelation('ifJenisPengajuanPencairanAnggaranIsTransfer', null);
    $updated = [];
    $record->shouldReceive('update')->once()->andReturnUsing(function (array $attributes) use (&$updated): bool {
        $updated = $attributes;

        return true;
    });
    if ($decision === 'reject') {
        $notes = Mockery::mock(\Illuminate\Database\Eloquent\Relations\HasMany::class);
        $notes->shouldReceive('create')->once()->with([
            'catatan' => 'Lengkapi bukti pencairan.', 'created_by' => 7,
        ])->andReturn(new \App\Models\CatatanPengajuanPencairanAnggaran);
        $record->shouldReceive('catatanPengajuanPencairanAnggaran')->once()->andReturn($notes);
    }
    $page = new ViewPengajuanPencairanAnggaran;
    $page->record = $record;
    $page->cacheInteractsWithHeaderActions();
    $action = $page->getAction($decision)->record($record);
    $schema = $action->getSchema(Schema::make($page));
    expect($schema)->not->toBeNull();
    $action->call(['data' => $decision === 'reject'
        ? ['catatan' => 'Lengkapi bukti pencairan.']
        : ['bank_sumber' => 'BCA', 'tanggal_pembayaran' => '2026-10-29']]);

    expect($updated['status_approval'])->toBe($decision === 'reject'
        ? StatusApprovalPencairanAnggaran::DIREJECT_FINANCE
        : StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
        ->and($updated[$decision === 'reject' ? 'rejected_at' : 'approved_at'])->not->toBeNull();
})->with(['approve', 'reject']);

it('keeps LPJ navigation labels and record destinations reactive inside the category', function (bool $submitted) {
    $record = new TanggalFrekuensiPelaksanaanProject;
    $record->id = 42;
    $record->pelaksanaan_submitted_at = $submitted ? now() : null;
    $page = new ViewPelaksanaan;
    $page->record = $record;
    $page->cacheInteractsWithHeaderActions();
    $group = collect($page->getCachedHeaderActions())->first(fn ($action) => $action instanceof ActionGroup);
    $action = $page->getAction('go_to_lpj')->record($record);

    expect($group->getLabel())->toBe('Navigasi')
        ->and($action->getLabel())->toBe($submitted ? 'LPJ Event' : 'LPJ Event (Cicil)')
        ->and($action->getColor())->toBe($submitted ? 'success' : 'warning')
        ->and($action->getTooltip())->toContain($submitted ? 'Buka halaman LPJ' : 'mencicil input')
        ->and($action->getUrl())->toBe(TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => 42]));
})->with([true, false]);

<?php

use App\Enums\StatusPengajuanEventTambahan as Status;
use App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource as Resource;
use App\Models\PengajuanEventTambahan;
use App\Services\Event\PengajuanEventTambahanService;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanSchema.php');

test('foreign unit cannot resolve request URL query read list or mutate by forged id', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $this->actingAs($fixture['user']); // User belongs to otherOrg, request to org.
    $request = PengajuanEventTambahan::create([
        'id_program_kerja' => $fixture['pk']->id, 'created_by' => $fixture['user']->id,
        'data_event' => ['nama_kegiatan' => 'Rahasia unit lain'], 'status' => Status::DRAF, 'version' => 1,
    ]);
    expect(Resource::getRecordRouteBindingEloquentQuery()->find($request->id))->toBeNull()
        ->and(Resource::getEloquentQuery()->count())->toBe(0)
        ->and(Resource::canView($request))->toBeFalse();
    $this->get(Resource::getUrl('view', ['record' => $request->id]))->assertNotFound();
    expect(fn () => app(PengajuanEventTambahanService::class)->submit($fixture['user'], $request->id))->toThrow(AuthorizationException::class);
    expect($request->fresh()->status)->toBe(Status::DRAF)->and($request->riwayat()->count())->toBe(0);
});

test('no active permitted role means no navigation query access or mutation', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('SUPER_ADMIN');
    $this->actingAs($fixture['user']);
    session(['simulated_role' => 'KEUANGAN']);
    expect(Resource::canAccess())->toBeFalse()->and(Resource::getEloquentQuery()->count())->toBe(0);
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ListPengajuanEventTambahans::class)->assertForbidden();
    expect(fn () => app(PengajuanEventTambahanService::class)->remove($fixture['user'], 1, 'Percobaan'))->toThrow(AuthorizationException::class);
});

test('hidden archive filter cannot expose archived requests to the owning unit', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $fixture['user']->organizations()->sync([$fixture['org']->id]);
    $this->actingAs($fixture['user']);
    $request = PengajuanEventTambahan::create([
        'id_program_kerja' => $fixture['pk']->id, 'created_by' => $fixture['user']->id,
        'data_event' => ['nama_kegiatan' => 'Pengajuan arsip'], 'status' => Status::DIBATALKAN, 'version' => 1,
    ]);
    $request->delete();
    expect(Resource::canView($request))->toBeFalse()->and(Resource::getEloquentQuery()->withTrashed()->count())->toBe(0);
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ListPengajuanEventTambahans::class)
        ->set('tableFilters.trashed.value', true)->assertDontSee('Pengajuan arsip');
});

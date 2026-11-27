<?php

use App\Enums\StatusPengajuanEventTambahan as Status;
use App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource as Resource;
use App\Livewire\KepalaUnit\KepalaUnitNotificationBanner;
use App\Models\PengajuanEventTambahan;
use App\Models\User;
use App\Services\Notification\NotificationHubService;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanSchema.php');

beforeEach(function () {
    Cache::flush();
    $this->fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $this->head = User::create(['name' => 'Kepala Unit', 'email' => 'head-notification@example.test']);
    $this->head->assignRole(Role::findOrCreate('KEPALA_UNIT', 'web'));
    $this->head->organizations()->sync([$this->fixture['org']->id]);
    $this->ed = User::create(['name' => 'ED', 'email' => 'ed-notification@example.test']);
    $this->ed->assignRole(Role::findOrCreate('PLH', 'web'));
    $this->request = PengajuanEventTambahan::create([
        'id_program_kerja' => $this->fixture['pk']->id, 'created_by' => $this->fixture['user']->id,
        'status' => Status::MENUNGGU_KEPALA_UNIT, 'version' => 1,
        'data_event' => ['nama_kegiatan' => 'Event Tambahan Notifikasi', 'alasan' => 'Kegiatan baru', 'tanggal_mulai_kegiatan' => '2026-11-20'],
    ]);
});

test('unit badge hub and dashboard share the same scoped approval request and detail URL', function () {
    $this->actingAs($this->head);
    expect(Resource::getNavigationBadge())->toBe('1');
    $items = app(NotificationHubService::class)->getApprovalItems($this->head)->where('type_label', 'Event Tambahan');
    expect($items)->toHaveCount(1)->and($items->first()['url'])->toBe(Resource::getUrl('view', ['record' => $this->request]));
    $banner = (new KepalaUnitNotificationBanner)->getEventTambahanNotifications($this->head);
    expect($banner)->toHaveCount(1)->and($banner->first()['url'])->toBe($items->first()['url'])
        ->and($banner->first()['pic_label'])->toBe('Pengaju');
    $this->head->organizations()->sync([$this->fixture['otherOrg']->id]);
    expect(Resource::getNavigationBadge())->toBeNull()
        ->and(app(NotificationHubService::class)->getEventTambahanApprovalItems($this->head))->toBeEmpty()
        ->and((new KepalaUnitNotificationBanner)->getEventTambahanNotifications($this->head))->toBeEmpty();
});

test('ED and active role see only their approval stage and archived requests never count', function () {
    $this->actingAs($this->ed);
    expect(Resource::getNavigationBadge())->toBeNull();
    $this->request->update(['status' => Status::MENUNGGU_ED]);
    expect(Resource::getNavigationBadge())->toBe('1');
    $this->ed->assignRole('KEPALA_UNIT');
    $this->ed->organizations()->sync([$this->fixture['org']->id]);
    session(['active_role' => 'KEPALA_UNIT']);
    expect(Resource::getNavigationBadge())->toBeNull();
    session(['active_role' => 'PLH']);
    expect(Resource::getNavigationBadge())->toBe('1');
    $this->request->delete();
    expect(Resource::getNavigationBadge())->toBeNull()
        ->and(app(NotificationHubService::class)->getEventTambahanApprovalItems($this->ed))->toBeEmpty();
});

test('non approvers see no approval badge or action notification', function () {
    $this->actingAs($this->fixture['user']);
    expect(Resource::getNavigationBadge())->toBeNull()
        ->and(app(NotificationHubService::class)->getEventTambahanApprovalItems($this->fixture['user']))->toBeEmpty();
});

test('notification drawer and existing dashboard banner render the event review link', function () {
    $this->actingAs($this->head);
    \Livewire\Livewire::test(\App\Livewire\Topbar\UnifiedNotificationCenter::class)
        ->call('openDrawer')->assertSee('Event Tambahan Notifikasi')->assertSee('Tinjau Event Tambahan');
    \Livewire\Livewire::test(\Tests\Fixtures\EventTambahanBanner::class)
        ->assertSee('Approval Event Tambahan')->assertSee('Event Tambahan Notifikasi')
        ->assertSee('Pengaju')->assertSee(Resource::getUrl('view', ['record' => $this->request]));
});

test('hub cache and badge change immediately after head forwards to ED', function () {
    $this->actingAs($this->head);
    $hub = app(NotificationHubService::class);
    expect($hub->getItems($this->head, 'approval')->where('type_label', 'Event Tambahan'))->toHaveCount(1);
    app(\App\Services\Event\PengajuanEventTambahanService::class)->reviewUnit($this->head, $this->request->id, true);
    expect(Resource::getNavigationBadge())->toBeNull()
        ->and($hub->getItems($this->head, 'approval')->where('type_label', 'Event Tambahan'))->toBeEmpty();
    $this->actingAs($this->ed);
    expect(Resource::getNavigationBadge())->toBe('1')
        ->and($hub->getItems($this->ed, 'approval')->where('type_label', 'Event Tambahan'))->toHaveCount(1);
});

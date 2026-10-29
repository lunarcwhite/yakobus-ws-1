<?php

use App\Models\User;
use App\Services\Budget\MonitoringBudgetDetails;
use Spatie\Permission\Models\Role;

require_once __DIR__.'/../../Fixtures/BudgetSyncSchema.php';

beforeEach(fn () => \Tests\Feature\Scorecard\createBudgetSyncSchema());

test('event phase export requires authentication and scopes event organization and selected year', function () {
    $f = \Tests\Feature\Scorecard\budgetSyncFixture();
    $url = route('budget.event.details.export', ['record' => $f['event']->id, 'phase' => 'planning', 'format' => 'pdf', 'tahun_pelajaran' => $f['tp']->id]);
    $this->get($url)->assertRedirect();
    $this->actingAs($f['user'])->get($url)->assertOk();
    $role = Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Other Unit', 'email' => 'monitoring-other-unit@example.com']);
    $user->organizations()->attach($f['otherOrg']->id);
    $user->assignRole($role);
    $this->actingAs($user)->get($url)->assertNotFound();
    $this->get($url.'&organization_id='.$f['org']->id)->assertNotFound();
    $this->actingAs($f['user'])->withSession(['simulated_org_id' => $f['otherOrg']->id])->get($url)->assertNotFound();
});

test('modal builder rejects cross unit record injection without relying on action visibility', function () {
    $f = \Tests\Feature\Scorecard\budgetSyncFixture('KEPALA_UNIT');
    $this->actingAs($f['user']);
    expect(fn () => app(MonitoringBudgetDetails::class)->build($f['event']->id, 'design', ['tahun_pelajaran' => $f['tp']->id]))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
});

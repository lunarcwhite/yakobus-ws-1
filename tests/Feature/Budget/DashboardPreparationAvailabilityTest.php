<?php

use App\Filament\Pages\Anggaran\DashboardPreparation;
use App\Models\User;
use App\Services\Budget\PreparationBudgetReport;
use Livewire\Livewire;

beforeEach(function () {
    (require base_path('tests/Fixtures/PreparationBudgetSchema.php'))();
    $this->actingAs(User::findOrFail(1));
    $this->filters = ['tahun_pelajaran' => 1, 'only_approved_plh' => true, 'strict_planning' => false];
});

it('defaults to disabled and hides navigation even for super admin', function () {
    expect(config('budget.preparation_dashboard_enabled'))->toBeFalse()
        ->and(DashboardPreparation::canAccess())->toBeFalse()
        ->and(DashboardPreparation::shouldRegisterNavigation())->toBeFalse();
    // The application's admin 403 handler redirects to /admin with an access-denied notice.
    $this->get(DashboardPreparation::getUrl())->assertRedirect(url('/admin'));
    Livewire::test(DashboardPreparation::class, ['filters' => $this->filters])->assertForbidden();
});

it('blocks page and exports for every supported role while closed', function (string $role) {
    session(['simulated_role' => $role]);
    expect(DashboardPreparation::canAccess())->toBeFalse()
        ->and(DashboardPreparation::shouldRegisterNavigation())->toBeFalse();
    foreach (['pdf', 'excel'] as $format) {
        $this->get(route('budget.preparation.export', $this->filters + ['format' => $format]))->assertForbidden();
    }
    expect(fn () => app(PreparationBudgetReport::class)->build($this->filters))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
})->with(PreparationBudgetReport::ROLES);

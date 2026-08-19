<?php

namespace App\Filament\Widgets\ProgramKerja;

use App\Enums\StatusApproval;
use App\Filament\Actions\ExecutiveDirectorNotesAction;
use App\Models\ProgramKerja;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class RejectedByExecutiveDirectorWarning extends Widget implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    use HasPageShield;

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole('KEPALA_UNIT')) {
            return false;
        }

        return ProgramKerja::query()
            ->whereIn('id_organization', $user->organizationIds())
            ->where('status_approval', StatusApproval::showInDashboardRejectedWarning())
            ->exists();
    }

    protected function getViewData(): array
    {
        $user = Auth::user();

        return [
            'count' => ProgramKerja::query()
                ->whereIn('id_organization', $user->organizationIds())
                ->where('status_approval', StatusApproval::DIREJECT_PLH)
                ->count(),
        ];
    }

    public function openNotesAction(): Action
    {
        // We call your custom class.
        // We chain ->name() to ensure Livewire can identify it.
        return ExecutiveDirectorNotesAction::make()
            ->name('openNotesAction')
            ->color('danger')
            ->button()
            ->label('Baca Catatan Pelaksana Harian (ED)');
    }

    protected string $view = 'filament.widgets.rejected-by-executive-director-warning';
}

<?php

namespace App\Livewire\ProgramKerja;

use App\Enums\StatusApproval;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Utils\Database\QueryUtils;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProjectReportRejectedNotification extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();
        if (! $user || ! $user->hasRole(['PIC', 'PIC_EVENT', 'UNIT'])) {
            return false;
        }

        return true;
    }

    /**
     * Computed property:
     * $this->rejectedReports
     */
    public function getRejectedReportsProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['PIC', 'PIC_EVENT', 'UNIT'])) {
            return collect();
        }

        return QueryUtils::applyAccessControl(
            ProgramKerja::query()
                ->whereHas('approvalProjectReport', function ($q) {
                    $q->whereIn('status_approved', [
                        StatusApproval::DIREJECT_KEPALA_UNIT,
                        StatusApproval::DIREJECT_PLH,
                    ]);
                })
                ->with(['approvalProjectReport', 'organization', 'bidang'])
                ->latest('updated_at')
        )->get();
    }

    public function viewReport($recordId)
    {
        return redirect()->to(
            ProgramKerjaResource::getUrl('view-project-report', ['record' => $recordId])
        );
    }

    public function render()
    {
        return view('livewire.program-kerja.project-report-rejected-notification');
    }

    public function picProject($idProgramKerja)
    {
        return ProgramKerjaPicPicker::get($idProgramKerja);
    }
}

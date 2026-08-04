<?php

namespace App\Livewire\ProgramKerja;

use App\Enums\StatusApproval;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Utils\Database\QueryUtils;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProjectReportDiajukanNotification extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();
        if (! $user || ! $user->hasRole(['KEPALA_UNIT', 'PLH', 'SUPER_ADMIN'])) {
            return false;
        }

        return true;
    }

    /**
     * Computed property:
     * $this->diajukanReports
     */
    public function getDiajukanReportsProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['KEPALA_UNIT', 'PLH', 'SUPER_ADMIN'])) {
            return collect();
        }

        return QueryUtils::applyAccessControl(
            ProgramKerja::query()
                ->whereHas('approvalProjectReport', function ($q) use ($user) {
                    $q->where('status_report', 1);

                    if ($user->hasRole('KEPALA_UNIT') && ! $user->hasRole(['PLH', 'SUPER_ADMIN'])) {
                        $q->where('status_approved', StatusApproval::DIAJUKAN);
                    } elseif ($user->hasRole('PLH') && ! $user->hasRole('SUPER_ADMIN')) {
                        $q->where('status_approved', StatusApproval::DIAJUKAN_KE_PLH);
                    } else {
                        $q->whereIn('status_approved', [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH]);
                    }
                })
                ->with(['approvalProjectReport', 'organization', 'bidang'])
                ->latest('updated_at')
        )->get();
    }

    /**
     * Redirects to the Filament View Project Report page for that record.
     */
    public function viewReport($recordId)
    {
        return redirect()->to(
            ProgramKerjaResource::getUrl('view-project-report', ['record' => $recordId])
        );
    }

    public function render()
    {
        return view('livewire.program-kerja.project-report-diajukan-notification');
    }

    public function picProject($idProgramKerja)
    {
        return ProgramKerjaPicPicker::get($idProgramKerja);
    }
}

<?php

namespace App\Livewire\ProgramKerja;

use App\Enums\StatusApproval;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProjectRejectedNotification extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {

        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        /*
        Check user role for visibility, if its PIC or UNIT? then show it
        */
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['PIC', 'UNIT'])) {
            return false;
        }

        return true;
    }


    /**
     * Computed property:
     * $this->rejectedProjects
     */
    public function getRejectedProjectsProperty()
    {
        $user = Auth::user();

        // 1. Guard: If user isn't PIC or UNIT, return empty.
        if (! $user || ! $user->hasRole(['PIC', 'UNIT'])) {
            return collect();
        }

        return ProgramKerja::query()
            ->whereIn('status_approval', StatusApproval::showInRejectedNotification())

            ->where(function ($query) use ($user) {

                // If user is PIC, they should only see projects where they are an 'aktor'
                if ($user->hasRole('PIC')) {
                    $query->whereHas('aktor', function ($q) use ($user) {
                        $q->whereHas('employee', function ($e) use ($user) {
                            $e->where('user_id', $user->id);
                        });
                    });
                }
                // If not PIC (or UNIT), they see everything in their Org
                else {
                    $query->whereIn('id_organization', $user->organizationIds());
                }
            })

            // 4. Optimization
            ->with(['organization', 'bidang', 'tahunPelajaran'])
            ->latest('updated_at')
            ->get();
    }

    /**
     * Handle the "Perbaiki" button click.
     * Redirects to the Filament Edit page for that record.
     */
    public function edit($recordId)
    {
        return redirect()->to(
            ProgramKerjaResource::getUrl('view', ['record' => $recordId])
        );
    }

    public function render()
    {
        return view('livewire.program-kerja.project-rejected-notification');
    }

    public function picProject($idProgramKerja)
    {
        return ProgramKerjaPicPicker::get($idProgramKerja);
    }
}

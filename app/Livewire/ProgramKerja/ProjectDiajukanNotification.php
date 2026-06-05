<?php

namespace App\Livewire\ProgramKerja;

use App\Enums\StatusApproval;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Utils\Database\QueryUtils;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProjectDiajukanNotification extends Component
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

        if (! $user || ! $user->hasRole(['KEPALA_UNIT'])) {
            return false;
        }

        return true;
    }

    /**
     * Computed property:
     * $this->rejectedProjects
     */
    public function getDiajukanProjectsProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['KEPALA_UNIT'])) {
            return collect();
        }

        return QueryUtils::applyAccessControl(
            ProgramKerja::query()
                ->where('status_approval', StatusApproval::DIAJUKAN)
        )->get();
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
        return view('livewire.program-kerja.project-diajukan-notification');
    }

    public function picProject($idProgramKerja)
    {
        return ProgramKerjaPicPicker::get($idProgramKerja);
    }
}

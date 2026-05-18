<?php

namespace App\Livewire;

use App\Enums\StatusRevisi;
use App\Models\RevisiProgramKerja;
use App\Utils\QueryUtils;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class RevisiProgramKerjaNotification extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['PIC', 'UNIT'])) {
            return false;
        }

        return true;
    }

    /**
     * Computed property:
     * $this->activeRevisions
     */
    public function getActiveRevisionsProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['PIC', 'UNIT'])) {
            return collect();
        }

        $query = RevisiProgramKerja::query()
            ->with(['programKerja.organization', 'user'])
            ->whereIn('status_revisi', [
                StatusRevisi::Aktif,
                StatusRevisi::CatatanExecutiveDirector,
            ])
            ->whereDoesntHave('balasanRevisiProgramKerja', function ($q) use ($user) {
                $q->where('created_by', $user->id);
            });

        // Apply project access control so the user only sees revisions they have access to!
        QueryUtils::applyAccessControl($query, 'programKerja');

        return $query->latest()->get();
    }

    public function viewProject($idProgramKerja)
    {
        return redirect()->to(
            \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $idProgramKerja])
        );
    }

    public function render()
    {
        return view('livewire.revisi-program-kerja-notification');
    }
}

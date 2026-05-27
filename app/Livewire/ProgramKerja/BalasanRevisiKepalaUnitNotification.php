<?php

namespace App\Livewire\ProgramKerja;

use App\Models\BalasanRevisiProgramKerja;
use App\Models\ProgramKerja;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class BalasanRevisiKepalaUnitNotification extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['KEPALA_UNIT'])) {
            return false;
        }

        return true;
    }

    /**
     * Computed property:
     * $this->repliedRevisions
     */
    public function getRepliedRevisionsProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole(['KEPALA_UNIT'])) {
            return collect();
        }

        // Fetch all active/unread replies to revisions created by this KEPALA_UNIT
        return BalasanRevisiProgramKerja::query()
            ->with(['revisiProgramKerja.programKerja.organization', 'user'])
            ->where('status', 1) // 1 = Active/Unread
            ->where('created_by', '!=', $user->id) // Don't show KEPALA_UNIT's own replies
            ->whereHas('revisiProgramKerja', function ($query) use ($user) {
                $query->where('id_user', $user->id);
            })
            ->latest()
            ->get();
    }

    public function markAsRead($id)
    {
        $balasan = BalasanRevisiProgramKerja::find($id);
        if ($balasan) {
            $balasan->update(['status' => 0]); // 0 = Read/Inactive

            \Filament\Notifications\Notification::make()
                ->title('Balasan ditandai sebagai dibaca')
                ->success()
                ->send();
        }
    }

    public function viewProject($idProgramKerja, $balasanId)
    {
        $balasan = BalasanRevisiProgramKerja::find($balasanId);
        if ($balasan) {
            $balasan->update(['status' => 0]); // Mark as read
        }

        return redirect()->to(
            \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $idProgramKerja])
        );
    }

    public function render()
    {
        return view('livewire.program-kerja.balasan-revisi-kepala-unit-notification');
    }

    public function picProject($project)
    {
        return ProgramKerjaPicPicker::get($project);
    }
}

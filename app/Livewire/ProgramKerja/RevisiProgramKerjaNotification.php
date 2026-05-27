<?php

namespace App\Livewire\ProgramKerja;

use App\Enums\StatusRevisi;
use App\Models\RevisiProgramKerja;
use App\Utils\Database\QueryUtils;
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

        if (! $user || ! $user->hasRole(['PIC', 'UNIT', 'KEPALA_UNIT'])) {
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

        if (! $user || ! $user->hasRole(['PIC', 'UNIT', 'KEPALA_UNIT'])) {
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

    public function markAsRead($id)
    {
        $revisi = RevisiProgramKerja::find($id);
        if ($revisi) {
            $user = Auth::user();

            // Create a system-generated acknowledgement reply
            $revisi->balasanRevisiProgramKerja()->create([
                'catatan' => 'Catatan revisi telah dibaca.',
                'created_by' => $user->id,
                'status' => 0, // Set to 0 so it doesn't notify PLH/Kepala Unit as unread
            ]);

            \Filament\Notifications\Notification::make()
                ->title('Catatan revisi ditandai sebagai dibaca')
                ->success()
                ->send();
        }
    }

    public function markAllAsRead()
    {
        $user = Auth::user();
        $revisions = $this->activeRevisions;

        if ($revisions->isNotEmpty()) {
            foreach ($revisions as $revisi) {
                $hasReply = $revisi->balasanRevisiProgramKerja()
                    ->where('created_by', $user->id)
                    ->exists();

                if (!$hasReply) {
                    $revisi->balasanRevisiProgramKerja()->create([
                        'catatan' => 'Catatan revisi telah dibaca.',
                        'created_by' => $user->id,
                        'status' => 0,
                    ]);
                }
            }

            \Filament\Notifications\Notification::make()
                ->title('Semua catatan revisi ditandai sebagai dibaca')
                ->success()
                ->send();

            return redirect(request()->header('Referer'));
        }
    }

    public function render()
    {
        return view('livewire.program-kerja.revisi-program-kerja-notification');
    }
}

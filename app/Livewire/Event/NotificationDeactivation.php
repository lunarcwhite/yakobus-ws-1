<?php

namespace App\Livewire\Event;

use App\Enums\StatusActiveEvent;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Filament\Pages\Event\NonaktifEvent;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationDeactivation extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        return $user->hasRole(['KEPALA_UNIT', 'PIC', 'PIC_EVENT']);
    }

    public function render()
    {
        return view('livewire.event.notification-deactivation');
    }

    /**
     * Get pending deactivation requests for KEPALA_UNIT
     */
    public function getPendingRequestsProperty()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('KEPALA_UNIT')) {
            return collect();
        }

        return TanggalPelaksanaanKegiatan::where('is_active', StatusActiveEvent::NEED_APPROVAL)
            ->with(['programKerja.organization', 'employee', 'catatanNonaktifEvents'])
            ->whereHas('programKerja', function ($q) use ($user) {
                $q->whereIn('id_organization', $user->organizationIds());
            })
            ->get();
    }

    /**
     * Get recent deactivation results for PIC or PIC_EVENT (last 7 days)
     */
    public function getDeactivationResultsProperty()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['PIC', 'PIC_EVENT'])) {
            return collect();
        }

        $query = TanggalPelaksanaanKegiatan::query()
            ->where(function ($q) {
                // Approved deactivations in last 7 days
                $q->where('is_active', StatusActiveEvent::NON_ACTIVE)
                  ->where('updated_at', '>=', now()->subDays(7));
            })
            ->orWhere(function ($q) {
                // Rejected deactivations in last 7 days
                $q->where('is_active', StatusActiveEvent::ACTIVE)
                  ->where('updated_at', '>=', now()->subDays(7))
                  ->whereHas('catatanNonaktifEvents', function ($cc) {
                      $cc->whereHas('balasanCatatanNonaktifEvent');
                  });
            })
            ->with(['programKerja.organization', 'employee', 'catatanNonaktifEvents.balasanCatatanNonaktifEvent']);

        return QueryUtils::applyAccessControl($query, 'programKerja', false, true)->get();
    }

    /**
     * Redirect to the NonaktifEvent page.
     */
    public function lihat()
    {
        return redirect()->to(NonaktifEvent::getUrl());
    }
}

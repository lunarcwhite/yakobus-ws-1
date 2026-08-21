<?php

namespace App\Livewire\Penjadwalan;

use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ActivityApprovalNotification extends Component
{
    public function getApprovalsProperty()
    {
        $user = Auth::user();

        if (! $user || ! $user->organizationId()) {
            return collect();
        }

        return PenjadwalanAktivitasApproval::query()
            ->whereHas('activity')
            ->with(['activity.organisasi', 'activity.kategori_relation', 'activity.unit'])
            ->where('status', 'pending')
            ->where('unit_id', $user->organizationId())
            ->latest()
            ->get();
    }

    public function approve($approvalId)
    {
        $approval = PenjadwalanAktivitasApproval::find($approvalId);

        if ($approval) {
            $approval->update([
                'status' => 'approved'
            ]);

            PenjadwalanAktivitasUnit::create([
                'activity_id' => $approval->activity_id,
                'unit_id' => $approval->unit_id,
            ]);

            Notification::make()
                ->title('Kegiatan Disetujui')
                ->success()
                ->send();

            // refresh page
            $this->js('window.location.reload()');
        }
    }

    public function reject($approvalId)
    {
        $approval = PenjadwalanAktivitasApproval::find($approvalId);

        if ($approval) {
            $approval->update(['status' => 'rejected']);

            Notification::make()
                ->title('Kegiatan Ditolak')
                ->danger()
                ->send();

            $this->js('window.location.reload()');
        }
    }

    public function render()
    {

        return view('livewire.penjadwalan.activity-approval-notification');
    }
}

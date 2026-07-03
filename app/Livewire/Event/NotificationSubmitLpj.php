<?php

namespace App\Livewire\Event;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;

class NotificationSubmitLpj extends Component
{
    public $neccesarryRoleCheck = false;

    public function mount()
    {
        $this->neccesarryRoleCheck = $this->checkUserRole();
    }

    private function checkUserRole()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['PIC', 'PIC_EVENT'])) {
            return false;
        }
        return true;
    }

    public function render()
    {
        return view('livewire.event.notification-submit-lpj');
    }

    public function getRemainingDays(TanggalFrekuensiPelaksanaanProject $record): array
    {
        if (!$record->tanggal_selesai) {
            return ['text' => '-', 'color' => '#6b7280'];
        }
        $tanggalSelesai = \Illuminate\Support\Carbon::parse($record->tanggal_selesai)->endOfDay();
        $deadline = $tanggalSelesai->copy()->addDays(30);
        $now = now();

        if ($now->isAfter($deadline)) {
            $diff = $deadline->diffInDays($now);
            return [
                'text' => "Batas waktu submit terlewat {$diff} hari",
                'color' => '#ef4444' // Red
            ];
        }

        $diff = $now->diffInDays($deadline);
        if ($diff <= 5) {
            return [
                'text' => "Sisa {$diff} hari untuk submit LPJ",
                'color' => '#d97706' // Amber
            ];
        }

        return [
            'text' => "Sisa {$diff} hari untuk submit LPJ",
            'color' => '#3b82f6' // Blue
        ];
    }

    public function getProposalSubmitLpjProperty()
    {
        $user = Auth::user();
        if (!$user || !$user->employee) {
            return collect();
        }
        $employeeId = $user->employee->id;

        return TanggalFrekuensiPelaksanaanProject::query()
            ->whereNotNull('pelaksanaan_submitted_at')
            ->where(function ($q) {
                $q->whereNull('lpj_submitted_at')
                  ->orWhereHas('approvalLpj', function ($sq) {
                      $sq->whereIn('status_approved', \App\Enums\StatusApprovalProposal::rejected());
                  });
            })
            ->where(function ($q) use ($employeeId) {
                $q->where('id_employee', $employeeId)
                  ->orWhereHas('tanggalPelaksanaanKegiatan', function ($sq) use ($employeeId) {
                      $sq->where('id_employee', $employeeId);
                  });
            })
            ->with(['tanggalPelaksanaanKegiatan.programKerja'])
            ->get();
    }

    public function lihat(int $recordId)
    {
        return redirect()->to(
            TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $recordId])
        );
    }
}

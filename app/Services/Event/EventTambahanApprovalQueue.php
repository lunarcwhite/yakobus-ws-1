<?php

namespace App\Services\Event;

use App\Enums\StatusApproval;
use App\Enums\StatusPengajuanEventTambahan as Status;
use App\Models\PengajuanEventTambahan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class EventTambahanApprovalQueue
{
    public function query(User $user): Builder
    {
        $query = PengajuanEventTambahan::query()->whereHas('programKerja', fn (Builder $project) => $project
            ->whereNull('deleted_at')->where('status_approval', StatusApproval::DIAPPROVE_PLH));
        if (session()->has('simulated_org_id')) {
            $query->whereHas('programKerja', fn (Builder $project) => $project->where('id_organization', (int) session('simulated_org_id')));
        }

        return $query->where(function (Builder $pending) use ($user) {
            $pending->whereRaw('1 = 0');
            if ($user->hasRole('KEPALA_UNIT')) {
                $pending->orWhere(fn (Builder $unit) => $unit->where('status', Status::MENUNGGU_KEPALA_UNIT)
                    ->whereHas('programKerja', fn (Builder $project) => $project->whereIn('id_organization', $user->organizationIds())));
            }
            if ($user->hasRole('PLH')) {
                $pending->orWhere('status', Status::MENUNGGU_ED);
            }
        });
    }
}

<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Models\ProgramKerja;
use App\Models\TujuanStrategis;
use Filament\Actions\Action;
use Illuminate\Support\HtmlString;
use Livewire\Component;

class CekRenstraAction
{
    public static function make($user = null): Action
    {
        if (!$user) {
            $user = auth()->user();
        }
        return Action::make('cekRenstra')
            ->label('Cek strategic objectives') // Label saya ubah jadi warning agar user ngeh
            ->icon('heroicon-o-exclamation-triangle')
            ->color('warning') // Warna merah agar mencolok karena ini warning
            ->visible(function () use ($user) {
                if ($user->hasRole(['PLH'])) {
                    return ProgramKerja::where('status_approval', StatusApproval::DIAJUKAN_KE_PLH)->exists();
                }

                return ProgramKerja::whereIn('id_organization', $user->organizationIds())
                    ->where('status_approval', StatusApproval::DIAJUKAN)
                    ->exists();
            })
            ->modalHeading('Status Project Strategic Objectives')
            ->modalSubmitAction(false)
            ->modalContent(function (Component $livewire) use ($user) {

                if ($user->hasRole(['PLH'])) {
                    $statusApprovalCheck = StatusApproval::DIAJUKAN_KE_PLH;
                    $orgId = $livewire->tableFilters['id_organization']['value'] ?? null;
                } else {
                    $statusApprovalCheck = StatusApproval::DIAJUKAN;
                    $orgId = $user->organizationId();
                }

                if (! $orgId) {
                    $missingRenstra = TujuanStrategis::whereDoesntHave('programKerja', function ($query) use ($statusApprovalCheck) {
                        $query
                            ->where('status_approval', $statusApprovalCheck);
                    })->pluck('tujuan_strategis');
                } else {
                    $missingRenstra = TujuanStrategis::whereDoesntHave('programKerja', function ($query) use ($orgId, $statusApprovalCheck) {
                        $query->where('id_organization', $orgId)
                            ->where('status_approval', $statusApprovalCheck);
                    })->pluck('tujuan_strategis');
                }

                $html = "<div style='background-color: #fff7ed; border: 1px solid #ffedd5; border-radius: 6px; padding: 10px;'>
                                    <p style='color: #c2410c; font-weight: bold; margin-bottom: 5px;'>Strategic objectives yang tidak memiliki project:</p>
                                    <ul style='list-style-type: disc; padding-left: 20px; color: #431407; font-size: 0.9rem;'>";
                foreach ($missingRenstra as $item) {
                    $html .= "<li style='margin-bottom: 4px;'>{$item}</li>";
                }
                $html .= '</ul></div>';

                return new HtmlString($html);
            });
    }
}

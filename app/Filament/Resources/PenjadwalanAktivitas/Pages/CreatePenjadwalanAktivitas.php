<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class CreatePenjadwalanAktivitas extends CreateRecord
{
    protected static string $resource = PenjadwalanAktivitasResource::class;

    public bool $ignoreConflicts = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public function getHeading(): string|Htmlable
    {
        return 'Tambah Kegiatan';
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalDescription(fn (array $arguments) => new HtmlString($arguments['message'] ?? ''))
            ->modalSubmitActionLabel('Tetap Buat (Abaikan Konflik)')
            ->color('warning')
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->create();
            });
    }

    protected function beforeCreate(): void
    {
        if ($this->ignoreConflicts) {
            return;
        }

        $data = $this->data;
        $organizationId = Auth::user()->id_organization;
        $startDate = $data['tanggal_mulai'] ?? null;
        $endDate = $data['tanggal_selesai'] ?? null;

        if (! $startDate || ! $endDate) {
            return;
        }

        $readableMin = Carbon::parse($startDate)->translatedFormat('d F Y');
        $readableMax = Carbon::parse($endDate)->translatedFormat('d F Y');

        // STYLES & HELPER
        $boxStyle = 'background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px; margin-top: 10px;';
        $titleStyle = 'font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;';
        $listStyle = 'list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;';
        $dateStyle = 'font-size: 0.85em; color: #9CA3AF; margin-left: 6px; font-weight: normal;';

        $formatDate = function ($start, $end) {
            if (! $start) {
                return '';
            }
            $s = Carbon::parse($start)->translatedFormat('d M');
            $e = $end ? Carbon::parse($end)->translatedFormat('d M Y') : '';

            return "{$s} - {$e}";
        };

        // --- CHECK CONFLICTS ---
        $conflictingActivities = PenjadwalanAktivitas::query()
            ->whereIn('kategori', ['cat-1', 'cat-2'])
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('tanggal_mulai', [$startDate, $endDate])
                    ->orWhereBetween('tanggal_selesai', [$startDate, $endDate])
                    ->orWhere(function ($sub) use ($startDate, $endDate) {
                        $sub->where('tanggal_mulai', '<=', $startDate)
                            ->where('tanggal_selesai', '>=', $endDate);
                    });
            })
            ->where(function (Builder $query) use ($organizationId) {
                $query->where('created_by', $organizationId)
                    ->orWhereHas('approvals', function ($q) use ($organizationId) {
                        $q->where('unit_id', $organizationId)->where('status', 'approved');
                    });
            })
            // Fetch Dates
            ->get(['nama', 'tanggal_mulai', 'tanggal_selesai']);

        if ($conflictingActivities->isNotEmpty()) {

            $items = $conflictingActivities->map(function ($item) use ($dateStyle, $formatDate) {
                $dateString = $formatDate($item->tanggal_mulai, $item->tanggal_selesai);

                return "<li>
                            <span>{$item->nama}</span><span style='{$dateStyle}'>({$dateString})</span>
                        </li>";
            })->implode('');

            $htmlMessage = "
                <p>Terdapat aktivitas lain yang melibatkan unit anda dengan prioritas lebih tinggi pada rentang tanggal <strong>$readableMin</strong> s/d <strong>$readableMax</strong>:</p>
                <div style='{$boxStyle}'>
                    <ul style='{$listStyle}'>$items</ul>
                </div>
            ";

            $this->mountAction('openConflictConfirmation', [
                'message' => $htmlMessage,
            ]);

            $this->halt();
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {

        $data['created_by'] = Auth::user()->id_organization;

        // Ensure id_program_kerja is explicitly null (optional, depending on DB default)
        $data['id_program_kerja'] = null;

        return $data;
    }

    protected function afterCreate(): void
    {

        $attachedUnits = $this->record->organisasi;
        $currentUserOrgId = Auth::user()->id_organization;

        foreach ($attachedUnits as $unit) {

            $status = ($unit->id == $currentUserOrgId) ? 'approved' : 'pending';

            PenjadwalanAktivitasApproval::create([
                'activity_id' => $this->record->id,
                'unit_id' => $unit->id,
                'status' => $status,
            ]);

            if ($status == 'approved') {
                PenjadwalanAktivitasUnit::create([
                    'activity_id' => $this->record->id,
                    'unit_id' => $unit->id,
                ]);
            }
        }
    }
}

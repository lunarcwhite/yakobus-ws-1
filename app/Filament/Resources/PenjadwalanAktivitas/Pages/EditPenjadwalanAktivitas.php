<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class EditPenjadwalanAktivitas extends EditRecord
{
    protected static string $resource = PenjadwalanAktivitasResource::class;

    public bool $ignoreConflicts = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalDescription(fn (array $arguments) => new HtmlString($arguments['message'] ?? ''))
            ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
            ->color('warning')
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->save();
            });
    }

    protected function beforeSave(): void
    {
        if ($this->ignoreConflicts) {
            return;
        }

        $data = $this->data;
        $organizationId = \Illuminate\Support\Facades\Auth::user()->id_organization;

        // 1. Grab Date AND Time
        $tglMulai = $data['tanggal_mulai'] ?? null;
        $jamMulai = $data['jam_mulai'] ?? '00:00:00';

        $tglSelesai = $data['tanggal_selesai'] ?? null;
        $jamSelesai = $data['jam_selesai'] ?? '23:59:59';

        if (! $tglMulai || ! $tglSelesai) {
            return;
        }

        // 2. Combine
        $minDate = \Carbon\Carbon::parse("$tglMulai $jamMulai");
        $maxDate = \Carbon\Carbon::parse("$tglSelesai $jamSelesai");

        $readableMin = $minDate->translatedFormat('d F Y H:i');
        $readableMax = $maxDate->translatedFormat('d F Y H:i');

        // STYLES & HELPER
        $boxStyle = 'background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px; margin-top: 10px;';
        $titleStyle = 'font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;';
        $listStyle = 'list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;';
        $dateStyle = 'font-size: 0.85em; color: #9CA3AF; margin-left: 6px; font-weight: normal;';

        $formatDate = function ($start, $end) {
            $s = \Carbon\Carbon::parse($start)->translatedFormat('d M H:i');
            $e = \Carbon\Carbon::parse($end)->translatedFormat('d M Y H:i');

            return "{$s} - {$e}";
        };

        // --- CHECK CONFLICTS ---
        $conflictingActivities = PenjadwalanAktivitas::query()
            ->whereIn('kategori', ['cat-1', 'cat-2'])
            ->where('id', '!=', $this->record->id) // Exclude current record
            // Combine DB columns vs Combined Input
            ->where(function ($query) use ($minDate, $maxDate) {
                $query->whereRaw('TIMESTAMP(tanggal_mulai, jam_mulai) < ?', [$maxDate])
                    ->whereRaw('TIMESTAMP(tanggal_selesai, jam_selesai) > ?', [$minDate]);
            })
            ->where(function (Builder $query) use ($organizationId) {
                $query->where('created_by', $organizationId)
                    ->orWhereHas('approvals', function ($q) use ($organizationId) {
                        $q->where('unit_id', $organizationId)->where('status', 'approved');
                    });
            })
            ->get(['nama', 'tanggal_mulai', 'jam_mulai', 'tanggal_selesai', 'jam_selesai']);

        if ($conflictingActivities->isNotEmpty()) {

            $items = $conflictingActivities->map(function ($item) use ($dateStyle, $formatDate) {

                // FIX: Parse the string to Carbon first
                $tglMulai = \Carbon\Carbon::parse($item->tanggal_mulai)->format('Y-m-d');
                $tglSelesai = \Carbon\Carbon::parse($item->tanggal_selesai)->format('Y-m-d');

                // Combine Date + Time
                $start = $tglMulai.' '.$item->jam_mulai;
                $end = $tglSelesai.' '.$item->jam_selesai;

                $dateString = $formatDate($start, $end);

                return "<li>
                    <span>{$item->nama}</span><span style='{$dateStyle}'>{$dateString}</span>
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

    protected function afterSave(): void
    {

        $attachedUnits = $this->record->organisasi;

        foreach ($attachedUnits as $unit) {

            PenjadwalanAktivitasApproval::firstOrCreate(
                [
                    'activity_id' => $this->record->id,
                    'unit_id' => $unit->id,
                ],
                [
                    'status' => 'pending', // Default status for new additions
                ]
            );
        }

        PenjadwalanAktivitasApproval::where('activity_id', $this->record->id)
            ->whereNotIn('unit_id', $attachedUnits->pluck('id'))
            ->delete();

    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('programKerjaSee')
                ->icon('heroicon-m-link')
                ->label('Lihat Program Kerja')
                ->visible(function (PenjadwalanAktivitas $record) {
                    return $record->id_program_kerja != null;
                })
                ->url(fn (PenjadwalanAktivitas $record): string => route('filament.admin.resources.program-kerjas.view', ['record' => $record->id_program_kerja])),
            DeleteAction::make(),
        ];
    }
}

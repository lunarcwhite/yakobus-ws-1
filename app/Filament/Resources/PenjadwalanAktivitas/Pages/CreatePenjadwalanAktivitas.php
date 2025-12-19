<?php

namespace App\Filament\Resources\PenjadwalanAktivitas\Pages;

use App\Filament\Resources\PenjadwalanAktivitas\PenjadwalanAktivitasResource;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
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
        $organizationId = \Illuminate\Support\Facades\Auth::user()->id_organization;

        // 1. Grab Date AND Time from the form data
        $tglMulai = $data['tanggal_mulai'] ?? null;
        $jamMulai = $data['jam_mulai'] ?? '00:00:00'; // Default if empty

        $tglSelesai = $data['tanggal_selesai'] ?? null;
        $jamSelesai = $data['jam_selesai'] ?? '23:59:59'; // Default if empty

        if (! $tglMulai || ! $tglSelesai) {
            return;
        }

        // 2. Combine them into Carbon objects for accuracy
        $minDate = \Carbon\Carbon::parse("$tglMulai $jamMulai");
        $maxDate = \Carbon\Carbon::parse("$tglSelesai $jamSelesai");

        $readableMin = $minDate->translatedFormat('d F Y H:i');
        $readableMax = $maxDate->translatedFormat('d F Y H:i');

        // STYLES
        $boxStyle = 'background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px; margin-top: 10px;';
        $titleStyle = 'font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;';
        $listStyle = 'list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;';
        $dateStyle = 'font-size: 0.85em; color: #9CA3AF; margin-left: 6px; font-weight: normal;';

        $formatDate = function ($start, $end) {
            $s = Carbon::parse($start)->translatedFormat('d M H:i');
            $e = Carbon::parse($end)->translatedFormat('d M Y H:i');

            return "{$s} - {$e}";
        };

        $formatDateOnly = function ($start, $end) {
            $s = Carbon::parse($start);
            $e = Carbon::parse($end);

            // If same date → show one formatted date
            if ($s->isSameDay($e)) {
                return $s->translatedFormat('d M Y');
            }

            // If different → show range
            $startFormatted = $s->translatedFormat('d M');
            $endFormatted = $e->translatedFormat('d M Y');

            return "{$startFormatted} - {$endFormatted}";
        };
        $conflictHTML = '';

        // --- CHECK 1: Foundation Days (High Priority) ---
        $conflictingFoundations = PenjadwalanHariPondasi::query()
            ->where('start_date', '<', $maxDate)
            ->where('end_date', '>', $minDate)
            ->get();

        if ($conflictingFoundations->isNotEmpty()) {
            $items = $conflictingFoundations->map(function ($item) use ($dateStyle, $formatDateOnly) {
                $dateString = $formatDateOnly($item->start_date, $item->end_date);

                return "<li style='white-space: nowrap;'>
                <span>{$item->name}</span>
                <span style='{$dateStyle}'>{$dateString}</span>
            </li>";
            })->implode('');

            $conflictHTML .= "
        <div style='{$boxStyle}'>
            <span style='{$titleStyle}'>Tanggal Penting Yayasan:</span>
            <ul style='{$listStyle}'>$items</ul>
        </div>";
        }

        // --- CHECK 2: Existing Activity Conflicts (Same Logic as before) ---
        $conflictingActivities = PenjadwalanAktivitas::query()
            ->whereIn('kategori', ['cat-1', 'cat-2'])
            ->where(function ($query) use ($minDate, $maxDate) {
                $query->whereRaw('TIMESTAMP(tanggal_mulai, jam_mulai) < ?', [$maxDate])
                    ->whereRaw('TIMESTAMP(tanggal_selesai, jam_selesai) > ?', [$minDate]);
            })
            ->where(function ($query) use ($organizationId) {
                $query->where('created_by', $organizationId)
                    ->orWhereHas('approvals', function ($q) use ($organizationId) {
                        $q->where('unit_id', $organizationId)->where('status', 'approved');
                    });
            })
            ->get(['nama', 'tanggal_mulai', 'jam_mulai', 'tanggal_selesai', 'jam_selesai']);

        if ($conflictingActivities->isNotEmpty()) {
            $items = $conflictingActivities->map(function ($item) use ($dateStyle, $formatDate) {
                $tglMulai = Carbon::parse($item->tanggal_mulai)->format('Y-m-d');
                $tglSelesai = Carbon::parse($item->tanggal_selesai)->format('Y-m-d');
                $start = $tglMulai.' '.$item->jam_mulai;
                $end = $tglSelesai.' '.$item->jam_selesai;

                $dateString = $formatDate($start, $end);

                return "<li>
                <span>{$item->nama}</span><span style='{$dateStyle}'>{$dateString}</span>
            </li>";
            })->implode('');

            $conflictHTML .= "
        <div style='{$boxStyle}'>
            <span style='{$titleStyle}'>Aktivitas Lain (Unit/Approved):</span>
            <ul style='{$listStyle}'>$items</ul>
        </div>";
        }

        $conflictingHolidays = PenjadwalanHariLibur::query()
            ->where('start_date', '<=', $maxDate->format('Y-m-d'))
            ->where('end_date', '>=', $minDate->format('Y-m-d'))
            ->get();

        if ($conflictingHolidays->isNotEmpty()) {
            $items = $conflictingHolidays->map(function ($item) use ($dateStyle, $formatDateOnly) {
                $dateString = $formatDateOnly($item->start_date, $item->end_date);

                return "<li style='white-space: nowrap;'>
                    <span>{$item->name}</span>
                    <span style='{$dateStyle}'>{$dateString}</span>
                </li>";
            })->implode('');

            $conflictHTML .= "
        <div style='{$boxStyle}'>
            <span style='{$titleStyle}'>Hari Libur / Cuti Bersama:</span>
            <ul style='{$listStyle}'>$items</ul>
        </div>";
        }

        // --- FINAL ASSEMBLY ---
        if (! empty($conflictHTML)) {
            // Generic header to cover both Foundation (Global) and Unit conflicts
            $header = "<p class='mb-4'>Pada rentang tanggal <strong>$readableMin</strong> s/d <strong>$readableMax</strong> terdapat bentrok jadwal:</p>";

            $this->mountAction('openConflictConfirmation', [
                'message' => $header.$conflictHTML,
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

<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AktivitasOrganisasi;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\ProgramKerja;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class CreateProgramKerja extends CreateRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Buat Desain Program Kerja';

    public $ignoreConflicts = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        // Use user's organization if available
        if ($user && $user->id_organization) {
            $data['id_organization'] = $user->id_organization;
        } else {
            // Fallback: find the SUPER_ADMIN organization, or pick a random one if not found
            $data['id_organization'] = Organization::where('nama_organization', 'SUPER_ADMIN')->value('id')
                ?? Organization::inRandomOrder()->value('id');
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function beforeCreate(): void
    {

        if ($this->ignoreConflicts) {
            return;
        }

        $data = $this->data;
        $organizationId = auth()->user()->id_organization;
        $activities = $data['tanggal_pelaksanaan_kegiatan'] ?? [];

        if (empty($activities)) {
            return;
        }

        $startDates = array_column($activities, 'tanggal_mulai_kegiatan');
        $endDates = array_column($activities, 'tanggal_selesai_kegiatan');

        if (empty($startDates) || empty($endDates)) {
            return;
        }

        $minDate = min($startDates);
        $maxDate = max($endDates);

        $readableMin = Carbon::parse($minDate)->translatedFormat('d F Y');
        $readableMax = Carbon::parse($maxDate)->translatedFormat('d F Y');

        $conflictHTML = '';

        $boxStyle = 'background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px; margin-top: 10px;';
        $titleStyle = 'font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;';
        $listStyle = 'list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;';
        $dateStyle = 'font-size: 0.85em; color: #9CA3AF; margin-left: 6px; margin-bottom: 4px;';

        $formatDate = function ($start, $end) {
            $s = Carbon::parse($start)->translatedFormat('d M');
            $e = Carbon::parse($end)->translatedFormat('d M Y');

            // If same year, you might want to hide year on start, etc.
            // For now, simple format: "01 Jan - 03 Jan 2025"
            return "{$s} - {$e}";
        };

        // --- CHECK 1: Program Kerja Conflicts (Owned OR Invited) ---
        $conflictingPrograms = ProgramKerja::query()
            // DATE OVERLAP
            ->whereHas('tanggalPelaksanaanKegiatan', function ($query) use ($minDate, $maxDate) {
                $query->where(function ($q) use ($minDate, $maxDate) {
                    $q->whereBetween('tanggal_mulai_kegiatan', [$minDate, $maxDate])
                        ->orWhereBetween('tanggal_selesai_kegiatan', [$minDate, $maxDate])
                        ->orWhere(function ($sub) use ($minDate, $maxDate) {
                            $sub->where('tanggal_mulai_kegiatan', '<=', $minDate)
                                ->where('tanggal_selesai_kegiatan', '>=', $maxDate);
                        });
                });
            })
            // OWNERSHIP / INVITE CHECK
            ->where(function (Builder $query) use ($organizationId) {
                $query->where('id_organization', $organizationId) // Owned
                    ->orWhereHas('programOrganization', function ($q) use ($organizationId) {
                        $q->where('id_organization', $organizationId); // Invited to Program
                    });
            })
            ->get(['nama_program_kerja', 'tanggal_mulai_rentang_program', 'tanggal_selesai_rentang_program']);

        if ($conflictingPrograms->isNotEmpty()) {

            $items = $conflictingPrograms->map(function ($item) use ($dateStyle, $formatDate) {
                $dateString = $formatDate($item->tanggal_mulai_rentang_program, $item->tanggal_selesai_rentang_program);

                return "<li style='white-space: nowrap;'>
                            <span>{$item->nama_program_kerja}</span>
                            <span style='{$dateStyle}'>{$dateString}</span>
                        </li>";
            })->implode('');

            $conflictHTML .= "
                <div style='{$boxStyle}'>
                    <span style='{$titleStyle}'>Program Kerja:</span>
                    <ul style='{$listStyle}'>$items</ul>
                </div>";
        }

        // --- CHECK 2: Activity Conflicts (Pembelajaran Efektif - cat-1) ---
        $conflictingActivities = PenjadwalanAktivitas::where('kategori', 'cat-1')
            // DATE OVERLAP
            ->where(function ($query) use ($minDate, $maxDate) {
                $query->whereBetween('tanggal_mulai', [$minDate, $maxDate])
                    ->orWhereBetween('tanggal_selesai', [$minDate, $maxDate])
                    ->orWhere(function ($sub) use ($minDate, $maxDate) {
                        $sub->where('tanggal_mulai', '<=', $minDate)
                            ->where('tanggal_selesai', '>=', $maxDate);
                    });
            })
            ->where(function (Builder $query) use ($organizationId) {
                $query->where('created_by', $organizationId)
                    ->orWhereHas('approvals', function ($q) use ($organizationId) {
                        $q->where('unit_id', $organizationId)->where('status', 'approved');
                    });
            })
            ->get(['nama', 'tanggal_mulai', 'tanggal_selesai']);

        if ($conflictingActivities->isNotEmpty()) {

            $items = $conflictingActivities->map(function ($item) use ($dateStyle, $formatDate) {
                $dateString = $formatDate($item->tanggal_mulai, $item->tanggal_selesai);

                return "<li>
                            <span>{$item->nama}</span>
                            <span style='{$dateStyle}'>{$dateString}</span>
                        </li>";
            })->implode('');

            $conflictHTML .= "
                <div style='{$boxStyle}'>
                    <span style='{$titleStyle}'>Pembelajaran Efektif:</span>
                    <ul style='{$listStyle}'>$items</ul>
                </div>";
        }

        // --- FINAL ASSEMBLY ---
        if (! empty($conflictHTML)) {
            $header = "<p class='mb-4'>Pada rentang tanggal <strong>$readableMin</strong> s/d <strong>$readableMax</strong> terdapat bentrok jadwal:</p>";

            $this->mountAction('openConflictConfirmation', [
                'message' => $header.$conflictHTML,
            ]);

            $this->halt();
        }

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
                $this->create(); // Re-run the creation process
            });
    }

    protected function afterCreate(): void
    {
        $data = $this->data;

        if (! empty($data['aktor']) && is_array($data['aktor'])) {

            foreach ($data['aktor'] as $item) {

                if (isset($item['is_locked2']) && $item['is_locked2']) {

                    $employeeId = $item['id_employee'] ?? null;

                    if ($employeeId) {
                        $this->createUserForEmployee($employeeId);
                    }
                }
            }
        }

        $dates = $this->record->tanggalPelaksanaanKegiatan;

        if ($dates->isNotEmpty()) {

            $tanggalMulai = $dates->min('tanggal_mulai_kegiatan');

            $tanggalSelesai = $dates->max('tanggal_selesai_kegiatan');

            $userUnit = auth()->user()->id_organization;

            $pj_activity = PenjadwalanAktivitas::create([
                'nama' => $this->record->nama_program_kerja,
                'kategori' => 'cat-2',
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'created_by' => $userUnit,
                'id_program_kerja' => $this->record->id,
            ]);

            $involvedUnitIds = $this->record->programOrganization()->pluck('organization.id')->toArray();

            foreach ($involvedUnitIds as $unitId) {
                // Safety check to ensure we don't insert if ID is null
                if (! $unitId) {
                    continue;
                }

                $status = ($unitId == $userUnit) ? 'approved' : 'pending';

                AktivitasOrganisasi::create([
                    'id_aktivitas' => $pj_activity->id,
                    'id_organization' => $unitId,
                ]);

                PenjadwalanAktivitasApproval::create([
                    'activity_id' => $pj_activity->id,
                    'unit_id' => $unitId,
                    'status' => $status,
                ]);
            }

            Notification::make()
                ->success()
                ->title('Penjadwalan Aktivitas Dibuat')
                ->body('Jadwal otomatis ditambahkan ke kalender aktivitas.')
                ->send();
        }

    }

    protected function createUserForEmployee($employeeId)
    {
        $employee = Employee::find($employeeId);

        if ($employee && ! $employee->user_id) {

            $cleanName = Str::lower($employee->nama);
            $email = str_replace(' ', '_', $cleanName).'@mail.com';

            $existingUser = User::where('email', $email)->first();

            if (! $existingUser) {

                $user = User::create([
                    'name' => $employee->nama,
                    'email' => $email,
                    'password' => Hash::make('12345678'),

                ]);

                $user->assignRole('PIC');

                $employee->update([
                    'user_id' => $user->id,
                ]);
            } else {

                $employee->update([
                    'user_id' => $existingUser->id,
                ]);
            }
        }
    }
}

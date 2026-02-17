<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AktivitasKunci;
use App\Models\AktivitasOrganisasi;
use App\Models\Employee;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class EditProgramKerja extends EditRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Ubah Desain Project';

    public $ignoreConflicts = false;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Ambil data relasi saat ini
        $faseProgramKerjas = $this->record->faseProgramKerja()->with('aktivitasKunci')->get();

        foreach ($faseProgramKerjas as $faseProgram) {
            // Mapping kembali ke key form 'aktivitas_fase_X'
            $key = 'aktivitas_fase_' . $faseProgram->id_fase_aktifitas;

            foreach ($faseProgram->aktivitasKunci as $aktivitas) {
                $data[$key][] = [
                    'id' => $aktivitas->id,
                    'aktivitas_kunci' => $aktivitas->aktivitas_kunci,
                    'output_kunci' => $aktivitas->output_kunci,
                    'id_fase_aktifitas' => $faseProgram->id_fase_aktifitas,
                ];
            }
        }

        return $data;
    }

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalDescription(fn(array $arguments) => new HtmlString($arguments['message'] ?? ''))
            ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
            ->color('warning')
            ->action(function () {
                $this->ignoreConflicts = true;
                $this->save();
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->action(function ($record, DeleteAction $action) {
                    try {
                        $record->delete();

                        $action->success();
                    } catch (QueryException $exception) {
                        if ($exception->getCode() === '23000') {
                            Notification::make()
                                ->danger()
                                ->title('Gagal Menghapus')
                                ->body('Program Kerja ini tidak bisa dihapus karena masih memiliki data terkait.')
                                ->persistent()
                                ->send();

                            return;
                        }

                        throw $exception;
                    }
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {

        $record->update($data);

        $repeaterItems = $data['aktor'] ?? $this->data['aktor'] ?? [];

        if (! empty($repeaterItems) && is_array($repeaterItems)) {

            foreach ($repeaterItems as $item) {

                if (isset($item['is_locked2']) && $item['is_locked2']) {

                    $employeeId = $item['id_employee'] ?? null;

                    if ($employeeId) {
                        $this->ensureEmployeeHasUser($employeeId);
                    }
                }
            }
        }

        return $record;
    }

    protected function beforeSave(): void
    {
        if ($this->ignoreConflicts) {
            return;
        }

        $data = $this->data;
        $organizationId = auth()->user()->id_organization;
        $activities = $data['tanggal_pelaksanaan_kegiatan'] ?? [];
        $tglKegiatan = $data['tanggal_pelaksanaan_kegiatan'];
        foreach ($tglKegiatan as $item) {
            if ($item['tanggal_mulai_kegiatan'] == null) {
                Notification::make()
                    ->warning()
                    ->title('Tanggal pelaksanaan kegiatan belum diisi.')
                    ->persistent()
                    ->send();

                return;
            }
        }
        if (empty($activities)) {
            return;
        }

        // Parse strings to Carbon immediately
        $startDates = array_map(fn($a) => Carbon::parse($a['tanggal_mulai_kegiatan']), $activities);
        $endDates = array_map(fn($a) => Carbon::parse($a['tanggal_selesai_kegiatan']), $activities);

        if (empty($startDates) || empty($endDates)) {
            return;
        }

        $minDate = min($startDates); // Carbon object
        $maxDate = max($endDates);   // Carbon object

        // Formatting for the main warning message
        $readableMin = $minDate->translatedFormat('d F Y H:i');
        $readableMax = $maxDate->translatedFormat('d F Y H:i');

        $conflictHTML = '';

        // Styles
        $boxStyle = 'background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px; margin-top: 10px;';
        $titleStyle = 'font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;';
        $listStyle = 'list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;';
        $dateStyle = 'font-size: 0.85em; color: #9CA3AF; margin-left: 6px; margin-bottom: 4px; display: block;';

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

        // --- CHECK 1: Foundation Days (PenjadwalanHariPondasi) - HIGHEST PRIORITY ---
        // Logic: (DB_Start < Input_End) AND (DB_End > Input_Start)
        $conflictingFoundations = PenjadwalanHariPondasi::query()
            ->where('start_date', '<=', $maxDate)
            ->where('end_date', '>=', $minDate)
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

        // --- CHECK 2: Program Kerja Conflicts (Owned OR Invited) ---
        $conflictingPrograms = ProgramKerja::query()
            ->select('program_kerja.*')
            ->where('id', '!=', $this->record->id)

            // keeping so html aint gon broke
            ->addSelect([
                'real_start_date' => TanggalPelaksanaanKegiatan::selectRaw('min(tanggal_mulai_kegiatan)')
                    ->whereColumn('id_program_kerja', 'program_kerja.id'),
                'real_end_date' => TanggalPelaksanaanKegiatan::selectRaw('max(tanggal_selesai_kegiatan)')
                    ->whereColumn('id_program_kerja', 'program_kerja.id'),
            ])

            ->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($activities) {
                $q->where(function ($sub) use ($activities) {
                    foreach ($activities as $activity) {
                        $myStart = $activity['tanggal_mulai_kegiatan'];
                        $myEnd = $activity['tanggal_selesai_kegiatan'];
                        $sub->orWhere(function ($s) use ($myStart, $myEnd) {
                            $s->where('tanggal_mulai_kegiatan', '<=', $myEnd)
                                ->where('tanggal_selesai_kegiatan', '>=', $myStart);
                        });
                    }
                });
            })

            ->where(function ($query) use ($organizationId) {
                $query->where('id_organization', $organizationId)
                    ->orWhereHas('programOrganization', function ($q) use ($organizationId) {
                        $q->where('id_organization', $organizationId);
                    });
            })
            ->get();

        if ($conflictingPrograms->isNotEmpty()) {
            $items = $conflictingPrograms->map(function ($item) use ($dateStyle, $formatDate) {
                $dateString = $formatDate($item->real_start_date, $item->real_end_date);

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

        // --- CHECK 3: Activity Conflicts (Pembelajaran Efektif - cat-1) ---
        // $conflictingActivities = PenjadwalanAktivitas::where('kategori', 'cat-1')
        //     ->where(function ($query) use ($minDate, $maxDate) {
        //         $query->whereRaw('TIMESTAMP(tanggal_mulai, jam_mulai) < ?', [$maxDate])
        //             ->whereRaw('TIMESTAMP(tanggal_selesai, jam_selesai) > ?', [$minDate]);
        //     })
        //     ->where(function (Builder $query) use ($organizationId) {
        //         $query->where('created_by', $organizationId)
        //             ->orWhereHas('approvals', function ($q) use ($organizationId) {
        //                 $q->where('unit_id', $organizationId)->where('status', 'approved');
        //             });
        //     })
        //     ->get(['nama', 'tanggal_mulai', 'jam_mulai', 'tanggal_selesai', 'jam_selesai']);

        // if ($conflictingActivities->isNotEmpty()) {
        //     $items = $conflictingActivities->map(function ($item) use ($dateStyle, $formatDate) {
        //         $tglMulai = Carbon::parse($item->tanggal_mulai)->format('Y-m-d');
        //         $tglSelesai = Carbon::parse($item->tanggal_selesai)->format('Y-m-d');
        //         $start = $tglMulai.' '.$item->jam_mulai;
        //         $end = $tglSelesai.' '.$item->jam_selesai;
        //         $dateString = $formatDate($start, $end);

        //         return "<li>
        //         <span>{$item->nama}</span>
        //         <span style='{$dateStyle}'>{$dateString}</span>
        //     </li>";
        //     })->implode('');

        //     $conflictHTML .= "
        // <div style='{$boxStyle}'>
        //     <span style='{$titleStyle}'>Pembelajaran Efektif:</span>
        //     <ul style='{$listStyle}'>$items</ul>
        // </div>";
        // }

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
            $header = "<p class='mb-4'>Pada rentang tanggal <strong>$readableMin</strong> s/d <strong>$readableMax</strong> terdapat bentrok jadwal:</p>";

            $this->mountAction('openConflictConfirmation', [
                'message' => $header . $conflictHTML,
            ]);

            $this->halt();
        }
    }

    protected function afterSave()
    {

        $dates = $this->record->tanggalPelaksanaanKegiatan;
        if ($dates->isNotEmpty()) {

            // 1. Get Carbon objects
            $minCarbon = Carbon::parse($dates->min('tanggal_mulai_kegiatan'));
            $maxCarbon = Carbon::parse($dates->max('tanggal_selesai_kegiatan'));

            $pj_activity = PenjadwalanAktivitas::where('id_program_kerja', $this->record->id)->first();

            if ($pj_activity) {

                // 2. Update with Split Columns
                $pj_activity->update([
                    'nama' => $this->record->nama_program_kerja,

                    // Split Start
                    'tanggal_mulai' => $minCarbon->format('Y-m-d'),
                    'jam_mulai' => $minCarbon->format('H:i:s'),

                    // Split End
                    'tanggal_selesai' => $maxCarbon->format('Y-m-d'),
                    'jam_selesai' => $maxCarbon->format('H:i:s'),
                ]);

                $involvedUnitIds = $this->record->programOrganization()->pluck('organization.id')->toArray();

                $ownerUnitId = $this->record->id_organization;

                $targetUnitIds = array_unique(array_merge($involvedUnitIds, [$ownerUnitId]));

                AktivitasOrganisasi::where('id_aktivitas', $pj_activity->id)
                    ->whereNotIn('id_organization', $targetUnitIds)
                    ->delete();

                PenjadwalanAktivitasApproval::where('activity_id', $pj_activity->id)
                    ->whereNotIn('unit_id', $targetUnitIds)
                    ->delete();

                foreach ($targetUnitIds as $unitId) {
                    if (! $unitId) {
                        continue;
                    }

                    AktivitasOrganisasi::firstOrCreate([
                        'id_aktivitas' => $pj_activity->id,
                        'id_organization' => $unitId,
                    ]);

                    $existingApproval = PenjadwalanAktivitasApproval::where('activity_id', $pj_activity->id)
                        ->where('unit_id', $unitId)
                        ->first();

                    if (! $existingApproval) {
                        // If it's a NEW unit being added during Edit:
                        // If it's the Owner Unit -> Approved.
                        // If it's an invited Unit -> Pending.
                        PenjadwalanAktivitasApproval::create([
                            'activity_id' => $pj_activity->id,
                            'unit_id' => $unitId,
                            'status' => ($unitId == $ownerUnitId) ? 'approved' : 'pending',
                        ]);
                    }
                    // Note: If $existingApproval exists, we do NOTHING.
                    // We do not want to reset a status to 'pending' if they had already approved it.
                }
            }
        }

        $data = $this->data;
        $record = $this->record;

        $faseProgramId = $this->form->getRawState();

        $processedAktivitasIds = [];

        foreach ($faseProgramId as $key => $items) {

            if (str_starts_with($key, 'aktivitas_fase_')) {
                $faseId = str_replace('aktivitas_fase_', '', $key);

                if (is_array($items)) {

                    $faseProgram = $record->faseProgramKerja()->firstOrCreate([
                        'id_fase_aktifitas' => $faseId,
                    ]);

                    foreach ($items as $item) {

                        if (isset($item['id']) && filled($item['id'])) {

                            $existingActivity = AktivitasKunci::find($item['id']);

                            if ($existingActivity) {

                                $existingActivity->update([
                                    'aktivitas_kunci' => $item['aktivitas_kunci'],
                                    'output_kunci' => $item['output_kunci'],
                                ]);

                                $processedAktivitasIds[] = $existingActivity->id;
                            }
                        } else {

                            $newActivity = $faseProgram->aktivitasKunci()->create([
                                'aktivitas_kunci' => $item['aktivitas_kunci'],
                                'output_kunci' => $item['output_kunci'],
                                'id_fase_aktifitas' => $faseId,
                            ]);

                            $processedAktivitasIds[] = $newActivity->id;
                        }
                    }
                }
            }
        }

        $allExistingIdsInDb = AktivitasKunci::query()
            ->whereHas('faseProgramKerja', function ($query) use ($record) {
                $query->where('id_program_kerja', $record->id);
            })
            ->pluck('id')
            ->toArray();

        // Find IDs that are in the DB but were NOT submitted in the form
        $idsToDelete = array_diff($allExistingIdsInDb, $processedAktivitasIds);

        if (! empty($idsToDelete)) {
            AktivitasKunci::destroy($idsToDelete);
        }

        $record->faseProgramKerja->each(function ($fase) {
            if ($fase->aktivitasKunci()->count() === 0) {
                $fase->delete();
            }
        });

        if ($data['proker_pembinaan']) {
            // Jika checkbox = true → buat/update relasi
            $record->prokerPengembanganPembinaanHR()->updateOrCreate(
                [], // hasOne melalui foreign key id_program_kerja
                ['id_program_kerja' => $record->id]
            );
        } else {
            // Jika checkbox = false → hapus relasi jika ada
            $record->prokerPengembanganPembinaanHR()?->delete();
        }
    }

    // This is the same logic as Create, strictly creating/linking if missing
    protected function ensureEmployeeHasUser($employeeId)
    {
        $employee = Employee::find($employeeId);

        if ($employee && ! $employee->user_id) {

            $cleanName = Str::lower($employee->nama);
            $email = str_replace(' ', '_', $cleanName) . '@mail.com';

            $existingUser = User::where('email', $email)->first();

            if (! $existingUser) {

                $user = User::create([
                    'name' => $employee->nama,
                    'email' => $email,
                    'password' => Hash::make('12345678'),
                ]);

                $user->assignRole('PIC');

                $employee->update(['user_id' => $user->id]);
            } else {

                $employee->update(['user_id' => $existingUser->id]);

                if (! $existingUser->hasRole('PIC')) {
                    $existingUser->assignRole('PIC');
                }
            }
        }
    }

    protected function afterFill(): void
    {
        $this->data['proker_pembinaan'] =
            $this->record->prokerPengembanganPembinaanHR()->exists();
    }
}







// <?php

// namespace App\Filament\Resources\ProgramKerjas\Pages;

// use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
// use App\Models\AktivitasKunci;
// use App\Services\CreateUserForEmployee;
// use App\Services\SyncToCalendar;
// use Filament\Actions\Action;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\ViewAction;
// use Filament\Notifications\Notification;
// use Filament\Resources\Pages\EditRecord;
// use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\QueryException;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\HtmlString;

// class EditProgramKerja extends EditRecord
// {
//     protected static string $resource = ProgramKerjaResource::class;

//     protected static ?string $title = 'Ubah Desain Project';

//     public $ignoreConflicts = false;

//     protected function mutateFormDataBeforeFill(array $data): array
//     {
//         // Ambil data relasi saat ini untuk mengisi form repeater dinamis
//         $faseProgramKerjas = $this->record->faseProgramKerja()->with('aktivitasKunci')->get();

//         foreach ($faseProgramKerjas as $faseProgram) {
//             $key = 'aktivitas_fase_' . $faseProgram->id_fase_aktifitas;

//             foreach ($faseProgram->aktivitasKunci as $aktivitas) {
//                 $data[$key][] = [
//                     'id' => $aktivitas->id,
//                     'aktivitas_kunci' => $aktivitas->aktivitas_kunci,
//                     'output_kunci' => $aktivitas->output_kunci,
//                     'id_fase_aktifitas' => $faseProgram->id_fase_aktifitas,
//                 ];
//             }
//         }

//         return $data;
//     }

//     protected function afterFill(): void
//     {
//         // Inisialisasi status checkbox pembinaan
//         $this->data['proker_pembinaan'] = $this->record->prokerPengembanganPembinaanHR()->exists();
//     }

//     public function openConflictConfirmationAction(): Action
//     {
//         return Action::make('openConflictConfirmation')
//             ->requiresConfirmation()
//             ->modalHeading('Konflik Jadwal Terdeteksi')
//             ->modalDescription(fn(array $arguments) => new HtmlString($arguments['message'] ?? ''))
//             ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
//             ->color('warning')
//             ->action(function () {
//                 $this->ignoreConflicts = true;
//                 $this->save();
//             });
//     }

//     protected function beforeSave(): void
//     {
//         if ($this->ignoreConflicts) {
//             return;
//         }

//         $activities = $this->data['tanggal_pelaksanaan_kegiatan'] ?? [];

//         // Validasi input tanggal
//         foreach ($activities as $item) {
//             if (empty($item['tanggal_mulai_kegiatan']) || empty($item['tanggal_selesai_kegiatan'])) {
//                 Notification::make()->warning()->title('Tanggal mulai / selesai kegiatan belum diisi.')->send();
//                 // $this->halt();
//                 return;
//             }
//         }

//         $orgId = $this->data['id_organization'] ?? auth()->user()?->id_organization;

//         // Cek konflik jadwal via utils
//         $conflictMessage = $this->record?->getScheduleConflictAlert(
//             global: false,
//             asHtml: true
//         );

//         if ($conflictMessage) {
//             $this->mountAction('openConflictConfirmation', ['message' => $conflictMessage]);
//             $this->halt();
//         }
//     }

//     protected function handleRecordUpdate(Model $record, array $data): Model
//     {
//         $record->update($data);

//         $repeaterAktor = $data['aktor'] ?? $this->data['aktor'] ?? [];
//         if (! empty($repeaterAktor) && is_array($repeaterAktor)) {
//             foreach ($repeaterAktor as $item) {
//                 if (($item['is_locked2'] ?? false) && ($item['id_employee'] ?? null)) {
//                     app(CreateUserForEmployee::class)->execute($item['id_employee']);
//                 }
//             }
//         }

//         return $record;
//     }

//     protected function afterSave(): void
//     {
//         $record = $this->record;
//         $data = $this->data;
//         $faseState = $this->form->getRawState();
//         $processedAktivitasIds = [];

//         DB::transaction(function () {
//             $record = $this->record;
//             $data = $this->data;
//             $faseState = $this->form->getRawState();
//             $processedAktivitasIds = [];

//             // 1. Sinkronisasi Fase dan Aktivitas Kunci
//             foreach ($faseState as $key => $items) {
//                 if (str_starts_with($key, 'aktivitas_fase_') && is_array($items)) {
//                     $faseId = str_replace('aktivitas_fase_', '', $key);
//                     $faseProgram = $record->faseProgramKerja()
//                         ->firstOrCreate(['id_fase_aktifitas' => $faseId]);

//                     foreach ($items as $item) {
//                         if (! empty($item['id'])) {
//                             $activity = $faseProgram->aktivitasKunci()->updateOrCreate(
//                                 ['id' => $item['id']],
//                                 [
//                                     'aktivitas_kunci' => $item['aktivitas_kunci'],
//                                     'output_kunci' => $item['output_kunci'],
//                                     'id_fase_aktifitas' => $faseId,
//                                 ]
//                             );
//                         } else {
//                             $activity = $faseProgram->aktivitasKunci()->create([
//                                 // jangan kirim 'id' => null
//                                 'aktivitas_kunci' => $item['aktivitas_kunci'],
//                                 'output_kunci' => $item['output_kunci'],
//                                 'id_fase_aktifitas' => $faseId,
//                             ]);
//                         }

//                         $processedAktivitasIds[] = $activity->id;
//                     }
//                 }
//             }

//             // Hapus Aktivitas yang dibuang dari form
//             AktivitasKunci::whereHas('faseProgramKerja', fn($q) => $q->where('id_program_kerja', $record->id))
//                 ->whereNotIn('id', $processedAktivitasIds)
//                 ->delete();

//             // Bersihkan Fase yang sudah tidak punya aktivitas
//             $record->faseProgramKerja->each(function ($fase) {
//                 if ($fase->aktivitasKunci()->count() === 0) {
//                     $fase->delete();
//                 }
//             });
//         });
//         // Sinkronisasi Kalender & Approval via services
//         /**
//          * NOTE: JIKA GAGAL SYNC NANTI DI THROW KAN DAN KASIH NOTIFIKASI KALAU SYNC NYA GAGAL
//          */
//         app(SyncToCalendar::class)->execute($record);

//         // Update Status Pembinaan HR
//         if ($data['proker_pembinaan'] ?? false) {
//             $record->prokerPengembanganPembinaanHR()->updateOrCreate([], ['id_program_kerja' => $record->id]);
//         } else {
//             $record->prokerPengembanganPembinaanHR()?->delete();
//         }
//     }

//     protected function getHeaderActions(): array
//     {
//         return [
//             ViewAction::make(),
//             DeleteAction::make()
//                 ->action(function ($record, DeleteAction $action) {
//                     try {
//                         $record->delete();
//                         $action->success();
//                     } catch (QueryException $exception) {
//                         if ($exception->getCode() === '23000') {
//                             Notification::make()->danger()->title('Gagal Menghapus')->body('Data terkait masih ada.')->persistent()->send();

//                             return;
//                         }
//                         throw $exception;
//                     }
//                 }),
//         ];
//     }

//     protected function getRedirectUrl(): string
//     {
//         return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
//     }
// }

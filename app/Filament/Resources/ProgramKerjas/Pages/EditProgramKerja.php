<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AktivitasOrganisasi;
use App\Models\Employee;
use App\Models\KategoriPenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\ProgramKerja;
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
use Illuminate\Support\Str;

class EditProgramKerja extends EditRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected static ?string $title = 'Ubah Desain Program Kerja';

    public $ignoreConflicts = false;

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalDescription(fn (array $arguments) => $arguments['message'] ?? 'Terdapat konflik jadwal.')
            ->modalSubmitActionLabel('Tetap Simpan (Abaikan Konflik)')
            ->color('danger')
            ->action(function () {
                // Set flag and re-trigger save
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

        $conflictMessage = null;

        // --- CHECK 1: Same Organization Conflict ---
        $orgConflict = ProgramKerja::where('id_organization', $organizationId)
            ->where('id', '!=', $this->record->id)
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
            ->exists();

        if ($orgConflict) {
            $conflictMessage = "Terdapat Program Kerja lain di unit ini pada rentang tanggal $readableMin s/d $readableMax.";
        }

        // --- CHECK 2: Pembelajaran Efektif Conflict ---
        if (! $conflictMessage) {
            // Also ensure we don't conflict with the PenjadwalanAktivitas that belongs to THIS program
            $scheduleConflict = PenjadwalanAktivitas::where('kategori', KategoriPenjadwalanAktivitas::PembelajaranEfektif->value)
                ->where('id_program_kerja', '!=', $this->record->id)
                ->where(function ($query) use ($minDate, $maxDate) {
                    $query->whereBetween('tanggal_mulai', [$minDate, $maxDate])
                        ->orWhereBetween('tanggal_selesai', [$minDate, $maxDate])
                        ->orWhere(function ($sub) use ($minDate, $maxDate) {
                            $sub->where('tanggal_mulai', '<=', $minDate)
                                ->where('tanggal_selesai', '>=', $maxDate);
                        });
                })
                ->exists();

            if ($scheduleConflict) {
                $conflictMessage = "Terdapat jadwal Pembelajaran Efektif pada rentang tanggal $readableMin s/d $readableMax.";
            }
        }

        if ($conflictMessage) {
            $this->mountAction('openConflictConfirmation', [
                'message' => $conflictMessage,
            ]);

            $this->halt();
        }
    }

    protected function afterSave()
    {

        $dates = $this->record->tanggalPelaksanaanKegiatan;
        if ($dates->isNotEmpty()) {
            $min = $dates->min('tanggal_mulai_kegiatan');
            $max = $dates->max('tanggal_selesai_kegiatan');

            $pj_activity = PenjadwalanAktivitas::where('id_program_kerja', $this->record->id)->first();

            if ($pj_activity) {

                $pj_activity->update([
                    'tanggal_mulai' => $min,
                    'tanggal_selesai' => $max,
                    'nama' => $this->record->nama_program_kerja,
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

    protected function afterSave(): void
    {
        $data = $this->data;
        $record = $this->record;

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
}

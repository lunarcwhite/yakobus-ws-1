<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AktivitasOrganisasi;
use App\Models\Employee;
use App\Models\KategoriPenjadwalanAktivitas;
use App\Models\Organization;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\ProgramKerja;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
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

        $conflictMessage = null;

        // --- CHECK 1: Same Organization Program Kerja Conflict ---
        $orgConflict = ProgramKerja::where('id_organization', $organizationId)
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

        if (! $conflictMessage) {
            // JADWAL KONFLIK
            $scheduleConflict = PenjadwalanAktivitas::where('kategori', KategoriPenjadwalanAktivitas::PembelajaranEfektif->value)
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

    public function openConflictConfirmationAction(): Action
    {
        return Action::make('openConflictConfirmation')
            ->requiresConfirmation()
            ->modalHeading('Konflik Jadwal Terdeteksi')
            ->modalDescription(fn (array $arguments) => $arguments['message'] ?? 'Terdapat konflik jadwal.')
            ->modalSubmitActionLabel('Tetap Buat (Abaikan Konflik)')
            ->color('danger')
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
<<<<<<< HEAD

        $dates = $this->record->tanggalPelaksanaanKegiatan;

        if ($dates->isNotEmpty()) {

            $tanggalMulai = $dates->min('tanggal_mulai_kegiatan');

            $tanggalSelesai = $dates->max('tanggal_selesai_kegiatan');

            $userUnit = auth()->user()->id_organization;

            $pj_activity = PenjadwalanAktivitas::create([
                'nama' => $this->record->nama_program_kerja,
                'kategori' => KategoriPenjadwalanAktivitas::Program,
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

=======
>>>>>>> feat/dashboard
    }

    protected function createUserForEmployee($employeeId)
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

    protected function afterSave(): void
    {
        $data = $this->data;
        $record = $this->record;

        if ($data['proker_pembinaan']) {
            // Jika checkbox true, buat atau update relasi
            $record->prokerPengembanganPembinaanHR()->updateOrCreate(
                [], // hasOne -> kosongkan kondisi
                ['id_program_kerja' => $record->id]
            );
        } else {
            // Jika checkbox false, hapus relasinya jika ada
            $record->prokerPengembanganPembinaanHR()?->delete();
        }
    }
}

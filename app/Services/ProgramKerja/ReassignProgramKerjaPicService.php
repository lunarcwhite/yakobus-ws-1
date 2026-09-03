<?php

namespace App\Services\ProgramKerja;

use App\Models\Darci;
use App\Models\Employee;
use App\Models\ProgramKerja;
use App\Models\User;
use App\Services\CreateUserForEmployee;
use App\Slug\PicProject;
use App\Utils\Formater\ProgramKerjaPicPicker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReassignProgramKerjaPicService
{
    /**
     * Menentukan apakah aksi "Ganti PIC Project" dapat dimunculkan untuk user dan proker tertentu.
     * Aturan:
     * 1. User harus SUPER_ADMIN atau KEPALA_UNIT dari unit yang sama.
     * 2. Program kerja harus memiliki minimal 1 PIC Event aktif pada event-eventnya.
     * 3. PIC Project saat ini TIDAK TERDAFTAR sebagai PIC Event pada project tersebut sama sekali.
     */
    public static function canReassign(ProgramKerja $record, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return false;
        }

        $isSuperAdmin = $user->hasRole('SUPER_ADMIN');
        $isKepalaUnit = $user->hasRole('KEPALA_UNIT') && in_array($record->id_organization, $user->organizationIds());

        if (! $isSuperAdmin && ! $isKepalaUnit) {
            return false;
        }

        // Ambil seluruh ID employee yang menjadi PIC Event pada event-event proker ini
        $picEventEmployeeIds = $record->tanggalPelaksanaanKegiatan()
            ->whereNotNull('id_employee')
            ->pluck('id_employee')
            ->unique()
            ->values();

        if ($picEventEmployeeIds->isEmpty()) {
            return false;
        }

        // Pastikan ada setidaknya 1 PIC Event yang berstatus aktif
        $hasActivePicEvent = Employee::whereIn('id', $picEventEmployeeIds)
            ->where('is_active', true)
            ->exists();

        if (! $hasActivePicEvent) {
            return false;
        }

        // Ambil ID employee yang saat ini tercatat sebagai PIC Project
        $picProjectEmployeeIds = ProgramKerjaPicPicker::getPicAktor($record)
            ->pluck('id_employee')
            ->filter()
            ->values();

        // Hanya muncul KETIKA pic project tidak terdaftar jadi pic event nya sama sekali
        // (yaitu jika belum ada PIC Project, atau tidak ada irisan antara PIC Project dan PIC Event)
        return $picProjectEmployeeIds->intersect($picEventEmployeeIds)->isEmpty();
    }

    /**
     * Mendapatkan opsi pegawai baru yang HANYA bersumber dari PIC Event pada event-event project tersebut
     * yang masih berstatus aktif.
     */
    public static function getAvailablePicEventOptions(ProgramKerja $record): array
    {
        $picEventEmployeeIds = $record->tanggalPelaksanaanKegiatan()
            ->whereNotNull('id_employee')
            ->pluck('id_employee')
            ->unique()
            ->values();

        if ($picEventEmployeeIds->isEmpty()) {
            return [];
        }

        return Employee::whereIn('id', $picEventEmployeeIds)
            ->where('is_active', true)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->toArray();
    }

    /**
     * Mendapatkan deskripsi / status PIC Project saat ini untuk ditampilkan pada modal pengalihan.
     */
    public static function getCurrentPicInfo(ProgramKerja $record): string
    {
        $picActors = ProgramKerjaPicPicker::getPicAktor($record);
        if ($picActors->isEmpty()) {
            return 'Belum menentukan PIC Project';
        }

        return $picActors->map(function ($aktor) {
            $nama = $aktor->employee?->nama ?? 'Belum di set';
            $status = ($aktor->employee && $aktor->employee->is_active) ? 'Aktif' : 'Non-Aktif / Resigned';
            return "{$nama} ({$status})";
        })->implode(', ');
    }

    /**
     * Mengeksekusi pengalihan PIC Project ke salah satu PIC Event aktif.
     */
    public function reassign(ProgramKerja $record, int $newEmployeeId, ?string $catatan = null, ?User $actor = null): ProgramKerja
    {
        $actor = $actor ?? auth()->user();

        // 1. Validasi otorisasi
        if (! self::canReassign($record, $actor)) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk mengalihkan PIC Project pada project ini.');
        }

        // 2. Validasi bahwa pegawai yang dipilih adalah PIC Event aktif dari proker ini
        $availableOptions = self::getAvailablePicEventOptions($record);
        if (! array_key_exists($newEmployeeId, $availableOptions)) {
            throw ValidationException::withMessages([
                'new_employee_id' => 'Pegawai yang dipilih harus merupakan salah satu PIC Event aktif dari project ini.',
            ]);
        }

        $picRoleId = PicProject::getId();
        $responsibleDarciId = Darci::where('darci', 'Responsible')->value('id');

        DB::transaction(function () use ($record, $newEmployeeId, $catatan, $picRoleId, $responsibleDarciId) {
            $existingPicActor = $record->aktor()
                ->where('id_peran', $picRoleId)
                ->first();

            if ($existingPicActor) {
                $existingPicActor->update([
                    'id_employee' => $newEmployeeId,
                    'keterangan' => $catatan ?: $existingPicActor->keterangan,
                ]);
            } else {
                $record->aktor()->create([
                    'id_employee' => $newEmployeeId,
                    'id_peran' => $picRoleId,
                    'id_darci' => $responsibleDarciId,
                    'unit_bagian_terkait' => $record->organization?->nama_organization,
                    'keterangan' => $catatan,
                ]);
            }

            // Pastikan user account dibuat/ditemukan dan role 'PIC' ter-assign
            app(CreateUserForEmployee::class)->execute($newEmployeeId);
        });

        return $record->fresh(['aktor.employee', 'aktor.peran']);
    }
}

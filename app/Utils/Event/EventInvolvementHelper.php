<?php

namespace App\Utils\Event;

use App\Models\Employee;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Slug\PicProject;
use Illuminate\Database\Eloquent\Builder;

class EventInvolvementHelper
{
    public const TYPE_ALL = 'all';
    public const TYPE_OWN = 'own';
    public const TYPE_OTHER = 'other';

    /**
     * Mengecek apakah sebuah event atau frekuensi event dimiliki sendiri oleh pegawai
     * (sebagai PIC Event atau PIC Project).
     *
     * @param TanggalPelaksanaanKegiatan|TanggalFrekuensiPelaksanaanProject|null $eventOrFrequency
     * @param int|null $employeeId
     * @return bool
     */
    public static function isOwnEvent($eventOrFrequency, ?int $employeeId = null): bool
    {
        $employeeId = $employeeId ?? self::resolveCurrentEmployeeId();
        if (!$employeeId || !$eventOrFrequency) {
            return false;
        }

        $event = self::resolveEventModel($eventOrFrequency);
        if (!$event) {
            return false;
        }

        // 1. Cek apakah employee adalah PIC Event langsung
        if (!is_null($event->id_employee) && (int) $event->id_employee === (int) $employeeId) {
            return true;
        }

        // 2. Cek apakah employee adalah PIC Project
        $programKerja = $event->programKerja;
        if ($programKerja) {
            $picRoleId = self::resolvePicRoleId();

            // Jika relasi aktor sudah di-eager load, evaluasi via collection
            if ($programKerja->relationLoaded('aktor')) {
                $hasPicProject = $programKerja->aktor->contains(function ($aktor) use ($employeeId, $picRoleId) {
                    $matchesPeran = $picRoleId ? ((int) $aktor->id_peran === (int) $picRoleId) : true;
                    return (int) $aktor->id_employee === (int) $employeeId && $matchesPeran;
                });

                if ($hasPicProject) {
                    return true;
                }
            } else {
                try {
                    // Query database jika belum di-load
                    $query = $programKerja->aktor()->where('id_employee', $employeeId);
                    if ($picRoleId) {
                        $query->where('id_peran', $picRoleId);
                    }
                    if ($query->exists()) {
                        return true;
                    }
                } catch (\Throwable $e) {
                    // Abaikan jika tabel aktor belum tersedia di unit test minimalis
                }
            }
        }

        return false;
    }

    /**
     * Mendapatkan tipe keterlibatan: 'own' (Event Sendiri / PIC) atau 'other' (Event Rekan / Panitia).
     */
    public static function getInvolvementType($eventOrFrequency, ?int $employeeId = null): string
    {
        return self::isOwnEvent($eventOrFrequency, $employeeId) ? self::TYPE_OWN : self::TYPE_OTHER;
    }

    /**
     * Mendapatkan label teks yang bersih (tanpa emoji).
     */
    public static function getInvolvementLabel($eventOrFrequency, ?int $employeeId = null): string
    {
        $isOwn = self::isOwnEvent($eventOrFrequency, $employeeId);
        if ($isOwn) {
            return 'Event Sendiri (PIC)';
        }

        $event = self::resolveEventModel($eventOrFrequency);
        $picName = $event?->employee?->nama;

        return $picName ? "Event Rekan (PIC: {$picName})" : 'Event Rekan (Panitia)';
    }

    /**
     * Mendapatkan metadata badge untuk tampilan tabel / UI.
     *
     * @return array{type: string, label: string, description: ?string, color: string}
     */
    public static function getInvolvementBadgeProps($eventOrFrequency, ?int $employeeId = null): array
    {
        $isOwn = self::isOwnEvent($eventOrFrequency, $employeeId);
        $event = self::resolveEventModel($eventOrFrequency);
        $picName = $event?->employee?->nama;

        if ($isOwn) {
            return [
                'type'        => self::TYPE_OWN,
                'label'       => 'Event Sendiri',
                'description' => 'PIC Utama',
                'color'       => 'success',
            ];
        }

        return [
            'type'        => self::TYPE_OTHER,
            'label'       => 'Event Rekan',
            'description' => $picName ? "PIC: {$picName}" : 'Panitia Pendukung',
            'color'       => 'gray',
        ];
    }

    /**
     * Menerapkan filter scoping keterlibatan pada query Eloquent.
     *
     * @param Builder $query
     * @param string $tab 'all' | 'own' | 'other'
     * @param int $employeeId
     * @param string $eventRelationPath Path relasi menuju TanggalPelaksanaanKegiatan
     * @return Builder
     */
    public static function applyInvolvementScope(Builder $query, string $tab, int $employeeId, string $eventRelationPath): Builder
    {
        if ($tab === self::TYPE_OWN) {
            $picRoleId = self::resolvePicRoleId();

            return $query->whereHas($eventRelationPath, function ($eq) use ($employeeId, $picRoleId) {
                $eq->where(function ($sub) use ($employeeId, $picRoleId) {
                    $sub->where('id_employee', $employeeId)
                        ->orWhereHas('programKerja.aktor', function ($aq) use ($employeeId, $picRoleId) {
                            $aq->where('id_employee', $employeeId);
                            if ($picRoleId) {
                                $aq->where('id_peran', $picRoleId);
                            }
                        });
                });
            });
        }

        if ($tab === self::TYPE_OTHER) {
            $picRoleId = self::resolvePicRoleId();

            return $query->whereHas($eventRelationPath, function ($eq) use ($employeeId, $picRoleId) {
                $eq->where(function ($sub) use ($employeeId) {
                    $sub->where('id_employee', '!=', $employeeId)
                        ->orWhereNull('id_employee');
                })
                ->whereDoesntHave('programKerja.aktor', function ($aq) use ($employeeId, $picRoleId) {
                    $aq->where('id_employee', $employeeId);
                    if ($picRoleId) {
                        $aq->where('id_peran', $picRoleId);
                    }
                });
            });
        }

        return $query;
    }

    /**
     * Menghitung rincian jumlah tab keterlibatan (all, own, other) secara efisien.
     *
     * @param Builder $baseQuery
     * @param int $employeeId
     * @param string $eventRelationPath
     * @return array{all: int, own: int, other: int}
     */
    public static function getInvolvementCounts(Builder $baseQuery, int $employeeId, string $eventRelationPath): array
    {
        $allCount = (clone $baseQuery)->count();

        $ownQuery = clone $baseQuery;
        self::applyInvolvementScope($ownQuery, self::TYPE_OWN, $employeeId, $eventRelationPath);
        $ownCount = $ownQuery->count();

        $otherCount = max(0, $allCount - $ownCount);

        return [
            'all'   => $allCount,
            'own'   => $ownCount,
            'other' => $otherCount,
        ];
    }

    /**
     * Helper resolusi model TanggalPelaksanaanKegiatan.
     */
    protected static function resolveEventModel($eventOrFrequency): ?TanggalPelaksanaanKegiatan
    {
        if ($eventOrFrequency instanceof TanggalPelaksanaanKegiatan) {
            return $eventOrFrequency;
        }

        if ($eventOrFrequency instanceof TanggalFrekuensiPelaksanaanProject) {
            return $eventOrFrequency->tanggalPelaksanaanKegiatan;
        }

        return null;
    }

    /**
     * Helper resolusi role ID untuk PIC Project secara aman.
     */
    public static function resolvePicRoleId(): ?int
    {
        try {
            $id = PicProject::getId();
            return $id ? (int) $id : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Helper resolusi employee_id untuk user yang sedang login.
     */
    public static function resolveCurrentEmployeeId(): ?int
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        return Employee::where('user_id', $user->id)->value('id');
    }
}

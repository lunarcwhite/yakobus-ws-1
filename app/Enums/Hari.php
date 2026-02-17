<?php

namespace App\Enums;

use Carbon\Carbon;
use Filament\Support\Contracts\HasLabel;

enum Hari: string implements HasLabel
{
    case Senin = "Senin";
    case Selasa = "Selasa";
    case Rabu = "Rabu";
    case Kamis = "Kamis";
    case Jumat = "Jumat";
    case Sabtu = "Sabtu";
    case Minggu = "Minggu";

    public function getLabel(): ?string
    {
        return $this->value; // Nilai enum sudah sama dengan label
    }

    /**
     * Mendapatkan opsi untuk dropdown/select
     */
    public static function getOptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn($day) => [
            $day->value => $day->getLabel()
        ])->toArray();
    }

    /**
     * Konversi dari Carbon object ke Enum Hari
     */
    public static function fromCarbon(Carbon $date): self
    {
        return match ($date->dayOfWeek) {
            Carbon::MONDAY    => self::Senin,
            Carbon::TUESDAY   => self::Selasa,
            Carbon::WEDNESDAY => self::Rabu,
            Carbon::THURSDAY  => self::Kamis,
            Carbon::FRIDAY    => self::Jumat,
            Carbon::SATURDAY  => self::Sabtu,
            default           => self::Minggu,
        };
    }

    /**
     * Konversi dari Enum Hari ke angka Carbon::dayOfWeek
     */
    public function toCarbonDow(): int
    {
        return match ($this) {
            self::Senin  => Carbon::MONDAY,
            self::Selasa => Carbon::TUESDAY,
            self::Rabu   => Carbon::WEDNESDAY,
            self::Kamis  => Carbon::THURSDAY,
            self::Jumat  => Carbon::FRIDAY,
            self::Sabtu  => Carbon::SATURDAY,
            self::Minggu => Carbon::SUNDAY,
        };
    }

    public static function carbonDowFromIndo(string $indo): int
    {
        return match ($indo) {
            'Senin'  => Carbon::MONDAY,
            'Selasa' => Carbon::TUESDAY,
            'Rabu'   => Carbon::WEDNESDAY,
            'Kamis'  => Carbon::THURSDAY,
            'Jumat'  => Carbon::FRIDAY,
            'Sabtu'  => Carbon::SATURDAY,
            default  => Carbon::SUNDAY,
        };
    }

    /**
     * Cek apakah Enum hari ini adalah akhir pekan
     */
    public function isWeekend(): bool
    {
        return in_array($this, [self::Sabtu, self::Minggu], true);
    }
}

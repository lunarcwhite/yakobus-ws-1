<?php

namespace App\Filament\Filters;

use App\Enums\Bulan;
use App\Utils\Formater\BulanFormatter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class BulanSelectFilter extends SelectFilter
{
    protected ?string $dateColumn = null;
    protected ?string $eventScheduleRelationship = null;
    protected ?string $eventScheduleDateColumn = null;
    protected ?string $targetRelationship = null;
    protected ?string $targetColumn = null;
    protected bool $matchByName = false;
    protected bool $isTwoDigit = false;
    protected ?array $databaseValues = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Bulan');
        $this->indicator('Bulan');

        $this->options(function () {
            if ($this->databaseValues !== null) {
                return BulanFormatter::getFilterOptions($this->databaseValues);
            }

            if ($this->matchByName) {
                return Bulan::getOptionsTahunAjaranByName();
            }

            if ($this->isTwoDigit) {
                return Bulan::getOptionsTahunAjaranTwoDigit();
            }

            return Bulan::getOptionsTahunAjaran();
        });

        $this->query(function (Builder $query, array $data): Builder {
            $values = $data['values'] ?? ($data['value'] ?? null);
            if (empty($values)) {
                return $query;
            }

            // 1. Filter berbasis kolom Tanggal langsung (whereMonth)
            if ($this->dateColumn) {
                $col = $this->dateColumn;
                if (is_array($values)) {
                    return $query->where(function (Builder $q) use ($col, $values) {
                        foreach ($values as $val) {
                            $q->orWhereMonth($col, $val);
                        }
                    });
                }

                return $query->whereMonth($col, $values);
            }

            // 2. Filter jadwal event (relasi tanggal pelaksanaan / frekuensi)
            if ($this->eventScheduleRelationship) {
                $rel = $this->eventScheduleRelationship;
                $col = $this->eventScheduleDateColumn ?? 'tanggal_mulai';

                return $query->whereHas($rel, function (Builder $q) use ($col, $values) {
                    if (is_array($values)) {
                        $q->where(function (Builder $sub) use ($col, $values) {
                            foreach ($values as $val) {
                                $sub->orWhereMonth($col, $val);
                            }
                        });
                    } else {
                        $q->whereMonth($col, $values);
                    }
                });
            }

            // 3. Filter relasi umum
            if ($this->targetRelationship) {
                $col = $this->getTargetColumn();

                return $query->whereHas($this->targetRelationship, function (Builder $q) use ($col, $values) {
                    if (is_array($values)) {
                        $q->whereIn($col, $values);
                    } else {
                        $q->where($col, $values);
                    }
                });
            }

            // 4. Filter kolom tabel langsung
            $col = $this->getTargetColumn();
            if (is_array($values)) {
                return $query->whereIn($col, $values);
            }

            return $query->where($col, $values);
        });
    }

    public static function make(?string $name = 'bulan'): static
    {
        return parent::make($name);
    }

    /**
     * Konfigurasi filter untuk menyaring kolom DATE / DATETIME via whereMonth().
     */
    public function dateColumn(string $column): static
    {
        $this->dateColumn = $column;

        return $this;
    }

    /**
     * Konfigurasi khusus untuk menyaring periode event melalui relasi tanggalFrekuensiPelaksanaanProject.
     */
    public function forEventSchedule(
        string $relationship = 'tanggalFrekuensiPelaksanaanProject',
        string $dateColumn = 'tanggal_mulai'
    ): static {
        $this->eventScheduleRelationship = $relationship;
        $this->eventScheduleDateColumn = $dateColumn;

        return $this;
    }

    /**
     * Tentukan relasi Eloquent dan kolom target jika filter berada di relasi lain.
     */
    public function forRelationship(string $relationship, string $column = 'bulan'): static
    {
        $this->targetRelationship = $relationship;
        $this->targetColumn = $column;

        return $this;
    }

    /**
     * Tentukan nama kolom database target secara eksplisit jika berbeda dari nama filter.
     */
    public function targetColumn(string $column): static
    {
        $this->targetColumn = $column;

        return $this;
    }

    public function getTargetColumn(): string
    {
        return $this->targetColumn ?? $this->getName() ?? 'bulan';
    }

    /**
     * Ubah format opsi ke nama bulan string ('Juli' => 'Juli', ..., 'Juni' => 'Juni').
     */
    public function matchByName(bool $condition = true): static
    {
        $this->matchByName = $condition;

        return $this;
    }

    /**
     * Ubah format opsi ke 2-digit ('07' => 'Juli', ..., '06' => 'Juni').
     */
    public function twoDigit(bool $condition = true): static
    {
        $this->isTwoDigit = $condition;

        return $this;
    }

    /**
     * Muat opsi dari nilai unik database dan urutkan sesuai tahun ajaran (Juli ke Juni).
     */
    public function fromDatabaseValues(array $values): static
    {
        $this->databaseValues = $values;

        return $this;
    }

    /**
     * Set nilai default filter ke bulan saat ini secara dinamis.
     */
    public function defaultCurrentMonth(bool $condition = true): static
    {
        if (! $condition) {
            return $this;
        }

        return $this->default(function () {
            $currentMonth = now()->month;

            if ($this->matchByName) {
                return Bulan::fromInt($currentMonth);
            }

            if ($this->isTwoDigit) {
                return str_pad((string) $currentMonth, 2, '0', STR_PAD_LEFT);
            }

            return $currentMonth;
        });
    }

    /**
     * Set nilai default filter ke bulan terbaru yang memiliki data di database.
     * Jika tabel belum memiliki data, fallback ke bulan saat ini.
     *
     * @param class-string<\Illuminate\Database\Eloquent\Model> $modelClass
     */
    public function defaultLatestAvailableMonth(string $modelClass, string $column = 'bulan', bool $scoped = false): static
    {
        return $this->default(function () use ($modelClass, $column, $scoped) {
            $query = $modelClass::query();
            if ($scoped && class_exists(\App\Utils\Database\QueryUtils::class)) {
                $query = \App\Utils\Database\QueryUtils::applyAccessControl($query);
            }
            $record = $query->latest('id')->first();

            if (! $record) {
                $currentMonth = now()->month;
                if ($this->matchByName) {
                    return Bulan::fromInt($currentMonth);
                }
                if ($this->isTwoDigit) {
                    return str_pad((string) $currentMonth, 2, '0', STR_PAD_LEFT);
                }
                return $currentMonth;
            }

            $val = $record->{$column};
            if ($val instanceof Bulan) {
                $val = $val->value;
            }

            $monthInt = (int) $val;

            if ($this->matchByName) {
                return Bulan::fromInt($monthInt);
            }

            if ($this->isTwoDigit) {
                return str_pad((string) $monthInt, 2, '0', STR_PAD_LEFT);
            }

            return $monthInt;
        });
    }
}

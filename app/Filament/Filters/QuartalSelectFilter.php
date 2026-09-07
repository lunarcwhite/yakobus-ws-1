<?php

namespace App\Filament\Filters;

use App\Models\QuartalDate;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class QuartalSelectFilter extends SelectFilter
{
    protected ?string $targetRelationship = null;
    protected string $targetDateColumn = 'tanggal_mulai';

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Filter Quartal');
        $this->indicator('Quartal');
        $this->options(fn () => QuartalDate::getFilterOptions());
        $this->default(fn () => QuartalDate::getAutoSelectId());

        $this->query(function (Builder $query, array $data): Builder {
            if (!empty($data['value'])) {
                $quartal = QuartalDate::find($data['value']);

                if ($quartal) {
                    $relationship = $this->targetRelationship;
                    $dateColumn = $this->targetDateColumn;

                    if ($relationship) {
                        return $query->whereHas($relationship, function (Builder $q) use ($quartal, $dateColumn) {
                            $q->whereBetween($dateColumn, [
                                $quartal->tanggal_mulai,
                                $quartal->tanggal_selesai,
                            ]);
                        });
                    }

                    return $query->whereBetween($dateColumn, [
                        $quartal->tanggal_mulai,
                        $quartal->tanggal_selesai,
                    ]);
                }
            }

            return $query;
        });
    }

    public static function make(?string $name = 'quartal_filter'): static
    {
        return parent::make($name);
    }

    /**
     * Tentukan relasi Eloquent ke model yang menyimpan kolom tanggal.
     * Contoh: 'tanggalFrekuensiPelaksanaanProject', 'tanggalPelaksanaanKegiatan', dll.
     */
    public function forRelationship(?string $relationship, string $dateColumn = 'tanggal_mulai'): static
    {
        $this->targetRelationship = $relationship;
        $this->targetDateColumn = $dateColumn;

        return $this;
    }

    /**
     * Tentukan nama kolom tanggal jika bukan 'tanggal_mulai'.
     */
    public function targetDateColumn(string $dateColumn): static
    {
        $this->targetDateColumn = $dateColumn;

        return $this;
    }

    /**
     * Matikan auto-select default (menampilkan seluruh kuartal tanpa filter awal).
     */
    public function withoutDefault(): static
    {
        $this->default(null);

        return $this;
    }
}

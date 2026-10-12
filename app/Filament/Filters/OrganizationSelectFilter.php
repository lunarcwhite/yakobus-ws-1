<?php

namespace App\Filament\Filters;

use App\Models\Organization;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class OrganizationSelectFilter extends SelectFilter
{
    protected ?string $targetRelationship = null;
    protected ?string $targetColumn = null;
    protected bool $matchByName = false;
    protected bool $isPendidikanOnly = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Unit / Organisasi');
        $this->indicator('Unit');
        $this->searchable();
        $this->preload();

        $this->options(function () {
            $query = Organization::query()
                ->where('is_active', true)
                ->orderBy('nama_organization');

            if ($this->isPendidikanOnly) {
                $query->pendidikan();
            }

            if ($this->matchByName) {
                return $query->pluck('nama_organization', 'nama_organization')->toArray();
            }

            return $query->pluck('nama_organization', 'id')->toArray();
        });

        $this->query(function (Builder $query, array $data): Builder {
            $values = $data['values'] ?? ($data['value'] ?? null);
            if (empty($values)) {
                return $query;
            }

            $column = $this->getTargetColumn();

            if ($this->targetRelationship) {
                return $query->whereHas($this->targetRelationship, function (Builder $q) use ($values, $column) {
                    if (is_array($values)) {
                        $q->whereIn($column, $values);
                    } else {
                        $q->where($column, $values);
                    }
                });
            }

            if (is_array($values)) {
                return $query->whereIn($column, $values);
            }

            return $query->where($column, $values);
        });

        // Default: hanya terlihat oleh role dengan kewenangan lintas organisasi (Anti-IDOR)
        $this->visible(fn () => auth()->user()?->hasAnyRole([
            'SUPER_ADMIN',
            'PLH',
            'KEUANGAN',
            'YAYASAN',
            'PENGURUS_YAYASAN',
            'MANAJEMEN',
        ]) ?? false);
    }

    public static function make(?string $name = 'id_organization'): static
    {
        return parent::make($name);
    }

    /**
     * Tentukan relasi Eloquent ke model yang menyimpan kolom unit/organisasi.
     * Contoh: 'tanggalPelaksanaanKegiatan.programKerja', 'programKerja', dll.
     */
    public function forRelationship(?string $relationship, string $column = 'id_organization'): static
    {
        $this->targetRelationship = $relationship;
        $this->targetColumn = $column;

        return $this;
    }

    /**
     * Tentukan nama kolom database jika berbeda dari default.
     */
    public function targetColumn(string $column): static
    {
        $this->targetColumn = $column;

        return $this;
    }

    /**
     * Dapatkan nama kolom target yang akan difilter.
     */
    public function getTargetColumn(): string
    {
        return $this->targetColumn ?? $this->getName() ?? 'id_organization';
    }

    /**
     * Atur apakah opsi dan pencocokan filter menggunakan nama unit (string) bukan ID numerik.
     */
    public function matchByName(bool $matchByName = true): static
    {
        $this->matchByName = $matchByName;

        return $this;
    }

    /**
     * Batasi opsi unit hanya untuk kategori pendidikan (TK, SD, SMP, SMA).
     */
    public function pendidikanOnly(bool $condition = true): static
    {
        $this->isPendidikanOnly = $condition;

        return $this;
    }

    /**
     * Izinkan filter terlihat oleh semua role (bypass proteksi role manajerial).
     */
    public function alwaysVisible(): static
    {
        $this->visible(true);

        return $this;
    }

    /**
     * Batasi visibilitas filter ke role tertentu.
     */
    public function visibleToRoles(array $roles): static
    {
        $this->visible(fn () => auth()->user()?->hasAnyRole($roles) ?? false);

        return $this;
    }
}

<?php

namespace App\Services\ActivityLog\Transformers;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class BaseActivityTransformer
{
    /**
     * Comprehensive foreign key mapping fallback for models.
     */
    protected static array $commonFkMappings = [
        // Organization & Academic Year
        'id_organization' => ['model' => \App\Models\Organization::class, 'column' => 'nama_organization', 'label' => 'Unit/Organisasi'],
        'organization_id' => ['model' => \App\Models\Organization::class, 'column' => 'nama_organization', 'label' => 'Unit/Organisasi'],
        'id_tahun_pelajaran' => ['model' => \App\Models\TahunPelajaran::class, 'column' => 'tahun_pelajaran', 'label' => 'Tahun Pelajaran'],
        'tahun_pelajaran_id' => ['model' => \App\Models\TahunPelajaran::class, 'column' => 'tahun_pelajaran', 'label' => 'Tahun Pelajaran'],

        // Employee, User & Action Actors
        'id_employee' => ['model' => \App\Models\Employee::class, 'column' => 'nama_employee', 'fallback_column' => 'nama', 'label' => 'Pegawai'],
        'employee_id' => ['model' => \App\Models\Employee::class, 'column' => 'nama_employee', 'fallback_column' => 'nama', 'label' => 'Pegawai'],
        'id_user' => ['model' => \App\Models\User::class, 'column' => 'name', 'label' => 'User'],
        'user_id' => ['model' => \App\Models\User::class, 'column' => 'name', 'label' => 'User'],
        'status_changed_by' => ['model' => \App\Models\User::class, 'column' => 'name', 'label' => 'Status Diubah Oleh'],
        'approved_by' => ['model' => \App\Models\User::class, 'column' => 'name', 'label' => 'Disetujui Oleh'],
        'rejected_by' => ['model' => \App\Models\User::class, 'column' => 'name', 'label' => 'Ditolak Oleh'],
        'created_by' => ['model' => \App\Models\User::class, 'column' => 'name', 'label' => 'Dibuat Oleh'],
        'updated_by' => ['model' => \App\Models\User::class, 'column' => 'name', 'label' => 'Diperbarui Oleh'],

        // Department, Projects & Events
        'id_bidang' => ['model' => \App\Models\Bidang::class, 'column' => 'nama_bidang', 'label' => 'Bidang'],
        'bidang_id' => ['model' => \App\Models\Bidang::class, 'column' => 'nama_bidang', 'label' => 'Bidang'],
        'id_program_kerja' => ['model' => \App\Models\ProgramKerja::class, 'column' => 'nama_program_kerja', 'label' => 'Program Kerja'],
        'program_kerja_id' => ['model' => \App\Models\ProgramKerja::class, 'column' => 'nama_program_kerja', 'label' => 'Program Kerja'],
        'id_tanggal_pelaksanaan_kegiatan' => ['model' => \App\Models\TanggalPelaksanaanKegiatan::class, 'column' => 'nama_kegiatan', 'label' => 'Event/Kegiatan'],
        'tanggal_pelaksanaan_kegiatan_id' => ['model' => \App\Models\TanggalPelaksanaanKegiatan::class, 'column' => 'nama_kegiatan', 'label' => 'Event/Kegiatan'],
        'id_tgl_frekuensi' => ['model' => \App\Models\TanggalFrekuensiPelaksanaanProject::class, 'column' => 'id', 'label' => 'Frekuensi Event'],
        'id_tanggal_frekuensi_pelaksanaan_project' => ['model' => \App\Models\TanggalFrekuensiPelaksanaanProject::class, 'column' => 'id', 'label' => 'Frekuensi Event'],
        'id_tanggal_frekuensi' => ['model' => \App\Models\TanggalFrekuensiPelaksanaanProject::class, 'column' => 'id', 'label' => 'Frekuensi Event'],

        // Strategic & Phases
        'id_tujuan_strategis' => ['model' => \App\Models\TujuanStrategis::class, 'column' => 'tujuan_strategis', 'label' => 'Tujuan Strategis'],
        'id_kategori_outcome' => ['model' => \App\Models\KategoriOutcome::class, 'column' => 'kategori_outcome', 'label' => 'Kategori Outcome'],
        'id_kategori_program_kerja' => ['model' => \App\Models\KategoriProgramKerja::class, 'column' => 'kategori_program_kerja', 'label' => 'Kategori Program Kerja'],
        'id_fase_program_kerja' => ['model' => \App\Models\FaseProgramKerja::class, 'column' => 'keterangan', 'label' => 'Fase Program Kerja'],
        'id_fase_aktifitas' => ['model' => \App\Models\FaseAktifitas::class, 'column' => 'fase', 'label' => 'Fase Aktivitas'],
        'id_fase_aktivitas' => ['model' => \App\Models\FaseAktifitas::class, 'column' => 'fase', 'label' => 'Fase Aktivitas'],
        'id_aktivitas_kunci' => ['model' => \App\Models\AktivitasKunci::class, 'column' => 'aktivitas_kunci', 'label' => 'Aktivitas Kunci'],
        'id_outcome' => ['model' => \App\Models\Outcome::class, 'column' => 'outcome', 'label' => 'Outcome'],
        'id_output_outcome' => ['model' => \App\Models\OutputOutcome::class, 'column' => 'output_outcome', 'label' => 'Output Outcome'],

        // Master Data Units & Education
        'id_jenjang' => ['model' => \App\Models\Jenjang::class, 'column' => 'jenjang', 'label' => 'Jenjang'],
        'jenjang_id' => ['model' => \App\Models\Jenjang::class, 'column' => 'jenjang', 'label' => 'Jenjang'],
        'id_kelas' => ['model' => \App\Models\Kelas::class, 'column' => 'nama_kelas', 'label' => 'Kelas'],
        'id_branch_kelas' => ['model' => \App\Models\BranchKelas::class, 'column' => 'nama_branch', 'fallback_column' => 'branch', 'label' => 'Branch Kelas'],
        'id_siswa' => ['model' => \App\Models\Siswa::class, 'column' => 'nama_siswa', 'fallback_column' => 'nama_lengkap', 'label' => 'Siswa'],
        'id_ekstrakurikuler' => ['model' => \App\Models\Ekstrakurikuler::class, 'column' => 'nama_ekstrakurikuler', 'label' => 'Ekstrakurikuler'],

        // Financial, Items & Logistics
        'id_item_anggaran' => ['model' => \App\Models\ItemAnggaran::class, 'column' => 'nama_item_anggaran', 'label' => 'Item Anggaran'],
        'item_anggaran_id' => ['model' => \App\Models\ItemAnggaran::class, 'column' => 'nama_item_anggaran', 'label' => 'Item Anggaran'],
        'id_kategori_item_anggaran' => ['model' => \App\Models\KategoriItemAnggaran::class, 'column' => 'nama_kategori_item_anggaran', 'label' => 'Kategori Item Anggaran'],
        'id_sumber_dana' => ['model' => \App\Models\SumberDana::class, 'column' => 'sumber_dana', 'label' => 'Sumber Dana'],
        'id_group_cek' => ['model' => \App\Models\GroupCek::class, 'column' => 'no_group_cek', 'label' => 'Group Cek'],
        'id_pengajuan_pencairan_anggaran' => ['model' => \App\Models\PengajuanPencairanAnggaran::class, 'column' => 'no_pengajuan', 'label' => 'Pengajuan Pencairan Anggaran'],

        // Units of Measure (Satuan)
        'id_satuan_peserta' => ['model' => \App\Models\SatuanPeserta::class, 'column' => 'satuan_peserta', 'label' => 'Satuan Peserta'],
        'id_satuan_kuantitas' => ['model' => \App\Models\SatuanKuantitas::class, 'column' => 'satuan_kuantitas', 'label' => 'Satuan Kuantitas'],
        'id_satuan_frekuensi' => ['model' => \App\Models\SatuanFrekuensi::class, 'column' => 'satuan_frekuensi', 'label' => 'Satuan Frekuensi'],
        'id_satuan_volume' => ['model' => \App\Models\SatuanVolume::class, 'column' => 'satuan_volume', 'label' => 'Satuan Volume'],

        // Roles, RACI & Categories
        'id_darci' => ['model' => \App\Models\Darci::class, 'column' => 'darci', 'label' => 'RACI'],
        'id_peran' => ['model' => \App\Models\Peran::class, 'column' => 'peran', 'label' => 'Peran'],
        'id_peran_panitia' => ['model' => \App\Models\PeranPanitia::class, 'column' => 'peran_panitia', 'label' => 'Peran Panitia'],
        'id_kategori_aktor' => ['model' => \App\Models\KategoriAktor::class, 'column' => 'kategori_aktor', 'label' => 'Kategori Aktor'],
        'id_klasifikasi_kebutuhan' => ['model' => \App\Models\KlasifikasiKebutuhan::class, 'column' => 'klasifikasi_kebutuhan', 'label' => 'Klasifikasi Kebutuhan'],
        'id_penyedia_kebutuhan' => ['model' => \App\Models\PenyediaKebutuhan::class, 'column' => 'penyedia_kebutuhan', 'label' => 'Penyedia Kebutuhan'],
        'id_role' => ['model' => \Spatie\Permission\Models\Role::class, 'column' => 'name', 'label' => 'Role'],
        'role_id' => ['model' => \Spatie\Permission\Models\Role::class, 'column' => 'name', 'label' => 'Role'],
    ];

    /**
     * Transform and write activity log.
     */
    public function transformAndLog(Model $model, string $event, array $oldAttributes, array $newAttributes): ?Activity
    {
        $logName = $this->getLogName($model);
        $description = $this->generateDescription($model, $event, $oldAttributes, $newAttributes);

        $formattedOld = $this->formatAttributes($model, $oldAttributes);
        $formattedNew = $this->formatAttributes($model, $newAttributes);

        $properties = [];
        if (! empty($formattedNew)) {
            $properties['attributes'] = $formattedNew;
        }
        if (! empty($formattedOld)) {
            $properties['old'] = $formattedOld;
        }

        // Catat metadata impersonator jika aksi dilakukan di bawah impersonasi Super Admin
        if (session()->has('impersonator_id')) {
            $properties['impersonated_by'] = session('impersonator_id');
            $properties['impersonator_name'] = session('impersonator_name');
        }

        $causer = auth()->user();

        $activity = activity($logName)
            ->performedOn($model)
            ->event($event)
            ->withProperties($properties);

        if ($causer) {
            $activity->causedBy($causer);
        }

        return $activity->log($description);
    }

    /**
     * Determine the log name category.
     */
    public function getLogName(Model $model): string
    {
        return Str::snake(class_basename($model));
    }

    /**
     * Generate human-readable activity description.
     */
    public function generateDescription(Model $model, string $event, array $oldAttributes, array $newAttributes): string
    {
        $modelLabel = Str::headline(class_basename($model));
        $recordTitle = $this->getRecordTitle($model, $oldAttributes, $newAttributes);
        $titleSuffix = $recordTitle ? " '{$recordTitle}'" : " #{$model->getKey()}";

        return match (strtolower($event)) {
            'created' => "Menambah {$modelLabel}{$titleSuffix}",
            'updated' => "Mengubah {$modelLabel}{$titleSuffix}",
            'deleted' => "Menghapus {$modelLabel}{$titleSuffix}",
            'restored' => "Memulihkan {$modelLabel}{$titleSuffix}",
            'forcedeleted' => "Menghapus permanen {$modelLabel}{$titleSuffix}",
            default => Str::headline($event) . " {$modelLabel}{$titleSuffix}",
        };
    }

    /**
     * Get a human-readable title for the model.
     */
    public function getRecordTitle(Model $model, array $old = [], array $new = []): ?string
    {
        $attributes = array_merge($model->getAttributes(), $old, $new);

        $candidates = [
            'nama_program_kerja',
            'nama_kegiatan',
            'nama_organization',
            'nama_employee',
            'nama_peserta',
            'nama_lengkap',
            'nama_siswa',
            'nama_pelatih',
            'nama_guru',
            'nama_panitia',
            'nama_item_anggaran',
            'nama_bidang',
            'nama_kelas',
            'nama_branch',
            'nama_ekstrakurikuler',
            'nama_kategori',
            'nama_tarif',
            'nama_barang',
            'nama_hari',
            'nama_jadwal',
            'nama',
            'name',
            'tahun_pelajaran',
            'judul',
            'title',
            'kode_program_kerja',
            'kode_aktivitas_kunci',
            'kode_outcome',
            'no_pengajuan',
            'no_group_cek',
            'nomor_surat',
            'indikator_outcome',
            'outcome',
            'output_outcome',
            'aktivitas_kunci',
            'keterangan',
        ];

        foreach ($candidates as $candidate) {
            if (! empty($attributes[$candidate]) && is_string($attributes[$candidate])) {
                return Str::limit(trim($attributes[$candidate]), 60);
            }
        }

        // Dynamic fallback: check any key starting with nama_ or ending with _name / _title / _judul
        foreach ($attributes as $k => $v) {
            if ((str_starts_with($k, 'nama_') || str_ends_with($k, '_name') || str_ends_with($k, '_title') || str_ends_with($k, '_judul')) && is_string($v) && trim($v) !== '') {
                return Str::limit(trim($v), 60);
            }
        }

        return $model->getKey() ? "#{$model->getKey()}" : null;
    }

    /**
     * Format raw database attributes into human-readable representation.
     */
    public function formatAttributes(Model $model, array $attributes): array
    {
        $formatted = [];
        $casts = $model->getCasts();

        foreach ($attributes as $key => $value) {
            // Skip internal secret / hash fields
            if (in_array($key, ['password', 'remember_token', 'token', 'secret', 'api_key', 'private_key', 'two_factor_secret', 'two_factor_recovery_codes', 'signature'], true)) {
                continue;
            }

            // 1. Resolve Foreign Keys (Prefix `id_*` and Suffix `*_id` and specialized FKs)
            $resolvedFk = $this->resolveForeignKey($model, $key, $value);
            if ($resolvedFk !== null) {
                $formatted[$resolvedFk['label']] = $resolvedFk['value'];
                continue;
            }

            // 2. Resolve Enums
            $resolvedEnum = $this->resolveEnum($casts, $key, $value);
            if ($resolvedEnum !== null) {
                $formatted[$this->formatLabel($key)] = $resolvedEnum;
                continue;
            }

            // 3. Resolve Dates
            $resolvedDate = $this->resolveDate($casts, $key, $value);
            if ($resolvedDate !== null) {
                $formatted[$this->formatLabel($key)] = $resolvedDate;
                continue;
            }

            // 4. Resolve Currency
            $resolvedCurrency = $this->resolveCurrency($key, $value);
            if ($resolvedCurrency !== null) {
                $formatted[$this->formatLabel($key)] = $resolvedCurrency;
                continue;
            }

            // 5. Default formatting (Boolean or Raw)
            $formatted[$this->formatLabel($key)] = is_bool($value) ? ($value ? 'Ya' : 'Tidak') : $value;
        }

        return $formatted;
    }

    /**
     * Resolve foreign key value to readable string.
     */
    protected function resolveForeignKey(Model $model, string $key, mixed $value): ?array
    {
        $isFkPattern = str_starts_with($key, 'id_') || str_ends_with($key, '_id') || str_ends_with($key, '_by');

        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            if ($isFkPattern) {
                return [
                    'label' => $this->formatLabel($key),
                    'value' => '-',
                ];
            }
            return null;
        }

        // 1. Check explicit predefined common mapping first
        if (isset(static::$commonFkMappings[$key])) {
            $mapping = static::$commonFkMappings[$key];
            $targetClass = $mapping['model'];
            $col = $mapping['column'];
            $fallbackCol = $mapping['fallback_column'] ?? null;
            $label = $mapping['label'];

            try {
                if (class_exists($targetClass)) {
                    $query = method_exists($targetClass, 'withTrashed') ? $targetClass::withTrashed() : $targetClass::query();
                    $found = $query->withoutGlobalScopes()->find($value);
                    if ($found) {
                        $readable = $found->{$col} ?? ($fallbackCol ? ($found->{$fallbackCol} ?? null) : null);
                        return [
                            'label' => $label,
                            'value' => $readable ? (string) $readable : (string) $value,
                        ];
                    }
                }
            } catch (\Throwable $e) {
                // Ignore and fallback
            }

            return [
                'label' => $label,
                'value' => (string) $value,
            ];
        }

        // 2. Check on-demand BelongsTo relationship on the model
        $relationCandidates = $this->getRelationMethodCandidates($key);
        foreach ($relationCandidates as $methodName) {
            if (method_exists($model, $methodName)) {
                try {
                    $relation = $model->$methodName();
                    if ($relation instanceof BelongsTo) {
                        $relatedInstance = $relation->withoutGlobalScopes()->find($value);
                        if ($relatedInstance) {
                            $readable = $this->getRecordTitle($relatedInstance);
                            return [
                                'label' => Str::headline($methodName),
                                'value' => $readable ?? (string) $value,
                            ];
                        }

                        return [
                            'label' => Str::headline($methodName),
                            'value' => (string) $value,
                        ];
                    }
                } catch (\Throwable $e) {
                    // Ignore and fallback
                }
            }
        }

        // 3. Fallback for unmapped FK column
        if ($isFkPattern) {
            $label = $this->formatLabel($key);
            return [
                'label' => $label,
                'value' => (string) $value,
            ];
        }

        return null;
    }

    /**
     * Generate potential BelongsTo method names from a foreign key column.
     */
    protected function getRelationMethodCandidates(string $key): array
    {
        $candidates = [];

        // e.g. id_kategori_aktor -> kategoriAktor
        if (str_starts_with($key, 'id_')) {
            $stripped = substr($key, 3);
            $candidates[] = Str::camel($stripped);
            // Handle common abbreviations like tgl -> tanggal
            if (str_starts_with($stripped, 'tgl_')) {
                $candidates[] = Str::camel('tanggal_' . substr($stripped, 4));
                $candidates[] = Str::camel('tanggal_' . substr($stripped, 4) . '_project');
            }
        }

        // e.g. kategori_aktor_id -> kategoriAktor
        if (str_ends_with($key, '_id')) {
            $stripped = substr($key, 0, -3);
            $candidates[] = Str::camel($stripped);
        }

        // e.g. created_by -> creator, user, createdBy
        if (str_ends_with($key, '_by')) {
            $candidates[] = Str::camel($key);
            $candidates[] = 'user';
        }

        $candidates[] = Str::camel($key);

        return array_unique($candidates);
    }

    /**
     * Resolve backed enum labels.
     */
    protected function resolveEnum(array $casts, string $key, mixed $value): ?string
    {
        if (! isset($casts[$key]) || $value === null) {
            return null;
        }

        $cast = $casts[$key];

        if (is_string($cast) && enum_exists($cast)) {
            try {
                $enumCase = $cast::tryFrom($value);
                if ($enumCase) {
                    if (method_exists($enumCase, 'getLabel')) {
                        return $enumCase->getLabel();
                    }
                    if (method_exists($enumCase, 'label')) {
                        return $enumCase->label();
                    }
                    if (property_exists($enumCase, 'name')) {
                        return Str::headline($enumCase->name);
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return null;
    }

    /**
     * Resolve and format date attributes.
     */
    protected function resolveDate(array $casts, string $key, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            $carbon = Carbon::instance($value);
            $hasTime = str_contains($key, 'time') || str_ends_with($key, '_at') || ($carbon->hour > 0 || $carbon->minute > 0);
            return $carbon->translatedFormat($hasTime ? 'd F Y H:i' : 'd F Y');
        }

        $isDateKey = str_contains($key, 'tanggal') ||
            str_contains($key, 'date') ||
            str_ends_with($key, '_at') ||
            str_contains($key, 'deadline') ||
            str_contains($key, 'batas_waktu');

        if ($isDateKey || (isset($casts[$key]) && in_array($casts[$key], ['date', 'datetime', 'immutable_date', 'immutable_datetime'], true))) {
            try {
                $carbon = Carbon::parse($value);
                $hasTime = str_contains($key, 'time') || str_ends_with($key, '_at') || ($carbon->hour > 0 || $carbon->minute > 0);

                return $carbon->translatedFormat($hasTime ? 'd F Y H:i' : 'd F Y');
            } catch (\Throwable $e) {
            }
        }

        return null;
    }

    /**
     * Resolve currency and financial fields.
     */
    protected function resolveCurrency(string $key, mixed $value): ?string
    {
        if (! is_numeric($value)) {
            return null;
        }

        // Exclude count / quantity / ratio / percentage keys
        $nonCurrencyKeywords = [
            'jumlah_siswa',
            'jumlah_peserta',
            'jumlah_jp',
            'jumlah_peserta_didik',
            'jumlah_guru',
            'kuantitas',
            'frekuensi',
            'volume',
            'q1_kuantitas',
            'q2_frekuensi',
            'q3_volume',
            'urutan',
            'order',
            'sort',
            'level',
            'tahun',
            'year',
            'month',
            'day',
            'rank',
            'persentase',
            'persen',
            'score',
            'target',
        ];

        if (in_array($key, $nonCurrencyKeywords, true) || str_contains($key, 'persen') || str_contains($key, 'score') || str_ends_with($key, '_jp')) {
            return null;
        }

        $currencyKeywords = [
            'anggaran',
            'nominal',
            'total_amount',
            'in_amount',
            'out_amount',
            'fee',
            'transport',
            'harga',
            'saldo',
            'total_budget_line',
            'total_pencairan',
            'jumlah_anggaran',
            'jumlah_biaya',
            'biaya',
            'honor',
            'tarif',
            'pengeluaran',
            'penerimaan',
            'defisit',
            'surplus',
            'plafon',
            'jumlah',
        ];

        foreach ($currencyKeywords as $keyword) {
            if (str_contains($key, $keyword)) {
                return 'Rp ' . number_format((float) $value, 0, ',', '.');
            }
        }

        return null;
    }

    /**
     * Format attribute column name to user-friendly label.
     */
    protected function formatLabel(string $key): string
    {
        if (str_starts_with($key, 'id_')) {
            $key = substr($key, 3);
        } elseif (str_ends_with($key, '_id')) {
            $key = substr($key, 0, -3);
        }

        return Str::headline(str_replace('_', ' ', $key));
    }
}

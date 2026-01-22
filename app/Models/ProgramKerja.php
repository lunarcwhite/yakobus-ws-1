<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;
use App\Enums\StatusApproval;
use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Utils\ScheduleConflictChecker;

class ProgramKerja extends Model
{
    use LogsActivity;

    protected $table = 'program_kerja';

    protected $casts = [
        'status_approval' => StatusApproval::class,
    ];

    protected $fillable = [
        'id_tahun_pelajaran',
        'id_bidang',
        'id_organization',
        'kode_program_kerja',
        'nama_program_kerja',
        'latar_belakang_kebutuhan_isu',
        'latar_belakang_konteks',
        'tanggal_mulai_rentang_program',
        'tanggal_selesai_rentang_program',
        'kriteria_sasaran_peserta',
        'keterangan',
        'status_approval',
        'status_changed_by',
        'status_phase',
        'id_tujuan_strategis',

        // tambahan
        'stamps_diajukan',
        'stamps_diapprove_kepala_unit',
        'stamps_diapprove_plh',
        'batas_waktu_diapprove',

    ];

    public function getIncompleteFields(): array
    {
        $missing = [];

        // 1. Field wajib utama
        if (is_null($this->nama_program_kerja)) {
            $missing[] = 'Nama Project';
        }

        if (is_null($this->id_tahun_pelajaran)) {
            $missing[] = 'Tahun Ajaran';
        }

        // if (is_null($this->id_bidang)) {
        //     $missing[] = 'Sector';
        // }

        if (is_null($this->latar_belakang_kebutuhan_isu)) {
            $missing[] = 'Latar Belakang Kebutuhan Isu';
        }

        if (is_null($this->latar_belakang_konteks)) {
            $missing[] = 'Latar Belakang Konteks';
        }

        if (
            is_null($this->tanggal_mulai_rentang_program) ||
            is_null($this->tanggal_selesai_rentang_program)
        ) {
            $missing[] = 'Tanggal Mulai dan Tanggal Selesai Project';
        }

        if (is_null($this->kriteria_sasaran_peserta)) {
            $missing[] = 'Kriteria Sasaran Peserta';
        }

        if (is_null($this->id_tujuan_strategis)) {
            $missing[] = 'Strategic Objectives';
        }

        // Outcome wajib ada
        if ($this->outcomes()->whereNotNull('outcome')->count() == 0) {
            $missing[] = 'Outcome';
        }

        foreach ($this->outcomes()->get() as $outcome) {
            if (
                $outcome->indikatorOutcome()
                ->whereNull('indikator_outcome')
                ->exists()
            ) {
                $missing[] = "Indikator Outcome '{$outcome->outcome}' Belum Terisi";
            }

            if (
                $outcome->outputOutcome()
                ->whereNull('output_outcome')
                ->exists()
            ) {
                $missing[] = "Output Kunci '{$outcome->outcome}' Belum Terisi";
            }
        }

        if ($this->sasaranPeserta()->whereNotNull('jumlah_peserta')->count() == 0) {
            $missing[] = 'Target Peserta';
        }

        if ($this->tanggalPelaksanaanKegiatan()->where('tanggal_mulai_kegiatan', '!=', null)->count() == 0) {
            $missing[] = 'Tanggal Pelaksanaan Event';
        }

        if ($this->aktor()->where('id_peran', 16)->where('id_employee', '!=', null)->count() == 0) {
            $missing[] = 'Tidak Ada RACI (Aktor) Dengan Peran PIC Project';
        }

        foreach (FaseAktifitas::all() as $fase) {
            $exists = $this->faseProgramKerja()
                ->where('id_fase_aktifitas', $fase->id)
                ->whereHas('aktivitasKunci', function ($query) {
                    // Cek jika ada baris yang kolom spesifiknya null
                    $query->whereNull('aktivitas_kunci');
                })
                ->exists();

            if ($exists) {
                $missing[] = "Ada data kosong pada Activity di {$fase->fase} phase";
            }
        }

        return $missing;
    }

    public function isComplete(): bool
    {
        return empty($this->getIncompleteFields());
    }

    public function getIncompleteTooltip(): ?string
    {
        $missing = $this->getIncompleteFields();

        if (empty($missing)) {
            return '✓ Data sudah lengkap';
        }

        $header = '⚠ Data belum terisi (' . count($missing) . ' item):';
        $divider = str_repeat('─', 25);
        $list = collect($missing)->map(fn($item) => "• {$item}")->implode("\n");

        return "{$header}\n{$divider}\n{$list}";
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $properties = $activity->properties;
        $attributes = $properties['attributes'] ?? [];
        $old = $properties['old'] ?? [];

        $dateFields = [
            'tanggal_mulai_rentang_program',
            'tanggal_selesai_rentang_program',
        ];

        foreach ($dateFields as $field) {

            if (isset($attributes[$field]) && $attributes[$field]) {
                try {

                    $attributes[$field] = Carbon::parse($attributes[$field])->translatedFormat('d F Y');
                } catch (\Exception $e) {
                }
            }

            if (isset($old[$field]) && $old[$field]) {
                try {
                    $old[$field] = Carbon::parse($old[$field])->translatedFormat('d F Y');
                } catch (\Exception $e) {
                }
            }
        }

        // 2. Define your mappings here
        // 'database_column' => ['ModelClass', 'column_to_show', 'Label For UI']
        $replacements = [
            // 'id_bidang' => [
            //     'model' => Bidang::class,
            //     'column' => 'nama_bidang',
            //     'label' => 'Bidang',
            // ],
            'id_organization' => [
                'model' => Organization::class,
                'column' => 'nama_organization',
                'label' => 'Unit Organization',
            ],
            'id_tahun_pelajaran' => [
                'model' => TahunPelajaran::class,
                'column' => 'tahun_pelajaran',
                'label' => 'Tahun Pelajaran',
            ],
            'id_tujuan_strategis' => [
                'model' => TujuanStrategis::class,
                'column' => 'tujuan_strategis',
                'label' => 'Tujuan Strategis',
            ],

            // Add 'status_approval' if you want to format numbers to text (e.g., 0 -> Pending)

        ];

        if (array_key_exists('status_approval', $attributes)) {
            $statusMap = [
                0 => 'Pending',
                1 => 'Approved',
                2 => 'Perlu Revisi',
                3 => 'Diajukan',
                4 => 'Diajukan Ke Executive Director',
            ];

            // Swap New Value
            $attributes['Status Approval'] = $statusMap[$attributes['status_approval']] ?? '-';
            unset($attributes['status_approval']);

            // Swap Old Value
            if (isset($old['status_approval'])) {
                $old['Status Approval'] = $statusMap[$old['status_approval']] ?? '-';
                unset($old['status_approval']);
            }
        }

        foreach ($replacements as $foreignKey => $config) {

            if (array_key_exists($foreignKey, $attributes)) {

                $newId = $attributes[$foreignKey];
                $newModel = $newId ? $config['model']::find($newId) : null;
                $newValText = $newModel ? $newModel->{$config['column']} : '-';

                $attributes[$config['label']] = $newValText;

                unset($attributes[$foreignKey]);

                if (isset($old[$foreignKey])) {
                    $oldId = $old[$foreignKey];
                    $oldModel = $oldId ? $config['model']::find($oldId) : null;
                    $oldValText = $oldModel ? $oldModel->{$config['column']} : '-';

                    $old[$config['label']] = $oldValText;

                    unset($old[$foreignKey]);
                }
            }
        }

        // 3. Put the modified arrays back into the activity properties
        $activity->properties = collect([
            'attributes' => $attributes,
            'old' => $old,
            'section' => 'Informasi project',
        ]);
    }

    // Relationships
    public function tahunPelajaran()
    {
        return $this->belongsTo(TahunPelajaran::class, 'id_tahun_pelajaran');
    }

    public function bidang()
    {
        return $this->belongsTo(Bidang::class, 'id_bidang');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->hasMany(TanggalPelaksanaanKegiatan::class, 'id_program_kerja');
    }

    public function sasaranPeserta()
    {
        return $this->hasMany(SasaranPesertaProgramKerja::class, 'id_program_kerja');
    }

    public function outcomes()
    {
        return $this->hasMany(Outcome::class, 'id_program_kerja');
    }

    public function faseProgramKerja()
    {
        return $this->hasMany(FaseProgramKerja::class, 'id_program_kerja');
    }

    public function aktor()
    {
        return $this->hasMany(Aktor::class, 'id_program_kerja');
    }

    public function firstAktor()
    {
        return $this->hasOne(Aktor::class, 'id_program_kerja');
    }

    public function revisiProgramKerja()
    {
        return $this->hasMany(RevisiProgramKerja::class, 'id_program_kerja');
    }

    public function anggaranProgramKerja()
    {
        return $this->hasMany(AnggaranProgramKerja::class, 'id_program_kerja');
    }

    public function updateAnggaranProgramKerja()
    {
        return $this->hasMany(UpdateAnggaranProgramKerja::class, 'id_program_kerja');
    }

    /**
     * Get all of the comments for the ProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function bulanPelaporanLPJ()
    {
        return $this->hasMany(BulanPelaporanLPJ::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the realisasiAnggaran for the ProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the realisasiAnggaran for the ProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function pengajuanPencairanAnggaran()
    {
        return $this->hasMany(PengajuanPencairanAnggaran::class, 'id_program_kerja', 'id');
    }

    public function pengajuanHonor()
    {
        return $this->hasMany(PengajuanHonor::class, 'id_program_kerja', 'id');
    }

    public function approvalProposal()
    {
        return $this->hasOne(ApprovalProposal::class, 'id_program_kerja', 'id');
    }

    /**
     * Get one of the prokerIsEkskur for the ProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function prokerIsEkskur()
    {
        return $this->hasMany(ProkerIsEkskur::class, 'id_program_kerja', 'id');
    }

    public function panitiaProgramKerja()
    {
        return $this->hasMany(PanitiaProgramKerja::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the daftarMateri for the ProgramKerja
     */
    public function daftarMateri(): HasMany
    {
        return $this->hasMany(DaftarMateri::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the daftarSDMBukanPanitia for the ProgramKerja
     */
    public function daftarSDMBukanPanitia(): HasMany
    {
        return $this->hasMany(DaftarSDMBukanPanitia::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the daftarKebutuhan for the ProgramKerja
     */
    public function daftarKebutuhan(): HasMany
    {
        return $this->hasMany(DaftarKebutuhan::class, 'id_program_kerja', 'id');
    }

    public function outputOutcome()
    {
        return $this->hasManyThrough(
            OutputOutcome::class,
            Outcome::class,
            'id_program_kerja', // Foreign key di Outcome
            'id_outcome', // Foreign key di OutputOutcome
            'id', // Local key di ProgramKerja
            'id', // Local key di Outcome
        );
    }

    public function aktivitasKunci()
    {
        return $this->hasManyThrough(
            AktivitasKunci::class,
            FaseProgramKerja::class,
            'id_program_kerja', // Foreign key di fase program kerja
            'id_fase_program_kerja', // Foreign key di aktifitas kunci
            'id', // Local key di ProgramKerja
            'id', // Local key di fase program kerja
        );
    }

    public function aktorPanitiaProgramKerja()
    {
        return $this->hasManyThrough(
            AktorPanitiaProgramKerja::class,
            PanitiaProgramKerja::class,
            'id_program_kerja', // Foreign key di fase program kerja
            'id_panitia_program_kerja', // Foreign key di aktifitas kunci
            'id', // Local key di ProgramKerja
            'id', // Local key di fase program kerja
        );
    }

    public function linimasaProgramKerja()
    {
        return $this->hasManyThrough(
            LinimasaProgramKerja::class,
            AktivitasKunci::class,
            // AktivitasKunci belongsTo FaseProgramKerja
            'id_fase_program_kerja',
            // Linimasa belongsTo AktivitasKunci
            'id_aktivitas_kunci',
            // ProgramKerja -> FaseProgramKerja
            'id',
            'id',
        );
    }

    public function tujuanStrategis()
    {
        return $this->belongsTo(TujuanStrategis::class, 'id_tujuan_strategis', 'id');
    }

    public function programOrganization()
    {
        return $this->belongsToMany(Organization::class, 'program_organization', 'id_program_kerja', 'id_organization')->using(ProgramOrganization::class);
        /**
         * Get the prokerPengembanganPembinaanHR associated with the ProgramKerja
         *
         * @return \Illuminate\Database\Eloquent\Relations\HasOne
         */
    }

    public function prokerPengembanganPembinaanHR(): HasOne
    {
        return $this->hasOne(ProkerIsPembinaanPengembanganHR::class, 'id_program_kerja', 'id');
    }

    public function penjadwalanAktivitas()
    {
        return $this->hasMany(PenjadwalanAktivitas::class, 'id_program_kerja', 'id');
    }

    public function catatanProgramKerja()
    {
        return $this->hasMany(CatatanProgramKerja::class, 'id_program_kerja', 'id');
    }

    public function getAnggaranUrl(): string
    {
        if ($this->anggaranProgramKerja) {
            return AnggaranProgramKerjaResource::getUrl('view', ['record' => $this->anggaranProgramKerja->first()->id]);
        }

        return AnggaranProgramKerjaResource::getUrl('create', ['record' => $this->id]);
    }

    public function canInputBudget(): bool
    {
        $user = auth()->user();
        return $user &&
            $user->hasRole(['KEPALA_UNIT', 'UNIT']) &&
            !$this->anggaranProgramKerja;
    }

    /**
     * Mendapatkan hasil pengecekan bentrok jadwal dalam bentuk HTML
     */
    public function getScheduleConflictAlert(): string
    {
        // Cek apakah ada tanggal pelaksanaan
        if ($this->tanggalPelaksanaanKegiatan()->doesntExist()) {
            return '';
        }

        return (new ScheduleConflictChecker())
            ->setActivities($this->tanggalPelaksanaanKegiatan)
            ->setOrganizationId($this->id_organization)
            ->ignoreRecordId($this->id)
            // Kita bisa tambahkan scope status, misal: hanya bandingkan dengan project yang sudah diajukan/approved
            ->setStatusScopes([
                StatusApproval::DIAJUKAN->value,
                StatusApproval::DIAPPROVE_KEPALA_UNIT->value,
                StatusApproval::DIAPPROVE_PLH->value,
            ])
            ->getFormattedHtmlResult();
    }
}

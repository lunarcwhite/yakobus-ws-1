<?php

namespace App\Services\Event;

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusPengajuanEventTambahan as Status;
use App\Models\PengajuanEventTambahan;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Event\GenerateOccuranceDatesProject;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** All mutations re-read and lock server records; drafts never enter operational tables. */
class PengajuanEventTambahanService
{
    private static ?\WeakMap $authorizedDeletions = null;

    public static function isDeletingFromService(TanggalPelaksanaanKegiatan $event): bool
    {
        return self::$authorizedDeletions !== null && isset(self::$authorizedDeletions[$event]);
    }

    public function canView(User $actor, ProgramKerja $project): bool
    {
        return $actor->hasRole(['SUPER_ADMIN', 'PLH'])
            || ($actor->hasRole(['UNIT', 'KEPALA_UNIT']) && in_array($project->id_organization, $actor->organizationIds()))
            || $this->isProjectPic($actor, $project);
    }

    private function isProjectPic(User $actor, ProgramKerja $project): bool
    {
        $employeeId = $actor->employee?->id;

        return $actor->hasRole('PIC') && $employeeId !== null && $project->aktor()
            ->where('id_employee', $employeeId)
            ->whereHas('peran', fn ($query) => $query->where('peran', 'PIC Project'))->exists();
    }

    public function canEdit(User $actor, PengajuanEventTambahan $request): bool
    {
        return $request->programKerja !== null && $this->canSubmit($actor, $request->programKerja)
            && in_array($request->status, [Status::DRAF, Status::DITOLAK_ED, Status::DITOLAK_KEPALA_UNIT], true);
    }

    public function saveDraft(User $actor, int $projectId, array $input, ?int $id = null, ?int $version = null): PengajuanEventTambahan
    {
        return DB::transaction(function () use ($actor, $projectId, $input, $id, $version) {
            $existing = $id === null ? null : PengajuanEventTambahan::query()->lockForUpdate()->findOrFail($id);
            $project = ProgramKerja::query()->lockForUpdate()->findOrFail($projectId);
            if (! $this->canSubmit($actor, $project)) {
                throw new AuthorizationException;
            }
            $request = $id === null ? new PengajuanEventTambahan([
                'id_program_kerja' => $project->id, 'created_by' => $actor->id, 'status' => Status::DRAF, 'version' => 1,
            ]) : $existing;
            if ($request->exists && ($request->id_program_kerja != $projectId || ! $this->canEdit($actor, $request))) {
                throw new AuthorizationException;
            }
            if ($request->exists && $request->version !== $version) {
                throw ValidationException::withMessages(['version' => 'Draf sudah berubah. Muat ulang sebelum menyimpan.']);
            }
            $validated = $this->validateInput($input);
            $request->fill(Arr::only($validated, ['data_event', 'tanpa_anggaran']));
            if ($request->exists) {
                $request->version++;
            }
            $request->save();
            $request->anggaran()->delete();
            foreach ($validated['anggaran'] as $row) {
                $request->anggaran()->create($row);
            }
            $this->history($request, $actor, 'simpan_draf', $request->status);

            return $request;
        });
    }

    public function validateInput(array $input): array
    {
        $rules = [
            'data_event' => ['required', 'array'],
            'data_event.nama_kegiatan' => ['required', 'string', 'max:255'],
            'data_event.alasan' => ['required', 'string', 'max:10000'],
            'data_event.tanggal_mulai_kegiatan' => ['required', 'date_format:Y-m-d'],
            'data_event.tanggal_selesai_kegiatan' => ['required', 'date_format:Y-m-d', 'after_or_equal:data_event.tanggal_mulai_kegiatan'],
            'data_event.jam_mulai' => ['required', 'date_format:H:i'],
            'data_event.jam_selesai' => ['required', 'date_format:H:i', 'after:data_event.jam_mulai'],
            'data_event.frekuensi' => ['required', 'integer', 'in:0,1,2,3,4,5,6,7', function ($attribute, $value, $fail) {
                $valid = is_int($value)
                    ? in_array($value, [0, 1, 2, 3, 4, 5, 6, 7], true)
                    : is_string($value) && in_array($value, ['0', '1', '2', '3', '4', '5', '6', '7'], true);
                if (! $valid) {
                    $fail('Frekuensi harus berupa nilai enum yang sah, tanpa konversi boolean atau pecahan.');
                }
            }],
            'data_event.pelaksanaan_termasuk_hari_weekend' => ['required', 'boolean'],
            'data_event.lokasi_kegiatan' => ['required', 'string', 'max:255'],
            'data_event.id_employee' => ['required', 'integer', 'exists:employee,id'],
            'data_event.id_status_warna_kegiatan' => ['required', 'integer', 'exists:status_warna_kegiatans,id'],
            'data_event.hari1' => ['nullable', 'required_if:data_event.frekuensi,4', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu'],
            'data_event.hari2' => ['nullable', 'required_if:data_event.frekuensi,4', 'different:data_event.hari1', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu'],
            'data_event.peserta' => ['sometimes', 'array', 'max:100'],
            'data_event.peserta.*.id_jenjang' => ['nullable', 'integer', 'exists:jenjang,id'],
            'data_event.peserta.*.id_satuan_peserta' => ['required', 'integer', 'exists:satuan_peserta,id'],
            'data_event.peserta.*.jumlah_peserta' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'tanpa_anggaran' => ['required', 'boolean'],
            'anggaran' => ['present', 'array', 'max:200'],
            'anggaran.*.id_item_anggaran' => ['required', 'integer', 'exists:item_anggaran,id'],
            'anggaran.*.id_sumber_dana' => ['required', 'integer', 'exists:sumber_danas,id'],
            'anggaran.*.keterangan' => ['nullable', 'string', 'max:10000'],
            'anggaran.*.harga_satuan' => ['required', 'numeric', 'min:0', 'decimal:0,5', 'max:9999999999999.99999'],
        ];
        foreach (['kuantitas' => 'satuan_kuantitas', 'frekuensi' => 'satuan_frekuensis', 'volume' => 'satuan_volumes'] as $name => $table) {
            $number = ['kuantitas' => 1, 'frekuensi' => 2, 'volume' => 3][$name];
            $rules["anggaran.*.q{$number}_{$name}"] = ['required', 'numeric', 'integer', 'min:1', 'max:2147483647'];
            $rules["anggaran.*.id_satuan_{$name}"] = ['required', 'integer', "exists:{$table},id"];
        }
        $data = validator($input, $rules)->validate();
        $data['data_event'] = Arr::only($data['data_event'], array_map(fn ($key) => substr($key, 11), array_filter(array_keys($rules), fn ($key) => str_starts_with($key, 'data_event.') && substr_count($key, '.') === 1)));
        if (($data['tanpa_anggaran'] && count($data['anggaran']) > 0) || (! $data['tanpa_anggaran'] && count($data['anggaran']) === 0)) {
            throw ValidationException::withMessages(['anggaran' => 'Rincian wajib sesuai pilihan ada/tanpa anggaran.']);
        }
        foreach ($data['anggaran'] as &$row) {
            $row = Arr::only($row, ['id_item_anggaran', 'id_sumber_dana', 'keterangan', 'q1_kuantitas', 'q2_frekuensi', 'q3_volume', 'id_satuan_kuantitas', 'id_satuan_frekuensi', 'id_satuan_volume', 'harga_satuan']);
            $total = \Brick\Math\BigDecimal::of($row['harga_satuan'])->multipliedBy($row['q1_kuantitas'])->multipliedBy($row['q2_frekuensi'])->multipliedBy($row['q3_volume'])->toScale(5);
            if ($total->isGreaterThan('9999999999999.99999')) {
                throw ValidationException::withMessages(['anggaran' => 'Total baris melampaui kapasitas nominal.']);
            }
            $row['total_budget_line'] = (string) $total;
        }
        unset($row);

        return $data;
    }

    public function canSubmit(User $actor, ProgramKerja $project): bool
    {
        if ($project->trashed() || $project->status_approval !== StatusApproval::DIAPPROVE_PLH) {
            return false;
        }

        if ($actor->hasRole('UNIT') && in_array($project->id_organization, $actor->organizationIds())) {
            return true;
        }

        return $this->isProjectPic($actor, $project);
    }

    public function submit(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $request = PengajuanEventTambahan::query()->lockForUpdate()->findOrFail($id);
            $project = ProgramKerja::query()->lockForUpdate()->findOrFail($request->id_program_kerja);
            if (! $this->canSubmit($actor, $project)) {
                throw new AuthorizationException;
            }
            if (! $request->status->canTransitionTo(Status::MENUNGGU_KEPALA_UNIT)) {
                throw ValidationException::withMessages(['status' => 'Pengajuan tidak dapat diajukan pada status ini.']);
            }

            $this->validateInput($this->input($request));
            $this->recordTransition($request, $actor, Status::MENUNGGU_KEPALA_UNIT, 'ajukan');
        });
    }

    public function input(PengajuanEventTambahan $request): array
    {
        return ['data_event' => $request->data_event, 'tanpa_anggaran' => $request->tanpa_anggaran, 'anggaran' => $request->anggaran()->get()->toArray()];
    }

    public function reviewEd(User $actor, int $id, bool $approve, ?string $note = null): void
    {
        validator(['catatan' => $note], ['catatan' => ['nullable', 'string', 'max:10000']])->validate();
        DB::transaction(function () use ($actor, $id, $approve, $note) {
            $request = PengajuanEventTambahan::query()->lockForUpdate()->findOrFail($id);
            if (! $actor->hasRole('PLH')) {
                throw new AuthorizationException;
            }
            // An approved retry never recreates an event, even after its later removal.
            if ($approve && $request->status === Status::DISETUJUI) {
                return;
            }
            $project = ProgramKerja::query()->lockForUpdate()->findOrFail($request->id_program_kerja);
            if ($request->status !== Status::MENUNGGU_ED || $project->status_approval !== StatusApproval::DIAPPROVE_PLH) {
                throw ValidationException::withMessages(['status' => 'Pengajuan tidak dapat diproses pada status ini.']);
            }
            if (! $approve && ! trim((string) $note)) {
                throw ValidationException::withMessages(['catatan' => 'Alasan penolakan wajib diisi.']);
            }
            if ($approve) {
                $validated = $this->validateInput($this->input($request));
                $pic = \App\Models\Employee::query()->lockForUpdate()->findOrFail($validated['data_event']['id_employee']);
                $picUser = $pic->user;
                if ($picUser === null) {
                    throw ValidationException::withMessages(['data_event.id_employee' => 'PIC event belum memiliki akun pengguna. Hubungi Super Admin untuk menyiapkan akun sebelum persetujuan.']);
                }
                // Use the established event responsibility role; never invent an account or password.
                $picUser->assignRole(\Spatie\Permission\Models\Role::findByName('PIC_EVENT', 'web'));
                $eventData = Arr::except($validated['data_event'], ['alasan', 'hari1', 'hari2', 'peserta']);
                $event = TanggalPelaksanaanKegiatan::create($eventData + ['id_program_kerja' => $project->id, 'is_active' => StatusActiveEvent::ACTIVE, 'is_event_tambahan' => true]);
                if ((int) $eventData['frekuensi'] === 4) {
                    $event->biWeeklyDates()->create(Arr::only($validated['data_event'], ['hari1', 'hari2']));
                }
                foreach ($validated['data_event']['peserta'] ?? [] as $row) {
                    $event->sasaranPeserta()->create(Arr::only($row, ['id_jenjang', 'id_satuan_peserta', 'jumlah_peserta']));
                }
                foreach ($validated['anggaran'] as $row) {
                    $line = $event->anggaranProgramKerja()->create(Arr::except($row, ['total_budget_line']) + ['id_program_kerja' => $project->id, 'input_phase' => 'Planning']);
                    if (! \Brick\Math\BigDecimal::of((string) $line->fresh()->total_budget_line)->isEqualTo($row['total_budget_line'])) {
                        throw ValidationException::withMessages(['anggaran' => 'Hasil kalkulasi operasional berbeda dari rincian yang diperiksa. Persetujuan dibatalkan; periksa presisi nominal sebelum mengajukan kembali.']);
                    }
                }
                // Synchronous generation participates in the same transaction: no half-created event/job.
                app(GenerateOccuranceDatesProject::class)->execute($event);
                if (! $event->tanggalFrekuensiPelaksanaanProject()->exists()) {
                    throw ValidationException::withMessages(['data_event' => 'Rentang dan hari tidak menghasilkan jadwal. Perbaiki pengajuan.']);
                }
                if ((int) $eventData['frekuensi'] === 0) {
                    $event->tanggalFrekuensiPelaksanaanProject()->update(['tanggal_selesai' => $event->tanggal_selesai_kegiatan]);
                }
                $request->id_tanggal_pelaksanaan_kegiatan = $event->id;
                $this->invalidateAfterCommit($project);
            }
            $this->recordTransition($request, $actor, $approve ? Status::DISETUJUI : Status::DITOLAK_ED, $approve ? 'setujui_ed' : 'tolak_ed', $note);
        });
    }

    public function remove(User $actor, int $id, string $note, bool $delete = false): void
    {
        DB::transaction(function () use ($actor, $id, $note, $delete) {
            if (! $actor->hasRole('SUPER_ADMIN')) {
                throw new AuthorizationException;
            }
            validator(['catatan' => $note], ['catatan' => ['required', 'string', 'max:10000']])->validate();
            $request = PengajuanEventTambahan::query()->lockForUpdate()->findOrFail($id);
            if ($request->id_tanggal_pelaksanaan_kegiatan !== null) {
                $event = TanggalPelaksanaanKegiatan::query()->lockForUpdate()->findOrFail($request->id_tanggal_pelaksanaan_kegiatan);
                // Preserve all proposal/financial dependencies; removal uses the existing inactive lifecycle.
                $event->update(['is_active' => StatusActiveEvent::NON_ACTIVE]);
                $this->invalidateAfterCommit($event->programKerja);
            }
            $this->history($request, $actor, $delete ? 'hapus_pengajuan' : 'batalkan', Status::DIBATALKAN, $note);
            $request->update(['status' => Status::DIBATALKAN]);
            if ($delete) {
                $request->delete();
            }
        });
    }

    /** Physical deletion is allowed only for unused additions, never by cascading operational history. */
    public function deleteEvent(User $actor, int $eventId, string $note): void
    {
        DB::transaction(function () use ($actor, $eventId, $note) {
            if (! $actor->hasRole('SUPER_ADMIN')) {
                throw new AuthorizationException;
            }
            validator(['catatan' => $note], ['catatan' => ['required', 'string', 'max:10000']])->validate();
            $request = PengajuanEventTambahan::withTrashed()->where('id_tanggal_pelaksanaan_kegiatan', $eventId)->lockForUpdate()->firstOrFail();
            $event = TanggalPelaksanaanKegiatan::query()->lockForUpdate()->findOrFail($eventId);
            $owned = [
                'tanggal_pelaksanaan_kegiatan' => [$eventId],
                'tanggal_frekuensi_pelaksanaan_projects' => $event->tanggalFrekuensiPelaksanaanProject()->pluck('id')->all(),
                'anggaran_program_kerja' => $event->anggaranProgramKerja()->pluck('id')->all(),
                'sasaran_peserta_program_kerja' => $event->sasaranPeserta()->pluck('id')->all(),
                'bi_weekly_dates' => $event->biWeeklyDates()->pluck('id')->all(),
            ];
            // Database metadata proves each physical FK/column, including future dependencies.
            foreach (Schema::getTables() as $table) {
                foreach (Schema::getForeignKeys($table['name']) as $key) {
                    $targetIds = $owned[$key['foreign_table']] ?? [];
                    if ($targetIds === [] || in_array($table['name'], array_keys($owned), true) || $table['name'] === 'pengajuan_event_tambahan') {
                        continue;
                    }
                    if (count($key['columns']) !== 1 || $key['foreign_columns'] !== ['id']) {
                        throw ValidationException::withMessages(['event' => 'Relasi gabungan perlu ditinjau sebelum event dihapus.']);
                    }
                    if (DB::table($table['name'])->whereIn($key['columns'][0], $targetIds)->exists()) {
                        throw ValidationException::withMessages(['event' => 'Event memiliki data terkait ('.$table['name'].'). Gunakan pembatalan/nonaktif agar riwayat tetap utuh.']);
                    }
                }
            }
            $this->history($request, $actor, 'hapus_event', Status::DIBATALKAN, $note);
            $request->update(['status' => Status::DIBATALKAN]);
            $event->anggaranProgramKerja()->get()->each->delete();
            $event->sasaranPeserta()->get()->each->delete();
            $event->biWeeklyDates()->delete();
            $event->tanggalFrekuensiPelaksanaanProject()->get()->each->delete();
            self::$authorizedDeletions ??= new \WeakMap;
            self::$authorizedDeletions[$event] = true;
            try {
                $event->delete();
            } finally {
                unset(self::$authorizedDeletions[$event]);
            }
            $this->invalidateAfterCommit($event->programKerja);
        });
    }

    private function invalidateAfterCommit(ProgramKerja $project): void
    {
        DB::afterCommit(function () use ($project) {
            \App\Utils\Cache\CacheStd::incrementProjectsCacheVersion();
            \App\Utils\Cache\CacheStd::clearProgramKerjaCache((int) $project->id_organization, $project->id_tahun_pelajaran);
            \App\Utils\Budget\BudgetItemCounter::clearMemoizedCounts();
            \App\Utils\Budget\UnitBudgetCalculationHelper::clearMemoizedCalculations();
        });
    }

    public function reviewUnit(User $actor, int $id, bool $approve, ?string $note = null): void
    {
        validator(['catatan' => $note], ['catatan' => ['nullable', 'string', 'max:10000']])->validate();
        DB::transaction(function () use ($actor, $id, $approve, $note) {
            $request = PengajuanEventTambahan::query()->lockForUpdate()->findOrFail($id);
            $project = ProgramKerja::query()->findOrFail($request->id_program_kerja);
            if (! $actor->hasRole('KEPALA_UNIT') || ! in_array($project->id_organization, $actor->organizationIds())) {
                throw new AuthorizationException;
            }
            if ($request->status !== Status::MENUNGGU_KEPALA_UNIT || $project->status_approval !== StatusApproval::DIAPPROVE_PLH) {
                throw ValidationException::withMessages(['status' => 'Pengajuan tidak dapat diproses pada status ini.']);
            }
            if (! $approve && ! trim((string) $note)) {
                throw ValidationException::withMessages(['catatan' => 'Alasan penolakan wajib diisi.']);
            }
            $this->recordTransition($request, $actor, $approve ? Status::MENUNGGU_ED : Status::DITOLAK_KEPALA_UNIT, $approve ? 'teruskan' : 'tolak', $note);
        });
    }

    private function recordTransition(PengajuanEventTambahan $request, User $actor, Status $next, string $action, ?string $note = null): void
    {
        $before = $request->status;
        if (! $before->canTransitionTo($next)) {
            throw ValidationException::withMessages(['status' => 'Perubahan status tidak diizinkan.']);
        }
        $this->history($request, $actor, $action, $next, $note);
        $request->update(['status' => $next]);
    }

    private function history(PengajuanEventTambahan $request, User $actor, string $action, Status $next, ?string $note = null): void
    {
        $snapshot = $this->input($request);
        $rows = collect($snapshot['anggaran']);
        $items = \App\Models\ItemAnggaran::with('kategoriItemAnggaran')->whereKey($rows->pluck('id_item_anggaran'))->get();
        $snapshot['labels'] = [
            'project' => $request->programKerja?->nama_program_kerja,
            'unit' => $request->programKerja?->organization?->nama_organization,
            'pic' => \App\Models\Employee::find($snapshot['data_event']['id_employee'])?->nama,
            'classification' => \App\Models\StatusWarnaKegiatan::find($snapshot['data_event']['id_status_warna_kegiatan'])?->status,
            'items' => $items->pluck('nama_item_anggaran', 'id')->all(),
            'categories' => $items->mapWithKeys(fn ($item) => [$item->id => $item->kategoriItemAnggaran?->nama_kategori_item_anggaran])->all(),
            'sources' => \App\Models\SumberDana::whereKey($rows->pluck('id_sumber_dana'))->pluck('sumber_dana', 'id')->all(),
            'quantities' => \App\Models\SatuanKuantitas::whereKey($rows->pluck('id_satuan_kuantitas'))->pluck('satuan_kuantitas', 'id')->all(),
            'frequencies' => \App\Models\SatuanFrekuensi::whereKey($rows->pluck('id_satuan_frekuensi'))->pluck('satuan_frekuensi', 'id')->all(),
            'volumes' => \App\Models\SatuanVolume::whereKey($rows->pluck('id_satuan_volume'))->pluck('satuan_volume', 'id')->all(),
            'grades' => \App\Models\Jenjang::whereKey(collect($snapshot['data_event']['peserta'] ?? [])->pluck('id_jenjang'))->pluck('jenjang', 'id')->all(),
            'groups' => \App\Models\SatuanPeserta::whereKey(collect($snapshot['data_event']['peserta'] ?? [])->pluck('id_satuan_peserta'))->pluck('satuan_peserta', 'id')->all(),
        ];
        $snapshot['event_id'] = $request->id_tanggal_pelaksanaan_kegiatan;
        $request->riwayat()->create([
            'actor_id' => $actor->id,
            'aksi' => $action,
            'status_sebelum' => $request->status->value,
            'status_sesudah' => $next->value,
            'catatan' => $note,
            'version' => $request->version,
            'snapshot' => $snapshot,
        ]);
    }
}

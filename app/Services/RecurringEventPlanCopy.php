<?php

namespace App\Services;

use App\Enums\StatusPerencanaan;
use App\Models\TanggalFrekuensiPelaksanaanProject as Frequency;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecurringEventPlanCopy
{
    // Explicit planning fields only: no actuals, files, approvals or financial records.
    private const RELATIONS = [
        'daftarMateri' => ['label' => 'Materi', 'fields' => ['materi', 'deskripsi', 'keterangan', 'id_output_outcome']],
        'panitiaEvent' => ['label' => 'Panitia', 'fields' => ['id_peran_panitia', 'tugas'], 'child' => 'aktorPanitiaProgramKerja', 'childFields' => ['id_employee', 'sumber']],
        'kebutuhanEvent' => ['label' => 'Kebutuhan', 'fields' => ['penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'], 'child' => 'rincianKebutuhanEvent', 'childFields' => ['item_kebutuhan', 'jumlah', 'durasi']],
        'rundownTanggal' => ['label' => 'Tanggal rundown', 'fields' => ['tanggal', 'keterangan'], 'child' => 'rundownEvent', 'childFields' => ['jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi']],
        'daftarSdmNonPanitia' => ['label' => 'SDM non-panitia', 'fields' => ['peran', 'tugas'], 'child' => 'aktorSdmBukanPanitia', 'childFields' => ['nama', 'sumber']],
    ];

    private function accessible(): Builder
    {
        abort_unless(auth()->user()?->hasRole(['PIC', 'PIC_EVENT']), 403);

        return QueryUtils::applyAccessControl(Frequency::query()->where('is_active', true), 'tanggalPelaksanaanKegiatan.programKerja');
    }

    private function target(Frequency $target, bool $lock = false): Frequency
    {
        $query = $this->accessible()->whereKey($target->getKey());
        $fresh = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($fresh, 403);
        if (! $fresh->isRecurringPerencanaanEligible() || ! in_array($fresh->status_perencanaan, [null, StatusPerencanaan::REJECTED], true)) {
            $this->invalid('Tujuan harus berupa perencanaan berulang yang masih draft atau ditolak.');
        }
        if (! $fresh->tanggal_mulai || ! $fresh->tanggalPelaksanaanKegiatan?->id_program_kerja) {
            $this->invalid('Tanggal atau program kerja tujuan belum lengkap.');
        }

        return $fresh;
    }

    private function sources(Frequency $target): Builder
    {
        return $this->accessible()
            ->whereKeyNot($target->id)
            ->where('status_perencanaan', StatusPerencanaan::APPROVED)
            ->where('tanggal_mulai', '<', $target->tanggal_mulai)
            ->whereHas('tanggalPelaksanaanKegiatan', fn (Builder $q) => $q->where('id_program_kerja', $target->tanggalPelaksanaanKegiatan->id_program_kerja));
    }

    public function options(Frequency $target): array
    {
        $target = $this->target($target);

        return $this->sources($target)->with('tanggalPelaksanaanKegiatan')->orderByDesc('tanggal_mulai')->get()
            ->mapWithKeys(fn (Frequency $source) => [$source->id => $this->label($source)])->all();
    }

    private function label(Frequency $record): string
    {
        return $this->schedule($record).' — '.$record->tanggalPelaksanaanKegiatan->nama_kegiatan.' (#'.$record->id.')';
    }

    private function schedule(Frequency $record): string
    {
        return Carbon::executeWithLocale('id', fn () => \App\Utils\Event\DisplayJadwalPelaksanaan::getDetailState($record));
    }

    private function source(Frequency $target, int $sourceId): Frequency
    {
        $source = $this->sources($target)->whereKey($sourceId)->first();
        if (! $source) {
            $this->invalid('Pilih frekuensi sebelumnya yang aktif, sudah disetujui, dan berada dalam program kerja serta akses Anda.');
        }
        $relations = ['linimasaProgramKerja', 'tanggalPelaksanaanKegiatan'];
        foreach (self::RELATIONS as $relation => $config) {
            $relations[] = isset($config['child']) ? $relation.'.'.$config['child'] : $relation;
        }
        $source->load($relations);
        if ($this->timeline($source)->isEmpty()) {
            $this->invalid('Frekuensi sumber belum memiliki linimasa rencana selain Desain. Tidak ada penggantian data.');
        }

        return $source;
    }

    private function timeline(Frequency $source)
    {
        return $source->linimasaProgramKerja->reject(fn ($item) => $item->input_phase === 'Design');
    }

    public function summary(Frequency $target, int $sourceId): array
    {
        $target = $this->target($target);
        $source = $this->source($target, $sourceId);
        $rows = [];
        foreach (self::RELATIONS as $relation => $config) {
            $rows[] = ['label' => $config['label'], 'source' => $source->$relation->count(), 'target' => $target->$relation()->count()];
        }
        $rows[] = ['label' => 'Linimasa selain Desain', 'source' => $this->timeline($source)->count(), 'target' => $target->linimasaProgramKerja->reject(fn ($item) => $item->input_phase === 'Design')->count()];

        return [
            'source' => ['name' => $source->tanggalPelaksanaanKegiatan->nama_kegiatan, 'schedule' => $this->schedule($source)],
            'target' => ['name' => $target->tanggalPelaksanaanKegiatan->nama_kegiatan, 'schedule' => $this->schedule($target)],
            'rows' => $rows,
        ];
    }

    public function execute(Frequency $target, int $sourceId): void
    {
        DB::transaction(function () use ($target, $sourceId) {
            $target = $this->target($target, lock: true);
            $source = $this->source($target, $sourceId);
            $days = (int) Carbon::parse($source->tanggal_mulai)->diffInDays(Carbon::parse($target->tanggal_mulai), false);
            $materials = [];
            // Delete children explicitly as well: do not depend on database cascade configuration.
            foreach (array_reverse(self::RELATIONS, true) as $relation => $config) {
                foreach ($target->$relation()->get() as $old) {
                    if (isset($config['child'])) {
                        $old->{$config['child']}()->delete();
                    }
                    $old->delete();
                }
            }
            foreach (self::RELATIONS as $relation => $config) {
                foreach ($source->$relation as $item) {
                    $data = $item->only($config['fields']);
                    foreach (['tanggal', 'tanggal_mulai_dibutuhkan'] as $date) {
                        if (isset($data[$date])) {
                            $data[$date] = Carbon::parse($data[$date])->addDays($days)->toDateString();
                        }
                    }
                    $new = $target->$relation()->create($data);
                    if ($relation === 'daftarMateri') {
                        $materials[$item->id] = $new->id;
                    }
                    if (isset($config['child'])) {
                        foreach ($item->{$config['child']} as $child) {
                            $childData = $child->only($config['childFields']);
                            if (isset($childData['id_daftar_materi'])) {
                                $oldId = $childData['id_daftar_materi'];
                                if (! isset($materials[$oldId])) {
                                    $this->invalid('Materi rundown sumber tidak berada dalam frekuensi sumber. Salinan dibatalkan.');
                                }
                                $childData['id_daftar_materi'] = $materials[$oldId];
                            }
                            $new->{$config['child']}()->create($childData);
                        }
                    }
                }
            }
            // Bulk deletion avoids completion hooks submitting an incomplete copy midway.
            $target->linimasaProgramKerja()->where(fn (Builder $q) => $q->whereNull('input_phase')->orWhere('input_phase', '!=', 'Design'))->delete();
            foreach ($this->timeline($source) as $item) {
                $data = $item->only(['id_aktivitas_kunci', 'id_employee', 'kegiatan', 'output', 'input_phase', 'slug']);
                foreach (['rencana_mulai', 'rencana_selesai'] as $date) {
                    $data[$date] = $item->$date === null ? null : Carbon::parse($item->$date)->addDays($days)->toDateString();
                }
                if ($data['slug'] !== null) {
                    $data['slug'] = preg_replace('/^'.preg_quote((string) $source->id, '/').'(?=\/|\?|$)/', (string) $target->id, $data['slug']);
                }
                $target->linimasaProgramKerja()->create([...$data, 'status' => 0, 'aktual_selesai' => null, 'url_file' => null]);
            }
        });
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['source_event' => $message]);
    }
}

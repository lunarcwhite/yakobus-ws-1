<?php

namespace App\Console\Commands;

use App\Enums\StatusPerencanaan;
use App\Models\LinimasaEventFrekuensi as Timeline;
use App\Models\TanggalFrekuensiPelaksanaanProject as Frequency;
use App\Models\TanggalPelaksanaanKegiatan as Event;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;

class ReconcileForumAugustTimeline extends Command
{
    protected $signature = 'event:reconcile-forum-august
        {--dry-run : Buat rencana tanpa menulis data bisnis}
        {--apply : Terapkan rencana yang sudah ditinjau}
        {--database= : Mode lanjutan: nama database yang secara eksplisit dituju}
        {--plan= : Mode lanjutan: nama file JSON pada disk private local/reconciliations}
        {--expect= : Mode lanjutan: SHA256 file rencana yang disetujui}
        {--operator= : Mode lanjutan: ID akun SUPER_ADMIN pelaksana}
        {--reason= : Mode lanjutan: alasan koreksi yang dicatat pada audit}';

    protected $description = 'Samakan seluruh rencana linimasa Agustus 19329 dengan Juli 19328; pertahankan approval dan arsip bukti Agustus';

    private const KEY = 'forum-382-august-19329-v2';

    private const TARGET_IDS = [5128, 5129, 5130, 5131, 5132, 5133, 5134, 5135, 5140, 5143, 5151, 5177, 5178, 5179, 5180, 5181, 5182, 5183, 5184, 5185, 5186];

    private const PAIRS = [
        5128 => 531, 5129 => 532, 5130 => 533, 5131 => 534, 5132 => 535,
        5133 => 536, 5134 => 537, 5135 => 538, 5183 => 539, 5184 => 540,
        5185 => 541, 5186 => 542, 5140 => 543, 5151 => 554, 5177 => 555,
        5178 => 556, 5182 => 560,
    ];

    private const MISSING_IDS = [548, 1444, 1445, 2732, 5091];

    private const ARCHIVE_IDS = [5143, 5179, 5180, 5181];

    public function handle(): int
    {
        $originalUser = Auth::user();
        try {
            $this->require((bool) $this->option('dry-run') !== (bool) $this->option('apply'), 'Pilih tepat satu mode: --dry-run atau --apply.');
            // A separate CLI contract: no application user is inferred or impersonated.
            $simple = collect(['database', 'plan', 'expect', 'operator', 'reason'])
                ->every(fn ($option) => $this->option($option) === null);
            $database = DB::connection()->getDatabaseName();
            $this->line('Database aktif: '.$database);
            if (! $simple) {
                $this->require($this->option('database') === $database, 'Nama --database harus sama dengan koneksi aktif.');
            }
            $filename = $simple ? 'forum-19329-v2-'.hash('sha256', $database).'.json' : $this->option('plan');
            $this->require(is_string($filename) && preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]*\.json\z/', $filename) === 1, 'Isi --plan dengan nama file JSON tanpa direktori.');
            $path = 'reconciliations/'.$filename;
            $disk = Storage::disk('local');
            $this->require(config('filesystems.disks.local.driver') === 'local', 'Rencana harus disimpan pada disk local private.');

            if ($this->option('dry-run')) {
                $this->require($simple || ! $disk->exists($path), 'File rencana sudah ada; gunakan nama baru agar rencana sebelumnya tidak tertimpa.');
                $plan = DB::transaction(fn () => $this->buildPlan($this->snapshot()));
                $json = $this->json($plan);
                if ($disk->exists($path)) {
                    $this->require(hash_equals(hash('sha256', $disk->get($path)), hash('sha256', $json)), 'Rencana tersimpan berbeda dari data saat ini; hentikan dan lakukan audit ulang.');
                } else {
                    $this->require($disk->put($path, $json), 'Gagal menyimpan rencana; tidak ada perubahan bisnis.');
                }
                $this->table(['Tindakan', 'ID', 'Kegiatan', 'Rencana baru'], array_map(fn ($op) => [
                    $op['type'], $op['id'], $op['task'], $op['type'] === 'archive_task' ? 'Arsip audit; file bukti tetap' : $op['data']['rencana_mulai'].' / '.$op['data']['rencana_selesai'],
                ], $plan['operations']));
                $this->line('SHA256: '.hash('sha256', $json));
                $this->line('Rencana: '.$disk->path($path));
                $this->info('DRY-RUN: seluruh 22 tugas mengikuti rencana Juli, termasuk KSP; tanggal bergeser +28 hari.');
                $this->line('Tugas khusus Agustus diarsipkan pada audit. Bukti/aktual pasangan yang tetap, file bukti arsip, Approved dan data Persiapan dipertahankan.');

                return self::SUCCESS;
            }

            $this->require($disk->exists($path), 'File rencana tidak ditemukan. Jalankan --dry-run terlebih dahulu.');
            $json = $disk->get($path);
            $digest = hash('sha256', $json);
            if (! $simple) {
                $this->require(is_string($this->option('expect')) && hash_equals($digest, $this->option('expect')), 'SHA256 --expect tidak cocok dengan file rencana.');
            }
            $plan = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            $this->require(($plan['repair_key'] ?? null) === self::KEY && ($plan['database'] ?? null) === $database, 'Identitas rencana/database tidak sesuai kasus ini.');
            $reason = $simple ? 'Koreksi penarikan Juli ke Agustus melalui command sistem; approval Kepala Unit tetap berlaku.' : $this->option('reason');
            $this->require(is_string($reason) && mb_strlen(trim($reason)) >= 10, 'Alasan --reason wajib diisi minimal 10 karakter.');
            $operator = null;
            if (! $simple) {
                $this->require(ctype_digit((string) $this->option('operator')), 'ID --operator wajib diisi.');
                $operator = User::findOrFail((int) $this->option('operator'));
                $this->require($operator->spatieHasRole('SUPER_ADMIN'), 'Operator harus memiliki role SUPER_ADMIN asli.');
            }
            $this->require((bool) config('activitylog.enabled'), 'Audit log harus aktif untuk menerapkan rekonsiliasi.');
            $this->require((new Activity)->getConnection()->getName() === DB::connection()->getName(), 'Audit dan data bisnis harus memakai koneksi yang sama agar rollback atomik.');
            if ($simple) {
                Auth::forgetUser();
            } else {
                Auth::setUser($operator);
            }

            $result = DB::transaction(function () use ($plan, $digest, $operator, $reason) {
                $before = $this->snapshot();
                $journals = Activity::query()->where('log_name', 'data_reconciliation')->where('event', 'reconciled')
                    ->where('subject_type', Frequency::class)->where('subject_id', 19329)->get()
                    ->filter(fn ($entry) => $entry->properties->get('repair_key') === self::KEY);
                $this->require($journals->count() <= 1, 'Ditemukan jurnal rekonsiliasi ganda. Perlu audit manual.');
                if ($journals->count() === 1) {
                    $journal = $journals->sole();
                    $this->require($journal->properties->get('plan_sha256') === $digest, 'Kasus ini sudah diterapkan dengan rencana lain.');
                    $this->require($journal->properties->get('after') === $before, 'Data telah berubah sesudah rekonsiliasi; tidak ada penulisan ulang.');

                    return 'Sudah diterapkan, tanpa perubahan tambahan. Audit ID '.$journal->id;
                }
                $this->require(($plan['before'] ?? null) === $before, 'Data berubah sejak dry-run; hentikan dan lakukan audit ulang.');
                $expected = $this->buildPlan($before);
                $this->require($expected === $plan, 'Isi rencana tidak cocok dengan aturan koreksi tetap.');

                foreach ($expected['operations'] as $operation) {
                    if ($operation['type'] === 'update_plan') {
                        $row = Timeline::query()->where('id_tgl_frekuensi', 19329)->findOrFail($operation['id']);
                        $row->fill($operation['data'])->save();
                    } elseif ($operation['type'] === 'archive_task') {
                        // Archive the complete row in the mandatory journal below. Do not invoke
                        // the model's deleted hook: it permanently deletes the attached file.
                        $deleted = DB::table('linimasa_event_frekuensis')->where('id_tgl_frekuensi', 19329)->where('id', $operation['id'])->delete();
                        $this->require($deleted === 1, 'Baris arsip tidak ditemukan; transaksi dibatalkan.');
                    } else {
                        Timeline::create($operation['data']);
                    }
                }
                $after = $this->snapshot();
                $this->verifyAfter($before, $after, $expected['operations']);
                $target = Frequency::withoutGlobalScopes()->findOrFail(19329);
                $logger = activity('data_reconciliation')->performedOn($target);
                $logger = $operator === null ? $logger->causedByAnonymous() : $logger->causedBy($operator);
                $journal = $logger->event('reconciled')
                    ->withProperties(['repair_key' => self::KEY, 'plan_sha256' => $digest, 'reason' => trim($reason),
                        'execution_context' => $operator === null ? 'console_system' : 'application_user',
                        'archived_timeline' => collect($before['timeline'])->whereIn('id', self::ARCHIVE_IDS)->values()->all(),
                        'before' => $before, 'after' => $after, 'operations' => $expected['operations'], 'approval_preserved' => true])
                    ->log('Rekonsiliasi linimasa Agustus Forum Kurikulum tanpa mengubah persetujuan Kepala Unit');
                $this->require($journal !== null && $journal->exists, 'Jurnal audit tidak tersimpan; transaksi dibatalkan.');

                return 'Rekonsiliasi tersimpan. Audit ID '.$journal->id;
            });
            $this->info($result);

            return self::SUCCESS;
        } catch (\Throwable $error) {
            report($error);
            $this->error($error->getMessage());

            return self::FAILURE;
        } finally {
            if ($originalUser !== null) {
                Auth::setUser($originalUser);
            } else {
                Auth::forgetUser();
            }
        }
    }

    private function snapshot(): array
    {
        $event = Event::withoutGlobalScopes()->lockForUpdate()->findOrFail(382);
        $frequencies = Frequency::withoutGlobalScopes()->whereIn('id', [19328, 19329])->orderBy('id')->lockForUpdate()->get();
        $this->require($frequencies->count() === 2, 'Frekuensi sumber/tujuan tidak lengkap.');
        $rows = Timeline::query()->whereIn('id_tgl_frekuensi', [19328, 19329])->orderBy('id')->lockForUpdate()->get();
        $snapshot = ['event' => $event->getAttributes(), 'frequencies' => $frequencies->map->getAttributes()->all(),
            'timeline' => $rows->map->getAttributes()->all(), 'related' => []];
        // Protect planning/preparation output consumers as well; this command must not regenerate them.
        foreach ($frequencies as $frequency) {
            foreach (['daftarMateri', 'panitiaEvent', 'kebutuhanEvent', 'rundownTanggal', 'daftarSdmNonPanitia',
                'daftarMateriPersiapan', 'panitiaEventPersiapan', 'kebutuhanEventPersiapan', 'rundownPersiapan', 'daftarSdmPersiapan'] as $relation) {
                $snapshot['related'][$frequency->id][$relation] = $frequency->$relation()->orderBy('id')->lockForUpdate()->get()->map->getAttributes()->all();
            }
        }

        // JSON-normalize object keys and numeric types identically for plan files and database audit properties.
        return json_decode($this->json($snapshot), true, 512, JSON_THROW_ON_ERROR);
    }

    private function buildPlan(array $before): array
    {
        $event = $before['event'];
        $source = $before['frequencies'][0];
        $target = $before['frequencies'][1];
        $this->require((int) $event['id_program_kerja'] === 35 && $event['nama_kegiatan'] === 'Forum Pertemuan Bulanan dengan Tim Kurikulum Semester 1' && (int) $event['frekuensi'] === 3, 'Identitas event tidak cocok dengan kasus audit.');
        foreach ([$source, $target] as $frequency) {
            $this->require((int) $frequency['id_tanggal_pelaksanaan_kegiatan'] === 382 && (int) $frequency['status_perencanaan'] === StatusPerencanaan::APPROVED->value && (int) $frequency['id_employee'] === 24 && (int) $frequency['is_active'] === 1, 'Relasi, PIC, status Approved atau keaktifan frekuensi tidak sesuai audit.');
        }
        $this->require($source['tanggal_mulai'] === '2026-07-13' && $source['tanggal_selesai'] === '2026-07-13' && $target['tanggal_mulai'] === '2026-08-10' && $target['tanggal_selesai'] === '2026-08-10', 'Jadwal sumber/tujuan tidak sesuai audit.');
        $this->require($target['pelaksanaan_submitted_at'] === null && $target['lpj_submitted_at'] === null, 'Pelaksanaan/LPJ sudah submitted; hentikan koreksi historis ini.');
        $sourceRows = collect($before['timeline'])->where('id_tgl_frekuensi', 19328)->keyBy('id');
        $targetRows = collect($before['timeline'])->where('id_tgl_frekuensi', 19329)->keyBy('id');
        $sourceIds = [...array_values(self::PAIRS), ...self::MISSING_IDS];
        sort($sourceIds);
        $this->require($sourceRows->keys()->map(fn ($id) => (int) $id)->all() === $sourceIds, 'Komposisi 22 tugas Juli berubah; perlu audit ulang.');
        $pairs = self::PAIRS;
        $missing = self::MISSING_IDS;
        $targetIds = $targetRows->keys()->map(fn ($id) => (int) $id)->all();
        if ($targetIds !== self::TARGET_IDS) {
            // Explicit upgrade path for the earlier 10-date/4-task repair. Accept only
            // its exact audited after-snapshot; never guess records from arbitrary data.
            $previous = Activity::query()->where('log_name', 'data_reconciliation')->where('event', 'reconciled')
                ->where('subject_type', Frequency::class)->where('subject_id', 19329)->get()
                ->filter(fn ($entry) => $entry->properties->get('repair_key') === 'forum-382-august-19329-v1');
            $this->require($targetRows->count() === 25 && $previous->count() === 1 && $previous->sole()->properties->get('after') === $before, 'Komposisi Agustus bukan snapshot awal atau hasil v1 yang belum berubah; perlu audit ulang.');
            $this->require(count(array_intersect($targetIds, self::TARGET_IDS)) === 21, 'Baris asli hasil v1 tidak lengkap.');
            foreach ([1444, 1445, 2732, 5091] as $sourceId) {
                $matches = $targetRows->except(self::TARGET_IDS)->filter(fn ($row) => $row['kegiatan'] === $sourceRows[$sourceId]['kegiatan']);
                $this->require($matches->count() === 1, 'Tugas hasil v1 tidak lengkap atau ambigu.');
                $pairs[$matches->sole()['id']] = $sourceId;
            }
            $missing = [548];
        }
        $operations = [];
        foreach ($pairs as $targetId => $sourceId) {
            $july = $sourceRows->get($sourceId);
            $august = $targetRows->get($targetId);
            $this->require($july !== null && $august !== null, 'Pasangan tugas koreksi tidak lengkap.');
            $this->require($july['id_aktivitas_kunci'] === $august['id_aktivitas_kunci'], "Identitas aktivitas pasangan {$sourceId}/{$targetId} berbeda.");
            $operations[] = ['type' => 'update_plan', 'id' => $targetId, 'source_id' => $sourceId, 'task' => $july['kegiatan'], 'data' => $this->julyPlan($july)];
        }
        foreach ($missing as $sourceId) {
            $july = $sourceRows->get($sourceId);
            $this->require($july !== null, "Tugas Juli {$sourceId} tidak ditemukan.");
            $data = [...$this->julyPlan($july), 'id_tgl_frekuensi' => 19329, 'status' => 0, 'aktual_selesai' => null, 'url_file' => null];
            $operations[] = ['type' => 'create_task', 'id' => 'baru', 'source_id' => $sourceId, 'task' => $july['kegiatan'], 'data' => $data];
        }
        foreach (self::ARCHIVE_IDS as $id) {
            $this->require($targetRows->has($id), 'Tugas Agustus untuk arsip tidak ditemukan.');
            $operations[] = ['type' => 'archive_task', 'id' => $id, 'task' => $targetRows[$id]['kegiatan'], 'data' => []];
        }

        return ['repair_key' => self::KEY, 'database' => DB::connection()->getDatabaseName(), 'before' => $before, 'operations' => $operations];
    }

    private function julyPlan(array $row): array
    {
        $data = array_intersect_key($row, array_flip(['id_aktivitas_kunci', 'id_employee', 'kegiatan', 'output', 'input_phase', 'slug']));
        foreach (['rencana_mulai', 'rencana_selesai'] as $field) {
            $data[$field] = $row[$field] === null ? null : Carbon::parse($row[$field])->addDays(28)->toDateString();
        }
        if ($data['slug'] !== null) {
            $data['slug'] = preg_replace('/^19328(?=\/|\?|$)/', '19329', $data['slug']);
        }

        return $data;
    }

    private function verifyAfter(array $before, array $after, array $operations): void
    {
        $this->require($before['event'] === $after['event'] && $before['frequencies'] === $after['frequencies'] && $before['related'] === $after['related'], 'Data induk, approval/stamp atau objek rencana/Persiapan berubah; transaksi dibatalkan.');
        $rows = collect($after['timeline'])->keyBy('id');
        foreach ($before['timeline'] as $row) {
            $current = $rows->get($row['id']);
            if (in_array($row['id'], self::ARCHIVE_IDS, true)) {
                $this->require($current === null, 'Tugas khusus Agustus masih aktif; transaksi dibatalkan.');
                continue;
            }
            $this->require($current !== null, 'Baris lama hilang; transaksi dibatalkan.');
            $operation = collect($operations)->first(fn ($op) => $op['type'] === 'update_plan' && $op['id'] === $row['id']);
            if ($operation !== null) {
                $row = array_replace($row, $operation['data']);
                unset($row['updated_at'], $current['updated_at']);
            }
            $this->require($row === $current, 'Fields yang harus dilindungi berubah; transaksi dibatalkan.');
        }
        $newRows = $rows->except(array_column($before['timeline'], 'id'))->values();
        $creates = collect($operations)->where('type', 'create_task')->values();
        $this->require($newRows->count() === $creates->count(), 'Jumlah tugas tambahan tidak sesuai rencana.');
        foreach ($creates as $create) {
            $matches = $newRows->where('kegiatan', $create['task']);
            $this->require($matches->count() === 1, 'Tugas tambahan hilang atau ganda.');
            foreach ($create['data'] as $field => $value) {
                $this->require($matches->sole()[$field] === $value, 'Fields tugas tambahan tidak sesuai rencana.');
            }
        }
        $expectedPlans = collect($before['timeline'])->where('id_tgl_frekuensi', 19328)->map(fn ($row) => $this->julyPlan($row))->sortBy(fn ($row) => $this->json($row))->values()->all();
        $actualPlans = $rows->where('id_tgl_frekuensi', 19329)->map(fn ($row) => array_intersect_key($row, array_flip(['id_aktivitas_kunci', 'id_employee', 'kegiatan', 'output', 'input_phase', 'slug', 'rencana_mulai', 'rencana_selesai'])))->sortBy(fn ($row) => $this->json($row))->values()->all();
        // Normalize field order before comparing complete plan multisets, including duplicates.
        $canonical = fn ($plans) => collect($plans)->map(function ($row) { ksort($row); return $row; })->sortBy(fn ($row) => $this->json($row))->values()->all();
        $this->require(count($actualPlans) === 22 && $canonical($actualPlans) === $canonical($expectedPlans), 'Rencana Agustus belum sama dengan seluruh Juli; transaksi dibatalkan.');
    }

    private function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
    }

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new RuntimeException($message);
        }
    }
}

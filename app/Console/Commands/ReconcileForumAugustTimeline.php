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

    protected $description = 'Rekonsiliasi terbatas linimasa Forum Kurikulum Juli 19328 ke Agustus 19329; approval dan bukti Agustus dipertahankan';

    private const KEY = 'forum-382-august-19329-v1';

    private const TARGET_IDS = [5128, 5129, 5130, 5131, 5132, 5133, 5134, 5135, 5140, 5143, 5151, 5177, 5178, 5179, 5180, 5181, 5182, 5183, 5184, 5185, 5186];

    private const DATE_REPAIRS = [
        5130 => [533, '2026-07-11', '2026-11-30'],
        5134 => [537, '2026-06-29', '2026-08-07'],
        5183 => [539, '2026-07-10', '2026-08-03'],
        5184 => [540, '2026-07-10', '2026-08-03'],
        5185 => [541, '2026-07-10', '2026-08-03'],
        5186 => [542, '2026-07-10', '2026-08-03'],
        5140 => [543, '2026-07-11', '2026-11-30'],
        5177 => [555, '2026-07-10', '2026-08-03'],
        5178 => [556, '2026-07-10', '2026-08-03'],
        5182 => [560, '2026-07-10', '2026-08-03'],
    ];

    private const MISSING_TASKS = [
        1444 => ['Update kehadiran peserta', 'Implementation and Monitoring', 'pelaksanaan?relation=kehadiran_peserta'],
        1445 => ['Update realisasi rundown', 'Implementation and Monitoring', 'pelaksanaan?relation=realisasi_rundown'],
        2732 => ['Update Output Kunci', 'Implementation and Monitoring', 'pelaksanaan?relation=output_kunci'],
        5091 => ['Submit LPJ Event', 'Reporting and Evaluation', 'lpj'],
    ];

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
            $filename = $simple ? 'forum-19329-'.hash('sha256', $database).'.json' : $this->option('plan');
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
                    $op['type'], $op['id'], $op['task'], $op['data']['rencana_mulai'].' / '.$op['data']['rencana_selesai'],
                ], $plan['operations']));
                $this->line('SHA256: '.hash('sha256', $json));
                $this->line('Rencana: '.$disk->path($path));
                $this->info('DRY-RUN: 10 koreksi tanggal, 4 penambahan. Approved, aktual, lampiran, edit khusus Agustus dan data Persiapan tetap.');
                $this->warn('Tugas KSP khusus Juli tidak ditambahkan; tanggal tugas operasional baru memakai hari event, bukan tanggal Juli yang mendahului pelaksanaan.');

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
                    if ($operation['type'] === 'update_dates') {
                        $row = Timeline::query()->where('id_tgl_frekuensi', 19329)->findOrFail($operation['id']);
                        $row->fill($operation['data'])->save();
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
        $this->require($targetRows->keys()->map(fn ($id) => (int) $id)->all() === self::TARGET_IDS, 'Komposisi linimasa Agustus berubah dari 21 baris hasil audit.');
        $operations = [];
        foreach (self::DATE_REPAIRS as $targetId => [$sourceId, $oldStart, $oldEnd]) {
            $july = $sourceRows->get($sourceId);
            $august = $targetRows->get($targetId);
            $this->require($july !== null && $august !== null, 'Pasangan tugas koreksi tidak lengkap.');
            foreach (['kegiatan', 'output', 'input_phase', 'id_employee', 'id_aktivitas_kunci'] as $field) {
                $this->require($july[$field] === $august[$field], "Isi pasangan {$sourceId}/{$targetId} berubah pada {$field}.");
            }
            $this->require($august['rencana_mulai'] === $oldStart && $august['rencana_selesai'] === $oldEnd, "Tanggal baris {$targetId} sudah berubah; perlu review ulang.");
            $data = [];
            foreach (['rencana_mulai', 'rencana_selesai'] as $field) {
                $this->require(filled($july[$field]), "Tanggal sumber {$sourceId} tidak lengkap.");
                $data[$field] = Carbon::parse($july[$field])->addDays(28)->toDateString();
            }
            $operations[] = ['type' => 'update_dates', 'id' => $targetId, 'task' => $august['kegiatan'], 'data' => $data];
        }
        foreach (self::MISSING_TASKS as $sourceId => [$name, $phase, $route]) {
            $july = $sourceRows->get($sourceId);
            $this->require($july !== null && $july['kegiatan'] === $name && $july['input_phase'] === $phase && (int) $july['id_employee'] === 24 && $july['id_aktivitas_kunci'] === null, "Tugas standar sumber {$sourceId} tidak sesuai audit.");
            $this->require(! $targetRows->contains(fn ($row) => trim($row['kegiatan']) === $name), "Tugas {$name} sudah ada pada tujuan.");
            $reporting = $phase === 'Reporting and Evaluation';
            $data = ['id_tgl_frekuensi' => 19329, 'id_aktivitas_kunci' => null, 'id_employee' => 24,
                'kegiatan' => $name, 'output' => $july['output'], 'input_phase' => $phase,
                'slug' => '19329/'.$route, 'rencana_mulai' => $reporting ? '2026-08-11' : '2026-08-10',
                'rencana_selesai' => $reporting ? '2026-08-24' : '2026-08-10',
                'status' => 0, 'aktual_selesai' => null, 'url_file' => null];
            $operations[] = ['type' => 'create_task', 'id' => 'baru', 'task' => $name, 'data' => $data];
        }

        return ['repair_key' => self::KEY, 'database' => DB::connection()->getDatabaseName(), 'before' => $before, 'operations' => $operations];
    }

    private function verifyAfter(array $before, array $after, array $operations): void
    {
        $this->require($before['event'] === $after['event'] && $before['frequencies'] === $after['frequencies'] && $before['related'] === $after['related'], 'Data induk, approval/stamp atau objek rencana/Persiapan berubah; transaksi dibatalkan.');
        $rows = collect($after['timeline'])->keyBy('id');
        foreach ($before['timeline'] as $row) {
            $current = $rows->get($row['id']);
            $this->require($current !== null, 'Baris lama hilang; transaksi dibatalkan.');
            $operation = collect($operations)->first(fn ($op) => $op['type'] === 'update_dates' && $op['id'] === $row['id']);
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

<?php

namespace App\Console\Commands;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusPerencanaan;
use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\PengajuanAnggaranTambahan;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\RealisasiAnggaran;
use App\Models\SasaranPesertaEventFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject as Frequency;
use App\Models\TanggalPelaksanaanKegiatan as Event;
use App\Models\User;
use App\Utils\Budget\SisaBudgetHelper;
use App\Utils\Cache\CacheStd;
use App\Utils\Event\EventDataSyncHelper;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;

class ReconcilePlaydateAndTrialClassFrequenciesCommand extends Command
{
    protected $signature = 'event:reconcile-playdate-trial-class
        {--dry-run : Buat dan verifikasi rencana tanpa mengubah data bisnis}
        {--apply : Terapkan rencana yang sudah ditinjau}
        {--database= : Mode lanjutan: nama database yang secara eksplisit dituju}
        {--plan= : Mode lanjutan: nama file JSON pada disk private local/reconciliations}
        {--expect= : Mode lanjutan: SHA256 file rencana yang disetujui}
        {--operator= : Mode lanjutan: ID akun SUPER_ADMIN pelaksana}
        {--reason= : Mode lanjutan: alasan koreksi yang dicatat pada audit}';

    protected $description = 'Tambahkan frekuensi 14 Nov 2026, 20 Feb 2027, 10 Apr 2027 untuk PlayDate Series TK (324) & Trial Class SD (692), ubah Trial Class SD ke Bulanan, dan pindahkan anggaran tambahan 14 Nov ke frekuensi baru';

    private const KEY = 'mmp-324-692-add-frequencies-v1';

    private const EVENT_CONFIGS = [
        324 => [
            'expected_name' => 'PlayDate Series TK',
            'expected_frekuensi' => StatusFrekuensi::Bulanan->value,
            'target_frekuensi' => StatusFrekuensi::Bulanan->value,
            'august_freq_id' => 43852,
            'pat_id' => 2,
            'ppa_id' => 307,
            'realisasi_id' => 589,
        ],
        692 => [
            'expected_name' => 'Trial Class SD',
            'expected_frekuensi' => StatusFrekuensi::Harian->value,
            'target_frekuensi' => StatusFrekuensi::Bulanan->value,
            'august_freq_id' => 43854,
            'pat_id' => 1,
            'ppa_id' => 308,
            'realisasi_id' => 590,
        ],
    ];

    private const TARGET_DATES = [
        '2026-11-14',
        '2027-02-20',
        '2027-04-10',
    ];

    private const NOV_DATE = '2026-11-14';

    public function handle(): int
    {
        $originalUser = Auth::user();

        try {
            $this->require(
                (bool) $this->option('dry-run') !== (bool) $this->option('apply'),
                'Pilih tepat satu mode: --dry-run atau --apply.'
            );

            $simple = collect(['database', 'plan', 'expect', 'operator', 'reason'])
                ->every(fn ($option) => $this->option($option) === null);

            $database = DB::connection()->getDatabaseName();
            $this->line('Database aktif: '.$database);

            if (! $simple) {
                $this->require($this->option('database') === $database, 'Nama --database harus sama dengan koneksi aktif.');
            }

            $filename = $simple ? 'mmp-324-692-v1-'.hash('sha256', $database).'.json' : $this->option('plan');
            $this->require(
                is_string($filename) && preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]*\.json\z/', $filename) === 1,
                'Isi --plan dengan nama file JSON tanpa direktori.'
            );

            $path = 'reconciliations/'.$filename;
            $disk = Storage::disk('local');
            $this->require(config('filesystems.disks.local.driver') === 'local', 'Rencana harus disimpan pada disk local private.');

            if ($this->option('dry-run')) {
                $this->require($simple || ! $disk->exists($path), 'File rencana sudah ada; gunakan nama baru agar rencana sebelumnya tidak tertimpa.');
                $plan = DB::transaction(fn () => $this->buildPlan($this->snapshot()));
                $json = $this->json($plan);

                if ($disk->exists($path)) {
                    $this->require(
                        hash_equals(hash('sha256', $disk->get($path)), hash('sha256', $json)),
                        'Rencana tersimpan berbeda dari data saat ini; hentikan dan lakukan audit ulang.'
                    );
                } else {
                    $this->require($disk->put($path, $json), 'Gagal menyimpan rencana; tidak ada perubahan bisnis.');
                }

                $this->table(
                    ['Event', 'Aksi', 'Target / Tanggal', 'Detail'],
                    array_map(fn ($op) => [
                        $op['event_id'].' ('.$op['event_name'].')',
                        $op['type'],
                        $op['target'],
                        $op['detail'],
                    ], $plan['operations'])
                );
                $this->line('SHA256: '.hash('sha256', $json));
                $this->line('Rencana: '.$disk->path($path));
                $this->info('DRY-RUN: simulasi valid. Tidak ada perubahan yang ditulis ke database.');

                return self::SUCCESS;
            }

            $this->require($disk->exists($path), 'File rencana tidak ditemukan. Jalankan --dry-run terlebih dahulu.');
            $json = $disk->get($path);
            $digest = hash('sha256', $json);

            if (! $simple) {
                $this->require(
                    is_string($this->option('expect')) && hash_equals($digest, $this->option('expect')),
                    'SHA256 --expect tidak cocok dengan file rencana.'
                );
            }

            $plan = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            $this->require(
                ($plan['repair_key'] ?? null) === self::KEY && ($plan['database'] ?? null) === $database,
                'Identitas rencana/database tidak sesuai kasus ini.'
            );

            $reason = $simple
                ? 'Penambahan tanggal frekuensi 14 Nov 2026, 20 Feb 2027, 10 Apr 2027 untuk PlayDate Series TK (324) & Trial Class SD (692), konversi Trial Class SD ke Bulanan, dan pemindahan anggaran tambahan 14 Nov ke frekuensi baru sesuai persetujuan bisnis.'
                : $this->option('reason');
            $this->require(is_string($reason) && mb_strlen(trim($reason)) >= 10, 'Alasan --reason wajib diisi minimal 10 karakter.');

            $operator = null;
            if (! $simple) {
                $this->require(ctype_digit((string) $this->option('operator')), 'ID --operator wajib diisi.');
                $operator = User::findOrFail((int) $this->option('operator'));
                $this->require($operator->spatieHasRole('SUPER_ADMIN'), 'Operator harus memiliki role SUPER_ADMIN asli.');
            }

            $this->require((bool) config('activitylog.enabled'), 'Audit log harus aktif untuk menerapkan rekonsiliasi.');
            $this->require(
                (new Activity)->getConnection()->getName() === DB::connection()->getName(),
                'Audit dan data bisnis harus memakai koneksi yang sama agar rollback atomik.'
            );

            if ($simple) {
                Auth::forgetUser();
            } else {
                Auth::setUser($operator);
            }

            $result = DB::transaction(function () use ($plan, $digest, $operator, $reason) {
                $before = $this->snapshot();

                $journals = Activity::query()
                    ->where('log_name', 'data_reconciliation')
                    ->where('event', 'reconciled')
                    ->where('subject_type', Event::class)
                    ->where('subject_id', 324)
                    ->get()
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
                $this->require($expected === $plan, 'Isi rencana tidak cocok dengan aturan eksekusi tetap.');

                $createdFrequencies = $this->applyOperations();

                $after = $this->snapshot();
                $this->verifyAfter($after, $createdFrequencies);

                $subject = Event::withoutGlobalScopes()->findOrFail(324);
                $logger = activity('data_reconciliation')->performedOn($subject);
                $logger = $operator === null ? $logger->causedByAnonymous() : $logger->causedBy($operator);

                $journal = $logger->event('reconciled')
                    ->withProperties([
                        'repair_key' => self::KEY,
                        'plan_sha256' => $digest,
                        'reason' => trim($reason),
                        'execution_context' => $operator === null ? 'console_system' : 'application_user',
                        'created_frequencies' => $createdFrequencies,
                        'before' => $before,
                        'after' => $after,
                        'operations' => $expected['operations'],
                    ])
                    ->log('Penambahan frekuensi PlayDate Series TK (324) & Trial Class SD (692) serta realokasi anggaran tambahan 14 Nov 2026');

                $this->require($journal !== null && $journal->exists, 'Jurnal audit tidak tersimpan; transaksi dibatalkan.');

                return 'Rekonsiliasi berhasil diterapkan. Audit ID '.$journal->id;
            });

            $this->invalidateCaches();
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
        $events = Event::withoutGlobalScopes()
            ->whereIn('id', array_keys(self::EVENT_CONFIGS))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $this->require($events->count() === 2, 'Event 324 dan/atau 692 tidak ditemukan.');

        $frequencies = Frequency::withoutGlobalScopes()
            ->whereIn('id_tanggal_pelaksanaan_kegiatan', array_keys(self::EVENT_CONFIGS))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $pats = PengajuanAnggaranTambahan::withoutGlobalScopes()
            ->whereIn('id', [1, 2])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $ppas = PengajuanPencairanAnggaran::withoutGlobalScopes()
            ->whereIn('id', [307, 308])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $realisasis = RealisasiAnggaran::withoutGlobalScopes()
            ->whereIn('id', [589, 590])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $snapshot = [
            'events' => $events->map->getAttributes()->all(),
            'frequencies' => $frequencies->map->getAttributes()->all(),
            'pengajuan_anggaran_tambahans' => $pats->map->getAttributes()->all(),
            'pengajuan_pencairan_anggarans' => $ppas->map->getAttributes()->all(),
            'realisasi_anggarans' => $realisasis->map->getAttributes()->all(),
        ];

        return json_decode($this->json($snapshot), true, 512, JSON_THROW_ON_ERROR);
    }

    private function buildPlan(array $before): array
    {
        $eventsById = collect($before['events'])->keyBy('id');
        $freqsByEvent = collect($before['frequencies'])->groupBy('id_tanggal_pelaksanaan_kegiatan');
        $patsById = collect($before['pengajuan_anggaran_tambahans'])->keyBy('id');
        $ppasById = collect($before['pengajuan_pencairan_anggarans'])->keyBy('id');
        $realisasisById = collect($before['realisasi_anggarans'])->keyBy('id');

        $operations = [];

        foreach (self::EVENT_CONFIGS as $eventId => $cfg) {
            $eventRow = $eventsById->get($eventId);
            $this->require($eventRow !== null, "Event {$eventId} tidak ditemukan.");
            $this->require($eventRow['nama_kegiatan'] === $cfg['expected_name'], "Nama event {$eventId} tidak sesuai ({$cfg['expected_name']}).");
            $this->require((int) $eventRow['frekuensi'] === $cfg['expected_frekuensi'], "Frekuensi awal event {$eventId} bukan {$cfg['expected_frekuensi']}.");

            $eventModel = Event::withoutGlobalScopes()->with('approvalProposal')->findOrFail($eventId);
            $this->require(
                $eventModel->approvalProposal && $eventModel->approvalProposal->status_approved?->isReadyForPersiapan(),
                "Proposal event {$eventId} tidak dalam status disetujui."
            );

            $eventFreqs = $freqsByEvent->get($eventId, collect());
            $this->require($eventFreqs->count() === 1, "Event {$eventId} diharapkan memiliki tepat 1 frekuensi awal, ditemukan {$eventFreqs->count()}.");
            $augFreq = $eventFreqs->first();
            $this->require((int) $augFreq['id'] === $cfg['august_freq_id'] && $augFreq['tanggal_mulai'] === '2026-08-08', "Frekuensi awal event {$eventId} tidak cocok dengan ID {$cfg['august_freq_id']} (2026-08-08).");

            $pat = $patsById->get($cfg['pat_id']);
            $ppa = $ppasById->get($cfg['ppa_id']);
            $realisasi = $realisasisById->get($cfg['realisasi_id']);

            $this->require($pat !== null && (int) $pat['id_tanggal_pelaksanaan_kegiatan'] === $eventId && (int) $pat['id_tgl_frekuensi'] === $cfg['august_freq_id'], "PengajuanAnggaranTambahan #{$cfg['pat_id']} tidak mengarah ke event/frekuensi awal yang diharapkan.");
            $this->require($ppa !== null && (int) $ppa['id_tanggal_pelaksanaan_kegiatan'] === $eventId && (int) $ppa['id_tgl_frekuensi'] === $cfg['august_freq_id'], "PengajuanPencairanAnggaran #{$cfg['ppa_id']} tidak mengarah ke event/frekuensi awal yang diharapkan.");
            $this->require($realisasi !== null && (int) $realisasi['id_pencairan_anggaran'] === $cfg['ppa_id'] && (int) $realisasi['id_tgl_frekuensi'] === $cfg['august_freq_id'], "RealisasiAnggaran #{$cfg['realisasi_id']} tidak mengarah ke pencairan/frekuensi awal yang diharapkan.");

            if ($cfg['expected_frekuensi'] !== $cfg['target_frekuensi']) {
                $operations[] = [
                    'event_id' => $eventId,
                    'event_name' => $cfg['expected_name'],
                    'type' => 'update_event_frequency_type',
                    'target' => 'Bulanan (3)',
                    'detail' => "Ubah frekuensi {$cfg['expected_frekuensi']} -> {$cfg['target_frekuensi']}, tanggal_selesai_kegiatan -> 2027-04-10",
                ];
            } else {
                $operations[] = [
                    'event_id' => $eventId,
                    'event_name' => $cfg['expected_name'],
                    'type' => 'update_event_end_date',
                    'target' => '2027-04-10',
                    'detail' => 'Perbarui tanggal_selesai_kegiatan -> 2027-04-10 (frekuensi tetap Bulanan)',
                ];
            }

            foreach (self::TARGET_DATES as $date) {
                $isNov = $date === self::NOV_DATE;
                $operations[] = [
                    'event_id' => $eventId,
                    'event_name' => $cfg['expected_name'],
                    'type' => 'create_frequency',
                    'target' => $date,
                    'detail' => $isNov
                        ? 'status_perencanaan=APPROVED (2), copy peserta + linimasa/persiapan/pelaksanaan untuk LPJ'
                        : 'status_perencanaan=null (Draft Perencanaan Berulang), copy peserta',
                ];
            }

            $operations[] = [
                'event_id' => $eventId,
                'event_name' => $cfg['expected_name'],
                'type' => 'relink_14_nov_budget',
                'target' => self::NOV_DATE,
                'detail' => "Pindahkan PAT #{$cfg['pat_id']}, PPA #{$cfg['ppa_id']}, Realisasi #{$cfg['realisasi_id']} dari Freq #{$cfg['august_freq_id']} ke Freq 2026-11-14",
            ];
        }

        return [
            'repair_key' => self::KEY,
            'database' => DB::connection()->getDatabaseName(),
            'before' => $before,
            'operations' => $operations,
        ];
    }

    /**
     * @return array<int, array<string, int>>
     */
    private function applyOperations(): array
    {
        $created = [];

        foreach (self::EVENT_CONFIGS as $eventId => $cfg) {
            $event = Event::withoutGlobalScopes()->with(['sasaranPeserta', 'linimasaProgramKerja'])->findOrFail($eventId);
            $augFreq = Frequency::withoutGlobalScopes()->findOrFail($cfg['august_freq_id']);

            // 1. Update event header (type if needed + aggregate range)
            $eventUpdates = [
                'tanggal_mulai_kegiatan' => '2026-08-08',
                'tanggal_selesai_kegiatan' => '2027-04-10',
            ];
            if ((int) $event->frekuensi?->value !== $cfg['target_frekuensi']) {
                $eventUpdates['frekuensi'] = $cfg['target_frekuensi'];
            }
            $event->update($eventUpdates);

            $pesertas = $event->sasaranPeserta->map(
                fn ($peserta) => Arr::except($peserta->toArray(), ['id', 'id_tgl_event', 'created_at', 'updated_at'])
            )->all();

            $created[$eventId] = [];

            // 2. Create the 3 new frequency occurrences
            foreach (self::TARGET_DATES as $date) {
                $isNov = $date === self::NOV_DATE;

                $freq = Frequency::create([
                    'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                    'tanggal_mulai' => $date,
                    'tanggal_selesai' => $date,
                    'jam_mulai' => $event->jam_mulai ?? $augFreq->jam_mulai ?? '08:00:00',
                    'jam_selesai' => $event->jam_selesai ?? $augFreq->jam_selesai ?? '12:00:00',
                    'id_employee' => $event->id_employee ?? $augFreq->id_employee,
                    'lokasi_kegiatan' => $event->lokasi_kegiatan ?: $augFreq->lokasi_kegiatan,
                    'nama_sub_kegiatan' => $event->nama_sub_kegiatan ?? $augFreq->nama_sub_kegiatan,
                    'status_perencanaan' => $isNov ? StatusPerencanaan::APPROVED : null,
                    'status_persiapan' => null,
                    'pelaksanaan_submitted_at' => null,
                    'lpj_submitted_at' => null,
                    'is_active' => 1,
                ]);

                foreach ($pesertas as $peserta) {
                    SasaranPesertaEventFrekuensi::create($peserta + [
                        'id_tgl_event_frekuensi' => $freq->id,
                    ]);
                }

                if ($isNov) {
                    $this->seedNov14TimelineAndPreparation($event, $freq);
                }

                $created[$eventId][$date] = $freq->id;
            }

            $novFreqId = $created[$eventId][self::NOV_DATE];

            // 3. Relink 14 Nov additional budget, disbursement, and auto-synced realization
            $pat = PengajuanAnggaranTambahan::withoutGlobalScopes()->findOrFail($cfg['pat_id']);
            $pat->update(['id_tgl_frekuensi' => $novFreqId]);

            $ppa = PengajuanPencairanAnggaran::withoutGlobalScopes()->findOrFail($cfg['ppa_id']);
            $ppa->update(['id_tgl_frekuensi' => $novFreqId]);

            $realisasi = RealisasiAnggaran::withoutGlobalScopes()->findOrFail($cfg['realisasi_id']);
            if ((int) $realisasi->id_tgl_frekuensi !== $novFreqId) {
                $realisasi->update(['id_tgl_frekuensi' => $novFreqId]);
            }
        }

        return $created;
    }

    private function seedNov14TimelineAndPreparation(Event $event, Frequency $novFreq): void
    {
        $targetDate = Carbon::parse($novFreq->tanggal_mulai);
        $prepStart = $targetDate->copy()->subMonth()->toDateString();
        $prepEnd = $targetDate->copy()->subWeek()->toDateString();
        $implDate = $targetDate->toDateString();
        $reportStart = $targetDate->copy()->addDay()->toDateString();
        $reportEnd = $targetDate->copy()->addWeeks(2)->toDateString();

        $blueprintTasks = LinimasaProgramKerja::query()
            ->where('id_tanggal_pelaksanaan_kegiatan', $event->id)
            ->orderBy('id')
            ->get();

        $completedDate = now()->toDateString();

        foreach ($blueprintTasks as $task) {
            $isPrePreparation = in_array($task->input_phase, ['Design', 'Planning'], true);

            $rencanaMulai = match ($task->input_phase) {
                'Preparation' => $prepStart,
                'Implementation and Monitoring' => $implDate,
                'Reporting and Evaluation' => $reportStart,
                default => $task->rencana_mulai,
            };

            $rencanaSelesai = match ($task->input_phase) {
                'Preparation' => $prepEnd,
                'Implementation and Monitoring' => $implDate,
                'Reporting and Evaluation' => $reportEnd,
                default => $task->rencana_selesai,
            };

            LinimasaEventFrekuensi::create([
                'id_tgl_frekuensi' => $novFreq->id,
                'id_aktivitas_kunci' => $task->id_aktivitas_kunci,
                'id_employee' => $task->id_employee ?? $novFreq->id_employee ?? $event->id_employee,
                'rencana_mulai' => $rencanaMulai,
                'rencana_selesai' => $rencanaSelesai,
                'kegiatan' => $task->kegiatan,
                'output' => $task->output,
                'aktual_selesai' => $isPrePreparation ? ($task->aktual_selesai ?? $completedDate) : null,
                'url_file' => null,
                'status' => $isPrePreparation ? 1 : 0,
                'input_phase' => $task->input_phase,
                'slug' => EventDataSyncHelper::normalizeSlugForFrequency(
                    $task->kegiatan,
                    $task->input_phase,
                    $task->slug,
                    $novFreq
                ),
            ]);
        }

        $employeeId = $novFreq->id_employee ?? $event->id_employee;
        EventDataSyncHelper::seedPreparationTasks($novFreq, $employeeId, overwriteExisting: false);
        EventDataSyncHelper::seedPelaksanaanTasks($novFreq, $employeeId);
    }

    /**
     * @param array<int, array<string, int>> $createdFrequencies
     */
    private function verifyAfter(array $after, array $createdFrequencies): void
    {
        $eventsById = collect($after['events'])->keyBy('id');
        $freqsByEvent = collect($after['frequencies'])->groupBy('id_tanggal_pelaksanaan_kegiatan');
        $patsById = collect($after['pengajuan_anggaran_tambahans'])->keyBy('id');
        $ppasById = collect($after['pengajuan_pencairan_anggarans'])->keyBy('id');
        $realisasisById = collect($after['realisasi_anggarans'])->keyBy('id');

        foreach (self::EVENT_CONFIGS as $eventId => $cfg) {
            $event = $eventsById->get($eventId);
            $this->require($event !== null && (int) $event['frekuensi'] === $cfg['target_frekuensi'], "Verifikasi gagal: frekuensi event {$eventId} tidak sesuai.");
            $this->require($event['tanggal_selesai_kegiatan'] === '2027-04-10', "Verifikasi gagal: tanggal_selesai_kegiatan event {$eventId} belum 2027-04-10.");

            $eventFreqs = $freqsByEvent->get($eventId, collect());
            $this->require($eventFreqs->count() === 4, "Verifikasi gagal: jumlah frekuensi event {$eventId} harus 4.");

            $novId = $createdFrequencies[$eventId][self::NOV_DATE] ?? null;
            $this->require($novId !== null, "Verifikasi gagal: ID frekuensi 14 Nov event {$eventId} tidak ditemukan.");

            $this->require((int) $patsById->get($cfg['pat_id'])['id_tgl_frekuensi'] === $novId, "Verifikasi gagal: PAT #{$cfg['pat_id']} tidak tertaut ke frekuensi 14 Nov.");
            $this->require((int) $ppasById->get($cfg['ppa_id'])['id_tgl_frekuensi'] === $novId, "Verifikasi gagal: PPA #{$cfg['ppa_id']} tidak tertaut ke frekuensi 14 Nov.");
            $this->require((int) $realisasisById->get($cfg['realisasi_id'])['id_tgl_frekuensi'] === $novId, "Verifikasi gagal: Realisasi #{$cfg['realisasi_id']} tidak tertaut ke frekuensi 14 Nov.");
        }
    }

    private function invalidateCaches(): void
    {
        CacheStd::incrementProjectsCacheVersion();
        $pk = \App\Models\ProgramKerja::withoutGlobalScopes()->find(265);
        if ($pk && $pk->id_organization) {
            CacheStd::clearProgramKerjaCache((int) $pk->id_organization, $pk->id_tahun_pelajaran);
        }
        SisaBudgetHelper::clearRuntimeCache();
        CacheStd::updateVersionKey('event_status_notification_revision');
    }

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new RuntimeException($message);
        }
    }

    private function json(array $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}

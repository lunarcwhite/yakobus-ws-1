<?php

use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalFrekuensiPelaksanaanProject as Frequency;
use App\Models\TanggalPelaksanaanKegiatan as Event;
use App\Services\RecurringEventPlanCopy;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

beforeEach(require __DIR__.'/../../../Fixtures/RecurringEventPlanSchema.php');

beforeEach(function () {
    Schema::create('organization', function (Blueprint $t) {
        $t->id();
        $t->string('nama_organization')->nullable();
    });
    Schema::table('daftar_materi_event_frekuensis', function (Blueprint $t) {
        $t->text('keterangan')->nullable();
        $t->unsignedBigInteger('id_output_outcome')->nullable();
    });
    foreach (['tanggal_pelaksanaan_kegiatan', 'tanggal_frekuensi_pelaksanaan_projects'] as $name) {
        Schema::table($name, fn (Blueprint $t) => $t->boolean('is_active')->default(true));
    }
    foreach (['submitted_at', 'pelaksanaan_submitted_at'] as $name) {
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', fn (Blueprint $t) => $t->timestamp($name)->nullable());
    }
    Schema::table('tanggal_frekuensi_pelaksanaan_projects', fn (Blueprint $t) => $t->integer('status_persiapan')->nullable());
    if (! Schema::hasColumn('sasaran_peserta_event_frekuensis', 'jumlah_peserta')) {
        Schema::table('sasaran_peserta_event_frekuensis', function (Blueprint $t) {
            $t->integer('jumlah_peserta')->nullable();
            $t->integer('realisasi_peserta')->nullable();
        });
    }
    foreach ([
        'aktor_panitia_frekuensis' => ['id_panitia_frekuensi_event', 'id_employee', 'sumber'],
        'rincian_kebutuhan_event_frekuensis' => ['id_kebutuhan_event', 'item_kebutuhan', 'jumlah', 'durasi'],
        'aktor_sdm_event_frekuensis' => ['id_daftar_sdm_bukan_panitia', 'nama', 'sumber'],
        'rundown_event_frekuensis' => ['id_tanggal_rundown', 'jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi'],
        'rincian_peserta_event_frekuensis' => ['id_kategori_aktor', 'id_tgl_frekuensi', 'jenjang', 'nama_peserta', 'unit', 'kehadiran'],
        'kategori_aktors' => ['nama_kategori'],
        'panitia_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'id_peran_panitia', 'tugas'],
        'aktor_panitia_frekuensi_persiapans' => ['id_panitia_frekuensi_persiapan', 'id_employee', 'sumber', 'kehadiran'],
        'daftar_materi_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'id_output_outcome', 'materi', 'deskripsi', 'keterangan', 'attachment'],
        'daftar_sdm_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'peran', 'tugas'],
        'aktor_sdm_event_frekuensi_persiapans' => ['id_daftar_sdm_frekuensi_persiapan', 'nama', 'sumber', 'kehadiran'],
        'kebutuhan_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
        'rincian_kebutuhan_event_frekuensi_persiapans' => ['id_kebutuhan_event_persiapan', 'item_kebutuhan', 'jumlah', 'durasi', 'status_kesiapan'],
        'rundown_tanggal_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'tanggal', 'keterangan'],
        'rundown_event_frekuensi_persiapans' => ['id_tanggal_rundown_persiapan', 'id_daftar_materi_persiapan', 'jam_mulai', 'jam_selesai', 'aktivitas', 'PIC', 'lokasi', 'aktual_mulai', 'aktual_selesai', 'aktual_tanggal', 'materi_tersampaikan'],
    ] as $name => $columns) {
        if (! Schema::hasTable($name)) {
            Schema::create($name, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $column) {
                    $t->string($column)->nullable();
                }
                $t->timestamps();
            });
        }
    }
    DB::table('tahun_pelajaran')->insert(['id' => 1, 'tahun_pelajaran' => '2026/2027', 'is_active' => 1]);
    DB::table('program_kerja')->insert(['id' => 35, 'id_tahun_pelajaran' => 1, 'id_organization' => 1]);
    $user = Mockery::mock(App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturn(true);
    $user->shouldReceive('hasActiveRole')->andReturnUsing(fn ($roles) => is_array($roles) && in_array('SUPER_ADMIN', $roles));
    $this->actingAs($user);
    $this->event = Event::create(['id_program_kerja' => 35, 'nama_kegiatan' => 'Forum Kurikulum', 'frekuensi' => 3, 'is_active' => true]);
    $this->july = Frequency::create(['id_tanggal_pelaksanaan_kegiatan' => $this->event->id, 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2026-07-13', 'status_perencanaan' => StatusPerencanaan::APPROVED, 'is_active' => true]);
    $this->august = Frequency::create(['id_tanggal_pelaksanaan_kegiatan' => $this->event->id, 'tanggal_mulai' => '2026-08-10', 'tanggal_selesai' => '2026-08-10', 'is_active' => true]);
    $this->july->linimasaProgramKerja()->create(['kegiatan' => 'Versi Juli', 'input_phase' => 'Preparation', 'status' => 0, 'rencana_mulai' => '2026-07-01', 'rencana_selesai' => '2026-07-09']);
    $this->service = app(RecurringEventPlanCopy::class);
});

test('source options closure selects approved previous frequencies rather than blueprint ids', function () {
    $june = Frequency::create(['id_tanggal_pelaksanaan_kegiatan' => $this->event->id, 'tanggal_mulai' => '2026-06-15', 'status_perencanaan' => StatusPerencanaan::APPROVED, 'is_active' => true]);
    $future = Frequency::create(['id_tanggal_pelaksanaan_kegiatan' => $this->event->id, 'tanggal_mulai' => '2026-09-14', 'status_perencanaan' => StatusPerencanaan::APPROVED, 'is_active' => true]);
    $page = new ViewTanggalFrekuensiPelaksanaanProject;
    (new ReflectionProperty($page, 'record'))->setValue($page, $this->august);
    $action = collect((new ReflectionMethod($page, 'getHeaderActions'))->invoke($page))->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn ($a) => $a instanceof Filament\Actions\Action && $a->getName() === 'loadAllEventData');
    $components = (new ReflectionProperty($action, 'schema'))->getValue($action);
    $schema = Filament\Schemas\Schema::make($page)->components($components)->statePath('data');
    $components = $schema->getComponents();
    $select = $components[0];
    $options = $select->evaluate((new ReflectionProperty($select, 'options'))->getValue($select), ['livewire' => $page]);
    $default = $select->evaluate((new ReflectionProperty($select, 'defaultState'))->getValue($select), ['livewire' => $page]);
    expect($options)->toHaveKey($this->july->id)->toHaveKey($june->id)->not->toHaveKey($this->august->id)->not->toHaveKey($future->id);
    expect($default)->toBe($this->july->id);
    expect($options[$this->july->id])->toContain('13')->toContain('2026')->toContain('Forum Kurikulum');
    $placeholder = $components[2];
    $page->data = ['source_event' => $this->july->id, 'timeline_date_mode' => RecurringEventPlanCopy::DATE_MODE_PERIOD];
    $summary = $placeholder->getContent();
    expect((string) $summary)->toContain('Sumber rencana', 'Tujuan salinan', 'Sasaran peserta', 'Rincian peserta', 'Linimasa selain Desain', 'Sumber data: Perencanaan', 'Sesuaikan ke periode event tujuan', 'Disalin dari sumber', 'Data tujuan diganti', 'rpc-summary__identities', '.dark .rpc-summary');
    expect($options[$this->july->id])->toStartWith('13 Jul 2026');
    expect($action->getModalSubmitActionLabel())->toBe('Salin Rencana');
    expect($action->getModalCancelActionLabel())->toBe('Batal');
});

test('summary renders escaped long names, schedule ranges and empty selection without changing records', function () {
    $name = 'Forum '.str_repeat('Pertemuan Kurikulum ', 12).'<script>alert("x")</script>';
    $this->event->update(['nama_kegiatan' => $name]);
    $this->july->update(['tanggal_selesai' => '2026-07-15']);
    $summary = $this->service->summary($this->august, $this->july->id);
    expect($summary['source']['schedule'])->toBe('13 Jul 2026 - 15 Jul 2026');
    $html = view('filament.components.recurring-plan-copy-summary', compact('summary'))->render();
    expect($html)->toContain(e($name), 'Data rencana tujuan akan diganti', 'Desain/RKT tetap.')
        ->not->toContain('<script>alert');
    $empty = view('filament.components.recurring-plan-copy-summary', ['summary' => null])->render();
    expect($empty)->toContain('Pilih frekuensi sumber')->not->toContain('<table');
    expect($this->august->linimasaProgramKerja()->count())->toBe(0);
});

test('real copy action uses July edits across phases and resets completion without copying design', function () {
    $this->event->linimasaProgramKerja()->create(['kegiatan' => 'Blueprint lama', 'input_phase' => 'Preparation']);
    foreach (['Planning', 'Design', 'Implementation and Monitoring', 'Reporting and Evaluation'] as $phase) {
        $this->july->linimasaProgramKerja()->create(['kegiatan' => $phase.' Juli', 'input_phase' => $phase, 'status' => 0, 'rencana_mulai' => '2026-07-13', 'rencana_selesai' => '2026-07-20', 'slug' => $this->july->id.'/pelaksanaan?relation=rundown']);
    }
    // Set completion via DB to avoid unrelated submission hooks while constructing historical data.
    DB::table('linimasa_event_frekuensis')->where('id_tgl_frekuensi', $this->july->id)->update(['status' => 1, 'aktual_selesai' => '2026-07-20', 'url_file' => 'july-proof.pdf']);
    $design = $this->august->linimasaProgramKerja()->create(['kegiatan' => 'Referensi desain tujuan', 'input_phase' => 'Design', 'status' => 0, 'rencana_mulai' => '2026-02-24']);
    $page = new ViewTanggalFrekuensiPelaksanaanProject;
    (new ReflectionProperty($page, 'record'))->setValue($page, $this->august);
    $actions = (new ReflectionMethod($page, 'getHeaderActions'))->invoke($page);
    $action = collect($actions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn ($a) => $a instanceof Filament\Actions\Action && $a->getName() === 'loadAllEventData');
    $closure = (new ReflectionProperty($action, 'action'))->getValue($action);
    $closure(['source_event' => $this->july->id, 'timeline_date_mode' => RecurringEventPlanCopy::DATE_MODE_SHIFT, 'confirm_replace' => true], $page);
    $rows = $this->august->linimasaProgramKerja()->get();
    expect($rows)->toHaveCount(5)->and($rows->pluck('kegiatan')->all())->not->toContain('Blueprint lama', 'Design Juli');
    expect($design->fresh()->rencana_mulai)->toBe('2026-02-24');
    $copied = $rows->firstWhere('kegiatan', 'Versi Juli');
    expect($copied->rencana_mulai)->toBe('2026-07-29')->and($copied->rencana_selesai)->toBe('2026-08-06');
    foreach ($rows->reject(fn ($r) => $r->id === $design->id) as $row) {
        if ($row->input_phase === 'Planning') {
            expect((int) $row->status)->toBe(1)->and($row->aktual_selesai)->not->toBeNull()->and($row->url_file)->toBeNull();
        } else {
            expect((int) $row->status)->toBe(0)->and($row->aktual_selesai)->toBeNull()->and($row->url_file)->toBeNull();
        }
        if ($row->slug) {
            expect($row->slug)->toBe($this->august->id.'/pelaksanaan?relation=rundown');
        }
    }
    expect($this->july->linimasaProgramKerja()->count())->toBe(5);
    expect($this->august->fresh()->status_perencanaan)->toBeNull();
});

test('copy remaps nested materials and rundown dates while empty source clears target plans', function () {
    $material = $this->july->daftarMateri()->create(['materi' => 'Materi Juli terbaru', 'deskripsi' => 'Utuh', 'keterangan' => 'Catatan rencana']);
    $rundown = $this->july->rundownTanggal()->create(['tanggal' => '2026-07-13']);
    $rundown->rundownEvent()->create(['aktivitas' => 'Rundown Juli', 'id_daftar_materi' => $material->id, 'jam_mulai' => '14:00:00']);
    $need = $this->july->kebutuhanEvent()->create(['penyedia_kebutuhan' => 'Internal', 'tanggal_mulai_dibutuhkan' => '2026-07-12']);
    $need->rincianKebutuhanEvent()->create(['item_kebutuhan' => 'Kertas', 'jumlah' => 3, 'durasi' => 1]);
    $sdm = $this->july->daftarSdmNonPanitia()->create(['peran' => 'Narasumber', 'tugas' => 'Materi']);
    $sdm->aktorSdmBukanPanitia()->create(['nama' => 'Narasumber Juli', 'sumber' => 'eksternal']);
    $this->august->panitiaEvent()->create(['tugas' => 'Hapus karena sumber kosong']);
    $this->service->execute($this->august, $this->july->id);
    $newMaterial = $this->august->daftarMateri()->firstOrFail();
    $newRundown = $this->august->rundownTanggal()->firstOrFail();
    expect($newMaterial->materi)->toBe('Materi Juli terbaru')->and($newMaterial->id)->not->toBe($material->id);
    expect($newMaterial->keterangan)->toBe('Catatan rencana');
    expect($newRundown->tanggal)->toBe('2026-08-10');
    expect((int) $newRundown->rundownEvent()->firstOrFail()->id_daftar_materi)->toBe($newMaterial->id);
    expect($this->august->kebutuhanEvent()->firstOrFail()->tanggal_mulai_dibutuhkan)->toBe('2026-08-09');
    expect($this->august->panitiaEvent()->count())->toBe(0);
    expect($this->august->daftarSdmNonPanitia()->firstOrFail()->aktorSdmBukanPanitia()->firstOrFail()->nama)->toBe('Narasumber Juli');
    expect((int) $this->august->kebutuhanEvent()->firstOrFail()->rincianKebutuhanEvent()->firstOrFail()->jumlah)->toBe(3);
});

test('copy requires explicit confirmation and preserves nullable plan dates', function () {
    $page = new ViewTanggalFrekuensiPelaksanaanProject;
    (new ReflectionProperty($page, 'record'))->setValue($page, $this->august);
    $actions = (new ReflectionMethod($page, 'getHeaderActions'))->invoke($page);
    $action = collect($actions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn ($a) => $a instanceof Filament\Actions\Action && $a->getName() === 'loadAllEventData');
    $closure = (new ReflectionProperty($action, 'action'))->getValue($action);
    expect(fn () => $closure(['source_event' => $this->july->id], $page))->toThrow(ValidationException::class);
    expect($this->august->linimasaProgramKerja()->count())->toBe(0);
    $panitia = $this->july->panitiaEvent()->create(['tugas' => 'Tugas panitia']);
    $panitia->aktorPanitiaProgramKerja()->create(['id_employee' => 24, 'sumber' => 'internal']);
    $this->july->linimasaProgramKerja()->create(['kegiatan' => 'Tanggal belum diisi', 'input_phase' => 'Planning', 'status' => 0]);
    $closure(['source_event' => $this->july->id, 'confirm_replace' => true], $page);
    $row = $this->august->linimasaProgramKerja()->where('kegiatan', 'Tanggal belum diisi')->firstOrFail();
    expect($row->rencana_mulai)->toBeNull()->and($row->rencana_selesai)->toBeNull();
    expect((int) $this->august->panitiaEvent()->firstOrFail()->aktorPanitiaProgramKerja()->firstOrFail()->id_employee)->toBe(24);
});

test('forged source rejects self future unapproved different program inactive and missing without mutation', function (string $kind) {
    $source = $this->july;
    match ($kind) {
        'self' => $source = $this->august,
        'future' => $source->update(['tanggal_mulai' => '2026-09-01']),
        'unapproved' => $source->update(['status_perencanaan' => StatusPerencanaan::SUBMITTED]),
        'program' => $this->event->update(['id_program_kerja' => 99]),
        'inactive' => $source->update(['is_active' => false]),
        'missing' => null,
    };
    // Different program must be a different parent, since target and source otherwise share the same one.
    if ($kind === 'program') {
        $this->event->update(['id_program_kerja' => 35]);
        $other = Event::create(['id_program_kerja' => 99, 'frekuensi' => 3, 'is_active' => true]);
        $source->update(['id_tanggal_pelaksanaan_kegiatan' => $other->id]);
    }
    $before = $this->august->linimasaProgramKerja()->create(['kegiatan' => 'Jangan dihapus', 'input_phase' => 'Preparation', 'status' => 0]);
    expect(fn () => $this->service->execute($this->august, $kind === 'missing' ? 99999 : $source->id))->toThrow(ValidationException::class);
    expect($before->fresh())->not->toBeNull();
})->with(['self', 'future', 'unapproved', 'program', 'inactive', 'missing']);

test('submitted target and empty source are rejected before replacing any data', function () {
    $this->august->update(['status_perencanaan' => StatusPerencanaan::SUBMITTED]);
    expect(fn () => $this->service->execute($this->august, $this->july->id))->toThrow(ValidationException::class);
    $this->august->update(['status_perencanaan' => null]);
    $this->july->linimasaProgramKerja()->delete();
    expect(fn () => $this->service->execute($this->august, $this->july->id))->toThrow(ValidationException::class);
});

test('nested reference failure rolls back all replacements', function () {
    $original = $this->august->daftarMateri()->create(['materi' => 'Tetap']);
    $rundown = $this->july->rundownTanggal()->create(['tanggal' => '2026-07-13']);
    $rundown->rundownEvent()->create(['aktivitas' => 'Rusak', 'id_daftar_materi' => 999]);
    expect(fn () => $this->service->execute($this->august, $this->july->id))->toThrow(ValidationException::class);
    expect($original->fresh()->materi)->toBe('Tetap');
});

test('server denies copy and options to unauthorized roles and out of scope targets', function () {
    $user = Mockery::mock(App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturn(false);
    $this->actingAs($user);
    expect(fn () => $this->service->execute($this->august, $this->july->id))->toThrow(Symfony\Component\HttpKernel\Exception\HttpException::class);
    $user = Mockery::mock(App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturn(true);
    $user->shouldReceive('hasActiveRole')->andReturn(false);
    $user->shouldReceive('organizationIds')->andReturn([999]);
    $user->shouldReceive('organizationId')->andReturn(999);
    $this->actingAs($user);
    expect(fn () => $this->service->options($this->august))->toThrow(Symfony\Component\HttpKernel\Exception\HttpException::class);
});

test('selected frequency plans survive approval and appear in physical rundown PDF', function () {
    $this->event->linimasaProgramKerja()->create(['kegiatan' => 'Versi Juli', 'input_phase' => 'Preparation', 'rencana_mulai' => '2026-02-01']);
    $material = $this->july->daftarMateri()->create(['materi' => 'MateriJuliTerpilih']);
    $rundown = $this->july->rundownTanggal()->create(['tanggal' => '2026-07-13']);
    $rundown->rundownEvent()->create(['aktivitas' => 'RundownJuliTerpilih', 'id_daftar_materi' => $material->id, 'jam_mulai' => '14:00:00', 'jam_selesai' => '15:30:00']);
    $this->service->execute($this->august, $this->july->id);
    $before = $this->august->linimasaProgramKerja()->firstOrFail()->getAttributes();
    $this->august->update(['status_perencanaan' => StatusPerencanaan::SUBMITTED]);
    $page = new ViewTanggalFrekuensiPelaksanaanProject;
    (new ReflectionProperty($page, 'record'))->setValue($page, $this->august);
    $actions = (new ReflectionMethod($page, 'getHeaderActions'))->invoke($page);
    $approve = collect($actions)->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn ($a) => $a instanceof Filament\Actions\Action && $a->getName() === 'approve_perencanaan');
    ((new ReflectionProperty($approve, 'action'))->getValue($approve))();
    expect($this->august->fresh()->status_perencanaan)->toBe(StatusPerencanaan::APPROVED);
    expect($this->august->linimasaProgramKerja()->firstOrFail()->getAttributes())->toBe($before);
    $prepared = $this->august->rundownPersiapan()->firstOrFail();
    expect($prepared->tanggal)->toBe('2026-08-10');
    expect($prepared->rundownEventPersiapan()->firstOrFail()->daftarMateriPersiapan->materi)->toBe('MateriJuliTerpilih');
    $html = view('pdf.rundown', ['record' => $this->august->fresh(), 'title' => 'Rundown Event'])->render();
    expect($html)->toContain('RundownJuliTerpilih', 'MateriJuliTerpilih', '10 August 2026');
    $pdf = app(App\Http\Controllers\Cetak\CetakRundownController::class)->cetak($this->august->id);
    expect($pdf->headers->get('Content-Type'))->toBe('application/pdf');
    expect($pdf->getContent())->toStartWith('%PDF-');
});

test('copy prefers latest preparation edits and participants while resetting actuals and attendance', function () {
    DB::table('kategori_aktors')->insert(['id' => 1, 'nama_kategori' => 'Siswa']);

    // Old Planning data on July that was superseded during July Persiapan
    $oldMaterial = $this->july->daftarMateri()->create(['materi' => 'Materi Planning Lama']);
    $oldRundown = $this->july->rundownTanggal()->create(['tanggal' => '2026-07-13']);
    $oldRundown->rundownEvent()->create(['aktivitas' => 'Rundown Planning Lama', 'id_daftar_materi' => $oldMaterial->id]);

    // Newer Persiapan data on July with execution actuals/attachments that must not leak
    $prepMaterial = $this->july->daftarMateriPersiapan()->create([
        'materi' => 'Materi Persiapan Terbaru',
        'deskripsi' => 'Revisi final',
        'keterangan' => 'Catatan final',
        'id_output_outcome' => 7,
        'attachment' => 'materi/july-secret.pdf',
    ]);
    $prepPanitia = $this->july->panitiaEventPersiapan()->create(['id_peran_panitia' => 3, 'tugas' => 'Koordinator Persiapan']);
    $prepPanitia->aktorPanitiaPersiapan()->create(['id_employee' => 42, 'sumber' => 'internal', 'kehadiran' => true]);
    $prepKebutuhan = $this->july->kebutuhanEventPersiapan()->create(['penyedia_kebutuhan' => 'Vendor Persiapan', 'tanggal_mulai_dibutuhkan' => '2026-07-11']);
    $prepKebutuhan->rincianKebutuhanEventPersiapan()->create(['item_kebutuhan' => 'Proyektor', 'jumlah' => 2, 'durasi' => 4, 'status_kesiapan' => true]);
    $prepRundown = $this->july->rundownPersiapan()->create(['tanggal' => '2026-07-13', 'keterangan' => 'Hari H']);
    $prepRundown->rundownEventPersiapan()->create([
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '10:30:00',
        'aktivitas' => 'Sesi Persiapan Terbaru',
        'id_daftar_materi_persiapan' => $prepMaterial->id,
        'PIC' => 'Ibu Sari',
        'lokasi' => 'Aula',
        'aktual_mulai' => '09:05:00',
        'aktual_selesai' => '10:35:00',
        'aktual_tanggal' => '2026-07-13',
        'materi_tersampaikan' => true,
    ]);
    $prepRundown->rundownEventPersiapan()->create([
        'jam_mulai' => '10:30:00',
        'jam_selesai' => '11:00:00',
        'aktivitas' => 'Istirahat Tanpa Materi',
        'id_daftar_materi_persiapan' => null,
        'lokasi' => 'Lobby',
    ]);
    $prepSdm = $this->july->daftarSdmPersiapan()->create(['peran' => 'Moderator', 'tugas' => 'Memandu sesi']);
    $prepSdm->aktorSdmPersiapan()->create(['nama' => 'Pak Anton', 'sumber' => 'eksternal', 'kehadiran' => true]);

    // Participants on July (with execution actuals) and stale participant on August
    $this->july->sasaranPeserta()->create(['id_jenjang' => 2, 'id_satuan_peserta' => 1, 'jumlah_peserta' => 45, 'realisasi_peserta' => 40]);
    $this->july->rincianPeserta()->create(['id_kategori_aktor' => 1, 'jenjang' => 'SMP', 'nama_peserta' => 'Budi Santoso', 'unit' => 'SMP Yakobus', 'kehadiran' => true]);
    $this->august->sasaranPeserta()->create(['id_jenjang' => 9, 'id_satuan_peserta' => 9, 'jumlah_peserta' => 5]);
    $this->august->rincianPeserta()->create(['id_kategori_aktor' => 1, 'jenjang' => 'SD', 'nama_peserta' => 'Peserta Lama', 'unit' => 'SD Yakobus', 'kehadiran' => true]);

    $summary = $this->service->summary($this->august, $this->july->id);
    expect($summary['source']['stage'])->toBe('Persiapan (data terbaru)');
    $summaryByLabel = collect($summary['rows'])->keyBy('label');
    expect($summaryByLabel['Materi']['source'])->toBe(1)
        ->and($summaryByLabel['Sasaran peserta']['source'])->toBe(1)
        ->and($summaryByLabel['Rincian peserta']['source'])->toBe(1);

    $this->service->execute($this->august, $this->july->id);

    $copiedMaterial = $this->august->daftarMateri()->firstOrFail();
    expect($copiedMaterial->materi)->toBe('Materi Persiapan Terbaru')
        ->and($copiedMaterial->keterangan)->toBe('Catatan final')
        ->and((int) $copiedMaterial->id_output_outcome)->toBe(7)
        ->and($this->august->daftarMateri()->count())->toBe(1);

    $copiedPanitia = $this->august->panitiaEvent()->firstOrFail();
    expect($copiedPanitia->tugas)->toBe('Koordinator Persiapan');
    expect((int) $copiedPanitia->aktorPanitiaProgramKerja()->firstOrFail()->id_employee)->toBe(42);

    $copiedNeed = $this->august->kebutuhanEvent()->firstOrFail();
    expect($copiedNeed->penyedia_kebutuhan)->toBe('Vendor Persiapan')
        ->and($copiedNeed->tanggal_mulai_dibutuhkan)->toBe('2026-08-08')
        ->and($copiedNeed->rincianKebutuhanEvent()->firstOrFail()->item_kebutuhan)->toBe('Proyektor');

    $copiedRundown = $this->august->rundownTanggal()->firstOrFail();
    expect($copiedRundown->tanggal)->toBe('2026-08-10');
    $copiedEvents = $copiedRundown->rundownEvent()->orderBy('id')->get();
    expect($copiedEvents)->toHaveCount(2);
    expect($copiedEvents[0]->aktivitas)->toBe('Sesi Persiapan Terbaru')
        ->and((int) $copiedEvents[0]->id_daftar_materi)->toBe($copiedMaterial->id);
    expect($copiedEvents[1]->aktivitas)->toBe('Istirahat Tanpa Materi')
        ->and($copiedEvents[1]->id_daftar_materi)->toBeNull();

    $copiedSdm = $this->august->daftarSdmNonPanitia()->firstOrFail();
    expect($copiedSdm->peran)->toBe('Moderator')
        ->and($copiedSdm->aktorSdmBukanPanitia()->firstOrFail()->nama)->toBe('Pak Anton');

    $copiedSasaran = $this->august->sasaranPeserta()->get();
    expect($copiedSasaran)->toHaveCount(1)
        ->and((int) $copiedSasaran[0]->jumlah_peserta)->toBe(45)
        ->and($copiedSasaran[0]->realisasi_peserta)->toBeNull();

    $copiedPeserta = $this->august->rincianPeserta()->get();
    expect($copiedPeserta)->toHaveCount(1)
        ->and($copiedPeserta[0]->nama_peserta)->toBe('Budi Santoso')
        ->and((bool) $copiedPeserta[0]->kehadiran)->toBeFalse();

    $pdf = app(App\Http\Controllers\Cetak\CetakPesertaController::class)->cetak(request(), $this->august->id);
    expect($pdf->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($pdf->getContent())->toStartWith('%PDF-');
});

test('when source has preparation data, cleared preparation section is not revived from old planning rows', function () {
    // Source has Persiapan material, while rundown was deleted in Persiapan even though Planning still had an old rundown.
    $this->july->daftarMateriPersiapan()->create(['materi' => 'Materi Persiapan Saja']);
    $oldRundown = $this->july->rundownTanggal()->create(['tanggal' => '2026-07-13']);
    $oldRundown->rundownEvent()->create(['aktivitas' => 'Rundown Planning Terhapus di Persiapan']);

    $this->august->rundownTanggal()->create(['tanggal' => '2026-08-10']);

    $this->service->execute($this->august, $this->july->id);

    expect($this->august->daftarMateri()->firstOrFail()->materi)->toBe('Materi Persiapan Saja')
        ->and($this->august->rundownTanggal()->count())->toBe(0)
        ->and($this->august->rundownEvent()->count())->toBe(0);
});

test('default period date mode aligns copied timeline dates across phases to target event period even when source dates are from earlier months', function () {
    $october = Frequency::create([
        'id_tanggal_pelaksanaan_kegiatan' => $this->event->id,
        'tanggal_mulai' => '2026-10-12',
        'tanggal_selesai' => '2026-10-13',
        'is_active' => true,
    ]);
    $this->july->linimasaProgramKerja()->create(['kegiatan' => 'Planning RKT Awal Tahun', 'input_phase' => 'Planning', 'rencana_mulai' => '2026-02-01', 'rencana_selesai' => '2026-02-15']);
    $this->july->linimasaProgramKerja()->create(['kegiatan' => 'Pelaksanaan Juli', 'input_phase' => 'Implementation and Monitoring', 'rencana_mulai' => '2026-07-13', 'rencana_selesai' => '2026-07-13']);
    $this->july->linimasaProgramKerja()->create(['kegiatan' => 'LPJ Juli', 'input_phase' => 'Reporting and Evaluation', 'rencana_mulai' => '2026-07-14', 'rencana_selesai' => '2026-07-28']);
    $this->july->linimasaProgramKerja()->create(['kegiatan' => 'Nullable Tanggal', 'input_phase' => 'Planning', 'rencana_mulai' => null, 'rencana_selesai' => null]);

    $this->service->execute($october, $this->july->id);

    $planning = $october->linimasaProgramKerja()->where('kegiatan', 'Planning RKT Awal Tahun')->firstOrFail();
    $prep = $october->linimasaProgramKerja()->where('kegiatan', 'Versi Juli')->firstOrFail();
    $impl = $october->linimasaProgramKerja()->where('kegiatan', 'Pelaksanaan Juli')->firstOrFail();
    $lpj = $october->linimasaProgramKerja()->where('kegiatan', 'LPJ Juli')->firstOrFail();
    $nullable = $october->linimasaProgramKerja()->where('kegiatan', 'Nullable Tanggal')->firstOrFail();

    expect($planning->rencana_mulai)->toBe('2026-09-12')->and($planning->rencana_selesai)->toBe('2026-10-06');
    expect($prep->rencana_mulai)->toBe('2026-09-12')->and($prep->rencana_selesai)->toBe('2026-10-06');
    expect($impl->rencana_mulai)->toBe('2026-10-12')->and($impl->rencana_selesai)->toBe('2026-10-13');
    expect($lpj->rencana_mulai)->toBe('2026-10-14')->and($lpj->rencana_selesai)->toBe('2026-10-27');
    expect($nullable->rencana_mulai)->toBeNull()->and($nullable->rencana_selesai)->toBeNull();
});

test('summary warns when shifted rundown exceeds target end date and rejects invalid date mode', function () {
    $this->july->update(['tanggal_selesai' => '2026-07-15']);
    $this->july->rundownTanggal()->create(['tanggal' => '2026-07-13']);
    $this->july->rundownTanggal()->create(['tanggal' => '2026-07-15']);

    $summary = $this->service->summary($this->august, $this->july->id, RecurringEventPlanCopy::DATE_MODE_PERIOD);
    expect($summary['rundown_overflow_warning'])->not->toBeNull();
    $html = view('filament.components.recurring-plan-copy-summary', compact('summary'))->render();
    expect($html)->toContain('melewati tanggal selesai event tujuan');

    expect(fn () => $this->service->execute($this->august, $this->july->id, 'invalid_mode'))->toThrow(ValidationException::class);
});

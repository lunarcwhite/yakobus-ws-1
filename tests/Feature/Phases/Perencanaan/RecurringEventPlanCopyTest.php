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
    foreach ([
        'aktor_panitia_frekuensis' => ['id_panitia_frekuensi_event', 'id_employee', 'sumber'],
        'rincian_kebutuhan_event_frekuensis' => ['id_kebutuhan_event', 'item_kebutuhan', 'jumlah', 'durasi'],
        'aktor_sdm_event_frekuensis' => ['id_daftar_sdm_bukan_panitia', 'nama', 'sumber'],
        'rundown_event_frekuensis' => ['id_tanggal_rundown', 'jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi'],
    ] as $name => $columns) {
        Schema::create($name, function (Blueprint $t) use ($columns) {
            $t->id();
            foreach ($columns as $column) {
                $t->string($column)->nullable();
            }
            $t->timestamps();
        });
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
    $future = Frequency::create(['id_tanggal_pelaksanaan_kegiatan' => $this->event->id, 'tanggal_mulai' => '2026-09-14', 'status_perencanaan' => StatusPerencanaan::APPROVED, 'is_active' => true]);
    $page = new ViewTanggalFrekuensiPelaksanaanProject;
    (new ReflectionProperty($page, 'record'))->setValue($page, $this->august);
    $action = collect((new ReflectionMethod($page, 'getHeaderActions'))->invoke($page))->flatMap(fn ($a) => $a instanceof \Filament\Actions\ActionGroup ? array_values($a->getFlatActions()) : [$a])->first(fn ($a) => $a instanceof Filament\Actions\Action && $a->getName() === 'loadAllEventData');
    $components = (new ReflectionProperty($action, 'schema'))->getValue($action);
    $schema = Filament\Schemas\Schema::make($page)->components($components)->statePath('data');
    $components = $schema->getComponents();
    $select = $components[0];
    $options = $select->evaluate((new ReflectionProperty($select, 'options'))->getValue($select), ['livewire' => $page]);
    expect($options)->toHaveKey($this->july->id)->not->toHaveKey($this->august->id)->not->toHaveKey($future->id);
    expect($options[$this->july->id])->toContain('13')->toContain('2026')->toContain('Forum Kurikulum');
    $placeholder = $components[1];
    $page->data = ['source_event' => $this->july->id];
    $summary = $placeholder->getContent();
    expect((string) $summary)->toContain('Sumber rencana', 'Tujuan salinan', 'Linimasa selain Desain', 'Disalin dari sumber', 'Data tujuan diganti', 'rpc-summary__identities', '.dark .rpc-summary');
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
    $closure(['source_event' => $this->july->id, 'confirm_replace' => true], $page);
    $rows = $this->august->linimasaProgramKerja()->get();
    expect($rows)->toHaveCount(5)->and($rows->pluck('kegiatan')->all())->not->toContain('Blueprint lama', 'Design Juli');
    expect($design->fresh()->rencana_mulai)->toBe('2026-02-24');
    $copied = $rows->firstWhere('kegiatan', 'Versi Juli');
    expect($copied->rencana_mulai)->toBe('2026-07-29')->and($copied->rencana_selesai)->toBe('2026-08-06');
    foreach ($rows->reject(fn ($r) => $r->id === $design->id) as $row) {
        expect((int) $row->status)->toBe(0)->and($row->aktual_selesai)->toBeNull()->and($row->url_file)->toBeNull();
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
    foreach ([
        'panitia_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'id_peran_panitia', 'tugas'],
        'daftar_materi_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'materi', 'deskripsi'],
        'daftar_sdm_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'peran', 'tugas'],
        'kebutuhan_event_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
        'rundown_tanggal_frekuensi_persiapans' => ['id_tgl_frekuensi', 'id_original', 'tanggal', 'keterangan'],
        'rundown_event_frekuensi_persiapans' => ['id_tanggal_rundown_persiapan', 'id_daftar_materi_persiapan', 'jam_mulai', 'jam_selesai', 'aktivitas', 'PIC', 'lokasi'],
    ] as $name => $columns) {
        Schema::create($name, function (Blueprint $t) use ($columns) {
            $t->id();
            foreach ($columns as $column) {
                $t->string($column)->nullable();
            }
            $t->timestamps();
        });
    }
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

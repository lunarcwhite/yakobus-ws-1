<?php

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Filament\Components\Tabs\ProgramKerjaTabs;
use App\Filament\Resources\ProgramKerjas\Pages\ViewProgramKerja;
use App\Models\ProgramKerja;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema as FilamentSchema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    // Minimal physical schema from 2025-11-07 project/event migrations,
    // 2025-11-17 event name, 2025-11-18 proposal and 2026-04-22 event FK.
    // SQLite stores boolean as integer, allowing the production enum values.
    // No MySQL-specific SQL is introduced or claimed verified by this test.
    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('nama_program_kerja')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('latar_belakang_kebutuhan_isu')->nullable();
        $table->softDeletes();
    });
    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('nama_kegiatan')->nullable();
    });
    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->date('tanggal_mulai')->nullable();
        $table->integer('status_perencanaan')->nullable();
        $table->integer('status_persiapan')->nullable();
    });
    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->boolean('status_approved')->default(0);
        $table->foreign('id_tanggal_pelaksanaan_kegiatan')->references('id')
            ->on('tanggal_pelaksanaan_kegiatan')->cascadeOnDelete()->cascadeOnUpdate();
    });
    DB::table('program_kerja')->insert([
        ['id' => 1, 'nama_program_kerja' => 'Project A', 'id_organization' => 1, 'latar_belakang_kebutuhan_isu' => 'Input dari Manajemen'],
        ['id' => 2, 'nama_program_kerja' => 'Project B', 'id_organization' => 2, 'latar_belakang_kebutuhan_isu' => null],
    ]);
});

function planningEventSchema(ProgramKerja $project): array
{
    $tab = ProgramKerjaTabs::tabs()[3];
    FilamentSchema::make(new ViewProgramKerja())->record($project)->components([$tab])->getComponents();
    $components = collect($tab->getChildComponents());

    return [
        $components->first(fn ($component) => $component instanceof RepeatableEntry),
        $components->first(fn ($component) => $component instanceof Actions),
    ];
}

it('shows every project event with its current phase and proposal status in the collapsed header', function () {
    $expectedProposals = [];
    foreach (StatusApprovalProposal::cases() as $status) {
        $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
            'id_program_kerja' => 1, 'nama_kegiatan' => 'Event ' . $status->name,
        ]);
        DB::table('approval_proposal')->insert([
            'id_program_kerja' => 1, 'id_tanggal_pelaksanaan_kegiatan' => $eventId,
            'status_approved' => $status->value,
        ]);
        $expectedProposals[$eventId] = $status;
    }
    $noProposalId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => 1, 'nama_kegiatan' => 'Belum ada proposal',
    ]);
    $expectedProposals[$noProposalId] = null;
    DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert([
        'id_tanggal_pelaksanaan_kegiatan' => $noProposalId,
        'status_perencanaan' => StatusPerencanaan::APPROVED->value,
        'status_persiapan' => 1,
    ]);
    $otherEventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => 2, 'nama_kegiatan' => 'Unit lain',
    ]);

    [$entry, $actions] = planningEventSchema(ProgramKerja::findOrFail(1));

    expect($actions)->toBeNull()
        ->and($entry->getState()->pluck('id')->all())->toEqualCanonicalizing(array_keys($expectedProposals))
        ->and($entry->getState()->pluck('id')->all())->not->toContain($otherEventId);

    foreach ($entry->getItems() as $item) {
        $event = $item->getRecord();
        $section = $item->getComponents()[0];
        expect($section->isCollapsed())->toBeTrue();

        [$phase, $proposal] = $section->getChildSchema(Section::AFTER_HEADER_SCHEMA_KEY)->getComponents();
        expect($phase->getState())->toBe($event->id === $noProposalId ? 'Pelaksanaan' : 'Perencanaan')
            ->and($proposal->getState())->toBe($expectedProposals[$event->id]);

        if ($event->id === $noProposalId) {
            expect($proposal->getPlaceholder())->toBe('Belum ada proposal');
        }
    }
});

it('shows the project empty state when there are no events', function () {
    [$entry] = planningEventSchema(ProgramKerja::findOrFail(1));

    expect($entry->getState())->toBeEmpty()
        ->and($entry->getPlaceholder())->toBe('Project tidak memiliki tanggal pelaksanaan event');
});

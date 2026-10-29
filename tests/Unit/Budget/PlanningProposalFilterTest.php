<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Components\Tabs\ProgramKerjaTabs;
use App\Filament\Resources\ProgramKerjas\Pages\ViewProgramKerja;
use App\Models\ProgramKerja;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Actions;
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
        $table->softDeletes();
    });
    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('nama_kegiatan')->nullable();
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
        ['id' => 1, 'nama_program_kerja' => 'Project A', 'id_organization' => 1],
        ['id' => 2, 'nama_program_kerja' => 'Project B', 'id_organization' => 2],
    ]);
});

function planningFilterSchema(ProgramKerja $project): array
{
    $page = new ViewProgramKerja();
    $tab = ProgramKerjaTabs::tabs()[3];
    FilamentSchema::make($page)->record($project)->components([$tab])->getComponents();
    $components = $tab->getChildComponents();
    $entry = collect($components)->first(fn ($component) => $component instanceof RepeatableEntry);
    $actions = collect($components)->first(fn ($component) => $component instanceof Actions);
    $action = $actions->getChildComponents()[0];

    return [$page, $entry, $action, $components[0]];
}

it('toggles the real Planning infolist between all proposals and final approvals within the project', function () {
    $approvedIds = [];
    foreach (StatusApprovalProposal::cases() as $status) {
        $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
            'id_program_kerja' => 1, 'nama_kegiatan' => 'Event ' . $status->name,
        ]);
        DB::table('approval_proposal')->insert([
            'id_program_kerja' => 1, 'id_tanggal_pelaksanaan_kegiatan' => $eventId,
            'status_approved' => $status->value,
        ]);
        if (in_array($status, StatusApprovalProposal::readyForPersiapan(), true)) {
            $approvedIds[] = $eventId;
        }
    }
    $noProposalId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => 1, 'nama_kegiatan' => 'Belum ada proposal',
    ]);
    $otherEventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => 2, 'nama_kegiatan' => 'Unit lain',
    ]);
    DB::table('approval_proposal')->insert([
        'id_program_kerja' => 2, 'id_tanggal_pelaksanaan_kegiatan' => $otherEventId,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);
    [$page, $entry, $action, $explanation] = planningFilterSchema(ProgramKerja::findOrFail(1));
    $before = DB::table('approval_proposal')->get()->toJson();

    expect($page->onlyApprovedPlanningProposals)->toBeFalse()
        ->and($action->getLabel())->toBe('Proposal Disetujui: Nonaktif')
        ->and($action->isVisible())->toBeTrue()
        ->and($entry->getState())->toHaveCount(count(StatusApprovalProposal::cases()) + 1)
        ->and($entry->getState()->pluck('id')->all())->toContain($noProposalId)->not->toContain($otherEventId)
        ->and($explanation->getState())->toContain('belum tentu proposalnya sudah disetujui');

    $action->evaluate($action->getActionFunction());
    expect($action->getLabel())->toBe('Proposal Disetujui: Aktif')
        ->and($entry->getState()->pluck('id')->all())->toBe($approvedIds);

    $action->evaluate($action->getActionFunction());
    expect($entry->getState())->toHaveCount(count(StatusApprovalProposal::cases()) + 1)
        ->and(DB::table('approval_proposal')->get()->toJson())->toBe($before);
});

it('shows an empty result without substituting another project and keeps filter state when rebuilding tabs', function () {
    [$page, $entry, $action] = planningFilterSchema(ProgramKerja::findOrFail(1));
    $action->evaluate($action->getActionFunction());
    expect($entry->getState())->toBeEmpty();
    expect($entry->getPlaceholder())->toBe('Tidak ada event dengan proposal yang sudah disetujui.');

    $tab = ProgramKerjaTabs::tabs()[3];
    FilamentSchema::make($page)->record(ProgramKerja::findOrFail(1))->components([$tab])->getComponents();
    $entry = collect($tab->getChildComponents())->first(fn ($component) => $component instanceof RepeatableEntry);
    expect($page->onlyApprovedPlanningProposals)->toBeTrue()
        ->and($entry->getState())->toBeEmpty();
});

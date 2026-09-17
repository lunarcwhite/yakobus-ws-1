<?php

use App\Filament\Components\Section\LayoutWithRevisionSection;
use App\Models\ProgramKerja;
use Filament\Actions\Action;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('bidang');
    Schema::create('bidang', function (Blueprint $table) {
        $table->id();
        $table->string('kode_bidang')->nullable();
        $table->string('nama_bidang')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('program_kerja');
    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->string('kode_program_kerja')->nullable();
        $table->string('nama_program_kerja')->nullable();
        $table->unsignedTinyInteger('status_input_project')->default(1);
        $table->unsignedBigInteger('id_bidang')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::dropIfExists('outcome');
    Schema::create('outcome', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->string('kode_outcome')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('activity_log');
    Schema::create('activity_log', function (Blueprint $table) {
        $table->bigIncrements('id');
        $table->string('log_name')->nullable();
        $table->text('description')->nullable();
        $table->nullableMorphs('subject', 'subject');
        $table->string('event')->nullable();
        $table->nullableMorphs('causer', 'causer');
        $table->json('properties')->nullable();
        $table->uuid('batch_uuid')->nullable();
        $table->timestamps();
    });
});

test('ProgramKerja defines activities morphMany relationship', function () {
    $proker = new ProgramKerja();

    expect(method_exists($proker, 'activities'))->toBeTrue();
    expect($proker->activities())->toBeInstanceOf(MorphMany::class);
    expect($proker->activities()->getRelated())->toBeInstanceOf(Activity::class);
});

test('ProgramKerja activities relationship queries logged activities correctly', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Test Activities',
    ]);

    Activity::create([
        'log_name' => 'program_kerja',
        'description' => 'Program Kerja diperbarui',
        'subject_type' => ProgramKerja::class,
        'subject_id' => $proker->id,
        'event' => 'updated',
        'properties' => [
            'attributes' => ['nama_program_kerja' => 'Proker Test Activities Updated'],
            'old' => ['nama_program_kerja' => 'Proker Test Activities'],
        ],
    ]);

    expect($proker->activities)->toHaveCount(2);
    expect($proker->activities->where('event', 'updated')->first()->description)->toBe('Program Kerja diperbarui');
});

test('LayoutWithRevisionSection modalContent executes safely and returns history view without Call to undefined method error', function () {
    $proker = ProgramKerja::create([
        'nama_program_kerja' => 'Proker Revisi Test',
    ]);

    // 1. Log under new universal format (section is null)
    Activity::create([
        'log_name' => 'program_kerja',
        'description' => 'Nama program kerja diperbarui',
        'subject_type' => ProgramKerja::class,
        'subject_id' => $proker->id,
        'event' => 'updated',
        'properties' => [
            'attributes' => ['nama_program_kerja' => 'Proker Revisi Baru'],
            'old' => ['nama_program_kerja' => 'Proker Revisi Test'],
        ],
    ]);

    // 2. Log under legacy format with section
    Activity::create([
        'log_name' => 'program_kerja',
        'description' => 'Informasi project diubah',
        'subject_type' => ProgramKerja::class,
        'subject_id' => $proker->id,
        'event' => 'updated',
        'properties' => [
            'section' => 'Informasi project',
            'attributes' => ['kriteria_sasaran_peserta' => 'Semua'],
            'old' => ['kriteria_sasaran_peserta' => '-'],
        ],
    ]);

    // Build the section component
    $group = LayoutWithRevisionSection::make('Informasi project', 'Informasi project', []);
    expect($group)->toBeInstanceOf(Group::class);

    $refGroup = new \ReflectionProperty($group, 'childComponents');
    $refGroup->setAccessible(true);
    $groupChildren = $refGroup->getValue($group)['default'] ?? [];
    $section = collect($groupChildren)->first(fn($c) => $c instanceof Section);
    expect($section)->not->toBeNull();

    $refSection = new \ReflectionProperty($section, 'childComponents');
    $refSection->setAccessible(true);
    $sectionChildren = $refSection->getValue($section)['default'] ?? [];
    $action = collect($sectionChildren)->first(fn($c) => $c instanceof Action && str_starts_with($c->getName(), 'viewHistory_'));
    expect($action)->not->toBeNull();

    // Call the modal content closure with $proker
    // Prior to fix, this threw: Call to undefined method App\Models\ProgramKerja::activities()
    $reflection = new \ReflectionProperty(Action::class, 'modalContent');
    $reflection->setAccessible(true);
    $modalContentClosure = $reflection->getValue($action);

    expect(is_callable($modalContentClosure))->toBeTrue();

    $result = $modalContentClosure($proker);

    expect($result)->toBeInstanceOf(View::class);
    expect($result->getName())->toBe('filament.components.history-table');

    $activities = $result->getData()['activities'] ?? null;
    // 3 activities: 1 created (from GlobalActivityObserver) + 2 updated (manual fixture)
    expect($activities)->toHaveCount(3);
});

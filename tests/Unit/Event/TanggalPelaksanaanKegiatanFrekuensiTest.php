<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Schemas\TanggalPelaksanaanKegiatanForm;
use App\Models\ApprovalProposal;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema as DbSchema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (! DbSchema::hasTable('program_kerjas')) {
        DbSchema::create('program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        DbSchema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->boolean('pelaksanaan_termasuk_hari_weekend')->default(false);
            $table->string('lokasi_kegiatan')->nullable();
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('approval_proposal')) {
        DbSchema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('kegiatan_output_kuncis')) {
        DbSchema::create('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->text('output_kunci')->nullable();
            $table->timestamps();
        });
    }
});

class TestLivewireComponent extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
{
    use \Filament\Schemas\Concerns\InteractsWithSchemas;

    public function render()
    {
        return '<div></div>';
    }
}

function getFrekuensiField(?TanggalPelaksanaanKegiatan $record = null)
{
    $livewire = new TestLivewireComponent();
    $schema = Schema::make($livewire);
    if ($record) {
        $schema->record($record);
    } else {
        $schema->model(TanggalPelaksanaanKegiatan::class);
    }
    $configured = TanggalPelaksanaanKegiatanForm::configure($schema);
    
    // Cari komponen 'frekuensi' di dalam struktur komponen Form
    $findField = function ($components) use (&$findField) {
        foreach ($components as $component) {
            if (method_exists($component, 'getName') && $component->getName() === 'frekuensi') {
                return $component;
            }
            if (method_exists($component, 'getChildComponents')) {
                $found = $findField($component->getChildComponents());
                if ($found) {
                    return $found;
                }
            }
        }
        return null;
    };

    return $findField($configured->getComponents());
}

test('frekuensi field is enabled when record is null (create page)', function () {
    $field = getFrekuensiField(null);
    expect($field)->not->toBeNull();
    expect($field->isDisabled())->toBeFalse();
});

test('frekuensi field is enabled when proposal has not been created', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Belum Ada Proposal',
        'frekuensi' => 0,
    ]);

    $field = getFrekuensiField($event);
    expect($field->isDisabled())->toBeFalse();
});

test('frekuensi field is enabled when proposal is rejected by Kepala Unit or Finance', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Proposal Ditolak',
        'frekuensi' => 0,
    ]);

    $proposal = ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT->value,
    ]);

    // 1. Rejected Kepala Unit -> Boleh edit (false)
    expect(getFrekuensiField($event->fresh(['approvalProposal']))->isDisabled())->toBeFalse();

    // 2. Rejected Finance -> Boleh edit (false)
    $proposal->update(['status_approved' => StatusApprovalProposal::DIREJECT_FINANCE->value]);
    expect(getFrekuensiField($event->fresh(['approvalProposal']))->isDisabled())->toBeFalse();

    // 3. Rejected Executive Director -> Boleh edit (false)
    $proposal->update(['status_approved' => StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR->value]);
    expect(getFrekuensiField($event->fresh(['approvalProposal']))->isDisabled())->toBeFalse();

    // 4. Rejected Yayasan -> Boleh edit (false)
    $proposal->update(['status_approved' => StatusApprovalProposal::DIREJECT_YAYASAN->value]);
    expect(getFrekuensiField($event->fresh(['approvalProposal']))->isDisabled())->toBeFalse();
});

test('frekuensi field is locked (disabled) when proposal is submitted or pending review', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Proposal Diajukan',
        'frekuensi' => 0,
    ]);

    $proposal = ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIAJUKAN->value,
    ]);

    // 1. Status DIAJUKAN -> Locked (true)
    expect(getFrekuensiField($event->fresh(['approvalProposal']))->isDisabled())->toBeTrue();

    // 2. Status DIAJUKAN_KE_FINANCE -> Locked (true)
    $proposal->update(['status_approved' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE->value]);
    expect(getFrekuensiField($event->fresh(['approvalProposal']))->isDisabled())->toBeTrue();
});

test('frekuensi field is locked (disabled) when proposal is approved', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event Proposal Disetujui',
        'frekuensi' => 0,
    ]);

    $proposal = ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
    ]);

    // 1. DIAPPROVE_KEPALA_UNIT (final untuk event non-anggaran) -> Locked (true)
    expect(getFrekuensiField($event->fresh(['approvalProposal']))->isDisabled())->toBeTrue();

    // 2. DIAPPROVE_FINANCE (final untuk event beranggaran) -> Locked (true)
    $proposal->update(['status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value]);
    expect(getFrekuensiField($event->fresh(['approvalProposal']))->isDisabled())->toBeTrue();
});

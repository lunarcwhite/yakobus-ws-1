<?php

use App\Filament\Resources\MppTeacherAssignment\MppTeacherAssignmentResource;
use App\Models\BranchKelas;
use App\Models\Employee;
use App\Models\MppTeacherAssignment;
use App\Models\Organization;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;
use pxlrbt\FilamentExcel\Columns\Column;

beforeEach(function () {
    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->string('nama')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('branch_kelas')) {
        Schema::create('branch_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_branch')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('mpp_teacher_assignments')) {
        Schema::create('mpp_teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('school_year_id')->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->string('employee_name')->nullable();
            $table->unsignedBigInteger('job_position_id')->nullable();
            $table->string('job_position_name')->nullable();
            $table->boolean('is_vacant')->default(false);
            $table->string('employee_main_branch')->nullable();
            $table->unsignedBigInteger('employee_main_branch_id')->nullable();
            $table->json('mpp_structurals')->nullable();
            $table->json('mpp_pickets')->nullable();
            $table->json('mpp_non_teachers')->nullable();
            $table->timestamps();
        });
    }
});

it('defines all required Excel export columns with correct headings', function () {
    $columns = MppTeacherAssignmentResource::getExcelExportColumns();

    expect($columns)->toBeArray()
        ->and(count($columns))->toBe(11);

    $columnNames = array_map(fn (Column $col) => $col->getName(), $columns);
    $headings = array_map(fn (Column $col) => is_callable($col->getHeading()) ? ($col->getHeading())() : $col->getHeading(), $columns);

    expect($columnNames)->toContain('organization.nama_organization')
        ->and($columnNames)->toContain('school_year_id')
        ->and($columnNames)->toContain('employee_id')
        ->and($columnNames)->toContain('employee_name')
        ->and($columnNames)->toContain('employee.branchKelas.nama_branch')
        ->and($columnNames)->toContain('job_position_name')
        ->and($columnNames)->toContain('is_vacant')
        ->and($columnNames)->toContain('employee_main_branch')
        ->and($columnNames)->toContain('mpp_structurals')
        ->and($columnNames)->toContain('mpp_pickets')
        ->and($columnNames)->toContain('mpp_non_teachers');

    expect($headings)->toContain('Unit')
        ->and($headings)->toContain('School Year ID')
        ->and($headings)->toContain('Employee ID')
        ->and($headings)->toContain('Employee Name')
        ->and($headings)->toContain('Wali Kelas')
        ->and($headings)->toContain('Job Position')
        ->and($headings)->toContain('Vacant')
        ->and($headings)->toContain('Main Branch')
        ->and($headings)->toContain('Structural Jobs')
        ->and($headings)->toContain('Pickets')
        ->and($headings)->toContain('Non-Teacher Roles');
});

it('formats Excel export columns correctly for filled and empty records', function () {
    $recordFilled = Model::withoutEvents(function () {
        $org = Organization::create(['nama_organization' => 'SMA']);
        $employee = Employee::create(['employee_id' => 101, 'nama' => 'Budi Santoso']);
        BranchKelas::create(['id_employee' => $employee->id, 'nama_branch' => 'XII IPA 1']);

        return MppTeacherAssignment::create([
            'id_organization' => $org->id,
            'school_year_id' => 2,
            'employee_id' => 101,
            'employee_name' => 'Budi Santoso',
            'job_position_id' => 5,
            'job_position_name' => 'Guru Matematika',
            'is_vacant' => false,
            'employee_main_branch' => 'Kampus Kelapa Gading',
            'employee_main_branch_id' => 1,
            'mpp_structurals' => [
                ['job_structural_name' => 'Wakil Kepala Sekolah'],
                ['job_structural_name' => 'Koordinator Kurikulum'],
            ],
            'mpp_pickets' => ['Piket Senin', 'Piket Kamis'],
            'mpp_non_teachers' => [
                ['non_teacher_role_name' => 'Pembina OSIS'],
            ],
        ]);
    });

    $recordEmpty = Model::withoutEvents(function () {
        return MppTeacherAssignment::create([
            'id_organization' => null,
            'school_year_id' => null,
            'employee_id' => null,
            'employee_name' => null,
            'job_position_name' => null,
            'is_vacant' => true,
            'employee_main_branch' => null,
            'mpp_structurals' => null,
            'mpp_pickets' => null,
            'mpp_non_teachers' => null,
        ]);
    });

    $columns = collect(MppTeacherAssignmentResource::getExcelExportColumns())->keyBy(fn (Column $c) => $c->getName());

    // 1. Unit
    $unitCol = $columns->get('organization.nama_organization');
    expect($unitCol->getStateUsing->getClosure()($recordFilled))->toBe('SMA')
        ->and($unitCol->getStateUsing->getClosure()($recordEmpty))->toBe('-');

    // 2. Wali Kelas
    $waliKelasCol = $columns->get('employee.branchKelas.nama_branch');
    expect($waliKelasCol->getStateUsing->getClosure()($recordFilled))->toBe('XII IPA 1')
        ->and($waliKelasCol->getStateUsing->getClosure()($recordEmpty))->toBe('-');

    // 3. Vacant (is_vacant)
    $vacantCol = $columns->get('is_vacant');
    expect($vacantCol->formatStateUsing->getClosure()($recordFilled->is_vacant))->toBe('Tidak')
        ->and($vacantCol->formatStateUsing->getClosure()($recordEmpty->is_vacant))->toBe('Ya');

    // 4. Structural Jobs
    $structuralCol = $columns->get('mpp_structurals');
    expect($structuralCol->getStateUsing->getClosure()($recordFilled))->toBe('Wakil Kepala Sekolah, Koordinator Kurikulum')
        ->and($structuralCol->getStateUsing->getClosure()($recordEmpty))->toBe('-');

    // 5. Pickets
    $picketCol = $columns->get('mpp_pickets');
    expect($picketCol->getStateUsing->getClosure()($recordFilled))->toBe('Piket Senin, Piket Kamis')
        ->and($picketCol->getStateUsing->getClosure()($recordEmpty))->toBe('-');

    // 6. Non-Teacher Roles
    $nonTeacherCol = $columns->get('mpp_non_teachers');
    expect($nonTeacherCol->getStateUsing->getClosure()($recordFilled))->toBe('Pembina OSIS')
        ->and($nonTeacherCol->getStateUsing->getClosure()($recordEmpty))->toBe('-');
});

it('registers ExportAction in headerActions and ExportBulkAction in toolbarActions', function () {
    $livewire = new class extends \Filament\Resources\Pages\ListRecords {
        public static function getResource(): string
        {
            return MppTeacherAssignmentResource::class;
        }
    };

    $table = Table::make($livewire);
    $configuredTable = MppTeacherAssignmentResource::table($table);

    $headerActions = $configuredTable->getHeaderActions();
    $exportAction = collect($headerActions)->first(fn ($action) => $action instanceof ExportAction && $action->getName() === 'export_excel');

    expect($exportAction)->not->toBeNull()
        ->and($exportAction)->toBeInstanceOf(ExportAction::class)
        ->and($exportAction->getLabel())->toBe('Export Excel');

    $bulkActions = $configuredTable->getToolbarActions();
    $bulkGroup = collect($bulkActions)->first(fn ($action) => $action instanceof BulkActionGroup);
    expect($bulkGroup)->not->toBeNull();

    $flatActions = $bulkGroup->getActions();
    $exportBulkAction = collect($flatActions)->first(fn ($action) => $action instanceof ExportBulkAction);
    expect($exportBulkAction)->not->toBeNull()
        ->and($exportBulkAction->getName())->toBe('export_selected')
        ->and($exportBulkAction->getLabel())->toBe('Export Excel');
});

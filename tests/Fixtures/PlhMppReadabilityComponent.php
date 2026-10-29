<?php

namespace Tests\Fixtures;

use App\Filament\Resources\MppTeacherAssignment\MppTeacherAssignmentResource;
use App\Models\BranchKelas;
use App\Models\Employee;
use App\Models\MppTeacherAssignment;
use App\Models\Organization;
use Filament\Tables\Table;

/** Original columns/actions; in-memory records, with reference filters/export headers removed from the preview. */
class PlhMppReadabilityComponent extends TableActionsComponent
{
    public function table(Table $table): Table
    {
        return MppTeacherAssignmentResource::table($table)
            ->filters([])->headerActions([])->toolbarActions([])
            ->query(MppTeacherAssignment::query())
            ->records(function () {
                $employee = (new Employee)->setRawAttributes(['id' => 7]);
                $employee->setRelation('branchKelas', (new BranchKelas)->setRawAttributes(['nama_branch' => 'Kelas Pendampingan Kompetensi Peserta Didik Lintas Jenjang']));
                $record = (new MppTeacherAssignment)->setRawAttributes([
                    'id' => 1, 'school_year_id' => 2026, 'employee_id' => 7,
                    'employee_name' => 'Pengajar Pendamping Pengembangan Kompetensi Peserta Didik Lintas Jenjang',
                    'job_position_name' => 'Koordinator Pendampingan dan Pengembangan Pembelajaran',
                    'is_vacant' => false, 'employee_main_branch' => 'Cabang Utama Pendidikan',
                    'mpp_structurals' => json_encode([['job_structural_name' => 'Koordinator Kegiatan Lintas Unit']]),
                ]);
                $record->setRelation('organization', (new Organization)->setRawAttributes(['nama_organization' => PlhScorecardReadabilityData::UNIT]));
                $record->setRelation('employee', $employee);

                return collect(['1' => $record]);
            });
    }
}

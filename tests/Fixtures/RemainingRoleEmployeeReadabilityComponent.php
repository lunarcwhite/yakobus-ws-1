<?php

namespace Tests\Fixtures;

use App\Filament\Resources\Employees\Tables\EmployeesTable;
use App\Models\Employee;
use Filament\Tables\Table;

/** Production columns/actions; reference filters removed only from the in-memory fixture. */
class RemainingRoleEmployeeReadabilityComponent extends TableActionsComponent
{
    public function table(Table $table): Table
    {
        return EmployeesTable::configure($table)->filters([])->toolbarActions([])
            ->query(Employee::query())
            ->records(fn () => collect(range(7, 8))->mapWithKeys(fn (int $id) => [
                (string) $id => (new Employee)->setRawAttributes([
                    'id' => $id, 'employee_id' => 'EMP-'.$id, 'nama' => RemainingRoleDetailData::NAME.' '.$id,
                    'unit' => RemainingRoleDetailData::REFERENCE, 'job_position' => 'Koordinator Pendampingan dan Pengembangan Pembelajaran Lintas Unit',
                    'job_level' => 'Koordinator Lintas Unit', 'employment_status' => 'PKWTT', 'is_active' => true,
                    'email' => 'pegawai.pendamping.lintas.unit@example.test', 'mobile_phone' => '081234567890',
                ]),
            ]));
    }
}

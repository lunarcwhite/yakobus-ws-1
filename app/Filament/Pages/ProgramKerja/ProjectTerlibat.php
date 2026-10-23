<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\Aktor;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ProjectTerlibat extends Page implements HasActions, HasTable
{
    protected string $view = 'filament.pages.program-kerja.project-terlibat';

    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Clipboard;

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?string $navigationLabel = 'Project Terlibat';

    protected static ?int $navigationSort = 6;

    public function table(Table $table): Table
    {
        $user = Auth::user();
        $query = Aktor::query();
        $employeeId = $user?->employee?->id;
        $orgNames = Organization::whereIn('id', $user?->organizationIds() ?? [])
            ->pluck('nama_organization')
            ->filter()
            ->map(fn($n) => trim($n))
            ->all();
        $unitName = $user?->unitName();
        if ($unitName && !in_array(trim($unitName), $orgNames)) {
            $orgNames[] = trim($unitName);
        }

        $query->where(function ($q) use ($user, $employeeId, $orgNames) {
            $hasCondition = false;
            if ($user?->hasRole('PIC') && $employeeId) {
                $q->orWhere('id_employee', $employeeId);
                $hasCondition = true;
            }
            if ($user?->hasAnyRole(['KEPALA_UNIT', 'UNIT']) || !$user?->hasRole('PIC')) {
                if (!empty($orgNames)) {
                    $q->orWhereIn('unit_bagian_terkait', $orgNames);
                    $hasCondition = true;
                }
            }
            if (!$hasCondition) {
                $q->whereRaw('1 = 0');
            }
        });

        return $table
            ->query(
                $query
            )
            ->columns([
                TextColumn::make('index')
                    ->label('No')
                    ->rowIndex(),

                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Nama Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Project owner')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('darci.darci')
                    ->label('Raci')
                    ->wrap(),
                TextColumn::make('employee.nama')
                    ->label('Aktor')
                    ->wrap(),
                TextColumn::make('peran.peran')
                    ->label('Peran')
                    ->wrap(),

            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'programKerja.nama_program_kerja',
                    'employee.nama',
                    'peran.peran',
                ],
            ))
            ->recordActions([
                Action::make('Lihat Project')
                    ->button()
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->url(function ($record) {
                        return ProgramKerjaResource::getUrl('view', ['record' => $record->id_program_kerja]);
                    }),
            ])
            ->striped();
    }
}

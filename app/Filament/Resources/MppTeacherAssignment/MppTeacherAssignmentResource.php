<?php

namespace App\Filament\Resources\MppTeacherAssignment;

use App\Filament\Resources\MppTeacherAssignment\Pages\ManageMppTeacherAssignments;
use App\Models\MppTeacherAssignment;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Utils\Database\QueryUtils;
use Maatwebsite\Excel\Excel;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;
use pxlrbt\FilamentExcel\Columns\Column;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use UnitEnum;

class MppTeacherAssignmentResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $model = MppTeacherAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?string $pluralModelLabel = 'MPP Teacher Assignments';

    protected static ?string $pluralLabel = 'MPP Teacher Assignments';

    protected static ?string $modelLabel = 'MPP Teacher Assignment';

    protected static ?string $recordTitleAttribute = 'employee_name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('id_organization')
                    ->label('Unit')
                    ->relationship('organization', 'nama_organization')
                    ->required()
                    ->searchable()
                    ->preload(),

                TextInput::make('school_year_id')
                    ->label('School Year ID')
                    ->required()
                    ->numeric(),

                TextInput::make('employee_id')
                    ->label('Employee ID')
                    ->numeric(),

                TextInput::make('employee_name')
                    ->label('Employee Name')
                    ->maxLength(255),

                TextInput::make('job_position_id')
                    ->label('Job Position ID')
                    ->numeric(),

                TextInput::make('job_position_name')
                    ->label('Job Position Name')
                    ->maxLength(255),

                Toggle::make('is_vacant')
                    ->label('Is Vacant'),

                TextInput::make('employee_main_branch')
                    ->label('Employee Main Branch')
                    ->maxLength(255),

                TextInput::make('employee_main_branch_id')
                    ->label('Employee Main Branch ID')
                    ->numeric(),
            ]);
    }

    public static function getExcelExportColumns(): array
    {
        return [
            Column::make('organization.nama_organization')
                ->heading('Unit')
                ->getStateUsing(fn ($record) => $record->organization?->nama_organization ?? '-'),

            Column::make('school_year_id')
                ->heading('School Year ID'),

            Column::make('employee_id')
                ->heading('Employee ID'),

            Column::make('employee_name')
                ->heading('Employee Name'),

            Column::make('employee.branchKelas.nama_branch')
                ->heading('Wali Kelas')
                ->getStateUsing(fn ($record) => $record->employee?->branchKelas?->nama_branch ?? '-'),

            Column::make('job_position_name')
                ->heading('Job Position'),

            Column::make('is_vacant')
                ->heading('Vacant')
                ->formatStateUsing(fn ($state) => $state ? 'Ya' : 'Tidak'),

            Column::make('employee_main_branch')
                ->heading('Main Branch'),

            Column::make('mpp_structurals')
                ->heading('Structural Jobs')
                ->getStateUsing(function ($record) {
                    if (empty($record->mpp_structurals) || ! is_array($record->mpp_structurals)) {
                        return '-';
                    }

                    $names = collect($record->mpp_structurals)
                        ->pluck('job_structural_name')
                        ->filter()
                        ->values();

                    return $names->isNotEmpty() ? $names->implode(', ') : '-';
                }),

            Column::make('mpp_pickets')
                ->heading('Pickets')
                ->getStateUsing(function ($record) {
                    if (empty($record->mpp_pickets) || ! is_array($record->mpp_pickets)) {
                        return '-';
                    }

                    $names = collect($record->mpp_pickets)
                        ->map(function ($item) {
                            if (is_array($item)) {
                                return $item['picket_name'] ?? $item['nama_piket'] ?? $item['name'] ?? json_encode($item);
                            }
                            return (string) $item;
                        })
                        ->filter()
                        ->values();

                    return $names->isNotEmpty() ? $names->implode(', ') : '-';
                }),

            Column::make('mpp_non_teachers')
                ->heading('Non-Teacher Roles')
                ->getStateUsing(function ($record) {
                    if (empty($record->mpp_non_teachers) || ! is_array($record->mpp_non_teachers)) {
                        return '-';
                    }

                    $names = collect($record->mpp_non_teachers)
                        ->map(function ($item) {
                            if (is_array($item)) {
                                return $item['non_teacher_role_name'] ?? $item['role_name'] ?? $item['name'] ?? json_encode($item);
                            }
                            return (string) $item;
                        })
                        ->filter()
                        ->values();

                    return $names->isNotEmpty() ? $names->implode(', ') : '-';
                }),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => QueryUtils::applyAccessControl($query)->with([
                'organization',
                'employee.branchKelas',
            ]))
            ->recordTitleAttribute('employee_name')
            ->columns([
                TextColumn::make('organization.nama_organization')
                    ->label('Unit')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('school_year_id')
                    ->label('School Year ID')
                    ->sortable(),
                TextColumn::make('employee_id')
                    ->label('Employee ID')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('employee_name')
                    ->label('Employee Name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('employee.branchKelas.nama_branch')
                    ->label('Wali Kelas')
                    ->placeholder('-')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('job_position_name')
                    ->label('Job Position')
                    ->sortable()
                    ->searchable(),
                IconColumn::make('is_vacant')
                    ->label('Vacant')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('employee_main_branch')
                    ->label('Main Branch')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('mpp_structurals')
                    ->label('Structural Jobs')
                    ->state(fn ($record) => collect($record->mpp_structurals)->pluck('job_structural_name')->toArray())
                    ->badge()
                    ->toggleable(),
                TextColumn::make('mpp_pickets')
                    ->label('Pickets')
                    ->state(fn ($record) => $record->mpp_pickets ?? [])
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('mpp_non_teachers')
                    ->label('Non-Teacher Roles')
                    ->state(fn ($record) => $record->mpp_non_teachers ?? [])
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['organization.nama_organization', 'employee_name', 'employee.branchKelas.nama_branch', 'job_position_name', 'employee_main_branch', 'mpp_structurals'],
                optionalColumns: ['employee_main_branch', 'mpp_structurals'],
            ))
            ->filters([
                OrganizationSelectFilter::make(),
            ])
            ->headerActions([
                ExportAction::make('export_excel')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->exports([
                        ExcelExport::make()
                            ->withFilename('MPP_Teacher_Assignments_' . date('Y-m-d'))
                            ->withWriterType(Excel::XLSX)
                            ->modifyQueryUsing(fn ($query) => QueryUtils::applyAccessControl($query)->with(['organization', 'employee.branchKelas']))
                            ->withColumns(static::getExcelExportColumns()),
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make('export_selected')
                        ->label('Export Excel')
                        ->exports([
                            ExcelExport::make()
                                ->withFilename('MPP_Teacher_Assignments_Selected_' . date('Y-m-d'))
                                ->withWriterType(Excel::XLSX)
                                ->modifyQueryUsing(fn ($query) => QueryUtils::applyAccessControl($query)->with(['organization', 'employee.branchKelas']))
                                ->withColumns(static::getExcelExportColumns()),
                        ]),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMppTeacherAssignments::route('/'),
        ];
    }
}

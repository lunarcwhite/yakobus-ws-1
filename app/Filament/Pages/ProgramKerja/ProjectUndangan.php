<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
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
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ProjectUndangan extends Page implements HasActions, HasTable
{
    protected string $view = 'filament.pages.program-kerja.project-undangan';

    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Bookmark;

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?string $navigationLabel = 'Project Undangan';

    protected static ?int $navigationSort = 5;

    public function table(Table $table): Table
    {
        $query = ProgramKerja::query();
        return $table
            ->query(
                QueryUtils::applyAccessControl($query, withColaboration: true)->whereNotIn('id_organization', Auth::user()->organizationIds())
            )
            ->filters([
                OrganizationSelectFilter::make()
                    ->alwaysVisible(),
            ])
            ->columns([
                TextColumn::make('No')
                    ->getStateUsing(fn($rowLoop): string => $rowLoop->iteration),

                TextColumn::make('nama_program_kerja')->label('Nama Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('organization.nama_organization')
                    ->label('Project owner')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('aktor.employee.nama')
                    ->getStateUsing(function (ProgramKerja $record) {
                        return ProgramKerjaPicPicker::get($record) ?? 'Belum menentukan PIC';
                    })
                    ->label('PIC'),

            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'nama_program_kerja',
                    'aktor.employee.nama',
                ],
            ))
            ->recordActions([
                Action::make('Lihat Project')
                    ->button()
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->url(function ($record) {
                        return ProgramKerjaResource::getUrl('view', ['record' => $record]);
                    }),
            ])
            ->striped();
    }
}

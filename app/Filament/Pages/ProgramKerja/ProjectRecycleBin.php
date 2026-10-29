<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ProjectRecycleBin extends Page implements HasActions, HasTable
{

    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.program-kerja.project-recycle-bin';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Trash;

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?string $navigationLabel = 'Project Recycle Bin';

    protected static ?int $navigationSort = 7;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(ProgramKerja::onlyTrashed())
            )
            ->defaultSort('deleted_at', 'desc')
            ->columns([
                TextColumn::make('No')
                    ->getStateUsing(fn($rowLoop): string => $rowLoop->iteration),

                TextColumn::make('nama_program_kerja')->label('Nama Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('pic')
                    ->getStateUsing(function (ProgramKerja $record) {
                        return ProgramKerjaPicPicker::getRaw($record) ?? 'Belum menentukan PIC';
                    })
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->label('PIC'),
                TextColumn::make('deleted_at')
                    ->label('Dihapus tanggal'),

            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_program_kerja', 'organization.nama_organization', 'pic'],
            ))
            ->recordActions([
                RestoreAction::make()
                    ->successNotificationTitle('Project restored'),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                ForceDeleteBulkAction::make()
                    ->chunkSelectedRecords(250),
            ]);
    }
}

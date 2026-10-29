<?php

namespace App\Filament\Resources\BiWeeklyDates;

use App\Filament\Resources\BiWeeklyDates\Pages\ManageBiWeeklyDates;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\BiWeeklyDates;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class BiWeeklyDatesResource extends Resource
{
    protected static ?string $model = BiWeeklyDates::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';


    protected static ?string $recordTitleAttribute = 'hari1';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id_tgl_event')
                    ->numeric(),
                TextInput::make('hari1'),
                TextInput::make('hari2'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'tanggalPelaksanaanKegiatan.programKerja.organization',
            ]))
            ->recordTitleAttribute('hari1')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->sortable(),
                TextColumn::make('hari1')
                    ->searchable(),
                TextColumn::make('hari2')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja', 'tanggalPelaksanaanKegiatan.nama_kegiatan', 'tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization'],
            ))
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                Action::make('edit_project')
                    ->url(function ($record) {
                        return ProgramKerjaResource::getUrl('edit', ['record' => $record->tanggalPelaksanaanKegiatan->id_program_kerja]);
                    })
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBiWeeklyDates::route('/'),
        ];
    }
}

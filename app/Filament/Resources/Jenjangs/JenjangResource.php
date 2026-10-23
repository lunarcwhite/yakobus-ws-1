<?php

namespace App\Filament\Resources\Jenjangs;

use App\Filament\Resources\Jenjangs\Pages\ManageJenjangs;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\Jenjang;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class JenjangResource extends Resource
{
    protected static ?string $model = Jenjang::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?string $recordTitleAttribute = 'jenjang';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('jenjang')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['kelas']))
            ->recordTitleAttribute('jenjang')
            ->columns([
                TextColumn::make('jenjang')
                    ->searchable(),
                TextColumn::make('kelas.nama_kelas'),
                TextColumn::make('tanggal_pelaksanaan_kegiatan_count')
                    ->counts('tanggalPelaksanaanKegiatan')
                    ->label('Total Event')
                    ->sortable(),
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
                textColumns: ['jenjang', 'kelas.nama_kelas'],
            ))
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                RepeatableEntry::make('programKerja')
                    ->label('Project')
                    ->table([
                        TableColumn::make('Project'),
                    ])
                    ->schema([
                        TextEntry::make('nama_program_kerja')
                            ->label('Nama Project')
                            ->url(fn($record) => ProgramKerjaResource::getUrl('edit', ['record' => $record->id]))
                            ->openUrlInNewTab()
                            ->color('primary'),
                    ])
                    ->columnSpanFull()
                    ->placeholder('Jenjang ini tidak memiliki project'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageJenjangs::route('/'),
            'view' => Pages\ViewJenjangs::route('/{record}'),
        ];
    }
}

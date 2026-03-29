<?php

namespace App\Filament\Resources\ExcludeProjectFromCalculateJps;

use App\Filament\Resources\ExcludeProjectFromCalculateJps\Pages\ManageExcludeProjectFromCalculateJps;
use App\Models\ExcludeProjectFromCalculateJp;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ExcludeProjectFromCalculateJpResource extends Resource
{
    protected static ?string $model = ExcludeProjectFromCalculateJp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ArchiveBoxXMark;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?int $navigationSort = 98;

    protected static ?string $pluralModelLabel = 'Project yang JP nya tidak perlu dihitung';

    protected static ?string $recordTitleAttribute = 'id_program_kerja';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('id_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->preload()
                    ->relationship('programKerja', 'nama_program_kerja')
                    ->required()
                    ->columnSpanFull()
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id_program_kerja')
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->searchable()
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
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
            'index' => ManageExcludeProjectFromCalculateJps::route('/'),
        ];
    }
}

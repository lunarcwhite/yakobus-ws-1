<?php

namespace App\Filament\Resources\KategoriProgramKerjas;

use App\Filament\Resources\KategoriProgramKerjas\Pages\ManageKategoriProgramKerjas;
use App\Models\KategoriProgramKerja;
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

class KategoriProgramKerjaResource extends Resource
{
    protected static ?string $model = KategoriProgramKerja::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'kategori_program_kerja';

    protected static ?string $pluralModelLabel = 'Kategori Project';

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';


    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('kategori_program_kerja'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('kategori_program_kerja')
            ->columns([
                TextColumn::make('kategori_program_kerja')
                    ->label('Kategori Project')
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
                textColumns: ['kategori_program_kerja'],
            ))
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
            'index' => ManageKategoriProgramKerjas::route('/'),
        ];
    }
}

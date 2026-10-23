<?php

namespace App\Filament\Resources\BranchKelas;

use App\Filament\Resources\BranchKelas\Pages\ManageBranchKelas;
use App\Models\BranchKelas;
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

class BranchKelasResource extends Resource
{
    protected static ?string $model = BranchKelas::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?string $pluralModelLabel = 'Branch Kelas';

    protected static ?string $pluralLabel = 'Branch Kelas';

    protected static ?string $recordTitleAttribute = 'nama_branch';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama_branch')
                    ->required()
                    ->maxLength(255),
                
                Select::make('id_employee')
                    ->label('Employee')
                    ->relationship('employee', 'nama')
                    ->searchable()
                    ->preload(),

                Select::make('id_kelas')
                    ->label('Kelas')
                    ->relationship('kelas', 'nama_kelas')
                    ->searchable()
                    ->preload(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'employee',
                'kelas',
            ]))
            ->recordTitleAttribute('nama_branch')
            ->columns([
                TextColumn::make('nama_branch')
                    ->searchable(),
                TextColumn::make('employee.nama')
                    ->label('Employee')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('kelas.nama_kelas')
                    ->label('Kelas')
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_branch', 'employee.nama', 'kelas.nama_kelas'],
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
            'index' => ManageBranchKelas::route('/'),
        ];
    }
}

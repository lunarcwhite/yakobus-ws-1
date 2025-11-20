<?php

namespace App\Filament\Resources\ProkerIsEkskurs;

use App\Filament\Resources\ProkerIsEkskurs\Pages\ManageProkerIsEkskurs;
use App\Models\ProkerIsEkskur;
use BackedEnum;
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
use Filament\Forms\Components\Select;

class ProkerIsEkskurResource extends Resource
{
    protected static ?string $model = ProkerIsEkskur::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Beaker;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?int $navigationSort = 99;

    protected static ?string $pluralModelLabel = 'Program Kerja Ekstrakurikuler';

    protected static ?string $recordTitleAttribute = 'Program Kerja Ekstrakurikuler';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                    Select::make('id_program_kerja')
                        ->label('Program Kerja')
                        ->searchable()
                        ->options(function () {
                            $user = auth()->user();

                            $query = \App\Models\ProgramKerja::query();

                            // Only show user's organization unless SUPER_ADMIN
                            if (
                                $user
                                && $user->id_organization
                                && optional($user->organization)->nama_organization != 'SUPER_ADMIN'
                            ) {
                                $query->where('id_organization', $user->id_organization);
                            }

                            return $query->orderBy('nama_program_kerja')->pluck('nama_program_kerja', 'id');
                        })
                        ->required()
                        ->columns(1)
                    ,

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('Program Kerja Ekstrakurikuler')
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Nama Program Kerja')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('programKerja.bidang.nama_bidang')
                    ->label('Nama Bidang')
                    ->numeric()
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
            'index' => ManageProkerIsEkskurs::route('/'),
        ];
    }
}

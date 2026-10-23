<?php

namespace App\Filament\Resources\ProkerIsPendalamanMateris;

use App\Filament\Resources\ProkerIsPendalamanMateris\Pages\ManageProkerIsPendalamanMateris;
use App\Models\ProkerIsPendalamanMateri;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class ProkerIsPendalamanMateriResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'programKerja';

    protected static ?string $model = ProkerIsPendalamanMateri::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?int $navigationSort = 101;

    protected static ?string $pluralModelLabel = 'Project Pendalaman Materi';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('id_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->options(function () {
                        $user = auth()->user();

                        $query = \App\Models\ProgramKerja::query();

                        // Only show user's organization unless SUPER_ADMIN
                        if (
                            $user
                            && $user->organizationId()
                            && optional($user->defaultOrganization())->nama_organization != 'SUPER_ADMIN'
                        ) {
                            $query->whereIn('id_organization', $user->organizationIds());
                        }

                        return $query->orderBy('nama_program_kerja')->pluck('nama_program_kerja', 'id');
                    })
                    ->required()
                    ->unique('proker_is_pendalaman_materis', 'id_program_kerja', ignoreRecord: true)
                    ->validationMessages([
                        'unique' => 'Project ini sudah terdaftar sebagai Project Pendalaman Materi.',
                    ])
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('Project Pendalaman Materi')
            ->modifyQueryUsing(fn($query) => \App\Utils\Database\QueryUtils::applyAccessControl($query, 'programKerja')->with(['programKerja.organization']))
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Nama Unit')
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
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['programKerja.nama_program_kerja', 'programKerja.organization.nama_organization'],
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
            'index' => ManageProkerIsPendalamanMateris::route('/'),
        ];
    }
}

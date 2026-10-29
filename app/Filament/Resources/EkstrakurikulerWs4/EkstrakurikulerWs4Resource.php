<?php

namespace App\Filament\Resources\EkstrakurikulerWs4;

use App\Filament\Resources\EkstrakurikulerWs4\Pages\ManageEkstrakurikulerWs4;
use App\Models\EkstrakurikulerWs4;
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
use App\Filament\Filters\OrganizationSelectFilter;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Utils\Database\QueryUtils;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class EkstrakurikulerWs4Resource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $model = EkstrakurikulerWs4::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?string $pluralModelLabel = 'Ekstrakurikuler WS4';

    protected static ?string $pluralLabel = 'Ekstrakurikuler WS4';

    protected static ?string $modelLabel = 'Ekstrakurikuler WS4';

    protected static ?string $recordTitleAttribute = 'extracurricular_name';

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->organization?->nama_organization) {
            $details['Unit'] = $record->organization->nama_organization;
        }

        return $details;
    }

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

                TextInput::make('extracurricular_id')
                    ->label('Extracurricular ID')
                    ->required()
                    ->numeric(),

                TextInput::make('extracurricular_name')
                    ->label('Extracurricular Name')
                    ->required()
                    ->maxLength(255),

                TextInput::make('total_class')
                    ->label('Total Class')
                    ->required()
                    ->numeric(),

                TextInput::make('school_year_id')
                    ->label('School Year ID')
                    ->required()
                    ->numeric(),

                TextInput::make('employee_id')
                    ->label('Employee ID'),

                TextInput::make('employee_name')
                    ->label('Employee Name')
                    ->maxLength(255),

                TextInput::make('position')
                    ->label('Position')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => QueryUtils::applyAccessControl($query->with('organization')))
            ->recordTitleAttribute('extracurricular_name')
            ->columns([
                TextColumn::make('organization.nama_organization')
                    ->label('Unit')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('extracurricular_id')
                    ->label('Extracurricular ID')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('extracurricular_name')
                    ->label('Extracurricular Name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('total_class')
                    ->label('Total Class')
                    ->sortable(),
                TextColumn::make('school_year_id')
                    ->label('School Year ID')
                    ->sortable(),
                TextColumn::make('employee_id')
                    ->label('Employee ID')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('employee_name')
                    ->label('Employee Name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('position')
                    ->label('Position')
                    ->sortable()
                    ->searchable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['organization.nama_organization', 'extracurricular_name', 'employee_name', 'position'],
                optionalColumns: ['employee_id'],
            ))
            ->filters([
                OrganizationSelectFilter::make(),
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
            'index' => ManageEkstrakurikulerWs4::route('/'),
        ];
    }
}

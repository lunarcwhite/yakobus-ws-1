<?php

namespace App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks;

use App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\Pages\CreateMasterFeeBinaPrestasiNonAkademik;
use App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\Pages\EditMasterFeeBinaPrestasiNonAkademik;
use App\Filament\Resources\MasterFeeBinaPrestasiNonAkademiks\Pages\ListMasterFeeBinaPrestasiNonAkademiks;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Filament\Filters\OrganizationSelectFilter;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Utils\Database\QueryUtils;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use UnitEnum;

class MasterFeeBinaPrestasiNonAkademikResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $model = MasterFeeBinaPrestasiNonAkademik::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Banknotes;
    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';
    protected static ?string $navigationLabel = 'Bina Prestasi Non-Akademik';
    protected static ?string $modelLabel = 'Bina Prestasi Non-Akademik';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            \Filament\Forms\Components\Select::make('id_organization')
                ->relationship('organization', 'nama_organization', modifyQueryUsing: function (Builder $query): void {
                    $ids = self::allowedOrganizationIds();
                    if ($ids !== null) {
                        $query->whereIn('organization.id', $ids);
                    }
                })
                ->rules(function (): array {
                    $rule = Rule::exists('organization', 'id');
                    $ids = self::allowedOrganizationIds();
                    if ($ids !== null) {
                        $rule->whereIn('id', $ids);
                    }
                    return [$rule];
                })
                ->label('Unit (Organization)')
                ->required()
                ->searchable()
                ->preload(),
            // TextInput::make('bpn_id')->label('BPN ID (WS-2)')->required()->maxLength(255),
            // TextInput::make('unit_id')->label('Unit ID (WS-2)')->required()->maxLength(255),
            TextInput::make('nama_kegiatan')->required()->maxLength(255),
            TextInput::make('fee_pertemuan')->label('Fee per Pertemuan')->required()->numeric()->minValue(0)->moneyInput(),
            TextInput::make('fee_alternate')->label('Fee Alternate')->required()->default(0)->numeric()->minValue(0)->moneyInput(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => QueryUtils::applyAccessControl($query)->with(['organization']))
            ->columns([
                TextColumn::make('nama_kegiatan')->searchable(),
                TextColumn::make('organization.nama_organization')->label('Unit')->sortable()->searchable(),
                // TextColumn::make('bpn_id')->label('BPN ID')->toggleable(),
                // TextColumn::make('unit_id')->label('Unit ID')->toggleable(),
                TextColumn::make('fee_pertemuan')->money('IDR')->sortable(),
                TextColumn::make('fee_alternate')->label('Fee Alternate')->money('IDR')->sortable(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_kegiatan'],
            ))
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif')
                    ->queries(
                        fn (Builder $query): Builder => $query->where($query->getModel()->getTable() . '.is_active', true),
                        fn (Builder $query): Builder => $query->where($query->getModel()->getTable() . '.is_active', false),
                    ),
                OrganizationSelectFilter::make(),
            ])
            ->recordActions([\Filament\Actions\EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('update_fee')
                        ->label('Bulk Update Fee')
                        ->icon('heroicon-o-currency-dollar')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Bulk Update Fee Bina Prestasi Non-Akademik')
                        ->modalDescription('Fee pertemuan untuk semua data terpilih akan diperbarui.')
                        ->schema([
                            TextInput::make('fee_pertemuan')
                                ->label('Fee Per Pertemuan')
                                ->moneyInput()
                                ->required()
                                ->numeric()
                                ->minValue(1),
                        ])
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records, array $data): void {
                            $records->each(fn(MasterFeeBinaPrestasiNonAkademik $record) => $record->update([
                                'fee_pertemuan' => $data['fee_pertemuan'],
                            ]));
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->groups([
                Group::make('organization.nama_organization')
                    ->label('Unit')
                    ->collapsible(),
            ])
            ->defaultGroup('organization.nama_organization')
            ->defaultSort('nama_kegiatan');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMasterFeeBinaPrestasiNonAkademiks::route('/'),
            'create' => CreateMasterFeeBinaPrestasiNonAkademik::route('/create'),
            'edit' => EditMasterFeeBinaPrestasiNonAkademik::route('/{record}/edit'),
        ];
    }
}

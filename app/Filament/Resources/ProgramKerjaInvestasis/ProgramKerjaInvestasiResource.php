<?php

namespace App\Filament\Resources\ProgramKerjaInvestasis;

use App\Utils\Budget\DisplayBudgetProjectHelper;
use App\Filament\Resources\ProgramKerjaInvestasis\Pages\ManageProgramKerjaInvestasis;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Models\ProgramKerjaInvestasi;
use App\Slug\PicProject;
use App\Utils\Formater\ProgramKerjaPicPicker;
use BackedEnum;
use Filament\Actions\Action;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Utils\Database\QueryUtils;
use UnitEnum;

class ProgramKerjaInvestasiResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'programKerja';

    protected static ?string $model = ProgramKerjaInvestasi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?string $navigationLabel = 'Project Investasi';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Project Investasi';

    protected static ?string $pluralLabel = 'Project Investasi';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('id_program_kerja')
                    ->relationship('programKerja', 'nama_program_kerja')
                    ->searchable()
                    ->preload()
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $pic = PicProject::get();

        return $table
            ->headerActions([
                Action::make('cetak_pdf')->label('Cetak PDF')->url(fn() => route('program-kerja.cetak-investasi'))
                    ->openUrlInNewTab(true),
            ])
            ->modifyQueryUsing(function (Builder $query) {
                $query->with([
                    'programKerja.organization',
                    'programKerja.anggaranProgramKerja',
                    'programKerja.aktor.employee',
                    'programKerja.aktor.peran',
                ]);

                return QueryUtils::applyAccessControl($query, 'programKerja');
            })
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/Division') // Renamed for clarity
                    // ->searchable()
                    ->sortable()
                    ->toggleable(
                        fn() => auth()->user()?->organizationId() === null
                    )
                    ->hidden(fn() => auth()->user()?->hasRole(['UNIT', 'KEPALA_UNIT']) ?? false),
                TextColumn::make('aktor.employee.nama')
                    ->getStateUsing(function (ProgramKerjaInvestasi $record) {
                        return ProgramKerjaPicPicker::getRaw($record->programKerja);
                    })
                    ->bulleted()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->label($pic)
                    ->searchable(),
                TextColumn::make('anggaran_project')
                    ->getStateUsing(fn(ProgramKerjaInvestasi $record) => DisplayBudgetProjectHelper::make($record->programKerja))
                    ->label('Planning (semua sumber)')
                    ->default(0),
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
                textColumns: ['programKerja.nama_program_kerja', 'aktor.employee.nama'],
            ))
            ->filters([
                //
            ])
            ->recordUrl(null)
            ->recordActions([
                Action::make('Lihat Project')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->url(function ($record) {
                        return ProgramKerjaResource::getUrl('view', ['record' => $record->id_program_kerja]);
                    }),
                EditAction::make()
                    ->visible(function () {
                        return Auth::user()->hasRole(['SUPER_ADMIN']);
                    }),
                DeleteAction::make()
                    ->visible(function () {
                        return Auth::user()->hasRole(['SUPER_ADMIN']);
                    }),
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
            'index' => ManageProgramKerjaInvestasis::route('/'),
        ];
    }
}

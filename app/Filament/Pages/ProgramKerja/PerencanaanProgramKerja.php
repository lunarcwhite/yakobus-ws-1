<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Enums\StatusApproval;
use App\Utils\Budget\DisplayBudgetProjectHelper;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Filament\Filters\QuartalSelectFilter;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Slug\PicProject;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PerencanaanProgramKerja extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.program-kerja.perencanaan-program-kerja';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Perencanaan Project';

    protected static ?int $navigationSort = 99;

    protected static ?string $navigationLabel = 'Perencanaan Project';

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ...parent::getHeaderActions(),
        ];
    }

    public function table(Table $table): Table
    {
        $user = Auth::user();

        $pic = PicProject::get();

        $query = ProgramKerja::with('organization', 'anggaranProgramKerja', 'aktor.employee')
            ->where('status_approval', StatusApproval::DIAPPROVE_PLH);

        return $table
            ->query(
                function () use ($query) {
                    return QueryUtils::applyAccessControl($query);
                }
            )
            ->filters([
                QuartalSelectFilter::make()
                    ->forRelationship('tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject'),
            ])
            ->columns([
                TextColumn::make('No')
                    ->getStateUsing(fn($rowLoop): string => $rowLoop->iteration),

                TextColumn::make('nama_program_kerja')->label('Nama Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('organization.nama_organization')
                    ->label('Unit/Division') // Renamed for clarity
                    ->searchable()
                    ->sortable()
                    ->hidden(function () use ($user) {
                        if ($user->hasRole(['UNIT', 'KEPALA_UNIT'])) {
                            return true;
                        }
                    }),
                TextColumn::make('aktor.employee.nama')
                    ->getStateUsing(fn(ProgramKerja $record) => ProgramKerjaPicPicker::getRaw($record))
                    ->bulleted()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->label($pic)
                    ->hidden(function () use ($user) {
                        if ($user->hasRole(['PIC', 'PLH'])) {
                            return true;
                        }
                    })
                    ->searchable(),
                TextColumn::make('anggaran_project')
                    ->getStateUsing(fn(ProgramKerja $record) => DisplayBudgetProjectHelper::make($record->id))
                    ->label('Budget')
                    ->default(0),
                TextColumn::make('status_perencanaan')
                    ->state(function () {
                        return "Ada event yang perlu perencanaan";
                    })
                    ->label('Status perencanaan'),

            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_program_kerja', 'organization.nama_organization', 'aktor.employee.nama', 'status_perencanaan'],
            ))
            ->recordActions([
                Action::make('Lihat Perencanaan Project')
                    ->button()
                    ->icon('heroicon-m-eye')
                    ->url(function ($record) {
                        return TanggalPelaksanaanKegiatanResource::getUrl('index', ['idProgramKerja' => $record->id, 'namaProgramKerja' => $record->nama_program_kerja]);
                    })
            ]);
    }
}

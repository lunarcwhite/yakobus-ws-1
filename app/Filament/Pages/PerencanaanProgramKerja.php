<?php

namespace App\Filament\Pages;

use App\Enums\StatusApproval;
use App\Filament\Helpers\DisplayBudgetProjectHelper;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ProgramKerja;
use App\Slug\PicProject;
use App\Utils\ProgramKerjaPicPicker;
use App\Utils\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PerencanaanProgramKerja extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.perencanaan-program-kerja';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?int $navigationSort = 99;

    protected static ?string $navigationLabel = 'Perencanaan Project';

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
            ->columns([
                TextColumn::make('No')
                    ->getStateUsing(fn($rowLoop): string => $rowLoop->iteration)
                    ->searchable(),

                TextColumn::make('nama_program_kerja')->label('Nama Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('organization.nama_organization')
                    ->label('Unit/Division') // Renamed for clarity
                    // ->searchable()
                    ->sortable()
                    ->toggleable(
                        function () use ($user) {
                            if ($user->id_organization != null) {
                                return false;
                            }

                            return true;
                        }
                    )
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

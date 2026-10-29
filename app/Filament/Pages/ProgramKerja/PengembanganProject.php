<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Filament\Tables\HeaderActionGroup;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Models\ProkerIsPembinaanPengembanganHR;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Excel;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Columns\Column;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use UnitEnum;

class PengembanganProject extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Briefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?string $navigationLabel = 'Project Pengembangan';

    protected static ?string $pluralModelLabel = 'Project Pengembangan';

    protected static ?string $pluralLabel = 'Project Pengembangan';

    protected static ?int $navigationSort = 7;

    public static function canAccess(): bool
    {
        $userOrg = Auth::user()->organization?->nama_organization;

        if (! isset($userOrg) && ! Auth::user()->hasRole('PIC') || in_array($userOrg, ['HR'])) {

            return true;
        }

        return false;
    }

    protected string $view = 'filament.pages.program-kerja.pengembangan-project';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ProkerIsPembinaanPengembanganHR::with(['programKerja', 'programKerja.organization'])->latest()
            )
            ->headerActions([
                Action::make('create')
                    ->label('Tambah Project')
                    ->icon('heroicon-o-plus')
                    ->color('primary')
                    ->schema([
                        Select::make('id_program_kerja')
                            ->label('Program Kerja')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->options(function () {
                                return ProgramKerja::whereDoesntHave('prokerPengembanganPembinaanHR')
                                    ->pluck('nama_program_kerja', 'id');
                            })
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        foreach ($data['id_program_kerja'] as $id) {
                            ProkerIsPembinaanPengembanganHR::create([
                                'id_program_kerja' => $id,
                            ]);
                        }
                    })
                    ->visible(function () {
                        $userOrg = Auth::user()->organization?->nama_organization;
                        return auth()->user()->hasRole('SUPER_ADMIN') ||
                            $userOrg === 'HR';
                    }),
                HeaderActionGroup::make('Ekspor / Cetak', [
                    ExportAction::make('export_excel')
                        ->label('Export Excel')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->exports([
                            ExcelExport::make()
                                ->withFilename('Project_Pengembangan_' . date('Y-m-d'))
                                ->withWriterType(Excel::XLSX)

                                ->modifyQueryUsing(function (Builder $query) {
                                    $baseQuery = $query->latest();

                                    return QueryUtils::applyAccessControl($baseQuery, 'programKerja');
                                })
                                ->withColumns([
                                    Column::make('id')
                                        ->heading('No')
                                        ->formatStateUsing(function () {
                                            static $rowNumber = 0;
                                            $rowNumber++;

                                            return $rowNumber;
                                        }),
                                    Column::make('programKerja.nama_program_kerja')->heading('Nama Project'),
                                    Column::make('programKerja.organization.nama_organization')->heading('Unit'),
                                    Column::make('pic')
                                        ->heading('PIC')
                                        ->getStateUsing(function ($record) {
                                            return ProgramKerjaPicPicker::get($record->programKerja);
                                        }),
                                ]),
                        ]),
                    Action::make('cetak_pdf')
                        ->label('Cetak PDF')
                        ->icon('heroicon-o-printer')
                        ->color('danger')
                        ->url(fn() => route('program-kerja.cetak-pengembangan-project'))
                        ->openUrlInNewTab(),
                ]),
            ])
            ->columns([
                TextColumn::make('No')
                    ->getStateUsing(fn($rowLoop): string => $rowLoop->iteration),

                TextColumn::make('programKerja.nama_program_kerja')->label('Nama Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('pic')
                    ->getStateUsing(function (ProkerIsPembinaanPengembanganHR $record) {
                        return ProgramKerjaPicPicker::get($record->programKerja) ?? 'Belum menentukan PIC';
                    })
                    ->label('PIC'),

            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['programKerja.nama_program_kerja', 'programKerja.organization.nama_organization', 'pic'],
            ))->recordActions([
                Action::make('Lihat Project')
                    ->button()
                    ->icon('heroicon-m-eye')
                    ->url(function ($record) {
                        return ProgramKerjaResource::getUrl('view', ['record' => $record->programKerja]);
                    }),
                DeleteAction::make()
                    ->visible(function () {
                        $userOrg = Auth::user()->organization?->nama_organization;
                        return auth()->user()->hasRole('SUPER_ADMIN') ||
                            $userOrg === 'HR';
                    }),
            ]);
    }
}

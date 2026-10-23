<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Utils\Budget\DisplayBudgetProjectHelper;
use App\Utils\Database\QueryUtils;
use App\Utils\Formater\ProgramKerjaPicPicker;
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
use UnitEnum;

class PurchasingProject extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?string $navigationLabel = 'Purchasing Project';

    protected static ?string $pluralModelLabel = 'Purchasing Project';

    protected static ?string $pluralLabel = 'Purchasing Project';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.program-kerja.purchasing-project';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->check() && auth()->user()->hasRole(['PURCHASING', 'SUPER_ADMIN']);
    }

    public function table(Table $table): Table
    {
        $query = ProgramKerja::with([
            'organization',
            'tahunPelajaran',
            'programKerjaInvestasi',
            'anggaranProgramKerja',
        ])->latest();

        return $table
            ->query(
                function () use ($query) {
                    return QueryUtils::applyAccessControl($query);
                }
            )
            ->columns([
                TextColumn::make('No')
                    ->getStateUsing(fn($rowLoop): string => $rowLoop->iteration),

                TextColumn::make('nama_program_kerja')
                    ->label('Nama Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('organization.nama_organization')
                    ->label('Unit/Division')
                    ->sortable()
                    ->wrap(),

                TextColumn::make('status_investasi')
                    ->label('Status Investasi')
                    ->badge()
                    ->getStateUsing(function (ProgramKerja $record): string {
                        return $record->programKerjaInvestasi ? 'Investasi' : 'Non-Investasi';
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'Investasi' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('pic')
                    ->label('PIC Project')
                    ->getStateUsing(function (ProgramKerja $record) {
                        return ProgramKerjaPicPicker::get($record) ?? 'Belum menentukan PIC';
                    })
                    ->wrap(),

                TextColumn::make('budget')
                    ->label('Budget')
                    ->getStateUsing(fn(ProgramKerja $record) => DisplayBudgetProjectHelper::make($record->id))
                    ->default(0),

                TextColumn::make('status_approval')
                    ->label('Status Approval')
                    ->badge()
                    ->sortable(),

                TextColumn::make('tahunPelajaran.tahun_pelajaran')
                    ->label('Tahun Ajaran')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_program_kerja', 'organization.nama_organization', 'pic'],
            ))
            ->headerActions([
                Action::make('cetak_semua')
                    ->label('Cetak Semua')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn() => route('purchasing.cetak-semua'))
                    ->openUrlInNewTab(),
            ])
            ->recordActions([
                Action::make('Lihat Project')
                    ->button()
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->url(function ($record) {
                        return ProgramKerjaResource::getUrl('view', ['record' => $record]);
                    }),
                Action::make('Cetak Project')
                    ->button()
                    ->color('success')
                    ->icon('heroicon-o-printer')
                    ->url(function ($record) {
                        return route('purchasing.cetak-satu', ['id' => $record]);
                    })
                    ->openUrlInNewTab(),
            ])
            ->striped()
            ->defaultSort('created_at', 'desc');
    }
}

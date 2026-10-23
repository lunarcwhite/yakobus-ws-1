<?php

namespace App\Filament\Pages\Anggaran;

use App\Models\AnggaranProgramKerja;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\DeleteAction;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use UnitEnum;

class SortAnggaranProgramKerja extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    protected string $view = 'filament.pages.anggaran.sort-anggaran-program-kerja';

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?string $navigationLabel = 'Sorting budget';

    protected static ?int $navigationSort = 7;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AnggaranProgramKerja::query()
            )
            ->columns([
                TextColumn::make('No')
                    ->getStateUsing(fn($rowLoop): string => $rowLoop->iteration),

                TextColumn::make('id')->label('Id budget')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('itemAnggaran.nama_item_anggaran')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['itemAnggaran.nama_item_anggaran'],
            ))
            ->recordActions([
                DeleteAction::make(),
            ]);
    }
}

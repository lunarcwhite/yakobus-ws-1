<?php

namespace App\Filament\Resources\RekapHonorPerOrangs\RelationManagers;

use App\Enums\Bulan;
use App\Models\PengajuanHonor;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PengajuanHonorRelationManager extends RelationManager
{
    protected static string $relationship = 'pengajuanHonor';

    protected static ?string $title = 'Data Pengajuan Honor';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->formatStateUsing(fn($state) => is_numeric($state) ? Bulan::fromInt((int)$state) : $state)
                    ->sortable(),

                TextColumn::make('kegiatan')
                    ->label('Kegiatan / Ekskul')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit')
                    ->label('Unit')
                    ->sortable(),

                TextColumn::make('fee')
                    ->label('Honor')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),

                CheckboxColumn::make('transport')
                    ->label('Transport')
                    ->alignCenter()
                    ->afterStateUpdated(fn($livewire) => $livewire->dispatch('refreshRekap')),

                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('source')
                    ->label('Sumber')
                    ->badge()
                    ->sortable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['kegiatan', 'unit', 'source'],
            ))
            ->headerActions([
                AssociateAction::make()
                    ->label('Hubungkan Pengajuan Honor')
                    ->modalHeading('Hubungkan Pengajuan Honor ke Rekap ini')
                    ->preloadRecordSelect()
                    ->multiple()
                    ->recordSelectOptionsQuery(
                        function (Builder $query, RelationManager $livewire) {
                            $parent = $livewire->getOwnerRecord();
                            $bulan = $parent?->bulan instanceof \BackedEnum ? $parent->bulan->value : $parent?->bulan;

                            return $query
                                ->whereNull('rekap_honor_per_orang_id')
                                ->when($bulan, fn($q) => $q->where('bulan', (string) $bulan));
                        }
                    )
                    ->after(fn($livewire) => $livewire->dispatch('refreshRekap')),
            ])
            ->recordActions([
                DissociateAction::make()
                    ->label('Putuskan Hubungan')
                    ->after(fn($livewire) => $livewire->dispatch('refreshRekap')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make()
                        ->label('Putuskan Hubungan Terpilih')
                        ->after(fn($livewire) => $livewire->dispatch('refreshRekap')),
                ]),
            ])
            ->striped();
    }
}

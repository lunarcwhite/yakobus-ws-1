<?php

namespace App\Filament\Resources\HonorEkskurs\Tables;

use App\Enums\Bulan;
use App\Models\HonorEkskur;
use App\Enums\StatusApprovalProposal;
use App\Filament\Actions\BulkUpdateBulanHonorAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Columns\CheckboxColumn;
use App\Filament\Filters\BulanSelectFilter;
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

use App\Utils\Database\QueryUtils;

class HonorEkskursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                $query->with(['employee', 'pengajuanHonor']);
                // If user is Keuangan, only show DIAJUKAN (approved by Kepala Unit) and reviewed ones
                if (auth()->check() && auth()->user()->hasRole('KEUANGAN')) {
                    $query->whereHas('pengajuanHonor', function ($q) {
                        $q->whereIn('status_approval', [
                            StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                            StatusApprovalProposal::DIAPPROVE_FINANCE,
                            StatusApprovalProposal::DIREJECT_FINANCE,
                        ]);
                    });
                }

                return QueryUtils::applyAccessControl($query);
            })
            ->columns([
                TextColumn::make('bulan')
                    ->formatStateUsing(fn($state) => Bulan::fromInt($state))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('unit')
                    ->label('Unit')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('guru_pendukung_api')
                    ->label('Pelatih / Guru Pendukung')
                    ->formatStateUsing(function ($state, HonorEkskur $record) {
                        return $record->employee?->nama
                            ?? $record->guru_pendukung_api;
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function ($q) use ($search) {
                            $q->whereHas('employee', function ($subQuery) use ($search) {
                                $subQuery->where('nama', 'like', "%{$search}%");
                            })->orWhere('guru_pendukung_api', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),

                TextColumn::make('ekstrakurikuler')
                    ->label('Ekstrakurikuler')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('tanggal_pertemuan')
                    ->label('Tanggal Pertemuan')
                    ->date('d M Y')
                    ->description(fn($record) => $record->waktu_pertemuan)
                    ->sortable(),

                TextColumn::make('fee')
                    ->label('Fee Bersih per Pertemuan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                CheckboxColumn::make('transport')
                    ->alignCenter(),

                TextColumn::make('total_diterima')
                    ->label('Total Terima')
                    ->money('IDR')
                    ->state(function (HonorEkskur $record): float {
                        $feeTransportVal = \App\Models\FeeTransport::getDefaultAmount();
                        $transport = $record->transport ? $feeTransportVal : 0;

                        return $record->fee + $transport;
                    })
                    ->alignEnd()
                    ->weight('bold')
                    ->color('success'),

                TextColumn::make('pengajuanHonor.status_approval')
                    ->label('Status Approval')
                    ->badge()
                    ->sortable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['guru_pendukung_api', 'ekstrakurikuler'],
            ))
            ->filters([
                BulanSelectFilter::make(),
                OrganizationSelectFilter::make('unit')
                    ->matchByName()
                    ->pendidikanOnly(),
                SelectFilter::make('guru_pendukung_api')
                    ->label('Pelatih / Guru Pendukung')
                    ->options(function () {
                        return HonorEkskur::query()
                            ->whereNotNull('guru_pendukung_api')
                            ->orderBy('guru_pendukung_api')
                            ->distinct()
                            ->pluck('guru_pendukung_api', 'guru_pendukung_api')
                            ->toArray();
                    })
                    ->searchable(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkUpdateBulanHonorAction::make(),
                    DeleteBulkAction::make()
                ])
            ]);
    }
}

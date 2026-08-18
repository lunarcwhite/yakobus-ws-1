<?php

namespace App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Tables;

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\Organization;
use App\Utils\Database\QueryUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HonorBinaPrestasiNonAkademiksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                $query->with(['employee', 'organization', 'pengajuanHonor']);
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
                    ->formatStateUsing(fn($state) => Bulan::fromInt((int) $state))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('organization.nama_organization')
                    ->label('Unit')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('nama_pelatih')
                    ->label('Pelatih / Guru')
                    ->formatStateUsing(function ($state, HonorBinaPrestasiNonAkademik $record) {
                        return $record->employee?->nama ?? $record->nama_pelatih;
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function ($q) use ($search) {
                            $q->whereHas('employee', function ($subQuery) use ($search) {
                                $subQuery->where('nama', 'like', "%{$search}%");
                            })->orWhere('nama_pelatih', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),
                TextColumn::make('nama_kegiatan')
                    ->label('Kegiatan')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('nama_kelas')
                    ->label('Kelas')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('tanggal_pertemuan')
                    ->label('Tanggal Pertemuan')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('fee')
                    ->label('Fee Bersih per Pertemuan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                CheckboxColumn::make('transport')
                    ->alignCenter(),
                TextColumn::make('total_diterima')
                    ->label('Total Terima')
                    ->money('IDR', locale: 'id')
                    ->state(function (HonorBinaPrestasiNonAkademik $record): float {
                        $feeTransportVal = \App\Models\FeeTransport::first()?->jumlah ?? 60000;
                        $transport = $record->transport ? $feeTransportVal : 0;

                        return (float) $record->fee + $transport;
                    })
                    ->alignEnd()
                    ->weight('bold')
                    ->color('success'),
                TextColumn::make('pengajuanHonor.status_approval')
                    ->label('Status Approval')
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(Bulan::getOptions()),
                SelectFilter::make('id_organization')
                    ->label('Unit')
                    ->options(function () {
                        return Organization::query()
                            ->yangDitampilkan()
                            ->distinct()
                            ->pluck('nama_organization', 'id')
                            ->toArray();
                    }),
                SelectFilter::make('nama_pelatih')
                    ->label('Pelatih')
                    ->options(function () {
                        return HonorBinaPrestasiNonAkademik::query()
                            ->whereNotNull('nama_pelatih')
                            ->orderBy('nama_pelatih')
                            ->distinct()
                            ->pluck('nama_pelatih', 'nama_pelatih')
                            ->toArray();
                    })
                    ->searchable(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->striped()
            ->defaultSort('tanggal_pertemuan', 'asc');
    }
}

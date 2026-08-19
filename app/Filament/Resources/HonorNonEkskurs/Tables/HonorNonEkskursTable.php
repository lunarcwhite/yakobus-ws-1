<?php

namespace App\Filament\Resources\HonorNonEkskurs\Tables;

use App\Enums\StatusApprovalProposal;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use App\Models\HonorNonEkskur;
use App\Models\Organization;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Illuminate\Database\Eloquent\Builder;

use App\Utils\Formater\BulanFormatter;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;

use App\Utils\Database\QueryUtils;

class HonorNonEkskursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                $query->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'employee',
                    'pengajuanHonor',
                ])->whereHas('pengajuanHonor', function ($q) {
                    $q->whereIn('status_approval', [
                        StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                        StatusApprovalProposal::DIAPPROVE_FINANCE,
                        StatusApprovalProposal::DIREJECT_FINANCE,
                    ]);
                });

                return QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');
            })
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/Division')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kegiatan')
                    ->label('Kegiatan Honor')
                    ->searchable(),
                TextColumn::make('nama_employee')
                    ->label('Nama Employee')
                    ->searchable(),
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('jam_mulai')
                    ->label('Jam Mulai')
                    ->time('H:i')
                    ->sortable(),
                TextColumn::make('jam_selesai')
                    ->label('Jam Selesai')
                    ->time('H:i')
                    ->sortable(),
                TextColumn::make('jumlah_honor')
                    ->label('Jumlah Honor')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('organization')
                    ->label('Unit/Division')
                    ->options(function () {
                        return Organization::query()
                            ->yangDitampilkan()
                            ->distinct()
                            ->pluck('nama_organization', 'nama_organization')
                            ->toArray();
                    })
                    ->preload(),
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(function () {
                        $dbBulan = HonorNonEkskur::query()
                            ->whereNotNull('bulan')
                            ->distinct()
                            ->pluck('bulan')
                            ->toArray();

                        return BulanFormatter::getFilterOptions($dbBulan);
                    })
                    ->searchable(),
                SelectFilter::make('nama_employee')
                    ->label('Nama Pegawai')
                    ->options(function () {
                        return HonorNonEkskur::query()
                            ->whereNotNull('nama_employee')
                            ->orderBy('nama_employee')
                            ->distinct()
                            ->pluck('nama_employee', 'nama_employee')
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
                    DeleteBulkAction::make()
                ])
            ])
            ->striped()
            ->defaultSort('tanggal', 'asc');
    }
}

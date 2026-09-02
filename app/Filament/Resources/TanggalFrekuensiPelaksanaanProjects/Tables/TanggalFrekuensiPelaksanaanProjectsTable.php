<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Tables;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusPerencanaan;
use App\Filament\Filters\OrganizationSelectFilter;
use App\Filament\Filters\QuartalSelectFilter;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\QuartalDate;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Database\QueryUtils;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TanggalFrekuensiPelaksanaanProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'employee',
                ])->onlyRecurringPerencanaan();

                QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');
            })
            ->striped()
            ->groups([
                Group::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama Event')
                    ->collapsible(),
            ])
            ->defaultGroup('tanggalPelaksanaanKegiatan.nama_kegiatan')
            ->columns([
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('tanggal_selesai')
                    ->label('Tanggal Selesai')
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

                TextColumn::make('status_perencanaan')
                    ->label('Status Perencanaan')
                    ->badge()
                    ->color(fn($state) => $state?->getColor() ?? 'gray')
                    ->formatStateUsing(fn($state) => $state?->getLabel() ?? 'Belum Diajukan')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                QuartalSelectFilter::make(),

                SelectFilter::make('status_perencanaan')
                    ->label('Status Perencanaan')
                    ->options([
                        'draft' => 'Draft / Belum Diajukan',
                        StatusPerencanaan::SUBMITTED->value => StatusPerencanaan::SUBMITTED->getLabel(),
                        StatusPerencanaan::APPROVED->value => StatusPerencanaan::APPROVED->getLabel(),
                        StatusPerencanaan::REJECTED->value => StatusPerencanaan::REJECTED->getLabel(),
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['value'] === 'draft') {
                            return $query->whereNull('status_perencanaan');
                        }
                        if (filled($data['value'])) {
                            return $query->where('status_perencanaan', $data['value']);
                        }
                        return $query;
                    }),

                OrganizationSelectFilter::make('organization')
                    ->forRelationship('tanggalPelaksanaanKegiatan.programKerja'),
            ])
            ->recordActions([
                Action::make('lihat_perencanaan')
                    ->label('Lihat perencanaan')
                    ->button()
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->url(fn(TanggalFrekuensiPelaksanaanProject $record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', [
                        'record' => $record,
                    ])),
            ]);
    }
}

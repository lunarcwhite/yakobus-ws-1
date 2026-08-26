<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Tables;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusPerencanaan;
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
        $multiTanggalStatuses = [
            StatusFrekuensi::Bulanan,
            StatusFrekuensi::Bulan2,
            StatusFrekuensi::Kuartal,
        ];

        return $table
            ->modifyQueryUsing(function (Builder $query) use ($multiTanggalStatuses) {
                $query->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'employee',
                ])
                    ->whereHas('tanggalPelaksanaanKegiatan', function (Builder $q) use ($multiTanggalStatuses) {
                        $q->whereIn('frekuensi', $multiTanggalStatuses)
                            ->whereHas('approvalProposal', function (Builder $aq) {
                                $aq->whereIn('status_approved', StatusApprovalProposal::values(StatusApprovalProposal::readyForPersiapan()));
                            });
                    });

                // Sembunyikan frekuensi pertama karena sudah dikelola pada master perencanaan event
                $query->whereRaw('tanggal_frekuensi_pelaksanaan_projects.id != (
                    SELECT MIN(sub.id) 
                    FROM tanggal_frekuensi_pelaksanaan_projects AS sub 
                    WHERE sub.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan
                )');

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
                SelectFilter::make('quartal_filter')
                    ->label('Filter Quartal')
                    ->indicator('Quartal')
                    ->options(function () {
                        return QuartalDate::all()->mapWithKeys(function ($q) {
                            $start = Carbon::parse($q->tanggal_mulai)->format('d M Y');
                            $end = Carbon::parse($q->tanggal_selesai)->format('d M Y');
                            return [$q->id => "{$q->nama_quartal} ({$start} - {$end})"];
                        });
                    })
                    ->default(function () {
                        $currentDate = now()->format('Y-m-d');
                        $currentQuartal = QuartalDate::whereDate('tanggal_mulai', '<=', $currentDate)
                            ->whereDate('tanggal_selesai', '>=', $currentDate)
                            ->first();

                        return $currentQuartal ? $currentQuartal->id : QuartalDate::value('id');
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['value'])) {
                            $quartal = QuartalDate::find($data['value']);

                            if ($quartal) {
                                return $query->whereBetween('tanggal_mulai', [
                                    $quartal->tanggal_mulai,
                                    $quartal->tanggal_selesai,
                                ]);
                            }
                        }
                        return $query;
                    }),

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

                SelectFilter::make('organization')
                    ->label('Unit / Organisasi')
                    ->relationship('tanggalPelaksanaanKegiatan.programKerja.organization', 'nama_organization')
                    ->searchable()
                    ->preload()
                    ->visible(fn() => auth()->user()?->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN']) ?? false),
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

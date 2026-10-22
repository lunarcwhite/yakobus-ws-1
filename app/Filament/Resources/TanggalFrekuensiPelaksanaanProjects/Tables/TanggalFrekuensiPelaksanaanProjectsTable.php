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
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [],
            ))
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
                    ->label('Lihat')
                    ->button()
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->url(fn(TanggalFrekuensiPelaksanaanProject $record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', [
                        'record' => $record,
                    ])),

                ActionGroup::make([
                    Action::make('ubah_tanggal')
                        ->label('Ubah Tanggal & Waktu')
                        ->icon('heroicon-m-calendar')
                        ->url(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record ? TanggalFrekuensiPelaksanaanProjectResource::getUrl('edit', ['record' => $record]) : '#'),

                    Action::make('ubah_panitia')
                        ->label('Ubah Panitia')
                        ->icon('heroicon-m-user-group')
                        ->visible(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record?->tanggalPelaksanaanKegiatan?->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar panitia')->exists() ?? false)
                        ->url(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record ? route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editPanitia', ['record' => $record->id]) : '#'),

                    Action::make('ubah_materi')
                        ->label('Ubah Daftar Materi')
                        ->icon('heroicon-m-document-text')
                        ->visible(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record?->tanggalPelaksanaanKegiatan?->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar materi event')->exists() ?? false)
                        ->url(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record ? route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarMateri', ['record' => $record->id]) : '#'),

                    Action::make('ubah_sdm')
                        ->label('Ubah SDM Non Panitia')
                        ->icon('heroicon-m-users')
                        ->visible(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record?->tanggalPelaksanaanKegiatan?->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar SDM non panitia')->exists() ?? false)
                        ->url(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record ? route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editSdmNonPanitia', ['record' => $record->id]) : '#'),

                    Action::make('ubah_kebutuhan')
                        ->label('Ubah Kebutuhan / Sarpras')
                        ->icon('heroicon-m-cube')
                        ->visible(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record?->tanggalPelaksanaanKegiatan?->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar kebutuhan')->exists() ?? false)
                        ->url(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record ? route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editDaftarKebutuhan', ['record' => $record->id]) : '#'),

                    Action::make('ubah_rundown')
                        ->label('Ubah Rundown Acara')
                        ->icon('heroicon-m-clock')
                        ->visible(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record?->tanggalPelaksanaanKegiatan?->linimasaProgramKerja()->where('kegiatan', 'Membuat daftar rundown')->exists() ?? false)
                        ->url(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => $record ? route('filament.admin.resources.tanggal-frekuensi-pelaksanaan-projects.editRundown', ['record' => $record->id]) : '#'),
                ])
                    ->label('Ubah')
                    ->icon('heroicon-m-pencil-square')
                    ->color('warning')
                    ->button()
                    ->visible(fn(?TanggalFrekuensiPelaksanaanProject $record = null) => auth()->user()?->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) && ($record?->status_perencanaan === null || $record?->status_perencanaan === StatusPerencanaan::REJECTED)),
            ]);
    }
}

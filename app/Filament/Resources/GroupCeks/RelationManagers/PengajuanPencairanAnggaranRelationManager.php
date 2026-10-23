<?php

namespace App\Filament\Resources\GroupCeks\RelationManagers;

use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\Action;
use App\Models\PengajuanPencairanAnggaran;
use App\Services\WhatsAppUrlGenerator;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\StatusApprovalPencairanAnggaran;
use Filament\Tables\Columns\Summarizers\Sum;

class PengajuanPencairanAnggaranRelationManager extends RelationManager
{
    protected static string $relationship = 'pengajuanPencairanAnggaran';

    protected static ?string $title = 'Data pengajuan';


    // public function isReadOnly(): bool
    // {
    //     return true;
    // }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->with([
                    // Eager load untuk kolom 'Nama project', 'Nama event', dan 'Unit/division'
                    'tanggalPelaksanaanKegiatan' => function ($q) {
                        $q->with(['programKerja.organization', 'employee']);
                    },
                    // Eager load untuk deskripsi 'Nama event' ($record->tanggalFrekuensiPelaksanaanProject)
                    'tanggalFrekuensiPelaksanaanProject',
                    // Eager load untuk kolom 'Budget item' yang relasinya cukup dalam
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran'
                ]);
            })
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Nama project')
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama event')
                    ->description(function ($record) {
                        return $record->tanggalFrekuensiPelaksanaanProject->nama_sub_kegiatan ?? null;
                    })
                    ->sortable(),
                TextColumn::make('tanggal_dibutuhkan')
                    ->label('Tanggal dibutuhkan')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->alignStart()
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->label('Budget item'),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Jumlah yang diperlukan')
                    ->summarize(
                        Sum::make()
                            ->label('Total')
                            ->money('IDR', locale: 'id')
                    ),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->sortable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja', 'tanggalPelaksanaanKegiatan.nama_kegiatan', 'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran', 'tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization'],
            ))
            ->headerActions([
                AssociateAction::make()
                    ->label('Tambah Pengajuan Cash')
                    ->modalHeading('Tambah Pengajuan Cash ke Group')
                    ->recordTitleAttribute('tanggal_dibutuhkan')
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['tanggal_dibutuhkan'])
                    ->multiple()
                    ->recordSelectOptionsQuery(
                        fn(Builder $query) => $query
                            ->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')
                            ->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                            ->whereNull('pengajuan_pencairan_anggarans.id_group_cek')
                    ),
            ])
            ->recordActions([
                DissociateAction::make(),
                Action::make('whatsapp')
                    ->label('Kirim WA')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(fn($record) => WhatsAppUrlGenerator::generate($record, 'notifikasi_pengambilan_dana'))
                    ->openUrlInNewTab()
                    ->visible(
                        fn($record) =>
                        !empty($record->tanggalPelaksanaanKegiatan?->employee?->mobile_phone)
                    ),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                ]),
            ])
            ->defaultSort('total_pencairan', 'asc')
            ->striped();
    }
}

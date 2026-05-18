<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Schemas;

use App\Filament\Components\CatatanPengajuanSection;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\GroupCek;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Filament\Support\Enums\Alignment;

class PengajuanPencairanAnggaranInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Status Pengajuan')
                    ->schema([
                        TextEntry::make('status_approval')
                            ->label('Status')
                            ->badge(),
                        TextEntry::make('total_pencairan')
                            ->label('Total Pengajuan')
                            ->money('IDR', locale: 'id'),
                    ])->columns(2)
                    ->columnSpanFull(),
                CatatanPengajuanSection::make('catatanPengajuanPencairanAnggaran'),
                Fieldset::make('Informasi tanggal')
                    ->schema([
                        TextEntry::make('tanggalFrekuensiPelaksanaanProject.nama_sub_kegiatan')
                            ->label('Tanggal pelaksanaan')
                            ->formatStateUsing(function ($record) {
                                $tf = $record->tanggalFrekuensiPelaksanaanProject;
                                if (!$tf) return '-';
                                return $tf->nama_sub_kegiatan . " (" . Carbon::parse($tf->tanggal_mulai)->format('d M Y') . ")";
                            })
                            ->placeholder('-'),
                        TextEntry::make('tanggal_dibutuhkan')
                            ->label('Tanggal Dibutuhkan')
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('keterangan_kebutuhan_anggaran')
                            ->label('Keterangan')
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                RepeatableEntry::make('rincianItemPencairanAnggaran')
                    ->schema([
                        TextEntry::make('id_anggaran')
                            ->label('Item Anggaran')
                            ->formatStateUsing(function ($record) {
                                $apk = $record->anggaranProgramKerja;
                                if (!$apk) return 'N/A';
                                return ($apk->itemAnggaran->nama_item_anggaran ?? 'N/A') . ($apk->keterangan ? " - {$apk->keterangan}" : "");
                            })
                            ->placeholder('-'),
                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('-'),
                        TextEntry::make('jumlah_pengajuan')
                            ->label('Jumlah Pengajuan')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Jenis Pembayaran')
                    ->schema([
                        TextEntry::make('jenis_pencairan_anggaran')
                            ->hiddenLabel()
                            ->badge(),
                        Fieldset::make('Informasi transfer')
                            ->schema([
                                TextEntry::make('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank')
                                    ->label('Nama Bank')
                                    ->placeholder('-'),
                                TextEntry::make('ifJenisPengajuanPencairanAnggaranIsTransfer.atas_nama')
                                    ->label('Atas Nama')
                                    ->placeholder('-'),
                                TextEntry::make('ifJenisPengajuanPencairanAnggaranIsTransfer.no_rekening')
                                    ->label('No Rekening')
                                    ->placeholder('-'),
                            ])
                            ->visible(fn($record) => in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC']))
                            ->columns(3)
                            ->columnSpanFull(),
                    ])->columnSpanFull(),
            ]);
    }
}

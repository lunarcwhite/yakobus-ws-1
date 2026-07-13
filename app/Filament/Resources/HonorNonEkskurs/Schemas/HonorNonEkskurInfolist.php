<?php

namespace App\Filament\Resources\HonorNonEkskurs\Schemas;

use App\Filament\Components\Section\CatatanPengajuanSection;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

class HonorNonEkskurInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Informasi Honor')
                    ->schema([
                        TextEntry::make('bulan')
                            ->label('Bulan'),
                        TextEntry::make('kegiatan')
                            ->label('Kegiatan'),
                        TextEntry::make('nama_employee')
                            ->label('Nama'),
                        TextEntry::make('status_approval')
                            ->label('Status')
                            ->badge(),
                        TextEntry::make('submitted_at')
                            ->label('Disubmit pada')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-')
                            ->visible(fn($record) => filled($record->submitted_at)),
                        TextEntry::make('approved_at')
                            ->label('Diapprove pada')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-')
                            ->color('success')
                            ->visible(fn($record) => filled($record->approved_at)),
                        TextEntry::make('rejected_at')
                            ->label('Direject pada')
                            ->dateTime('d M Y, H:i')
                            ->placeholder('-')
                            ->color('danger')
                            ->visible(fn($record) => filled($record->rejected_at)),
                    ])
                    ->columns(4)
                    ->columnSpanFull(),

                Fieldset::make('Periode & Nominal')
                    ->schema([
                        TextEntry::make('tanggal')
                            ->label('Tanggal')
                            ->date('d M Y'),
                        TextEntry::make('jam_mulai')
                            ->label('Jam Mulai')
                            ->time('H:i'),
                        TextEntry::make('jam_selesai')
                            ->label('Jam Selesai')
                            ->time('H:i'),
                        TextEntry::make('jumlah_honor')
                            ->label('Jumlah Honor')
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                CatatanPengajuanSection::make('catatanRincianHonor'),

                Fieldset::make('Keterangan & Bukti')
                    ->schema([
                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        ViewEntry::make('bukti_preview')
                            ->label('Preview Bukti')
                            ->view('filament.components.invoice-preview-infolist')
                            ->viewData(function ($record) {
                                $bukti = $record->bukti;
                                if (!$bukti) {
                                    return ['url' => null, 'isImage' => false];
                                }
                                $url = Storage::url($bukti);
                                $ext = strtolower(pathinfo($bukti, PATHINFO_EXTENSION));
                                $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']);
                                return [
                                    'url' => $url,
                                    'isImage' => $isImage,
                                ];
                            })
                            ->visible(fn($record) => filled($record->bukti))
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

<?php

namespace App\Filament\Resources\GroupCeks\Schemas;

use App\Utils\Formater\FormatTerbilang;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GroupCekForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Group Cek')
                    ->schema([
                        TextInput::make('no_cek')
                            ->unique(ignoreRecord: true),
                        DatePicker::make('tanggal')
                            ->displayFormat('d M Y')
                            ->native(false),
                    ])->columns(2),
                Section::make('Ringkasan Nominal')
                    ->schema([
                        TextEntry::make('total_nominal')
                            ->label('Total Nominal')
                            ->state(function ($record) {
                                if (!$record) return '-';
                                $total = $record->pengajuanPencairanAnggaran()->sum('total_pencairan');
                                return 'Rp ' . number_format($total, 0, ',', '.');
                            }),
                        TextEntry::make('terbilang')
                            ->label('Terbilang')
                            ->state(function ($record) {
                                if (!$record) return '-';
                                $total = $record->pengajuanPencairanAnggaran()->sum('total_pencairan');
                                return FormatTerbilang::make($total) . ' RUPIAH';
                            }),
                    ])
                    ->visible(fn($record) => $record !== null),
            ]);
    }
}

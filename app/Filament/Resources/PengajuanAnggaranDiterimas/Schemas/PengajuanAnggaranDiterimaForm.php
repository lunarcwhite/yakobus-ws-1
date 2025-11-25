<?php

namespace App\Filament\Resources\PengajuanAnggaranDiterimas\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PengajuanAnggaranDiterimaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id_pengajuan_pencairan_anggaran')
                    ->required()
                    ->numeric(),
                DatePicker::make('tanggal_cek'),
                TextInput::make('no_cek'),
                TextInput::make('no_kwitansi'),
                Toggle::make('print')
                    ->required(),
            ]);
    }
}

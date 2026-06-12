<?php

namespace App\Filament\Resources\PengajuanAnggaranDiterimas\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;

class PengajuanAnggaranDiterimaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()->schema([

                    DatePicker::make('tanggal_cek')
                        ->label('Tanggal Cek')
                        ->required(),
                    TextInput::make('no_cek')
                        ->label('Nomor Cek')
                        ->required(),
                    TextInput::make('no_kwitansi')
                        ->label('Nomor Kwitansi')
                        ->placeholder('Dibuat otomatis oleh sistem jika kosong')
                        ->nullable(),
                ])
                    ->columns(3)
                    ->columnSpanFull(),
                Toggle::make('print')
                    ->required(),
            ]);
    }
}

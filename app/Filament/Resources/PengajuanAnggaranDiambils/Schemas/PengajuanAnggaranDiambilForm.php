<?php

namespace App\Filament\Resources\PengajuanAnggaranDiambils\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;

class PengajuanAnggaranDiambilForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Group::make()->schema([

                    DatePicker::make('tanggal_diambil'),
                    TextInput::make('nama_yang_mengambil'),
                    TextInput::make('no_kwitansi')
                        ->label('Nomor Kwitansi')
                        ->placeholder('Dibuat otomatis oleh sistem jika kosong')
                        ->nullable(),
                ])->columns(3)->columnSpanFull(),
                Textarea::make('keterangan')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);

    }
}

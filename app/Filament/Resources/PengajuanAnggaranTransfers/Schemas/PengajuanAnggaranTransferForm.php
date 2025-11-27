<?php

namespace App\Filament\Resources\PengajuanAnggaranTransfers\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PengajuanAnggaranTransferForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                DatePicker::make('tanggal_pembayaran')->required()->label('Tanggal Pembayaran'),
                TextInput::make('bank_sumber')->required()->label('Bank Sumber'),
            ])->columns(2);
    }
}

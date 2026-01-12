<?php

namespace App\Filament\Resources\PenjadwalanHariPondasis\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PenjadwalanHariPondasiForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Tanggal Penting Foundation Board')
                    ->placeholder('Contoh: Hari Ulang Tahun Yayasan')
                    ->columnSpanFull()
                    ->required(),
                DatePicker::make('start_date')
                    ->label('Tanggal Mulai')
                    ->required(),
                DatePicker::make('end_date')
                    ->label('Tanggal Selesai')
                    ->belowContent(fn(string $context) => $context == 'edit' ? '' : 'Kosongkan jika hanya satu hari'),
                Textarea::make('description')
                    ->placeholder('Deskripsi singkat atau catatan internal')
                    ->columnSpanFull(),
            ]);
    }
}

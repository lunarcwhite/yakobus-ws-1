<?php

namespace App\Filament\Resources\Honors\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class HonorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('bulan')
                    ->placeholder('-'),
                TextEntry::make('id_program_kerja')
                    ->numeric(),
                TextEntry::make('id_employee')
                    ->numeric(),
                TextEntry::make('ekstrakurikuler')
                    ->placeholder('-'),
                TextEntry::make('fee')
                    ->numeric()
                    ->placeholder('-'),
                IconEntry::make('transport')
                    ->boolean(),
                TextEntry::make('catatan')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}

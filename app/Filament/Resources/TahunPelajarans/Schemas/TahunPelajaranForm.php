<?php

namespace App\Filament\Resources\TahunPelajarans\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TahunPelajaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('tahun_pelajaran')->label('Tahun Pelajaran')->required(),
            ]);
    }
}

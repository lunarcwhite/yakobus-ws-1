<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;

class TanggalFrekuensiPelaksanaanProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id_tanggal_pelaksanaan_kegiatan')
                    ->numeric(),
                DatePicker::make('tanggal_mulai'),
                DatePicker::make('tanggal_selesai'),
                TimePicker::make('jam_mulai'),
                TimePicker::make('jam_selesai'),
            ]);
    }
}

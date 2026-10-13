<?php

namespace App\Filament\Resources\StatusWarnaKegiatans\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StatusWarnaKegiatanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Status & Warna')->schema([
                    TextInput::make('status')
                        ->label('Nama Status')
                        ->required()
                        ->placeholder('Contoh: MERAH - Blocking')
                        ->columnSpan(2),
                    ColorPicker::make('kode_hex')
                        ->label('Kode HEX')
                        ->placeholder('#F4CCCC')
                        ->columnSpan(1),
                    TextInput::make('masuk_grid')
                        ->label('Masuk Grid?')
                        ->placeholder('Contoh: Ya / Ya, sebagai warning / Tidak di grid utama')
                        ->columnSpan(1),
                    TextInput::make('dihitung_sebagai_hari_terdampak')
                        ->label('Dihitung sebagai Hari Terdampak?')
                        ->placeholder('Contoh: Ya / Tidak / Belum / Tidak sebagai alarm merah')
                        ->columnSpan(2),
                    Textarea::make('makna')
                        ->label('Makna')
                        ->rows(3)
                        ->placeholder('Kegiatan benar-benar memblokir atau menggantikan JP kelas/jenjang.')
                        ->columnSpanFull(),
                    Textarea::make('contoh')
                        ->label('Contoh')
                        ->rows(3)
                        ->placeholder('Field trip satu kelas, event full-class/full-grade.')
                        ->columnSpanFull(),
                    Textarea::make('cara_baca')
                        ->label('Cara Baca')
                        ->rows(3)
                        ->placeholder('alarm utama. Ini yang dipakai untuk membaca hari belajar yang benar-benar terdampak.')
                        ->columnSpanFull(),
                ])->columns(3)->columnSpanFull(),
            ]);
    }
}

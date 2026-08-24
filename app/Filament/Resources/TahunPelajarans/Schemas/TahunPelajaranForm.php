<?php

namespace App\Filament\Resources\TahunPelajarans\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TahunPelajaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Tahun Pelajaran')
                    ->schema([
                        TextInput::make('tahun_pelajaran')
                            ->label('Tahun Pelajaran')
                            ->placeholder('contoh: 2025/2026')
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->helperText('Format standar: YYYY/YYYY (contoh: 2025/2026)'),

                        Toggle::make('is_active')
                            ->label('Status Aktif (Tahun Ajaran Berjalan)')
                            ->default(false)
                            ->helperText('Jika diaktifkan, tahun ajaran aktif lainnya akan otomatis dinonaktifkan oleh sistem.'),
                    ]),
            ]);
    }
}

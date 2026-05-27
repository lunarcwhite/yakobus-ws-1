<?php

namespace App\Filament\Components\Fields;

use App\Utils\ProgramKerja\ValidasiJadwalHelper;
use App\Models\ProgramKerja;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;

class ValidasiJadwalText
{
    /**
     * Reusable untuk Filament Tables: TextColumn
     *
     * @param  mixed  $user  auth user yang kamu pakai sekarang (dibawa dari closure use($user))
     */
    public static function textColumn(
        $user,
        string $name = 'validasi_jadwal',
        string $label = 'Aturan bisnis',
        array $options = []
    ): TextColumn {
        return TextColumn::make($name)
            ->label($label)
            ->html()
            ->wrap()
            ->extraAttributes($options['extraAttributes'] ?? [
                'style' => 'width:13em; max-width:13em; white-space:normal;',
            ])
            ->state(fn(ProgramKerja $record) => ValidasiJadwalHelper::render($record, $user, $options));
    }

    /**
     * Reusable untuk Filament Infolists: TextEntry
     */
    public static function textEntry(
        $user,
        string $name = 'validasi_jadwal',
        string $label = 'Business Rules',
        array $options = []
    ): TextEntry {
        return TextEntry::make($name)
            ->label($label)
            ->html()
            ->state(fn(ProgramKerja $record) => ValidasiJadwalHelper::render($record, $user, $options));
    }
}

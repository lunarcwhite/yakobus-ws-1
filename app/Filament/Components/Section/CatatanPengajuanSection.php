<?php

namespace App\Filament\Components\Section;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;;


class CatatanPengajuanSection
{
    public static function make(
        string $relation = 'catatanProgramKerja',
        int $status = 1,
        string $heading = 'Catatan Pengajuan',
    ): Section {
        return Section::make($heading)
            ->icon('heroicon-m-information-circle')
            ->visible(fn($record) => $record->{$relation}?->where('status', $status)->isNotEmpty())
            ->extraAttributes([
                'style' => 'background-color: #eff6ff; border: 1px solid #dbeafe; border-left: 6px solid #3b82f6;',
            ])
            ->collapsible()
            ->collapsed()
            ->schema([
                RepeatableEntry::make($relation)
                    ->state(fn($record) => $record->{$relation}()->where('status', $status)->get())
                    ->hiddenLabel()
                    ->contained(false)
                    ->schema([
                        Group::make([
                            TextEntry::make('user.name')
                                ->label('Dibuat oleh')
                                ->prefix('👤 ')
                                ->weight('bold')
                                ->color('info'),

                            TextEntry::make('created_at')
                                ->label('Waktu')
                                ->since()
                                ->color('gray'),
                        ])->columns(2),

                        TextEntry::make('catatan')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->markdown(),
                    ]),
            ])
            ->columnSpanFull();
    }
}

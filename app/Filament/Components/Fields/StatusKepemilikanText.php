<?php

namespace App\Filament\Components\Fields;

use App\Models\ProgramKerja;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;

class StatusKepemilikanText
{
    /**
     * Satu sumber teks (UNIFIED)
     */
    private const TEXTS = [
        'connected' => 'Connected',
        'internal'  => 'Project Internal',
        'invited'   => 'Project Undangan',
    ];

    /**
     * Reusable untuk Filament Tables: TextColumn
     */
    public static function textColumn(
        $user,
        string $name = 'status_kepemilikan',
        string $label = 'Status Kepemilikan',
    ): TextColumn {
        return TextColumn::make($name)
            ->label($label)
            ->hidden(fn() => $user->hasRole(['PLH', 'SUPER_ADMIN']))
            ->badge()
            ->getStateUsing(fn(ProgramKerja $record) => self::resolveState($record, $user))
            ->color(fn(string $state): string => self::resolveColor($state))
            ->icon(fn(string $state): string => self::resolveIcon($state));
    }

    /**
     * Reusable untuk Filament Infolists: TextEntry
     */
    public static function textEntry(
        $user,
        string $name = 'status_kepemilikan',
        string $label = 'Status Kepemilikan Project',
    ): TextEntry {
        return TextEntry::make($name)
            ->label($label)
            ->hidden(fn() => $user->hasRole(['PLH', 'SUPER_ADMIN']))
            ->badge()
            ->getStateUsing(fn(ProgramKerja $record) => self::resolveState($record, $user))
            ->color(fn(string $state): string => self::resolveColor($state))
            ->icon(fn(string $state): string => self::resolveIcon($state));
    }

    /**
     * ===== Shared Logic (tetap sesuai kode asli) =====
     */

    private static function resolveState(ProgramKerja $record, $user): string
    {
        // Safe check: user tanpa organization (PLH / role khusus)
        if (! $user->organizationId()) {
            return self::TEXTS['connected'];
        }

        return in_array($record->id_organization, $user->organizationIds())
            ? self::TEXTS['internal']
            : self::TEXTS['invited'];
    }

    private static function resolveColor(string $state): string
    {
        return match ($state) {
            self::TEXTS['internal'] => 'success',
            self::TEXTS['invited']  => 'warning',
            default                 => 'gray',
        };
    }

    private static function resolveIcon(string $state): string
    {
        return match ($state) {
            self::TEXTS['internal'] => 'heroicon-m-home',
            self::TEXTS['invited']  => 'heroicon-m-user-group',
            default                 => 'heroicon-m-eye',
        };
    }
}

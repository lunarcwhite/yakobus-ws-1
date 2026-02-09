<?php

namespace App\Filament\Components;

use App\Enums\StatusRevisi;
use App\Models\ProgramKerja;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;

class LayoutWithRevisionSection
{
    public static function make(string $title, string $revisionKey, array $schema): Group
    {
        return Group::make()->schema([
            // 1. REVISION ALERT
            Section::make()
                ->visible(fn($record) => self::hasRevision($record, $revisionKey))
                ->extraAttributes([
                    'style' => 'background-color: #fef2f2; border: 1px solid #fee2e2; border-left: 6px solid #ef4444; margin-bottom: -1rem; position: relative; z-index: 10;',
                ])
                ->schema([
                    RepeatableEntry::make('revisi_notes_' . str($revisionKey)->slug())
                        ->state(
                            fn($record) => $record->revisiProgramKerja
                                ->where('bagian_yang_perlu_direvisi', $revisionKey)
                                ->whereIn('status_revisi', [
                                    StatusRevisi::Aktif,
                                    StatusRevisi::CatatanExecutiveDirector,
                                ])
                        )
                        ->hiddenLabel()
                        ->schema([
                            Grid::make(2)->schema([
                                TextEntry::make('keterangan_revisi')
                                    ->label(fn($record) => '⚠️ Catatan dari ' . strtoupper($record->user->name ?? 'Unit/Division Head'))
                                    ->color('danger')
                                    ->weight('bold')
                                    ->columnSpan(1),

                                Action::make('viewHistory_' . str($revisionKey)->slug()) // wajib unik per tab
                                    ->label('Lihat riwayat perubahan ' . $title)
                                    ->icon('heroicon-m-clock')
                                    ->color('danger')
                                    ->size('sm')
                                    ->modalSubmitAction(false)
                                    ->modalContent(function ($record) use ($revisionKey) {
                                        $programKerja = $record instanceof ProgramKerja
                                            ? $record
                                            : ($record->programKerja ?? ProgramKerja::find($record->id_program_kerja));

                                        if (! $programKerja) {
                                            return 'Data tidak ditemukan.';
                                        }

                                        $activities = $programKerja->activities()
                                            ->whereIn('event', ['updated', 'deleted', 'created'])
                                            ->latest()
                                            ->get()
                                            ->filter(fn($activity) => ($activity->properties['section'] ?? null) == $revisionKey);

                                        return view('filament.components.history-table', [
                                            'activities' => $activities,
                                        ]);
                                    }),
                            ]),
                        ]),
                ]),

            // 2. MAIN CONTENT SECTION
            Section::make($title)
                ->collapsible()
                ->schema($schema)
                ->extraAttributes(fn($record) => [
                    'style' => self::hasRevision($record, $revisionKey)
                        ? 'border-top: none; border-top-left-radius: 0; border-top-right-radius: 0;'
                        : '',
                ]),
        ]);
    }

    public static function hasRevision($record, string $sectionName): bool
    {
        return $record->revisiProgramKerja
            ->where('bagian_yang_perlu_direvisi', $sectionName)
            ->whereIn('status_revisi', [
                StatusRevisi::Aktif,
                StatusRevisi::CatatanExecutiveDirector,
            ])
            ->isNotEmpty();
    }

    public static function formatLog($state): ?string
    {
        if (! $state) {
            return null;
        }

        return collect($state)
            ->forget(['updated_at', 'id', 'id_program_kerja'])
            ->map(fn($v, $k) => str($k)->replace('_', ' ')->title() . ': ' . (is_array($v) ? json_encode($v) : $v))
            ->implode("\n");
    }
}

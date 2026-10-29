<?php

namespace App\Utils\Event;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\ScheduleConflict\EventFrekuensiConflictChecker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;

class EventScheduleConflictHelper
{
    /**
     * Cek konflik jadwal event berdasarkan tanggal frekuensi aktual.
     * Return null jika tidak ada konflik, atau HTML string jika ada.
     */
    public static function checkScheduleConflict(TanggalPelaksanaanKegiatan $event): ?string
    {
        return app(EventFrekuensiConflictChecker::class)->check($event);
    }

    public static function getRawConflicts(TanggalPelaksanaanKegiatan $event): array
    {
        return app(EventFrekuensiConflictChecker::class)->getRawConflicts($event);
    }

    /**
     * Cek konflik jadwal dari form state (saat edit, sebelum simpan).
     */
    public static function checkScheduleConflictFromFormState(array $formState, TanggalPelaksanaanKegiatan $record): ?string
    {
        return app(EventFrekuensiConflictChecker::class)->checkFromFormState($formState, $record);
    }

    protected static array $memoizedBadges = [];

    public static function clearMemoizedBadges(): void
    {
        self::$memoizedBadges = [];
    }

    /**
     * Return badge info untuk kolom tabel.
     */
    public static function getScheduleConflictBadge(TanggalPelaksanaanKegiatan $event): array
    {
        $isMock = $event instanceof \Mockery\MockInterface;
        $eventId = (! $isMock && isset($event->id)) ? $event->id : null;

        if ($eventId && isset(self::$memoizedBadges[$eventId])) {
            return self::$memoizedBadges[$eventId];
        }

        $conflict = self::checkScheduleConflict($event);
        if ($conflict) {
            $badge = [
                'status' => false,
                'message' => 'Ada konflik jadwal',
                'color' => 'warning',
                'icon' => 'heroicon-m-exclamation-triangle',
            ];
            if ($eventId) {
                self::$memoizedBadges[$eventId] = $badge;
            }
            return $badge;
        }

        $badge = [
            'status' => true,
            'message' => 'Jadwal aman',
            'color' => 'success',
            'icon' => 'heroicon-m-check-circle',
        ];
        if ($eventId) {
            self::$memoizedBadges[$eventId] = $badge;
        }
        return $badge;
    }

    /**
     * Return TextColumn Filament untuk status konflik jadwal.
     */
    public static function getConflictTableColumn(): \Filament\Tables\Columns\TextColumn
    {
        return \Filament\Tables\Columns\TextColumn::make('jadwal_conflict')
            ->label('Status Jadwal')
            ->tooltip('Klik untuk melihat detail konflik jadwal')
            ->getStateUsing(fn(\Illuminate\Database\Eloquent\Model $record) => self::getScheduleConflictBadge($record->tanggalPelaksanaanKegiatan)['message'])
            ->color(fn(\Illuminate\Database\Eloquent\Model $record) => self::getScheduleConflictBadge($record->tanggalPelaksanaanKegiatan)['color'])
            ->icon(fn(\Illuminate\Database\Eloquent\Model $record) => self::getScheduleConflictBadge($record->tanggalPelaksanaanKegiatan)['icon'])
            ->wrap()
            ->action(
                \Filament\Actions\Action::make('view_conflicts')
                    ->modalHeading('Detail Konflik Jadwal')
                    ->modalWidth('3xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->schema(function (\Illuminate\Database\Eloquent\Model $record) {
                        $conflicts = self::getRawConflicts($record->tanggalPelaksanaanKegiatan);

                        $hasConflict = false;
                        foreach ($conflicts as $cat => $items) {
                            if (!empty($items)) {
                                $hasConflict = true;
                                break;
                            }
                        }

                        if (!$hasConflict) {
                            return [
                                TextEntry::make('no_conflict_message')
                                    ->hiddenLabel()
                                    ->state('Tidak ada konflik jadwal terdeteksi.'),
                            ];
                        }

                        return [
                            \Filament\Forms\Components\Select::make('filter_kategori')
                                ->label('Filter Kategori Konflik')
                                ->options([
                                    'all' => 'Semua Kategori',
                                    'event' => 'Event',
                                    'activity' => 'Aktivitas',
                                    'school_hours' => 'Jam Sekolah',
                                    'holiday' => 'Hari Libur',
                                    'foundation' => 'Hari Yayasan',
                                ])
                                ->default('all')
                                ->live(),
                            TextEntry::make('conflict_detail')
                                ->hiddenLabel()
                                ->state(function (\Filament\Schemas\Components\Utilities\Get $get) use ($conflicts) {
                                    return new \Illuminate\Support\HtmlString(
                                        self::buildHtmlMessageFiltered(
                                            $conflicts,
                                            $get('filter_kategori') ?? 'all'
                                        )
                                    );
                                }),
                        ];
                    })
            );
    }

    public static function getRawConflictsFromFormState(array $formState, TanggalPelaksanaanKegiatan $record): array
    {
        return app(EventFrekuensiConflictChecker::class)->getRawConflictsFromFormState($formState, $record);
    }

    public static function buildHtmlMessageFiltered(array $conflicts, string $category): string
    {
        return app(EventFrekuensiConflictChecker::class)->buildHtmlMessageFiltered($conflicts, $category);
    }

    public static function jadwalBentrokTab(): Tab
    {
        return Tab::make('Jadwal Beririsan')
            ->badge(function ($record) {
                if (!$record) return null;

                $conflicts = app(EventFrekuensiConflictChecker::class)->checkDetailed($record);
                return count($conflicts) > 0 ? count($conflicts) : null;
            })
            ->badgeColor('warning')
            ->icon('heroicon-m-exclamation-triangle')
            ->schema([
                Tabs::make('bentrok_categories_tabs')
                    ->tabs(function ($record) {
                        $conflicts = $record ? app(EventFrekuensiConflictChecker::class)->checkDetailed($record) : [];
                        $grouped = collect($conflicts)->groupBy('kategori');

                        return [
                            Tab::make('Event')
                                ->badge($grouped->get('event')?->count() ?: null)
                                ->schema([
                                    Section::make('Jadwal Beririsan dengan Event Lain')
                                        ->description('Daftar event lain yang memiliki jadwal beririsan.')
                                        ->schema([
                                            RepeatableEntry::make('bentrok_event_items')
                                                ->hiddenLabel()
                                                ->state(fn() => $grouped->get('event')?->values()->all() ?? [])
                                                ->schema(self::getBentrokSchema('event'))
                                                ->placeholder('Tidak ada jadwal beririsan pada kategori Event.')
                                        ])
                                ]),
                            Tab::make('Aktivitas')
                                ->badge($grouped->get('activity')?->count() ?: null)
                                ->schema([
                                    Section::make('Jadwal Beririsan dengan Aktivitas')
                                        ->description('Daftar aktivitas unit yang memiliki jadwal beririsan.')
                                        ->schema([
                                            RepeatableEntry::make('bentrok_activity_items')
                                                ->hiddenLabel()
                                                ->state(fn() => $grouped->get('activity')?->values()->all() ?? [])
                                                ->schema(self::getBentrokSchema('activity'))
                                                ->placeholder('Tidak ada jadwal beririsan pada kategori Aktivitas.')
                                        ])
                                ]),
                            Tab::make('Hari Libur')
                                ->badge($grouped->get('holiday')?->count() ?: null)
                                ->schema([
                                    Section::make('Jadwal Beririsan dengan Hari Libur')
                                        ->description('Jadwal beririsan dengan hari libur nasional atau kalender sekolah.')
                                        ->schema([
                                            RepeatableEntry::make('bentrok_holiday_items')
                                                ->hiddenLabel()
                                                ->state(fn() => $grouped->get('holiday')?->values()->all() ?? [])
                                                ->schema(self::getBentrokSchema('holiday'))
                                                ->placeholder('Tidak ada jadwal beririsan pada kategori Hari Libur.')
                                        ])
                                ]),
                            Tab::make('Agenda Yayasan')
                                ->badge($grouped->get('foundation')?->count() ?: null)
                                ->schema([
                                    Section::make('Jadwal Beririsan dengan Agenda Yayasan')
                                        ->description('Jadwal beririsan dengan agenda penting Yayasan.')
                                        ->schema([
                                            RepeatableEntry::make('bentrok_foundation_items')
                                                ->hiddenLabel()
                                                ->state(fn() => $grouped->get('foundation')?->values()->all() ?? [])
                                                ->schema(self::getBentrokSchema('foundation'))
                                                ->placeholder('Tidak ada jadwal beririsan pada kategori Agenda Yayasan.')
                                        ])
                                ]),
                            Tab::make('Jam Sekolah')
                                ->badge($grouped->get('school_hours')?->count() ?: null)
                                ->schema([
                                    Section::make('Jadwal Beririsan dengan Jam Sekolah')
                                        ->description('Jadwal beririsan dengan jam belajar mengajar aktif siswa.')
                                        ->schema([
                                            RepeatableEntry::make('bentrok_school_hours_items')
                                                ->hiddenLabel()
                                                ->state(fn() => $grouped->get('school_hours')?->values()->all() ?? [])
                                                ->schema(self::getBentrokSchema('school_hours'))
                                                ->placeholder('Tidak ada jadwal beririsan pada kategori Jam Sekolah.')
                                        ])
                                ]),
                        ];
                    })
                    ->columnSpanFull()
            ]);
    }

    private static function getBentrokSchema(string $kategori): array
    {
        if (in_array($kategori, ['holiday', 'foundation'])) {
            return [
                Grid::make(2)->schema([
                    TextEntry::make('event_name')
                        ->label($kategori === 'holiday' ? 'Nama Hari Libur' : 'Nama Agenda Yayasan')
                        ->weight('bold')
                        ->color('danger')
                        ->columnSpan(1),
                    TextEntry::make('tanggal')
                        ->label('Tanggal Pelaksanaan')
                        ->icon('heroicon-o-calendar')
                        ->html()
                        ->columnSpan(1),
                ])
            ];
        }

        if ($kategori === 'school_hours') {
            return [
                Grid::make(2)->schema([
                    TextEntry::make('event_name')
                        ->label('Keterangan')
                        ->weight('bold')
                        ->color('warning')
                        ->columnSpan(1),
                    TextEntry::make('tanggal')
                        ->label('Waktu KBM Aktif yang Beririsan')
                        ->icon('heroicon-o-clock')
                        ->html()
                        ->columnSpan(1),
                ])
            ];
        }

        // Default or for event & activity
        return [
            Grid::make(3)->schema([
                TextEntry::make('project_name')
                    ->label($kategori === 'activity' ? 'Kategori' : 'Project')
                    ->weight('bold')
                    ->columnSpan(1),
                TextEntry::make('event_name')
                    ->label($kategori === 'activity' ? 'Nama Aktivitas' : 'Nama Event')
                    ->weight('bold')
                    ->color('warning')
                    ->columnSpan(1),
                TextEntry::make('unit')
                    ->label('Unit / Bagian')
                    ->columnSpan(1),
            ]),
            Grid::make(4)->schema([
                TextEntry::make('tanggal')
                    ->label('Tanggal Pelaksanaan')
                    ->icon('heroicon-o-calendar')
                    ->html()
                    ->columnSpan(2),
                TextEntry::make('jam_mulai')
                    ->label('Jam Mulai')
                    ->icon('heroicon-o-clock')
                    ->visible(fn() => $kategori === 'event')
                    ->columnSpan(1),
                TextEntry::make('jam_selesai')
                    ->label('Jam Selesai')
                    ->icon('heroicon-o-clock')
                    ->visible(fn() => $kategori === 'event')
                    ->columnSpan(1),
            ]),
            Grid::make(3)->schema([
                TextEntry::make('pic')
                    ->label('PIC')
                    ->icon('heroicon-o-user')
                    ->visible(fn() => $kategori === 'event'),
                TextEntry::make('clash_count')
                    ->label('Jumlah Irisan Jadwal')
                    ->formatStateUsing(fn($state) => "{$state}x beririsan pada frekuensi ini")
                    ->color('danger'),
                TextEntry::make('peserta')
                    ->label('Peserta dengan Jadwal Beririsan')
                    ->icon('heroicon-o-users')
                    ->color('danger'),
            ]),
        ];
    }
}

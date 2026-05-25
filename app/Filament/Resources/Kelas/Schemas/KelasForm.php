<?php

namespace App\Filament\Resources\Kelas\Schemas;

use App\Models\Jenjang;
use App\Utils\Penjadwalan\GenerateStudyScheduleUtils;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class KelasForm
{
    public static function configureCreate(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('draft_manager')
                    ->view('filament.components.draft-manager')
                    ->columnSpanFull()
                    ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                    ->hiddenLabel(),
                Repeater::make('Kelas')
                    ->hiddenLabel()
                    ->itemLabel(function (array $state): string {
                        $namaKelas = '';
                        if (! empty($state['id_jenjang'])) {
                            $kelas = Jenjang::find($state['id_jenjang']);
                            $namaKelas = $kelas->jenjang ?? '';
                        }

                        return "{$namaKelas}";
                    })
                    // ->itemLabel(function (array $state): string {
                    //     return !empty($state['nama_kelas']) ? $state['nama_kelas'] : '';
                    // })
                    ->collapsible()
                    ->reorderable(false)
                    ->cloneable()
                    ->addActionLabel('Tambah kelas')
                    ->schema([
                        ...static::kelasFields(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function configureEdit(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data kelas')
                ->hiddenLabel()
                ->collapsible()
                ->schema([
                    ...static::kelasFields(),
                ])
                ->columnSpanFull(),
        ]);
    }

    private static function kelasFields(): array
    {
        return [
            Group::make()
                ->schema([
                    // TextInput::make('nama_kelas')
                    //     ->required()
                    //     ->live(true),
                    Select::make('id_jenjang')
                        ->label('Nama kelas')
                        ->required()
                        ->live(true)
                        ->relationship('jenjang', 'jenjang'),

                    TextInput::make(name: 'jumlah_peserta_didik')
                        ->label('Jumlah peserta didik')
                        ->numeric(),

                    TextInput::make('durasi_per_jp')
                        ->label('Durasi per JP (menit)')
                        ->live(debounce: 300)
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            // Trigger top-down recalculation
                            self::recalculateFromParent($get, $set);
                        })
                        ->numeric(),

                    TextInput::make('jumlah_jp_per_minggu')
                        ->label('Jumlah JP per minggu')
                        ->readOnly()
                        ->visible(false)
                        ->numeric(),

                    // TextInput::make('durasi_per_jp')
                    //     ->label('Durasi per JP (menit)')
                    //     ->numeric(),
                ])->columns(3),

            Repeater::make('jamPembelajaran')
                ->hiddenLabel()
                ->itemLabel(function (?array $state): string {
                    $namaHari = $state['nama_hari'] ?? '-';
                    $jamMulai = $state['jam_mulai_sekolah'] ?? '--:--';
                    $jamSelesai = $state['jam_selesai_sekolah'] ?? '--:--';
                    $jamMulaiEfektif = $state['jam_efektif_mulai_pembelajaran'] ?? '--:--';
                    $jamSelesaiEfektif = $state['jam_efektif_selesai_pembelajaran'] ?? '--:--';

                    return "{$namaHari} | Jam Sekolah: {$jamMulai} - {$jamSelesai} | Efektif: ({$jamMulaiEfektif} - {$jamSelesaiEfektif})";
                })
                ->reorderable(false)
                ->cloneable()
                ->live()
                ->addActionLabel('Tambah jam pembelajaran')
                ->collapsible()
                ->schema([
                    Hidden::make('id'),

                    Group::make()
                        ->schema([

                            TextInput::make('temp_total_jp')
                                ->label('Total JP untuk hari ini')
                                ->helperText('Dihitung otomatis: Total Durasi (Menit) - Durasi per JP')
                                ->disabled(),
                            TextInput::make('total_durasi')
                                ->visible(false)
                                ->numeric()
                                ->readOnly()
                                ->suffix('Menit')
                                ->helperText('Dihitung otomatis: Jam Selesai - Jam Mulai'),

                        ])->columns(3),
                    Select::make('nama_hari')
                        ->label('Nama hari')
                        ->live(debounce: 300)
                        ->required()
                        ->options([
                            'Senin' => 'Senin',
                            'Selasa' => 'Selasa',
                            'Rabu' => 'Rabu',
                            'Kamis' => 'Kamis',
                            'Jumat' => 'Jumat',
                        ]),
                    Group::make()
                        ->schema([
                            TimePicker::make('jam_mulai_sekolah')
                                ->seconds(false) // Optional: usually schools don't schedule by second
                                ->live(debounce: 300)
                                ->required(),

                            TimePicker::make('jam_selesai_sekolah')->seconds(false)
                                ->live(debounce: 300)
                                ->required(),
                        ])->columns(2),
                    Group::make()
                        ->schema([
                            TimePicker::make('jam_efektif_mulai_pembelajaran')
                                ->seconds(false)
                                ->required()
                                ->live(debounce: 300)
                                ->afterStateUpdated(function (Get $get, Set $set) {
                                    self::calcStats($get, $set);
                                }),
                            TimePicker::make('jam_efektif_selesai_pembelajaran')
                                ->seconds(false)
                                ->required()
                                ->live(debounce: 300)
                                ->afterStateUpdated(function (Get $get, Set $set) {
                                    self::calcStats($get, $set);
                                }),
                        ])->columns(2),
                    Repeater::make('jamIstirahat')
                        ->live(debounce: 300)
                        ->afterStateUpdated(fn(Get $get, Set $set) => self::calcStats($get, $set))
                        ->hiddenLabel()
                        ->reorderable(false)
                        ->addActionLabel('Tambah jam istirahat')
                        ->collapsible()
                        ->table([
                            TableColumn::make('Jam mulai istirahat'),
                            TableColumn::make('Jam selesai istirahat'),
                        ])
                        ->schema([
                            Hidden::make('id'),
                            TimePicker::make('jam_mulai')->seconds(false),
                            TimePicker::make('jam_selesai')->seconds(false),
                        ]),

                    Repeater::make('jamPelajaran')
                        ->label('Jam pelajaran untuk hari ini')
                        ->reorderable(true) // Allows you to drag and drop to reorder
                        ->deletable(true)   // Allows you to delete specific generated rows
                        ->addable(true)     // Allows you to add custom rows manually
                        ->collapsible()
                        ->addActionLabel('Tambah Jam pelajaran')
                        ->table([
                            TableColumn::make('Jam Mulai'),
                            TableColumn::make('Jam Selesai'),
                        ])
                        ->schema([
                            TimePicker::make('jam_mulai')
                                ->seconds(false)
                                ->required(), // Added required so you don't save empty times
                            TimePicker::make('jam_selesai')
                                ->seconds(false)
                                ->required(),
                        ]),
                ]),
        ];
    }

    public static function recalculateFromParent(Get $get, Set $set): void
    {
        $durasiPerJp = (float) floor($get('durasi_per_jp') ?? 0);
        $schedules = $get('jamPembelajaran') ?? [];

        $totalWeeklyJp = 0;

        foreach ($schedules as $uuid => $schedule) {
            // Grab the total duration we already calculated for this day
            $minutes = (float) ($schedule['total_durasi'] ?? 0);

            $dailyJp = 0;
            if ($durasiPerJp > 0 && $minutes > 0) {
                $dailyJp = (int) floor($minutes / $durasiPerJp);
            }

            // 1. Update the Daily JP in the UI for this specific row
            $set("jamPembelajaran.{$uuid}.temp_total_jp", $dailyJp);

            $totalWeeklyJp += $dailyJp;

            // --- NEW: RECALCULATE JAM PELAJARAN FOR ALL DAYS ---
            // Change these keys if you prefer to use 'jam_mulai_sekolah' instead
            $baseStart = $schedule['jam_efektif_mulai_pembelajaran'] ?? null;
            $baseEnd = $schedule['jam_efektif_selesai_pembelajaran'] ?? null;
            $breaks = $schedule['jamIstirahat'] ?? [];

            $generatedJp = GenerateStudyScheduleUtils::generateSchedulesList($baseStart, $baseEnd, $durasiPerJp, $breaks);
            $set("jamPembelajaran.{$uuid}.jamPelajaran", $generatedJp);
            // ----------------------------------------------------
        }

        // 2. Update the Weekly Total in the UI
        $set('jumlah_jp_per_minggu', $totalWeeklyJp);
    }

    // Add this function to your Resource class to keep the code clean
    public static function calcStats(Get $get, Set $set): void
    {
        $start = $get('jam_efektif_mulai_pembelajaran');
        $end = $get('jam_efektif_selesai_pembelajaran');

        $minutes = 0;

        if ($start && $end) {
            $s = Carbon::parse($start);
            $e = Carbon::parse($end);
            $minutes = $e->diffInMinutes($s, true);
        }

        $breaks = $get('jamIstirahat') ?? [];
        foreach ($breaks as $break) {
            if (! empty($break['jam_mulai']) && ! empty($break['jam_selesai'])) {
                $bStart = Carbon::parse($break['jam_mulai']);
                $bEnd = Carbon::parse($break['jam_selesai']);
                $minutes -= $bEnd->diffInMinutes($bStart, true);
            }
        }

        $set('total_durasi', max(0, $minutes));

        $durasiPerJp = (float) floor($get('../../durasi_per_jp'));

        if ($durasiPerJp > 0 && $minutes > 0) {
            $jp = $minutes / $durasiPerJp;
            $jp = (int) floor($jp);

            $set('temp_total_jp', $jp);
        } else {
            $set('temp_total_jp', 0);
        }

        $baseStart = $get('jam_efektif_mulai_pembelajaran');
        $baseEnd = $get('jam_efektif_selesai_pembelajaran');
        $breaks = $get('jamIstirahat') ?? [];

        $generatedJp = GenerateStudyScheduleUtils::generateSchedulesList($baseStart, $baseEnd, $durasiPerJp, $breaks);
        $set('jamPelajaran', $generatedJp);

        self::calcJpPerWeek($get, $set);
    }

    public static function calcJpPerWeek(Get $get, Set $set): void
    {

        $repeaterItems = $get('../../jamPembelajaran') ?? [];

        $totalWeeklyJp = 0;

        foreach ($repeaterItems as $item) {
            $dailyJp = (float) ($item['temp_total_jp'] ?? 0);
            $totalWeeklyJp += $dailyJp;
        }

        $totalWeeklyJp = (int) floor($totalWeeklyJp);

        $set('../../jumlah_jp_per_minggu', $totalWeeklyJp);
    }
}

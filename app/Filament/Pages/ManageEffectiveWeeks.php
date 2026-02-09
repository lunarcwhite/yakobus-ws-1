<?php

namespace App\Filament\Pages;

use App\Models\AktivitasOrganisasi;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnitEnum;

class ManageEffectiveWeeks extends Page implements HasForms, HasTable
{
    use HasPageShield;
    use InteractsWithForms;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Briefcase;

    protected static ?string $navigationLabel = 'Minggu Efektif Belajar';

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Minggu Efektif Belajar';

    protected string $view = 'filament.pages.manage-effective-weeks';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                PenjadwalanAktivitas::query()
                    ->where('nama', 'Pembelajaran Efektif')
                    ->latest('tanggal_mulai')
            )
            ->columns([
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal')
                    ->date('d F Y')
                    ->sortable(),
                TextColumn::make('nama')
                    ->label('Nama Aktivitas')
                    ->searchable(),
                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // Add filters here if needed (e.g. by Year)
            ])
            ->headerActions([
                Action::make('manage_weeks')
                    ->label('Atur Minggu Efektif')
                    ->icon('heroicon-o-plus-circle')
                    ->modalWidth('7xl')
                    ->modalHeading('Atur Minggu Efektif Belajar')
                    ->modalDescription('Pilih minggu-minggu yang akan dijadikan minggu efektif belajar.')
                    ->modalSubmitActionLabel('Simpan Jadwal')
                    ->schema([

                        Actions::make([
                            Action::make('save_top')
                                ->label('Simpan Jadwal')
                                ->icon('heroicon-m-check')
                                ->color('primary')
                                // Trik: Jadikan type='submit' agar tombol ini memicu 'submit' form utama modal
                                ->extraAttributes(['type' => 'submit']),
                        ])->alignRight(),
                        // 1. Year Selector with Arrows
                        Section::make()
                            ->schema([
                                TextInput::make('year')
                                    ->label('Tahun Pelajaran')
                                    ->default(now()->year)
                                    ->numeric()
                                    ->readOnly()
                                    ->extraInputAttributes(['class' => 'text-center font-bold text-lg'])
                                    // Arrow Back (Previous Year)
                                    ->prefixAction(
                                        Action::make('prev_year')
                                            ->icon('heroicon-m-chevron-left')
                                            ->action(function (Get $get, Set $set) {
                                                $newYear = intval($get('year')) - 1;
                                                $set('year', $newYear);
                                                // Clear all week checkboxes when year changes
                                                $this->clearWeekCheckboxes($set, $newYear);
                                            })
                                    )
                                    // Arrow Forward (Next Year)
                                    ->suffixAction(
                                        Action::make('next_year')
                                            ->icon('heroicon-m-chevron-right')
                                            ->action(function (Get $get, Set $set) {
                                                $newYear = intval($get('year')) + 1;
                                                $set('year', $newYear);
                                                // Clear all week checkboxes when year changes
                                                $this->clearWeekCheckboxes($set, $newYear);
                                            })

                                    )
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set) {

                                        $this->clearWeekCheckboxes($set, intval(value: $state));
                                    }),
                            ]),

                        // 2. Dynamic Grid of Months/Weeks
                        Grid::make(2)
                            ->schema(fn(Get $get) => $this->generateMonthSchemas((int) $get('year')))
                            ->key(fn(Get $get) => 'weeks_grid_' . ((int) $get('year') ?: now()->year)), // Unique key to help Livewire diffing
                    ])
                    ->action(function (array $data) {
                        $this->saveWeeks($data);
                    }),
            ]);
    }

    /**
     * Dynamically generate Sections for each Month containing CheckboxLists for Weeks.
     */
    protected function generateMonthSchemas(int $year): array
    {
        $schemas = [];

        if ($year < 1900) {
            $year = now()->year;
        }

        Carbon::setLocale('id');

        $user = Auth::user();
        $unitId = $user->id_organization ?? $user->id_organization;

        $existingDates = PenjadwalanAktivitas::query()
            ->where('nama', 'Pembelajaran Efektif')
            ->where('created_by', $unitId)
            ->whereYear('tanggal_mulai', $year)
            ->pluck('tanggal_mulai')
            ->map(fn($date) => substr((string) $date, 0, 10))
            ->toArray();

        $startDate = Carbon::createFromDate($year, 1, 1);
        if (! $startDate->isMonday()) {
            $startDate->next(Carbon::MONDAY);
        }

        $weeks = [];
        $defaultChecked = [];

        $currentDate = $startDate->copy();
        $weekCounter = 1;

        $indoMonths = [
            'January' => 'Januari',
            'February' => 'Februari',
            'March' => 'Maret',
            'April' => 'April',
            'May' => 'Mei',
            'June' => 'Juni',
            'July' => 'Juli',
            'August' => 'Agustus',
            'September' => 'September',
            'October' => 'Oktober',
            'November' => 'November',
            'December' => 'Desember',
        ];

        while ($currentDate->year == $year) {
            $weekStart = $currentDate->copy();
            $weekEnd = $currentDate->copy()->addDays(4);

            $monthLabel = $indoMonths[$weekStart->format('F')] . ' ' . $year;
            $value = $weekStart->format('Y-m-d') . '|' . $weekEnd->format('Y-m-d');

            $isWeekActive = false;
            $period = CarbonPeriod::create($weekStart, $weekEnd);
            foreach ($period as $date) {
                if (in_array($date->format('Y-m-d'), $existingDates)) {
                    $isWeekActive = true;
                    break;
                }
            }

            if ($isWeekActive) {
                $defaultChecked[$monthLabel][] = $value;
            }

            $startLabel = $weekStart->translatedFormat('d F');
            $endLabel = $weekEnd->translatedFormat('d F');

            $label = "Minggu {$weekCounter} — {$startLabel} - {$endLabel}";

            $weeks[$monthLabel][] = [
                'value' => $value,
                'label' => $label,
            ];

            $currentDate->addWeek();
            $weekCounter++;
        }

        foreach ($weeks as $monthName => $weekOptions) {
            $options = collect($weekOptions)->pluck('label', 'value')->toArray();
            $defaultsForThisMonth = $defaultChecked[$monthName] ?? [];
            $slug = Str::slug($monthName);

            $schemas[] = Section::make($monthName)
                ->compact()
                ->key("section-{$slug}-{$year}") // Include year in key
                ->schema([
                    CheckboxList::make('weeks_' . $slug)
                        ->label('')
                        ->hiddenLabel()
                        ->options($options)
                        ->default($defaultsForThisMonth)
                        ->columns(1)
                        ->bulkToggleable()
                        ->key("chk-{$slug}-{$year}"), // Include year in key
                ]);
        }

        if (empty($schemas)) {
            $schemas[] = Section::make('Info')
                ->schema([
                    \Filament\Forms\Components\Placeholder::make('empty')
                        ->content('Tidak ada minggu efektif yang ditemukan untuk tahun ini (cek tanggal Senin pertama).'),
                ]);
        }

        return $schemas;
    }

    protected function clearWeekCheckboxes(Set $set, int $year): void
    {
        Carbon::setLocale('id');

        $user = Auth::user();
        $unitId = $user->id_organization ?? $user->id_organization;

        // Get existing dates for this year
        $existingDates = PenjadwalanAktivitas::query()
            ->where('nama', 'Pembelajaran Efektif')
            ->where('created_by', $unitId)
            ->whereYear('tanggal_mulai', $year)
            ->pluck('tanggal_mulai')
            ->map(fn($date) => substr((string) $date, 0, 10))
            ->toArray();

        $startDate = Carbon::createFromDate($year, 1, 1);
        if (! $startDate->isMonday()) {
            $startDate->next(Carbon::MONDAY);
        }

        $indoMonths = [
            'January' => 'Januari',
            'February' => 'Februari',
            'March' => 'Maret',
            'April' => 'April',
            'May' => 'Mei',
            'June' => 'Juni',
            'July' => 'Juli',
            'August' => 'Agustus',
            'September' => 'September',
            'October' => 'Oktober',
            'November' => 'November',
            'December' => 'Desember',
        ];

        $currentDate = $startDate->copy();
        $monthWeeks = [];

        while ($currentDate->year == $year) {
            $weekStart = $currentDate->copy();
            $weekEnd = $currentDate->copy()->addDays(4);

            $monthLabel = $indoMonths[$weekStart->format('F')] . ' ' . $year;
            $value = $weekStart->format('Y-m-d') . '|' . $weekEnd->format('Y-m-d');

            // Check if this week is active in DB
            $isWeekActive = false;
            $period = CarbonPeriod::create($weekStart, $weekEnd);
            foreach ($period as $date) {
                if (in_array($date->format('Y-m-d'), $existingDates)) {
                    $isWeekActive = true;
                    break;
                }
            }

            if ($isWeekActive) {
                $monthWeeks[$monthLabel][] = $value;
            }

            $currentDate->addWeek();
        }

        // Set the state for each month's checkbox list
        foreach ($monthWeeks as $monthName => $weeks) {
            $slug = Str::slug($monthName);
            $set('weeks_' . $slug, $weeks);
        }

        // For months with no active weeks, explicitly set empty array
        $allMonths = [
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember'
        ];
        foreach ($allMonths as $month) {
            $monthLabel = $month . ' ' . $year;
            $slug = Str::slug($monthLabel);
            if (! isset($monthWeeks[$monthLabel])) {
                $set('weeks_' . $slug, []);
            }
        }
    }

    public function saveWeeks(array $data): void
    {
        $user = Auth::user();
        $year = intval($data['year']);

        // 1. Identify SELECTED ranges
        $selectedRanges = [];
        foreach ($data as $key => $values) {
            if (Str::startsWith($key, 'weeks_') && is_array($values)) {
                $selectedRanges = array_merge($selectedRanges, $values);
            }
        }

        // 2. Identify ALL POSSIBLE ranges for this year (Universe of weeks)
        // We need this to know what was "Unchecked"
        $allYearWeeks = [];
        $startDate = Carbon::createFromDate($year, 1, 1);
        if (! $startDate->isMonday()) {
            $startDate->next(Carbon::MONDAY);
        }
        $currentDate = $startDate->copy();
        while ($currentDate->year == $year) {
            $weekStart = $currentDate->copy();
            $weekEnd = $currentDate->copy()->addDays(4);
            $val = $weekStart->format('Y-m-d') . '|' . $weekEnd->format('Y-m-d');
            $allYearWeeks[] = $val;
            $currentDate->addWeek();
        }

        DB::beginTransaction();

        try {
            $createdCount = 0;
            $deletedCount = 0;

            // 3. Iterate over the UNIVERSE of weeks
            foreach ($allYearWeeks as $weekRange) {
                [$startStr, $endStr] = explode('|', $weekRange);
                $period = CarbonPeriod::create($startStr, $endStr);

                // Is this week in the selected list?
                if (in_array($weekRange, $selectedRanges)) {
                    // --- CASE: CHECKED (Create/Ensure Exists) ---
                    foreach ($period as $date) {
                        $exists = PenjadwalanAktivitas::where('nama', 'Pembelajaran Efektif')
                            ->where('tanggal_mulai', $date->format('Y-m-d'))
                            ->where('created_by', $user->id_organization ?? $user->id_organization)
                            ->exists();

                        if ($exists) {
                            continue;
                        }

                        $aktivitas = PenjadwalanAktivitas::create([
                            'nama' => 'Pembelajaran Efektif',
                            'kategori' => 'cat-1',
                            'tanggal_mulai' => $date->format('Y-m-d'),
                            'tanggal_selesai' => $date->format('Y-m-d'),
                            'jam_mulai' => '07:00:00',
                            'jam_selesai' => '14:00:00',
                            'created_by' => $user->id_organization ?? $user->id_organization ?? null,
                        ]);

                        PenjadwalanAktivitasApproval::create([
                            'activity_id' => $aktivitas->id,
                            'unit_id' => $user->id_organization ?? $user->id_organization ?? null,
                            'status' => 'approved',
                        ]);

                        PenjadwalanAktivitasUnit::create([
                            'activity_id' => $aktivitas->id,
                            'unit_id' => $user->id_organization ?? $user->id_organization ?? null,
                        ]);

                        AktivitasOrganisasi::create([
                            'id_aktivitas' => $aktivitas->id,
                            'id_organization' => $user->id_organization ?? $user->id_organization ?? null,
                        ]);

                        $createdCount++;
                    }
                } else {
                    // --- CASE: UNCHECKED (Delete if Exists) ---
                    foreach ($period as $date) {
                        // Find and delete the activity for this specific date and user
                        $deleted = PenjadwalanAktivitas::where('nama', 'Pembelajaran Efektif')
                            ->where('tanggal_mulai', $date->format('Y-m-d'))
                            ->where('created_by', $user->id_organization ?? $user->id_organization)
                            ->delete();

                        // Note: Pivot tables usually rely on foreign key cascade delete.
                        // If you don't have cascade delete set up in migrations, you might need to manually delete relations here first.

                        if ($deleted) {
                            $deletedCount++;
                        }
                    }
                }
            }

            DB::commit();

            $message = [];
            if ($createdCount > 0) {
                $message[] = "Dibuat: {$createdCount} hari.";
            }
            if ($deletedCount > 0) {
                $message[] = "Dihapus: {$deletedCount} hari.";
            }
            $body = empty($message) ? 'Tidak ada perubahan.' : implode(' ', $message);

            Notification::make()
                ->title('Berhasil!')
                ->body($body)
                ->success()
                ->send();
        } catch (\Exception $e) {
            DB::rollBack();
            Notification::make()
                ->title('Terjadi Kesalahan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}

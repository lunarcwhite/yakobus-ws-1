<?php

namespace App\Filament\Pages;

use App\Models\AktivitasOrganisasi;
use App\Models\Kelas;
use App\Models\PenjadwalanAktivitasApproval;
use App\Models\PenjadwalanAktivitasUnit;
use App\Models\PenjadwalanEfektif;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnitEnum;
use Filament\Actions\DeleteAction;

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
        $user = Auth::user();
        return $table
            ->query(
                PenjadwalanEfektif::query()
                    ->where('id_unit', $user->id_organization)
                    ->with('kelas')
                // ->whereHas('kelas', function (Builder $query) {
                //     $user = Auth::user();
                //     $query->where('id_organization', $user->id_organization ?? $user->id_organization);
                // })

            )
            ->groups([
                Group::make('kelas.nama_kelas')
                    ->label('Kelas')
                    ->collapsible(),
            ])
            ->defaultGroup('kelas.nama_kelas')
            ->columns([
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal')
                    ->date('d F Y')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nama')
                    ->label('Nama Aktivitas')
                    ->searchable(),
                // Since we are grouping by class, this column is technically redundant,
                // but you can keep it if you want.
                TextColumn::make('kelas.nama_kelas')
                    ->label('Kelas')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('id_kelas')
                    ->label('Filter Kelas')
                    ->relationship('kelas', 'nama_kelas', function ($query) {

                        $user = Auth::user();
                        $orgId = $user->id_organization ?? $user->id_organization;

                        return $query->where('id_organization', $orgId);
                    }),
            ])
            ->defaultPaginationPageOption(25)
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
                                Select::make('id_kelas')
                                    ->label('Pilih Kelas')
                                    ->options(function () {
                                        $user = Auth::user();
                                        $orgId = $user->id_organization ?? $user->id_organization;

                                        return Kelas::where('id_organization', $orgId)
                                            ->pluck('nama_kelas', 'id');
                                    })
                                    ->searchable()
                                    ->multiple()
                                    ->preload()
                                    // ->required()
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set, Get $get) {

                                        $this->refreshCheckboxes($set, (int) $get('year'), $state);
                                    }),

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
                                                $this->refreshCheckboxes($set, $newYear, $get('id_kelas'));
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
                                                $this->refreshCheckboxes($set, $newYear, $get('id_kelas'));
                                            })

                                    )
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set) {

                                        $this->clearWeekCheckboxes($set, intval(value: $state));
                                    }),
                            ]),

                        // 2. Dynamic Grid of Months/Weeks
                        Grid::make(2)
                            ->schema(fn(Get $get) => $this->generateMonthSchemas((int) $get('year'), $get('id_kelas')))
                            // Key helps re-render if year changes. We don't key by class ID anymore to avoid heavy dom thrashing on multiselect
                            ->key(fn(Get $get) => 'weeks_grid_' . ((int) $get('year') ?: now()->year)),
                    ])
                    ->action(function (array $data) {
                        $this->saveWeeks($data);
                    }),
                CreateAction::make('tambah_penjadwalan')
                    ->model(PenjadwalanEfektif::class)
                    ->label('Tambah Penjadwalan')
                    ->icon('heroicon-o-plus')
                    ->schema([
                        Section::make()->schema([
                            Select::make('id_kelas')
                                ->relationship(
                                    'kelas',
                                    'nama_kelas',
                                    fn(Builder $query) => $query->where(
                                        'id_organization',
                                        Auth::user()->id_organization
                                    )
                                )
                                ->label('Kelas')
                                ->searchable()
                                // ->required()
                                ->preload(),

                            TextInput::make('nama')
                                ->default('Pembelajaran Efektif')
                                ->label('Nama Penjadwalan')
                                ->required()
                                ->maxLength(255),

                            Select::make('kategori')
                                ->relationship('kategoriPenjadwalan', 'name')
                                ->label('Kategori')
                                ->default(0)
                                ->searchable()
                                ->preload()
                                ->required(),

                            DatePicker::make('tanggal_mulai')
                                ->label('Tanggal Mulai')
                                ->required(),
                            DatePicker::make('tanggal_selesai')
                                ->label('Tanggal Selesai')

                                ->afterOrEqual('tanggal_mulai')
                                ->required(),
                        ])
                            ->compact()
                            ->columns(2)
                            ->columnSpanFull(),

                    ])
                    ->action(function (array $data) {
                        $user = Auth::user();

                        $data['created_by'] = $user->id_organization;
                        $data['id_unit'] = $user->id_organization;

                        PenjadwalanEfektif::create($data);
                    })
                    ->successNotificationTitle('Jadwal efektif berhasil ditambahkan!'),

            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }

    /**
     * Dynamically generate Sections for each Month containing CheckboxLists for Weeks.
     */
    protected function generateMonthSchemas(int $year, $classIds): array
    {
        $schemas = [];

        if ($year < 1900) {
            $year = now()->year;
        }

        $singleClassId = (is_array($classIds) && count($classIds) === 1) ? $classIds[0] : null;

        $existingDates = [];
        if ($singleClassId) {
            $existingDates = PenjadwalanEfektif::query()
                ->where('nama', 'Pembelajaran Efektif')
                ->where('id_kelas', $singleClassId)
                ->whereYear('tanggal_mulai', $year)
                ->pluck('tanggal_mulai')
                ->map(fn($date) => substr((string) $date, 0, 10))
                ->toArray();
        }

        Carbon::setLocale('id');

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

            if ($singleClassId) {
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
            $defaults = $defaultChecked[$monthName] ?? [];
            $slug = Str::slug($monthName);

            $schemas[] = Section::make($monthName)
                ->compact()
                ->key("section-{$slug}-{$year}")
                ->schema([
                    CheckboxList::make('weeks_' . $slug)
                        ->label('')
                        ->hiddenLabel()
                        ->options($options)
                        ->default($defaults)
                        ->columns(1)
                        ->bulkToggleable()
                        ->key("chk-{$slug}-{$year}"),
                ]);
        }

        if (empty($schemas)) {
            $schemas[] = Section::make('Info')
                ->schema([
                    TextEntry::make('empty')
                        ->state('Tidak ada minggu efektif yang ditemukan untuk tahun ini (cek tanggal Senin pertama).'),
                ]);
        }

        return $schemas;
    }

    protected function refreshCheckboxes(Set $set, int $year, $classIds): void
    {
        // 1. If 0 classes selected: Clear everything.
        // 2. If 1 class selected: Load its schedule from DB.
        // 3. If >1 classes selected: DO NOTHING.
        //    (This allows user to select Class A [loads schedule], then select Class B [keeps A's schedule visible], then Save [applies to both])

        if (empty($classIds)) {
            // Clear all
            $indoMonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            foreach ($indoMonths as $month) {
                $slug = Str::slug($month . ' ' . $year);
                $set('weeks_' . $slug, []);
            }

            return;
        }

        // If multiple, preserve current state (don't overwrite from DB)
        if (count($classIds) > 1) {
            return;
        }

        // Exact 1 class selected: Load from DB
        $classId = $classIds[0];

        Carbon::setLocale('id');

        $existingDates = PenjadwalanEfektif::query()
            ->where('nama', 'Pembelajaran Efektif')
            ->where('id_kelas', $classId)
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

            // Check if active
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

        // Apply state
        foreach ($monthWeeks as $monthName => $weeks) {
            $slug = Str::slug($monthName);
            $set('weeks_' . $slug, $weeks);
        }

        // Clear empty months
        $allMonths = array_values($indoMonths);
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
        $classIds = $data['id_kelas'] ?? [];

        // if (empty($classIds)) {
        //     Notification::make()->title('Error')->body('Pilih minimal satu kelas.')->danger()->send();

        //     return;
        // }

        // 1. Identify SELECTED ranges
        $selectedRanges = [];
        foreach ($data as $key => $values) {
            if (Str::startsWith($key, 'weeks_') && is_array($values)) {
                $selectedRanges = array_merge($selectedRanges, $values);
            }
        }

        // 2. Identify ALL POSSIBLE ranges for this year (Universe of weeks)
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

            // Iterate over the weeks of class
            if (!empty($classIds)) {
                foreach ($classIds as $classId) {
                    foreach ($allYearWeeks as $weekRange) {
                        [$startStr, $endStr] = explode('|', $weekRange);
                        $period = CarbonPeriod::create($startStr, $endStr);

                        // Is this week in the selected list?
                        if (in_array($weekRange, $selectedRanges)) {
                            // --- CASE: CHECKED (Create/Ensure Exists) ---
                            foreach ($period as $date) {
                                $dateStr = $date->format('Y-m-d');

                                $exists = PenjadwalanEfektif::where('nama', 'Pembelajaran Efektif')
                                    ->where('id_kelas', $classId)
                                    ->where('tanggal_mulai', $dateStr)
                                    ->exists();

                                if ($exists) {
                                    continue;
                                }

                                $aktivitas = PenjadwalanEfektif::create([
                                    'id_unit' => $user->id_organization,
                                    'id_kelas' => $classId,
                                    'nama' => 'Pembelajaran Efektif',
                                    'kategori' => 'cat-1',
                                    'tanggal_mulai' => $dateStr,
                                    'tanggal_selesai' => $dateStr,
                                    'created_by' => $user->id_organization ?? $user->id_organization ?? null,
                                ]);

                                // PenjadwalanAktivitasApproval::create([
                                //     'activity_id' => $aktivitas->id,
                                //     'unit_id' => $user->id_organization ?? $user->id_organization ?? null,
                                //     'status' => 'approved',
                                // ]);

                                // PenjadwalanAktivitasUnit::create([
                                //     'activity_id' => $aktivitas->id,
                                //     'unit_id' => $user->id_organization ?? $user->id_organization ?? null,
                                // ]);

                                // AktivitasOrganisasi::create([
                                //     'id_aktivitas' => $aktivitas->id,
                                //     'id_organization' => $user->id_organization ?? $user->id_organization ?? null,
                                // ]);

                                $createdCount++;
                            }
                        } else {
                            // --- CASE: UNCHECKED (Delete if Exists) ---
                            foreach ($period as $date) {
                                $deleted = PenjadwalanEfektif::where('nama', 'Pembelajaran Efektif')
                                    ->where('id_kelas', $classId)
                                    ->where('tanggal_mulai', $date->format('Y-m-d'))
                                    ->delete();

                                if ($deleted) {
                                    $deletedCount++;
                                }
                            }
                        }
                    }
                }
            } else {
                foreach ($allYearWeeks as $weekRange) {
                    [$startStr, $endStr] = explode('|', $weekRange);
                    $period = CarbonPeriod::create($startStr, $endStr);

                    // Is this week in the selected list?
                    if (in_array($weekRange, $selectedRanges)) {
                        // --- CASE: CHECKED (Create/Ensure Exists) ---
                        foreach ($period as $date) {
                            $dateStr = $date->format('Y-m-d');

                            $exists = PenjadwalanEfektif::where('nama', 'Pembelajaran Efektif')
                                ->where('id_unit', $user->id_organization ?? $user->id_organization ?? null)
                                ->where('tanggal_mulai', $dateStr)
                                ->exists();

                            if ($exists) {
                                continue;
                            }

                            $aktivitas = PenjadwalanEfektif::create([
                                'id_unit' => $user->id_organization,
                                'id_kelas' => null,
                                'nama' => 'Pembelajaran Efektif',
                                'kategori' => 'cat-1',
                                'tanggal_mulai' => $dateStr,
                                'tanggal_selesai' => $dateStr,
                                'created_by' => $user->id_organization ?? $user->id_organization ?? null,
                            ]);

                            // PenjadwalanAktivitasApproval::create([
                            //     'activity_id' => $aktivitas->id,
                            //     'unit_id' => $user->id_organization ?? $user->id_organization ?? null,
                            //     'status' => 'approved',
                            // ]);

                            // PenjadwalanAktivitasUnit::create([
                            //     'activity_id' => $aktivitas->id,
                            //     'unit_id' => $user->id_organization ?? $user->id_organization ?? null,
                            // ]);

                            // AktivitasOrganisasi::create([
                            //     'id_aktivitas' => $aktivitas->id,
                            //     'id_organization' => $user->id_organization ?? $user->id_organization ?? null,
                            // ]);

                            $createdCount++;
                        }
                    } else {
                        // --- CASE: UNCHECKED (Delete if Exists) ---
                        foreach ($period as $date) {
                            $deleted = PenjadwalanEfektif::where('nama', 'Pembelajaran Efektif')
                                ->where('id_unit', $user->id_organization ?? null)
                                ->where('tanggal_mulai', $date->format('Y-m-d'))
                                ->delete();

                            if ($deleted) {
                                $deletedCount++;
                            }
                        }
                    }
                }
            }

            DB::commit();

            Notification::make()
                ->title('Berhasil')
                ->body($createdCount . ' Jadwal disimpan untuk ' . count($classIds) . ' kelas.')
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

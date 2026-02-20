<?php

namespace App\Filament\Pages;

use App\Models\PenjadwalanEfektif;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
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

class ManageEffectiveWeeks extends Page implements HasActions, HasForms, HasTable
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
                    ->where('id_unit', $user->id_organization)->latest('tanggal_mulai')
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
            ->recordActions([
                DeleteAction::make(),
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
                CreateAction::make('tambah_penjadwalan')
                    ->model(PenjadwalanEfektif::class)
                    ->label('Tambah Tanggal Minggu Efektif Belajar')
                    ->icon('heroicon-o-plus')
                    ->schema([
                        Section::make()
                            ->label('Tambah Tanggal Minggu Efektif Belajar')
                            ->schema([

                                // Select::make('id_unit')
                                //     ->relationship('organization', 'nama_organization')
                                //     ->label('Unit / Organization')
                                //     ->searchable()
                                //     ->preload()
                                //     ->required(),

                                // TextInput::make('nama')
                                //     ->default('Pembelajaran Efektif')
                                //     ->label('Nama Penjadwalan')
                                //     ->required()
                                //     ->maxLength(255),

                                // Select::make('kategori')
                                //     ->relationship('kategoriPenjadwalan', 'name')
                                //     ->label('Kategori')
                                //     ->default(0)
                                //     ->searchable()
                                //     ->preload()
                                //     ->required(),

                                DatePicker::make('tanggal_mulai')
                                    ->label('Tanggal')
                                    ->required(),
                                // DatePicker::make('tanggal_selesai')
                                //     ->label('Tanggal Selesai')
                                //     ->afterOrEqual('tanggal_mulai')
                                //     ->required(),
                            ])
                            ->compact()
                            ->columns(2)
                            ->columnSpanFull(),

                    ])
                    ->action(function (array $data) {
                        $user = Auth::user();

                        // 1. Tambahkan data sistem
                        $data['id_unit'] = $user->id_organization;
                        $data['created_by'] = $user->id;
                        $data['nama'] = 'Pembelajaran Efektif';
                        $data['kategori'] = 'cat-1';

                        // Pastikan tanggal_selesai diisi jika perlu disamakan
                        if (!isset($data['tanggal_selesai'])) {
                            $data['tanggal_selesai'] = $data['tanggal_mulai'];
                        }

                        // 2. Definisikan Key untuk Pencarian (Attributes)
                        // UPDATE: UpdateOrCreate membutuhkan key unik untuk mencari data.
                        // Apakah hanya 'tanggal_mulai'? Atau kombinasi dengan 'id_unit'?
                        $attributes = [
                            'tanggal_mulai' => $data['tanggal_mulai'],
                            'id_unit'       => $data['id_unit'], // Tambahkan ini agar tidak update jadwal unit lain di tanggal yg sama
                            'nama'          => $data['nama'],    // Opsional, tergantung bisnis proses
                        ];

                        // 3. Eksekusi
                        PenjadwalanEfektif::updateOrCreate(
                            $attributes,
                            $data
                        );
                    })
                    ->successNotificationTitle('Jadwal efektif berhasil ditambahkan!'),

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

        $existingDates = PenjadwalanEfektif::query()
            ->where('nama', 'Pembelajaran Efektif')
            ->where('id_unit', $unitId)
            ->whereYear('tanggal_mulai', $year)
            ->pluck('tanggal_mulai')
            ->map(fn($date) => is_string($date) ? substr($date, 0, 10) : $date->format('Y-m-d'))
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
        $existingDates = PenjadwalanEfektif::query()
            ->where('nama', 'Pembelajaran Efektif')
            ->where('id_unit', $unitId)
            ->whereYear('tanggal_mulai', $year)
            ->pluck('tanggal_mulai')
            ->map(fn($date) => is_string($date) ? substr($date, 0, 10) : $date->format('Y-m-d'))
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
            'Desember',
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
        $unitId = $user->id_organization ?? null;
        $year = intval($data['year']);

        $selectedRanges = [];
        foreach ($data as $key => $values) {
            if (Str::startsWith($key, 'weeks_') && is_array($values)) {
                $selectedRanges = array_merge($selectedRanges, $values);
            }
        }

        DB::beginTransaction();
        try {
            $createdCount = 0;
            $deletedCount = 0;

            $startDate = Carbon::createFromDate($year, 1, 1);
            if (! $startDate->isMonday()) {
                $startDate->next(Carbon::MONDAY);
            }
            $currentDate = $startDate->copy();

            while ($currentDate->year == $year) {
                $weekStart = $currentDate->copy();
                $weekEnd = $currentDate->copy()->addDays(4);
                $weekRange = $weekStart->format('Y-m-d') . '|' . $weekEnd->format('Y-m-d');
                $period = CarbonPeriod::create($weekStart, $weekEnd);

                if (in_array($weekRange, $selectedRanges)) {
                    // Create if not exists
                    foreach ($period as $date) {
                        $formattedDate = $date->format('Y-m-d');
                        $exists = PenjadwalanEfektif::where('id_unit', $unitId)
                            ->where('tanggal_mulai', $formattedDate)
                            ->exists();

                        if (! $exists) {
                            PenjadwalanEfektif::create([
                                'id_unit' => $unitId,
                                'nama' => 'Pembelajaran Efektif',
                                'kategori' => 'cat-1',
                                'tanggal_mulai' => $formattedDate,
                                'tanggal_selesai' => $formattedDate,
                                'created_by' => $user->id,
                            ]);
                            $createdCount++;
                        }
                    }
                } else {
                    // Delete if exists (Unchecked)
                    $deleted = PenjadwalanEfektif::where('id_unit', $unitId)
                        ->whereBetween('tanggal_mulai', [$weekStart->format('Y-m-d'), $weekEnd->format('Y-m-d')])
                        ->where('nama', 'Pembelajaran Efektif')
                        ->delete();

                    if ($deleted) {
                        $deletedCount += $deleted;
                    }
                }
                $currentDate->addWeek();
            }

            DB::commit();

            Notification::make()
                ->title('Berhasil!')
                ->body("Dibuat: {$createdCount} hari. Dihapus: {$deletedCount} hari.")
                ->success()
                ->send();
        } catch (\Exception $e) {
            DB::rollBack();
            Notification::make()->title('Kesalahan')->body($e->getMessage())->danger()->send();
        }
    }
}

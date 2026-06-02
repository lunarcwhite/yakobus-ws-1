<?php

namespace App\Filament\Pages\Ekskur;

use App\Models\Ekstrakurikuler;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Http;
use UnitEnum;

class LaporanKehadiranPelatihEkskur extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Pengajuan Laporan Honor';

    protected static ?string $navigationLabel = 'Laporan Honor Ekstrakurikuler';

    protected static ?string $title = 'Laporan Kehadiran Pelatih Ekstrakurikuler';

    protected string $view = 'filament.pages.ekskur.laporan-kehadiran-pelatih-ekskur';

    // Filter state
    public ?string $academic_year_id = null;
    public int $bulan;
    public int $tahun;

    // Data hasil fetch
    public array $laporanData = [];
    public ?array $summary = null;
    public bool $isLoading = false;
    public bool $hasFetched = false;

    // Cache ekskur lokal (ekskur_api_id => Ekstrakurikuler)
    public array $ekskurCache = [];

    public function mount(): void
    {
        $this->bulan = (int) now()->month;
        $this->tahun = (int) now()->year;

        $this->form->fill([
            'academic_year_id' => $this->academic_year_id,
            'bulan' => $this->bulan,
            'tahun' => $this->tahun,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Select::make('academic_year_id')
                            ->label('Tahun Ajaran')
                            ->options($this->getAcademicYearOptions())
                            ->searchable()
                            ->placeholder('Pilih Tahun Ajaran'),

                        Select::make('bulan')
                            ->label('Bulan')
                            ->options([
                                1 => 'Januari',
                                2 => 'Februari',
                                3 => 'Maret',
                                4 => 'April',
                                5 => 'Mei',
                                6 => 'Juni',
                                7 => 'Juli',
                                8 => 'Agustus',
                                9 => 'September',
                                10 => 'Oktober',
                                11 => 'November',
                                12 => 'Desember',
                            ])
                            ->default($this->bulan)
                            ->required(),

                        Select::make('tahun')
                            ->label('Tahun')
                            ->options($this->getTahunOptions())
                            ->default($this->tahun)
                            ->required(),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }

    public function fetchLaporan(): void
    {
        $data = $this->form->getState();

        $this->academic_year_id = $data['academic_year_id'] ?? null;
        $this->bulan = (int) ($data['bulan'] ?? now()->month);
        $this->tahun = (int) ($data['tahun'] ?? now()->year);

        $apiUrl = rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-pelatih';

        try {
            $response = Http::timeout(30)
                ->withHeaders(['Accept' => 'application/json'])
                ->get($apiUrl, array_filter([
                    'academic_year_id' => $this->academic_year_id,
                    'bulan' => $this->bulan,
                    'tahun' => $this->tahun,
                ]));

            if (!$response->successful()) {
                Notification::make()
                    ->title('Gagal mengambil data')
                    ->body('API mengembalikan status: ' . $response->status())
                    ->danger()
                    ->send();

                $this->laporanData = [];
                $this->summary = null;
                $this->hasFetched = true;

                return;
            }

            $json = $response->json();

            $this->laporanData = $json['data'] ?? [];
            $this->summary = $json['summary'] ?? null;
            $this->hasFetched = true;

            // Pre-load ekskur lokal berdasarkan ekskur_id dari API
            $ekskurApiIds = collect($this->laporanData)
                ->pluck('ekskul_id')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            $this->ekskurCache = Ekstrakurikuler::whereIn('ekskur_api_id', $ekskurApiIds)
                ->get()
                ->keyBy('ekskur_api_id')
                ->toArray();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Error')
                ->body($e->getMessage())
                ->danger()
                ->send();

            $this->laporanData = [];
            $this->summary = null;
            $this->hasFetched = true;
        }
    }

    /**
     * Ambil data ekskur lokal berdasarkan ekskur_api_id
     */
    public function getEkskurLokal(string $ekskurApiId): ?array
    {
        return $this->ekskurCache[$ekskurApiId] ?? null;
    }

    /**
     * Hitung total fee untuk satu baris laporan
     */
    public function hitungTotalFee(array $row): ?float
    {
        $ekskur = $this->getEkskurLokal($row['ekskul_id'] ?? '');

        if (!$ekskur || !isset($ekskur['fee_pertemuan'])) {
            return null;
        }

        return (float) $ekskur['fee_pertemuan'] * (int) ($row['total_pertemuan'] ?? 0);
    }

    /**
     * Ambil opsi tahun ajaran dari API ekskur
     */
    protected function getAcademicYearOptions(): array
    {
        try {
            $apiUrl = rtrim(config('app.ws2_url'), '/') . '/academic-years';
            $response = Http::timeout(10)
                ->withHeaders(['Accept' => 'application/json'])
                ->get($apiUrl);

            if ($response->successful()) {
                $data = $response->json('data') ?? [];

                return collect($data)
                    ->mapWithKeys(fn($item) => [$item['id'] => $item['tahun_pelajaran'] ?? $item['name'] ?? $item['id']])
                    ->toArray();
            }
        } catch (\Exception) {
            // fallback ke array kosong
        }

        return [];
    }

    protected function getTahunOptions(): array
    {
        $currentYear = (int) now()->year;
        $options = [];

        for ($y = $currentYear - 2; $y <= $currentYear + 1; $y++) {
            $options[$y] = (string) $y;
        }

        return $options;
    }

    /**
     * Nama bulan dari angka
     */
    public function getNamaBulan(int $bulan): string
    {
        $bulanMap = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $bulanMap[$bulan] ?? '-';
    }
}

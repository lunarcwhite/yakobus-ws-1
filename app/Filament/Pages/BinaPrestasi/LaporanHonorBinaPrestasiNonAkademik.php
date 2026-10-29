<?php

namespace App\Filament\Pages\BinaPrestasi;

use App\Enums\Bulan;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Services\BinaPrestasi\BinaPrestasiNonAkademikHonorImporter;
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

class LaporanHonorBinaPrestasiNonAkademik extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AcademicCap;
    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';
    protected static ?string $navigationLabel = 'Laporan Honor Bina Prestasi Non-Akademik';
    protected static ?string $title = 'Laporan Honor Bina Prestasi Non-Akademik';
    protected string $view = 'filament.pages.bina-prestasi.laporan-honor-bina-prestasi-non-akademik';

    public ?string $academic_year_id = null;
    public ?string $bulan = null;
    public ?string $tahun = null;
    public ?string $unit_id = null;
    public ?string $pelatih_id = null;
    public array $laporanData = [];
    public ?array $summary = null;
    public bool $hasFetched = false;

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ...parent::getHeaderActions(),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN', 'PLH', 'YAYASAN', 'PENGURUS_YAYASAN']) ?? false;
    }

    public function mount(): void
    {
        $activeDate = Bulan::getActiveDateFor(now());
        $this->bulan = (string) $activeDate->month;
        $this->tahun = (string) $activeDate->year;
        $this->form->fill([
            'bulan' => $this->bulan,
            'tahun' => $this->tahun,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Filter Laporan')->schema([
                Select::make('academic_year_id')->label('Tahun Ajaran')->options($this->getAcademicYearOptions())->searchable(),
                Select::make('bulan')->label('Bulan')->options(Bulan::getOptions())->required(),
                Select::make('tahun')->label('Tahun')->options($this->getTahunOptions())->required(),
                Select::make('unit_id')->label('Unit')->options($this->getUnitOptions())->searchable()->reactive()
                    ->afterStateUpdated(fn(callable $set) => $set('pelatih_id', null)),
                Select::make('pelatih_id')->label('Pelatih')->options(fn(callable $get) => $this->getPelatihOptions($get('unit_id')))->searchable(),
            ])->columns(5),
        ]);
    }

    public function fetchLaporan(): void
    {
        $data = $this->form->getState();
        $this->academic_year_id = $data['academic_year_id'] ?? null;
        $this->bulan = (string) ($data['bulan'] ?? now()->month);
        $this->tahun = (string) ($data['tahun'] ?? now()->year);
        $this->unit_id = $data['unit_id'] ?? null;
        $this->pelatih_id = $data['pelatih_id'] ?? null;

        try {
            $response = Http::timeout(30)->withHeaders([
                'Accept' => 'application/json',
                'X-API-Key' => config('app.ws2_api_key'),
            ])->get(rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-pelatih-bpn', array_filter([
                'academic_year_id' => $this->academic_year_id,
                'bulan' => $this->bulan,
                'tahun' => $this->tahun,
                'unit_id' => $this->unit_id,
                'pelatih_id' => $this->pelatih_id,
            ]));

            if (! $response->successful()) {
                throw new \RuntimeException('API mengembalikan status: ' . $response->status());
            }

            $this->laporanData = $response->json('data') ?? [];
            $this->summary = [
                'total_pelatih' => collect($this->laporanData)->pluck('pelatih_id')->filter()->unique()->count(),
                'total_baris' => count($this->laporanData),
                'total_pertemuan' => (int) collect($this->laporanData)->sum('total_pertemuan'),
            ];
            $this->hasFetched = true;
        } catch (\Throwable $e) {
            $this->laporanData = [];
            $this->summary = null;
            $this->hasFetched = true;
            Notification::make()->title('Gagal mengambil laporan')->body($e->getMessage())->danger()->send();
        }
    }

    public function syncKeKeuangan(): void
    {
        if (empty($this->laporanData)) {
            Notification::make()->title('Tidak ada data')->body('Tampilkan laporan terlebih dahulu.')->warning()->send();
            return;
        }

        try {
            $count = BinaPrestasiNonAkademikHonorImporter::import();
            Notification::make()->title('Berhasil disinkronisasi')->body("{$count} pertemuan masuk ke approval Finance.")->success()->send();
            $this->fetchLaporan();
        } catch (\Throwable $e) {
            Notification::make()->title('Sync gagal')->body($e->getMessage())->danger()->send();
        }
    }

    public function getFee(array $row): ?float
    {
        $unitId = is_array($row['unit'] ?? null) ? ($row['unit']['id'] ?? null) : ($row['unit_id'] ?? null);
        if (! $unitId) {
            $unitId = collect($this->getUnitOptions())->search($row['unit'] ?? null, true);
        }

        $bpnId = $row['bpn_id'] ?? $row['bp_id'] ?? null;

        return MasterFeeBinaPrestasiNonAkademik::query()->where('bpn_id', $bpnId)
            ->where('unit_id', $unitId)->where('is_active', true)->value('fee_pertemuan');
    }

    protected function getAcademicYearOptions(): array
    {
        return $this->getApiOptions('/academic-years', 'id', ['tahun_pelajaran', 'name']);
    }

    protected function getUnitOptions(): array
    {
        return $this->getApiOptions('/ws1/units', 'id', ['name', 'code']);
    }

    protected function getPelatihOptions(?string $unitId): array
    {
        return $this->getApiOptions('/ws1/pelatih', 'id', ['name'], $unitId ? ['unit_id' => $unitId] : []);
    }

    protected function getTahunOptions(): array
    {
        $year = (int) now()->year;
        return collect(range($year - 2, $year + 1))->mapWithKeys(fn($item) => [$item => (string) $item])->all();
    }

    private function getApiOptions(string $path, string $key, array $labels, array $params = []): array
    {
        try {
            $response = Http::timeout(10)->withHeaders(['Accept' => 'application/json', 'X-API-Key' => config('app.ws2_api_key')])->get(rtrim(config('app.ws2_url'), '/') . $path, $params);
            if (! $response->successful()) {
                return [];
            }
            return collect($response->json('data') ?? [])->mapWithKeys(function ($item) use ($key, $labels) {
                $label = collect($labels)->map(fn($field) => data_get($item, $field))->filter()->first();
                return [$item[$key] ?? null => $label ?? $item[$key] ?? null];
            })->filter(fn($label, $key) => $key !== null)->all();
        } catch (\Throwable) {
            return [];
        }
    }
}

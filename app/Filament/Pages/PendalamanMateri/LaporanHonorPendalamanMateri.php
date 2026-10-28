<?php

namespace App\Filament\Pages\PendalamanMateri;

use App\Enums\Bulan;
use App\Models\MasterFeePendalamanMateri;
use App\Services\PendalamanMateri\PendalamanMateriHonorImporter;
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

class LaporanHonorPendalamanMateri extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;
    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';
    protected static ?string $navigationLabel = 'Laporan Honor Pendalaman Materi';
    protected static ?string $title = 'Laporan Honor Pendalaman Materi';
    protected string $view = 'filament.pages.pendalaman-materi.laporan-honor-pendalaman-materi';

    public ?string $academic_year_id = null;
    public ?string $bulan = null;
    public ?string $tahun = null;
    public ?string $unit_id = null;
    public ?string $guru_id = null;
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
                    ->afterStateUpdated(fn(callable $set) => $set('guru_id', null)),
                Select::make('guru_id')->label('Guru / Pengajar')->options(fn(callable $get) => $this->getGuruOptions($get('unit_id')))->searchable(),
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
        $this->guru_id = $data['guru_id'] ?? null;

        try {
            $response = Http::timeout(30)->withHeaders([
                'Accept' => 'application/json',
                'X-API-Key' => config('app.ws2_api_key'),
            ])->get(rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-guru-pm', array_filter([
                'academic_year_id' => $this->academic_year_id,
                'bulan' => $this->bulan,
                'tahun' => $this->tahun,
                'unit_id' => $this->unit_id,
                'guru_id' => $this->guru_id,
            ]));

            if (! $response->successful()) {
                throw new \RuntimeException('API mengembalikan status: ' . $response->status());
            }

            $this->laporanData = $response->json('data') ?? [];
            $this->summary = [
                'total_guru' => collect($this->laporanData)->pluck('guru_id')->filter()->unique()->count(),
                'total_baris' => count($this->laporanData),
                'total_pertemuan' => (int) collect($this->laporanData)->sum(function ($row) {
                    return count($row['detail_pertemuan'] ?? []);
                }),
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
            $count = PendalamanMateriHonorImporter::import();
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

        return MasterFeePendalamanMateri::query()->where('pm_id', $row['pm_id'] ?? null)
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

    protected function getGuruOptions(?string $unitId): array
    {
        $options = $this->getApiOptions('/ws1/guru', 'id', ['name', 'nama'], $unitId ? ['unit_id' => $unitId] : []);
        if (empty($options)) {
            $options = $this->getApiOptions('/ws1/pelatih', 'id', ['name', 'nama'], $unitId ? ['unit_id' => $unitId] : []);
        }
        return $options;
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

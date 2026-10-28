<?php

namespace App\Filament\Pages\Ekskur;

use App\Models\Ekstrakurikuler;
use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Enums\StatusApprovalProposal;
use App\Enums\Bulan;
use Illuminate\Support\Facades\DB;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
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

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?string $navigationLabel = 'Laporan Honor Ekskur';

    protected static ?string $title = 'Laporan Honor Ekskur';

    protected string $view = 'filament.pages.ekskur.laporan-kehadiran-pelatih-ekskur';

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

    // Filter state
    public ?string $academic_year_id = null;
    public int $bulan;
    public int $tahun;
    public ?string $unit_id = null;
    public ?string $pelatih_id = null;
    public bool $hanya_resubmitted = false;

    // Data hasil fetch
    public array $laporanData = [];
    public ?array $summary = null;
    public bool $isLoading = false;
    public bool $hasFetched = false;
    public ?StatusApprovalProposal $submissionStatus = null;

    // Cache ekskur lokal (ekskur_api_id => Ekstrakurikuler)
    public array $ekskurCache = [];

    public function mount(): void
    {
        $now = now();
        $activeDate = Bulan::getActiveDateFor($now);
        $this->bulan = (int) $activeDate->month;
        $this->tahun = (int) $activeDate->year;

        $this->form->fill([
            'academic_year_id' => $this->academic_year_id,
            'bulan' => $this->bulan,
            'tahun' => $this->tahun,
            'unit_id' => $this->unit_id,
            'pelatih_id' => $this->pelatih_id,
            'hanya_resubmitted' => $this->hanya_resubmitted,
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
                            ->options(Bulan::getOptions())
                            ->default($this->bulan)
                            ->required(),

                        Select::make('tahun')
                            ->label('Tahun')
                            ->options($this->getTahunOptions())
                            ->default($this->tahun)
                            ->required(),

                        Select::make('unit_id')
                            ->label('Unit')
                            ->options($this->getUnitOptions())
                            ->searchable()
                            ->reactive()
                            ->afterStateUpdated(fn(callable $set) => $set('pelatih_id', null))
                            ->placeholder('Semua Unit'),

                        Select::make('pelatih_id')
                            ->label('Pelatih')
                            ->options(function (callable $get) {
                                return $this->getPelatihOptions($get('unit_id'));
                            })
                            ->searchable()
                            ->placeholder('Semua Pelatih'),

                        Toggle::make('hanya_resubmitted')
                            ->label('Hanya Pengajuan Ulang (Resubmitted)')
                            ->default(false)
                            ->columnSpanFull(),
                    ])
                    ->columns(5)
                    ->columnSpanFull(),
            ]);
    }

    public function fetchLaporan(): void
    {
        $data = $this->form->getState();

        $this->academic_year_id = $data['academic_year_id'] ?? null;
        $this->bulan = (int) ($data['bulan'] ?? now()->month);
        $this->tahun = (int) ($data['tahun'] ?? now()->year);
        $this->unit_id = $data['unit_id'] ?? null;
        $this->pelatih_id = $data['pelatih_id'] ?? null;
        $this->hanya_resubmitted = (bool) ($data['hanya_resubmitted'] ?? false);

        $apiUrl = rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-pelatih';

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
                ->get($apiUrl, array_filter([
                    'bulan' => $this->bulan,
                    'tahun' => $this->tahun,
                    'unit_id' => $this->unit_id,
                    'pelatih_id' => $this->pelatih_id,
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
            $rawRows = $json['data'] ?? [];

            if ($this->hanya_resubmitted) {
                $rawRows = collect($rawRows)->filter(function ($row) {
                    return collect($row['detail_pertemuan'] ?? [])->contains('approval_status', 'resubmitted');
                })->values()->toArray();
            }

            foreach ($rawRows as &$row) {
                if (isset($row['link_absensi'])) {
                    $row['link_absensi'] = $this->formatLinkAbsensi($row['link_absensi']);
                }
                if (isset($row['detail_pertemuan']) && is_array($row['detail_pertemuan'])) {
                    foreach ($row['detail_pertemuan'] as &$detail) {
                        if (isset($detail['link_absensi'])) {
                            $detail['link_absensi'] = $this->formatLinkAbsensi($detail['link_absensi']);
                        }
                    }
                }
            }
            unset($row);

            $this->laporanData = $rawRows;

            // Pre-load ekskur lokal berdasarkan ekskur_id dari API
            $ekskurApiIds = collect($this->laporanData)
                ->pluck('ekskul_id')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            $ekskulNames = collect($this->laporanData)
                ->pluck('ekstrakurikuler')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            $this->ekskurCache = Ekstrakurikuler::whereIn('ekskur_api_id', $ekskurApiIds)
                ->orWhereIn('nama_ekskul', $ekskulNames)
                ->get()
                ->toArray();

            $totalEstFee = 0.0;
            foreach ($rawRows as $row) {
                $ekskur = $this->getEkskurLokal($row['ekskul_id'] ?? '', $row['ekstrakurikuler'] ?? '', $row['unit'] ?? null);
                $feePerPertemuan = $ekskur ? (float) ($ekskur['fee_pertemuan'] ?? 0) : 0;
                $pertemuanCount = (int) ($row['total_pertemuan'] ?? 0);
                $totalEstFee += ($feePerPertemuan * $pertemuanCount);
            }

            // Recalculate summary dynamically so it matches the filtered view exactly
            $this->summary = [
                'total_pelatih' => collect($rawRows)->pluck('guru_aktor_pendukung')->unique()->count(),
                'total_baris' => count($rawRows),
                'total_pertemuan' => (int) collect($rawRows)->sum('total_pertemuan'),
                'total_estimasi_honor' => $totalEstFee,
            ];

            $this->hasFetched = true;

            // Check if submission already exists in database
            $this->submissionStatus = null;
            $exists = HonorEkskur::where('bulan', $this->bulan)
                ->whereHas('pengajuanHonor', function ($q) {
                    $q->where('tahun', $this->tahun);
                })
                ->first();
            $this->submissionStatus = $exists ? $exists->pengajuanHonor?->status_approval : null;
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

    public function ajukanKeKeuangan(): void
    {
        if (!auth()->user()?->hasRole('KEUANGAN')) {
            Notification::make()
                ->title('Akses ditolak')
                ->body('Hanya Keuangan yang dapat menarik data laporan honor.')
                ->danger()
                ->send();
            return;
        }

        if (empty($this->laporanData)) {
            Notification::make()
                ->title('Gagal mengajukan')
                ->body('Tidak ada data laporan untuk diajukan.')
                ->danger()
                ->send();
            return;
        }

        try {
            // Validasi sisa budget per Program Kerja
            $prokerTotals = [];
            foreach ($this->laporanData as $row) {
                $ekskur = $this->getEkskurLokal($row['ekskul_id'] ?? '', $row['ekstrakurikuler'] ?? '', $row['unit'] ?? null);
                $fee = $ekskur ? (float) ($ekskur['fee_pertemuan'] ?? 0) : 0;
                $pertemuan = (int) ($row['total_pertemuan'] ?? 0);
                $subtotal = $fee * $pertemuan;

                $idOrg = null;
                if (!empty($row['unit'])) {
                    $idOrg = \App\Models\Organization::where('nama_organization', $row['unit'])->value('id');
                }
                $prokerId = \App\Utils\Budget\SisaBudgetHelper::resolveProkerIdForEkskur($ekskur, $idOrg);
                if ($prokerId) {
                    $prokerTotals[$prokerId] = ($prokerTotals[$prokerId] ?? 0) + $subtotal;
                }
            }

            foreach ($prokerTotals as $prokerId => $needed) {
                $sisa = \App\Utils\Budget\SisaBudgetHelper::getSisaBudgetHonorEkskur($prokerId);
                $proker = \App\Models\ProgramKerja::find($prokerId);
                $prokerName = $proker ? $proker->nama_program_kerja : "Project #{$prokerId}";
                if ($sisa > 0 && $needed > $sisa) {
                    Notification::make()
                        ->title('Peringatan Sisa Budget')
                        ->body("Total estimasi honor (Rp " . number_format($needed, 0, ',', '.') . ") pada {$prokerName} melebihi sisa budget yang tersedia (Rp " . number_format($sisa, 0, ',', '.') . ").")
                        ->warning()
                        ->send();
                }
            }

            $syncedCount = \App\Services\Ekskur\EkskurHonorImporter::import([
                'academic_year_id' => $this->academic_year_id,
                'bulan' => $this->bulan,
                'tahun' => $this->tahun,
                'start_date' => null,
                'end_date' => null,
                'hanya_resubmitted' => $this->hanya_resubmitted,
            ]);

            $this->submissionStatus = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;

            Notification::make()
                ->title('Berhasil diajukan')
                ->body("Laporan honor ekskur ({$syncedCount} pertemuan) berhasil diajukan ke keuangan.")
                ->success()
                ->send();

            $this->fetchLaporan();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Terjadi kesalahan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Ambil data ekskur lokal berdasarkan ekskur_api_id
     */
    public function getEkskurLokal(string $ekskurApiId, ?string $namaEkskul = null, ?string $unitName = null): ?array
    {
        foreach ($this->ekskurCache as $ekskur) {
            if (!empty($ekskurApiId) && ($ekskur['ekskur_api_id'] ?? '') === $ekskurApiId) {
                return $ekskur;
            }
        }

        if (!empty($namaEkskul)) {
            $orgId = null;
            if ($unitName) {
                $organization = \App\Models\Organization::where('nama_organization', $unitName)->first();
                $orgId = $organization ? $organization->id : null;
            }

            foreach ($this->ekskurCache as $ekskur) {
                if (strcasecmp($ekskur['nama_ekskul'] ?? '', $namaEkskul) === 0) {
                    if (!$orgId || ($ekskur['id_organization'] ?? null) == $orgId) {
                        return $ekskur;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Hitung total fee untuk satu baris laporan
     */
    public function hitungTotalFee(array $row): ?float
    {
        $ekskur = $this->getEkskurLokal($row['ekskul_id'] ?? '', $row['ekstrakurikuler'] ?? '', $row['unit'] ?? null);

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
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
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

    protected function getUnitOptions(): array
    {
        try {
            $apiUrl = rtrim(config('app.ws2_url'), '/') . '/ws1/units';
            $response = Http::timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
                ->get($apiUrl);

            if ($response->successful()) {
                $data = $response->json('data') ?? [];

                return collect($data)
                    ->mapWithKeys(fn($item) => [$item['id'] => $item['name'] ?? $item['id']])
                    ->toArray();
            }
        } catch (\Exception) {
            // fallback
        }

        return [];
    }

    protected function getPelatihOptions(?string $unitId = null): array
    {
        try {
            $apiUrl = rtrim(config('app.ws2_url'), '/') . '/ws1/pelatih';
            $params = [];
            if ($unitId) {
                $params['unit_id'] = $unitId;
            }

            $response = Http::timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
                ->get($apiUrl, $params);

            if ($response->successful()) {
                $data = $response->json('data') ?? [];

                return collect($data)
                    ->mapWithKeys(fn($item) => [$item['id'] => $item['name'] ?? $item['id']])
                    ->toArray();
            }
        } catch (\Exception) {
            // fallback
        }

        return [];
    }

    /**
     * Format link absensi sesuai requirement environment
     */
    public function formatLinkAbsensi(?string $link): ?string
    {
        if (empty($link)) {
            return null;
        }

        // Tentukan base URL berdasarkan environment (production vs local)
        $envBase = app()->environment('production')
            ? env('WS2_URL', 'https://sistem-ekstrakurikuler.theprime.id/api')
            : env('WS2_URL_LOCAL');

        if (empty($envBase)) {
            $envBase = env('WS2_URL', 'https://sistem-ekstrakurikuler.theprime.id/api');
        }

        // Hapus trailing slash dan '/api' dari URL base
        $baseUrl = rtrim($envBase, '/');
        if (str_ends_with($baseUrl, '/api')) {
            $baseUrl = substr($baseUrl, 0, -4);
        }
        $baseUrl = rtrim($baseUrl, '/');

        // Jika link berupa URL penuh, ambil path-nya saja
        if (preg_match('/^https?:\/\/[^\/]+(.*)$/i', $link, $matches)) {
            $path = $matches[1];
        } else {
            $path = $link;
        }

        return $baseUrl . '/' . ltrim($path, '/');
    }
}

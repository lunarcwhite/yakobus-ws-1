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
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Http;
use UnitEnum;

class ArchiveLaporanKehadiranPelatihEkskur extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Pengajuan Laporan Honor';

    protected static ?string $navigationLabel = 'Laporan Honor Ekstrakurikuler (Arsip)';

    protected static ?string $title = 'Laporan Kehadiran Pelatih Ekstrakurikuler (Arsip)';

    protected string $view = 'filament.pages.ekskur.laporan-kehadiran-pelatih-ekskur';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    // Filter state
    public ?string $academic_year_id = null;
    public int $bulan;
    public int $tahun;
    public ?string $unit_id = null;
    public ?string $pelatih_id = null;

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
        $this->bulan = (int) now()->month;
        $this->tahun = (int) now()->year;

        $this->form->fill([
            'academic_year_id' => $this->academic_year_id,
            'bulan' => $this->bulan,
            'tahun' => $this->tahun,
            'unit_id' => $this->unit_id,
            'pelatih_id' => $this->pelatih_id,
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
                            ->afterStateUpdated(fn (callable $set) => $set('pelatih_id', null))
                            ->placeholder('Semua Unit'),

                        Select::make('pelatih_id')
                            ->label('Pelatih')
                            ->options(function (callable $get) {
                                return $this->getPelatihOptions($get('unit_id'));
                            })
                            ->searchable()
                            ->placeholder('Semua Pelatih'),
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

            $this->summary = [
                'total_pelatih' => collect($rawRows)->pluck('guru_aktor_pendukung')->unique()->count(),
                'total_baris' => count($rawRows),
                'total_pertemuan' => (int) collect($rawRows)->sum('total_pertemuan'),
            ];

            $this->hasFetched = true;

            $this->ekskurCache = Ekstrakurikuler::whereIn('ekskur_api_id', collect($this->laporanData)->pluck('ekskul_id')->filter()->unique()->values()->toArray())
                ->get()
                ->keyBy('ekskur_api_id')
                ->toArray();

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
        if (!auth()->user()?->hasRole('KEPALA_UNIT')) {
            Notification::make()
                ->title('Akses ditolak')
                ->body('Hanya Kepala Unit yang dapat mengajukan laporan honor ke keuangan.')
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

        foreach ($this->laporanData as $row) {
            $ekskur = $this->getEkskurLokal($row['ekskul_id'] ?? '');
            if (!$ekskur || is_null($ekskur['fee_pertemuan'])) {
                Notification::make()
                    ->title('Gagal mengajukan')
                    ->body("Fee pertemuan untuk Ekskul '{$row['ekstrakurikuler']}' belum diset. Silakan hubungi admin atau set fee terlebih dahulu.")
                    ->danger()
                    ->send();
                return;
            }
        }

        DB::beginTransaction();
        try {
            foreach ($this->laporanData as $row) {
                $ekskur = $this->getEkskurLokal($row['ekskul_id'] ?? '');
                $idProgramKerja = $ekskur ? $ekskur['id_program_kerja'] : null;

                $employee = Employee::where('nama', 'like', '%' . $row['guru_aktor_pendukung'] . '%')->first();
                $idEmployee = $employee ? $employee->id : null;
                $transport = $idEmployee ? false : true;

                $fee = $ekskur ? (float) $ekskur['fee_pertemuan'] : 0;

                $idOrganization = null;
                if ($ekskur) {
                    $localEkskurModel = Ekstrakurikuler::find($ekskur['id']);
                    $idOrganization = $localEkskurModel && $localEkskurModel->programKerja ? $localEkskurModel->programKerja->id_organization : null;
                }

                if (!$idOrganization && !empty($row['unit'])) {
                    $org = \App\Models\Organization::where('nama_organization', $row['unit'])->first();
                    $idOrganization = $org ? $org->id : null;
                }

                $existing = HonorEkskur::where([
                    'bulan' => $this->bulan,
                    'ekstrakurikuler' => $row['ekstrakurikuler'],
                    'guru_pendukung_api' => $row['guru_aktor_pendukung'],
                ])->get();

                foreach ($existing as $ex) {
                    $ex->delete();
                }

                foreach ($row['detail_pertemuan'] ?? [] as $detail) {
                    $tanggal = $detail['tanggal'] ?? null;
                    if (!$tanggal) {
                        continue;
                    }

                    $honor = HonorEkskur::create([
                        'bulan' => $this->bulan,
                        'ekstrakurikuler' => $row['ekstrakurikuler'],
                        'nama_program_api' => $row['ekstrakurikuler'],
                        'guru_pendukung_api' => $row['guru_aktor_pendukung'],
                        'tanggal_pertemuan' => $tanggal,
                        'id_program_kerja' => $idProgramKerja,
                        'id_employee' => $idEmployee,
                        'unit' => $row['unit'] ?? null,
                        'fee' => $fee,
                        'id_organization' => $idOrganization,
                        'link_absensi' => $detail['link_absensi'] ?? $row['link_absensi'] ?? null,
                    ]);

                    $pengajuanHonor = $honor->pengajuanHonor;
                    if ($pengajuanHonor) {
                        $pengajuanHonor->update([
                            'transport' => $transport,
                            'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                            'submitted_at' => now(),
                            'approved_at' => now(),
                            'rejected_at' => null,
                        ]);
                    }
                }
            }

            DB::commit();

            $this->submissionStatus = StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT;

            Notification::make()
                ->title('Berhasil diajukan')
                ->body('Laporan honor ekskur berhasil diajukan ke keuangan.')
                ->success()
                ->send();
        } catch (\Exception $e) {
            DB::rollBack();
            Notification::make()
                ->title('Terjadi kesalahan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getEkskurLokal(string $ekskurApiId): ?array
    {
        return $this->ekskurCache[$ekskurApiId] ?? null;
    }

    public function hitungTotalFee(array $row): ?float
    {
        $ekskur = $this->getEkskurLokal($row['ekskul_id'] ?? '');

        if (!$ekskur || !isset($ekskur['fee_pertemuan'])) {
            return null;
        }

        return (float) $ekskur['fee_pertemuan'] * (int) ($row['total_pertemuan'] ?? 0);
    }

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
        }

        return [];
    }

    public function formatLinkAbsensi(?string $link): ?string
    {
        if (empty($link)) {
            return null;
        }

        $envBase = app()->environment('production')
            ? env('WS2_URL', 'https://sistem-ekstrakurikuler.theprime.id/api')
            : env('WS2_URL_LOCAL');

        if (empty($envBase)) {
            $envBase = env('WS2_URL', 'https://sistem-ekstrakurikuler.theprime.id/api');
        }

        $baseUrl = rtrim($envBase, '/');
        if (str_ends_with($baseUrl, '/api')) {
            $baseUrl = substr($baseUrl, 0, -4);
        }
        $baseUrl = rtrim($baseUrl, '/');

        if (preg_match('/^https?:\/\/[^\/]+(.*)$/i', $link, $matches)) {
            $path = $matches[1];
        } else {
            $path = $link;
        }

        return $baseUrl . '/' . ltrim($path, '/');
    }
}

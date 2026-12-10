<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Imports\AddKategoriProgramKerjaImport;
use App\Jobs\DuplicateProjectsBatchJob;
use App\Models\ProgramKerja;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use App\Models\TahunPelajaran;
use Barryvdh\DomPDF\Facade\Pdf;
use EightyNine\ExcelImport\ExcelImportAction;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class ListProgramKerjas extends ListRecords
{
    protected static string $resource = ProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('bulk_duplicate_project')
                ->label('Duplikasi Project Tahun Lalu')
                ->icon('heroicon-o-document-duplicate')
                ->color('primary')
                ->visible(fn() => auth()->user()?->hasRole(['UNIT', 'KEPALA_UNIT']))
                ->modalHeading('Duplikasi Desain Project dari Tahun Sebelumnya')
                ->modalDescription('Pilih project dari tahun ajaran asal untuk disalin ke tahun ajaran aktif saat ini. Proses akan dijalankan di latar belakang (queue).')
                ->modalSubmitActionLabel('Mulai Duplikasi')
                ->modalWidth('xl')
                ->fillForm(function (): array {
                    $targetYearId = TahunPelajaran::currentId();
                    $prevYears = TahunPelajaran::withoutGlobalScopes()
                        ->where('id', '!=', $targetYearId)
                        ->orderByDesc('id')
                        ->pluck('tahun_pelajaran', 'id')
                        ->toArray();

                    return [
                        'source_tahun_pelajaran_id' => key($prevYears),
                        'shift_dates' => true,
                    ];
                })
                ->schema([
                    Select::make('source_tahun_pelajaran_id')
                        ->label('Pilih Tahun Ajaran Asal')
                        ->options(function () {
                            $targetYearId = TahunPelajaran::currentId();
                            return TahunPelajaran::withoutGlobalScopes()
                                ->where('id', '!=', $targetYearId)
                                ->orderByDesc('id')
                                ->pluck('tahun_pelajaran', 'id')
                                ->toArray();
                        })
                        ->required()
                        ->live(),

                    CheckboxList::make('project_ids')
                        ->label('Pilih Desain Project')
                        ->helperText('Project yang sudah terdaftar di tahun ajaran aktif otomatis disaring dan tidak dimunculkan.')
                        ->options(function (Get $get) {
                            $user = auth()->user();
                            $targetYearId = TahunPelajaran::currentId();
                            $sourceYearId = $get('source_tahun_pelajaran_id');
                            if (! $sourceYearId || ! $user) {
                                return [];
                            }

                            $orgIds = $user->organizationIds();

                            // Project yang SUDAH terdaftar di tahun ajaran target (hanya yang aktif/belum dihapus)
                            $existingNames = ProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)
                                ->where('id_tahun_pelajaran', $targetYearId)
                                ->whereIn('id_organization', $orgIds)
                                ->pluck('nama_program_kerja')
                                ->toArray();

                            return ProgramKerja::withoutGlobalScope(ActiveTahunPelajaranScope::class)
                                ->where('id_tahun_pelajaran', $sourceYearId)
                                ->whereIn('id_organization', $orgIds)
                                ->whereNotIn('nama_program_kerja', $existingNames)
                                ->orderBy('nama_program_kerja')
                                ->pluck('nama_program_kerja', 'id')
                                ->map(fn($name) => filled($name) ? $name : 'Nama project belum diisi')
                                ->toArray();
                        })
                        ->bulkToggleable()
                        ->required()
                        ->columns(1),

                    Toggle::make('shift_dates')
                        ->label('Otomatis sesuaikan tanggal kegiatan (+1 tahun)')
                        ->default(true),
                ])
                ->action(function (array $data) {
                    $targetTahunId = TahunPelajaran::currentId();
                    $projectIds = array_map('intval', $data['project_ids'] ?? []);

                    if (empty($projectIds)) {
                        Notification::make()
                            ->warning()
                            ->title('Tidak Ada Project yang Dipilih')
                            ->send();
                        return;
                    }

                    Cache::put("user_duplicating_projects_" . auth()->id(), true, 300);

                    DuplicateProjectsBatchJob::dispatch(
                        projectIds: $projectIds,
                        targetTahunPelajaranId: $targetTahunId,
                        userId: auth()->id(),
                        options: [
                            'shift_dates' => (bool) ($data['shift_dates'] ?? true),
                        ]
                    );

                    Notification::make()
                        ->success()
                        ->title('Proses Duplikasi Dikirim ke Antrean')
                        ->body(count($projectIds) . ' project sedang diproses di latar belakang. Anda dapat melanjutkan aktivitas lain; notifikasi akan dikirim setelah selesai.')
                        ->send();
                }),

            ExcelImportAction::make()
                ->use(AddKategoriProgramKerjaImport::class)
                ->label('Import Excel Data Kategori Project')
                ->modelLabel('')
                ->modalDescription('Import data ke database dari file Excel.')
                ->color('info')
                ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN')),
            CreateAction::make()->label('Buat project design')
                ->visible(function () {
                    return Auth::user()->hasRole(['UNIT', 'SUPER_ADMIN']);
                }),
        ];
    }

    public function getTablePollingInterval(): ?string
    {
        $userId = auth()->id();
        if ($userId && Cache::has("user_duplicating_projects_{$userId}")) {
            return '2s';
        }

        return null;
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        $userId = auth()->id();
        if ($userId) {
            $key = "user_duplication_result_{$userId}";
            if ($result = Cache::pull($key)) {
                $success = $result['success'] ?? 0;
                $skipped = $result['skipped'] ?? 0;
                $errors = $result['errors'] ?? [];
                $targetYearName = $result['target_year_name'] ?? 'Tahun Baru';

                $bodyParts = [];
                if ($success > 0) {
                    $bodyParts[] = "Berhasil menduplikasi {$success} project.";
                }
                if ($skipped > 0) {
                    $bodyParts[] = "Dilewati {$skipped} project (sudah terdaftar atau tidak ditemukan).";
                }
                if (! empty($errors)) {
                    $bodyParts[] = "Kendala: " . implode(', ', $errors);
                }

                $body = implode(' ', $bodyParts);

                if (! empty($errors)) {
                    Notification::make()
                        ->title("Duplikasi Project ke Tahun {$targetYearName} Selesai dengan Catatan")
                        ->body($body)
                        ->warning()
                        ->send();
                } else {
                    Notification::make()
                        ->title("Duplikasi Project ke Tahun {$targetYearName} Berhasil")
                        ->body($body ?: "Tidak ada data yang diproses.")
                        ->success()
                        ->send();
                }
            }
        }

        return parent::render();
    }
}

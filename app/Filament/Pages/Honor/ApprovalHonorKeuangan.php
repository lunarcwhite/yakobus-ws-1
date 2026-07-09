<?php

namespace App\Filament\Pages\Honor;

use App\Enums\Bulan;
use App\Enums\StatusApprovalProposal;
use App\Models\PengajuanHonor;
use App\Models\Organization;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Illuminate\Support\Facades\Storage;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Columns\CheckboxColumn;
use UnitEnum;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use App\Models\Ekstrakurikuler;
use App\Models\Employee;
use App\Models\HonorEkskur;
use App\Services\Ekskur\EkskurHonorImporter;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;

class ApprovalHonorKeuangan extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = 'Pending Approval';

    protected string $view = 'filament.pages.honor.approval-honor-keuangan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Report Approval';

    protected static ?string $navigationLabel = 'Honor Approval';

    protected static ?string $title = 'Honor Approval';

    protected static ?int $navigationSort = 1;

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    public static function getNavigationBadge(): ?string
    {
        return PengajuanHonor::query()
            ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
            ->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('KEUANGAN') ?? false;
    }

    public function getTabs(): array
    {
        return [
            'Pending Approval' => Tab::make()
                ->icon('heroicon-m-clock')
                ->badge(
                    PengajuanHonor::query()
                        ->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                        ->count()
                ),
            'Approved' => Tab::make()
                ->icon('heroicon-m-check-circle')
                ->badgeColor('success')
                ->badge(
                    PengajuanHonor::query()
                        ->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)
                        ->whereNotNull('rekap_honor_per_orang_id')
                        ->count()
                ),
            'Not Recapped' => Tab::make()
                ->icon('heroicon-m-exclamation-triangle')
                ->badgeColor('warning')
                ->badge(
                    PengajuanHonor::query()
                        ->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)
                        ->whereNull('rekap_honor_per_orang_id')
                        ->count()
                ),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-x-circle')
                ->badgeColor('danger')
                ->badge(
                    PengajuanHonor::query()
                        ->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE)
                        ->count()
                ),
        ];
    }

    public function table(Table $table): Table
    {
        $query = PengajuanHonor::query();

        match ($this->activeTab) {
            'Pending Approval' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT),
            'Approved' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)->whereNotNull('rekap_honor_per_orang_id'),
            'Not Recapped' => $query->where('status_approval', StatusApprovalProposal::DIAPPROVE_FINANCE)->whereNull('rekap_honor_per_orang_id'),
            'Rejected' => $query->where('status_approval', StatusApprovalProposal::DIREJECT_FINANCE),
            default => null,
        };

        return $table
            ->query($query)
            ->striped()
            ->groups([
                Group::make('nama_employee')
                    ->label('Name')
                    ->collapsible(),
            ])
            ->defaultGroup('nama_employee')
            ->columns([
                TextColumn::make('bulan')
                    ->label('Month')
                    ->formatStateUsing(fn($state) => Bulan::fromInt((int)$state))
                    ->sortable(),
                TextColumn::make('unit')
                    ->label('Unit')
                    ->sortable()
                    ->badge()
                    ->color('info'),
                TextColumn::make('nama_employee')
                    ->label('Employee Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kegiatan')
                    ->label('Event / Extracurricular')
                    ->searchable()
                    ->sortable()
                    ->description(function ($record) {
                        if ($record->source === 'Ekskur' && $record->honorable) {
                            $status = $record->honorable->api_approval_status;
                            $catatan = $record->honorable->catatan_reject_api;
                            if ($status === 'resubmitted') {
                                return '🔄 Resubmitted' . ($catatan ? " (Previous reject: {$catatan})" : "");
                            }
                        }
                        return null;
                    })
                    ->color(fn($record) => ($record->source === 'Ekskur' && $record->honorable?->api_approval_status === 'resubmitted') ? 'warning' : null),
                TextColumn::make('source')
                    ->label('Type')
                    ->badge()
                    ->color(fn($state) => $state === 'Ekskur' ? 'warning' : 'primary')
                    ->sortable(),
                TextColumn::make('tanggal')
                    ->label('Date')
                    ->alignCenter()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('fee')
                    ->label('Honorarium')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
                CheckboxColumn::make('transport')
                    ->label('Transport')
                    ->alignCenter(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),
                TextColumn::make('submitted_at')
                    ->label('Submitted')
                    ->dateTime('d M Y, H:i')
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('approved_ku_at')
                    ->label('Approved by Unit Head')
                    ->dateTime('d M Y, H:i')
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('approved_at')
                    ->label('Approved by Finance')
                    ->dateTime('d M Y, H:i')
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('bukti')
                    ->label('Proof of Attendance / Absence')
                    ->getStateUsing(fn($record) => ($record->source === 'Non-Ekskur' ? $record->honorable?->bukti : $record->honorable?->link_absensi) ? 'View Attendance / Absence' : '-')
                    ->color('primary')
                    ->url(function ($record) {
                        if ($record->source === 'Non-Ekskur') {
                            $bukti = $record->honorable?->bukti;
                            return $bukti ? Storage::url($bukti) : null;
                        } else {
                            $link = $record->honorable?->link_absensi;
                            if (empty($link)) {
                                  return null;
                            }
                            if (str_starts_with($link, 'http://') || str_starts_with($link, 'https://')) {
                                  return $link;
                            }
                            $baseUrl = rtrim(config('app.ws2_url'), '/');
                            if (str_ends_with($baseUrl, '/api')) {
                                  $baseUrl = substr($baseUrl, 0, -4);
                            }
                            return $baseUrl . '/' . ltrim($link, '/');
                        }
                    })
                    ->openUrlInNewTab(),
            ])
            ->filters([
                SelectFilter::make('bulan')
                    ->label('Month')
                    ->options(Bulan::getOptions()),
                SelectFilter::make('unit')
                    ->label('Unit')
                    ->options(function () {
                        return Organization::query()
                            ->yangDitampilkan()
                            ->distinct()
                            ->pluck('nama_organization', 'nama_organization')
                            ->toArray();
                    }),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Honor Report')
                    ->modalDescription('Are you sure you want to approve this honorarium submission?')
                    ->visible(fn($record) => $this->activeTab === 'Pending Approval')
                    ->action(function (PengajuanHonor $record) {
                        if ($record->source === 'Ekskur' && $record->honorable instanceof HonorEkskur) {
                            $monitoringId = $record->honorable->monitoring_id;
                            if ($monitoringId) {
                                $statusBefore = $record->honorable->api_approval_status ?? 'pending';
                                $this->syncToWs2($monitoringId, 'approve_finance', statusBefore: $statusBefore, pelatihId: $record->honorable->pelatih_id);
                            }
                        }

                        $record->update([
                            'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                            'approved_at' => now(),
                            'rejected_at' => null,
                        ]);

                        if ($record->id_organization && $record->bulan) {
                            $matchFields = [
                                'bulan' => (int) $record->bulan,
                                'id_organization' => $record->id_organization,
                            ];

                            if ($record->id_employee) {
                                $matchFields['id_employee'] = $record->id_employee;
                            } else {
                                $pelatihId = ($record->source === 'Ekskur' && $record->honorable instanceof HonorEkskur)
                                    ? $record->honorable->pelatih_id
                                    : null;

                                if ($pelatihId) {
                                    $matchFields['pelatih_id'] = $pelatihId;
                                } else {
                                    $matchFields['nama'] = $record->nama_employee ?? $record->employee?->nama ?? '';
                                }
                            }

                            $rekap = \App\Models\RekapHonorPerOrang::firstOrCreate($matchFields, [
                                'nama' => $record->nama_employee ?? $record->employee?->nama ?? '',
                                'total_honor' => 0,
                                'dibayarkan' => 0,
                            ]);

                            $record->update([
                                'rekap_honor_per_orang_id' => $rekap->id,
                            ]);
                        }

                        Notification::make()
                            ->title('Honor Report Successfully Approved')
                            ->success()
                            ->send();
                    }),
                Action::make('hubungkan_rekap')
                    ->label('Link to Recap')
                    ->icon('heroicon-o-link')
                    ->color('warning')
                    ->visible(fn($record) => $this->activeTab === 'Not Recapped')
                    ->schema([
                        Select::make('rekap_honor_per_orang_id')
                            ->label('Select Honor Recap')
                            ->options(function () {
                                return \App\Models\RekapHonorPerOrang::query()
                                    ->with(['organization'])
                                    ->get()
                                    ->mapWithKeys(function ($rekap) {
                                        $bulanLabel = $rekap->bulan instanceof Bulan ? $rekap->bulan->getLabel() : Bulan::fromInt((int)$rekap->bulan);
                                        $label = $bulanLabel . ' - ' . $rekap->nama . ' (' . ($rekap->organization?->nama_organization ?? '-') . ')';
                                        return [$rekap->id => $label];
                                    })
                                    ->toArray();
                            })
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (PengajuanHonor $record, array $data) {
                        $record->update([
                            'rekap_honor_per_orang_id' => $data['rekap_honor_per_orang_id'],
                        ]);

                        Notification::make()
                            ->title('Successfully linked to Recap')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Honor Report')
                    ->visible(fn($record) => $this->activeTab === 'Pending Approval')
                    ->form([
                        Textarea::make('catatan')
                            ->label('Rejection Reason')
                            ->required()
                            ->placeholder('Write rejection reason...'),
                    ])
                    ->action(function (PengajuanHonor $record, array $data) {
                        if ($record->source === 'Non-Ekskur') {
                            $record->update([
                                'status_approval' => StatusApprovalProposal::DIREJECT_FINANCE,
                                'rejected_at' => now(),
                                'approved_at' => null,
                                'approved_ku_at' => null,
                                'catatan' => $data['catatan'],
                            ]);

                            $record->honorable?->catatanRincianHonor()->create([
                                'catatan' => $data['catatan'],
                                'created_by' => auth()->id(),
                            ]);
                        } else {
                            if ($record->honorable instanceof HonorEkskur) {
                                $monitoringId = $record->honorable->monitoring_id;
                                if ($monitoringId) {
                                    $statusBefore = $record->honorable->api_approval_status ?? 'pending';
                                    $this->syncToWs2($monitoringId, 'reject_finance', $data['catatan'], $statusBefore, pelatihId: $record->honorable->pelatih_id);
                                }
                            }

                            $record->update([
                                'status_approval' => StatusApprovalProposal::DIREJECT_FINANCE,
                                'rejected_at' => now(),
                                'approved_at' => null,
                                'approved_ku_at' => null,
                                'catatan' => $data['catatan'],
                            ]);
                        }

                        Notification::make()
                            ->title('Honor Report Rejected')
                            ->danger()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve_selected')
                        ->label('Approve Selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Approve Selected Honorarium Submissions')
                        ->modalDescription('Are you sure you want to approve all selected honorarium submissions?')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $records->each(function (PengajuanHonor $record) {
                                if ($record->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                                    if ($record->source === 'Ekskur' && $record->honorable instanceof HonorEkskur) {
                                        $monitoringId = $record->honorable->monitoring_id;
                                        if ($monitoringId) {
                                            $statusBefore = $record->honorable->api_approval_status ?? 'pending';
                                            $this->syncToWs2($monitoringId, 'approve_finance', statusBefore: $statusBefore, pelatihId: $record->honorable->pelatih_id);
                                        }
                                    }

                                    $record->update([
                                        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                        'approved_at' => now(),
                                        'rejected_at' => null,
                                    ]);

                                    if ($record->id_organization && $record->bulan) {
                                        $matchFields = [
                                            'bulan' => (int) $record->bulan,
                                            'id_organization' => $record->id_organization,
                                        ];

                                        if ($record->id_employee) {
                                            $matchFields['id_employee'] = $record->id_employee;
                                        } else {
                                            $pelatihId = ($record->source === 'Ekskur' && $record->honorable instanceof HonorEkskur)
                                                ? $record->honorable->pelatih_id
                                                : null;

                                            if ($pelatihId) {
                                                $matchFields['pelatih_id'] = $pelatihId;
                                            } else {
                                                $matchFields['nama'] = $record->nama_employee ?? $record->employee?->nama ?? '';
                                            }
                                        }

                                        $rekap = \App\Models\RekapHonorPerOrang::firstOrCreate($matchFields, [
                                            'nama' => $record->nama_employee ?? $record->employee?->nama ?? '',
                                            'total_honor' => 0,
                                            'dibayarkan' => 0,
                                        ]);

                                        $record->update([
                                            'rekap_honor_per_orang_id' => $rekap->id,
                                        ]);
                                    }
                                }
                            });

                            Notification::make()
                                ->title('Selected Honor Reports Successfully Approved')
                                ->success()
                                ->send();
                        }),
                ])->visible(fn() => $this->activeTab === 'Pending Approval'),
            ])
            ->defaultSort('bulan', 'asc');
    }

    private function syncToWs2(string $monitoringId, string $status, ?string $catatanReject = null, string $statusBefore = 'pending', ?string $pelatihId = null): void
    {
        $apiUrl = rtrim(config('app.ws2_url'), '/') . '/ws1/laporan-kehadiran/approve';

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-API-Key' => config('app.ws2_api_key'),
                ])
                ->post($apiUrl, array_filter([
                    'monitoring_id' => $monitoringId,
                    'status_before' => $statusBefore,
                    'status' => $status,
                    'catatan_reject' => $catatanReject,
                    'pelatih_id' => $pelatihId,
                ]));

            if (!$response->successful()) {
                throw new \Exception('API WS-2 mengembalikan status error: ' . $response->status() . ' - ' . $response->body());
            }
        } catch (\Exception $e) {
            throw new \Exception('Gagal menyelaraskan status dengan WS-2: ' . $e->getMessage());
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tarik_data_ekskur')
                ->label('Fetch WS-2 Extracurricular Data')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->modalHeading('Fetch Extracurricular Coach Attendance Data')
                ->modalDescription('This process will retrieve extracurricular coach honorarium submission data directly from the WS-2 system to process payments in Finance.')
                ->schema([
                    TextEntry::make('info_tarik')
                        ->hiddenLabel()
                        ->state(new \Illuminate\Support\HtmlString('<div class="p-3 text-xs bg-amber-50 dark:bg-amber-950 text-amber-700 dark:text-amber-300 rounded-lg border border-amber-200 dark:border-amber-900 leading-relaxed">
                            <strong>📌 Data Fetching System Conditions:</strong><br>
                             1. <strong>Automatic Report Month:</strong> Report month and year are dynamically determined based on the Unit Head approval date (cutoff on the 13th).<br>
                             2. <strong>Data Security:</strong> Honor data previously approved (Approved Finance) or rejected (Rejected) in Finance will not be overwritten or deleted during re-fetching.<br>
                             3. <strong>Resubmission:</strong> Data previously rejected by Finance and then resubmitted in WS-2 will be automatically updated and returned to the "Pending Approval" tab.
                        </div>')),
                    Select::make('academic_year_id')
                        ->label('Academic Year')
                        ->options($this->getAcademicYearOptions())
                        ->searchable()
                        ->required()
                        ->placeholder('Select Academic Year'),
                    Toggle::make('hanya_resubmitted')
                        ->label('Only Resubmitted Submissions')
                        ->default(false),
                ])
                ->action(function (array $data) {
                    $this->importEkskurData($data);
                }),
        ];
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

    private function importEkskurData(array $data): void
    {
        try {
            $syncedCount = EkskurHonorImporter::import($data);

            cache()->forget('ws2_has_resubmitted_data');

            Notification::make()
                ->title('Successfully Synced')
                ->body("Successfully fetched {$syncedCount} extracurricular honor meetings to the database.")
                ->success()
                ->send();

            $this->resetTable();
        } catch (\Exception $e) {
            Notification::make()
                ->title('An error occurred')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function hasResubmittedData(): bool
    {
        return cache()->remember('ws2_has_resubmitted_data', 600, function () {
            try {
                $academicYears = $this->getAcademicYearOptions();
                if (empty($academicYears)) {
                    return false;
                }

                $academicYearId = array_key_last($academicYears) ?? array_key_first($academicYears);
                if (!$academicYearId) {
                    return false;
                }

                $now = now();
                $activeDate = Bulan::getActiveDateFor($now);
                $bulan = (int) $activeDate->month;
                $tahun = (int) $activeDate->year;

                $apiUrl = rtrim(config('app.ws2_url'), '/') . '/laporan-kehadiran-pelatih';
                $response = Http::timeout(5)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'X-API-Key' => config('app.ws2_api_key'),
                    ])
                    ->get($apiUrl, [
                        'academic_year_id' => $academicYearId,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                    ]);

                if ($response->successful()) {
                    $laporanData = $response->json('data') ?? [];
                    foreach ($laporanData as $row) {
                        $details = $row['detail_pertemuan'] ?? [];
                        foreach ($details as $detail) {
                            if (($detail['approval_status'] ?? '') === 'resubmitted') {
                                return true;
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
            }
            return false;
        });
    }
}

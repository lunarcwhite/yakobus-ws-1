<?php

namespace App\Filament\Resources\ApprovalProgramKerjaPLHS\Tables;

use App\Enums\StatusApproval;
use App\Utils\ScheduleConflict\IssuePickerFormHelper;
use App\Utils\ScheduleConflict\ListOfCatatanExecutiveDirectorForIssuePickerFormHelper;
use App\Utils\ScheduleConflict\OrganizationApprovalHeaderHelper;
use App\Utils\ScheduleConflict\OrganizationValidationBadgeHelper;
use App\Utils\ScheduleConflict\OrganizationValidationModalHelper;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\RevisiProgramKerja;
use App\Services\ProgramKerjaStatusUpdater;
use App\Utils\ScheduleConflict\OrganizationApprovalIssueChecker;
use App\Utils\Formater\OrganizationIssueListMapper;
use App\Utils\Budget\BudgetStat;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class ApprovalProgramKerjaPLHSTable
{
    protected static array $memoizedGrandTotal = [];
    protected static array $memoizedPlafonHtml = [];
    protected static array $memoizedIssuesHtml = [];

    public static function configure(Table $table): Table
    {
        return $table
            ->description(new HtmlString(OrganizationApprovalHeaderHelper::deadlineHtml()))
            ->query(self::baseQuery())
            ->columns(self::columns())
            ->defaultPaginationPageOption(25)
            ->recordActions(self::recordActions())
            ->defaultSort('belum_diapprove_count', 'desc');
    }

    private static function baseQuery(): Builder
    {
        return Organization::yangDitampilkan()
            ->withCount([
                'programKerja',
                'programKerja as belum_diapprove_count' => function (Builder $query) {
                    $query->where('status_approval', StatusApproval::DIAJUKAN_KE_PLH);
                },
            ]);
    }

    private static function columns(): array
    {
        return [
            TextColumn::make('nama_organization')->label('Unit/division')->searchable()->sortable(),

            TextColumn::make('program_kerja_count')->label('Total project')->badge()->color('gray')->alignCenter(),

            TextColumn::make('belum_diapprove_count')
                ->label('Project yang perlu di approve')
                ->badge()
                ->color(fn($state) => $state > 0 ? 'danger' : 'success')
                ->alignCenter(),

            TextColumn::make('total_budget_unit')
                ->label('Total budget unit')
                ->money('IDR', locale: 'id')
                ->state(function ($record) {
                    if (!isset(self::$memoizedGrandTotal[$record->id])) {
                        self::$memoizedGrandTotal[$record->id] = BudgetStat::getGrandTotalOwnerUnit([
                            'organization_id' => $record->id
                        ]);
                    }
                    return self::$memoizedGrandTotal[$record->id];
                })
                ->alignCenter(),

            TextColumn::make('anggaran_organization')
                ->label('Plafon Unit')
                ->color('gray')
                ->money('IDR', locale: 'id')
                ->description(function (Organization $record) {
                    if (!isset(self::$memoizedPlafonHtml[$record->id])) {
                        $html = OrganizationValidationBadgeHelper::plafonBadge($record->id)?->toHtml() ?? '';
                        self::$memoizedPlafonHtml[$record->id] = new HtmlString("<div style='margin-top:6px;'>{$html}</div>");
                    }
                    return self::$memoizedPlafonHtml[$record->id];
                })
                ->alignCenter(),

            TextColumn::make('validasi_isu')
                ->label('Business Rules')
                ->html()
                ->wrap()
                ->width('40%')
                ->state(function (Organization $record) {
                    if (!isset(self::$memoizedIssuesHtml[$record->id])) {
                        self::$memoizedIssuesHtml[$record->id] = OrganizationValidationBadgeHelper::issuesBadgeHtml($record);
                    }
                    return self::$memoizedIssuesHtml[$record->id];
                })
                ->action(self::viewValidationDetailsAction()),

        ];
    }

    private static function viewValidationDetailsAction(): Action
    {
        return Action::make('viewValidationDetails')
            ->modalHeading(fn(Organization $record) => OrganizationValidationModalHelper::heading($record))
            ->modalWidth('4xl')
            ->schema(function (Organization $record) {
                $initialResult = OrganizationApprovalIssueChecker::executePaginatedCached(
                    organizationId: (int) $record->id,
                    status: [StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIAPPROVE_PLH],
                    page: 1,
                    perPage: 20,
                    maxItems: 20
                );

                $renstra = $initialResult['renstra'] ?? [];
                $activePagesMeta = $initialResult['active_pages_meta'] ?? [];

                // Halaman 1 = Renstra (jika ada renstra)
                $hasRenstra = !empty($renstra);
                $renstraPageCount = $hasRenstra ? 1 : 0;
                $totalConflictPages = count($activePagesMeta);

                $totalPages = $renstraPageCount + $totalConflictPages;

                return [
                    TextEntry::make('conflict_alert')
                        ->hiddenLabel()
                        ->state(function (Get $get) use ($record, $renstra, $hasRenstra, $activePagesMeta) {
                            $currentPage = (int) ($get('conflict_page') ?? 1);

                            // Jika page saat ini berada di Halaman 1 dan ada Renstra
                            if ($hasRenstra && $currentPage === 1) {
                                $renstraHtml = "
                                    <div style='border-radius:12px;padding:16px;border-left:4px solid #f97316;background:linear-gradient(to right,#ffedd5,#ffffff);box-shadow:0 1px 3px rgba(0,0,0,0.08);margin-bottom:12px;'>
                                        <div style='display:flex;align-items:center;gap:10px;'>
                                            <div style='width:32px;height:32px;border-radius:10px;background:#f97316;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:900;'>!</div>
                                            <div style='font-size:14px;font-weight:900;color:#7c2d12;letter-spacing:0.04em;text-transform:uppercase;'>Strategic objectives yang belum memiliki project</div>
                                        </div>
                                    </div>
                                    <div style='display:flex;flex-direction:column;gap:8px;'>
                                ";
                                foreach ($renstra as $idx => $item) {
                                    $val = e($item);
                                    $no = $idx + 1;
                                    $renstraHtml .= "
                                        <div style='background:#fff;border-radius:10px;padding:12px;border:1px solid #fdba74;box-shadow:0 1px 2px rgba(0,0,0,0.05);display:flex;gap:10px;align-items:flex-start;'>
                                            <div style='width:24px;height:24px;border-radius:999px;background:#ffedd5;color:#c2410c;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex:0 0 auto;'>
                                                {$no}
                                            </div>
                                            <div style='font-size:14px;color:#111827;font-weight:600;line-height:1.4;'>{$val}</div>
                                        </div>
                                    ";
                                }
                                $renstraHtml .= "</div>";
                                return new HtmlString($renstraHtml);
                            }

                            // Jika Konflik Jadwal
                            $conflictPage = $hasRenstra ? ($currentPage - 1) : $currentPage;
                            $conflictResult = OrganizationApprovalIssueChecker::executePaginatedCached(
                                organizationId: (int) $record->id,
                                status: [StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIAPPROVE_PLH],
                                page: $conflictPage,
                                perPage: 20,
                                maxItems: 20
                            );

                            $htmlContent = $conflictResult['html'] ?? '';

                            return new HtmlString('
                            <div style="display: block;">
                                <style>
                                    @keyframes conflict-pulse {
                                        0%, 100% { opacity: 1; }
                                        50% { opacity: .4; }
                                    }
                                </style>
                                <div wire:loading.remove style="display: block;">
                                    ' . $htmlContent . '
                                </div>
                                <div wire:loading style="display: none; animation: conflict-pulse 1.5s infinite; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; background: #f9fafb;">
                                    <div style="height: 20px; background: #e5e7eb; border-radius: 4px; width: 60%; margin-bottom: 10px;"></div>
                                    <div style="height: 14px; background: #e5e7eb; border-radius: 4px; width: 40%; margin-bottom: 20px;"></div>
                                    <div style="height: 40px; background: #e5e7eb; border-radius: 6px; width: 100%;"></div>
                                </div>
                            </div>
                            ');
                        }),

                    Select::make('conflict_page')
                        ->label('Pilih Isu Aturan Bisnis')
                        ->options(function () use ($totalPages, $hasRenstra, $activePagesMeta) {
                            $options = [];
                            for ($i = 1; $i <= $totalPages; $i++) {
                                if ($hasRenstra && $i === 1) {
                                    $options[$i] = "Halaman {$i} dari {$totalPages} (Strategic Objective Belum Terpenuhi)";
                                } else {
                                    $metaIndex = $hasRenstra ? ($i - 2) : ($i - 1);
                                    $meta = $activePagesMeta[$metaIndex] ?? null;
                                    if ($meta) {
                                        $title = $meta['title'] ?? 'Konflik Jadwal';
                                        $pNum = $meta['page'] ?? 1;
                                        $totP = $meta['total_pages_in_cat'] ?? 1;
                                        if ($totP > 1) {
                                            $options[$i] = "Halaman {$i} dari {$totalPages} ({$title} - Bagian {$pNum} dari {$totP})";
                                        } else {
                                            $options[$i] = "Halaman {$i} dari {$totalPages} ({$title})";
                                        }
                                    } else {
                                        $options[$i] = "Halaman {$i} dari {$totalPages} (Konflik Jadwal)";
                                    }
                                }
                            }
                            return $options;
                        })
                        ->default(1)
                        ->selectablePlaceholder(false)
                        ->live()
                        ->visible($totalPages > 1),
                ];
            })
            ->modalCancelAction(false)
            ->modalSubmitActionLabel('Tutup')
            ->modalSubmitAction(fn($action) => $action->color('gray')->close())
            ->closeModalByClickingAway(true);
    }

    private static function recordActions(): array
    {
        return [
            Action::make('lihatProker')
                ->label('Lihat unit/division projects')
                ->icon('heroicon-m-arrow-right-circle')
                ->button()
                ->outlined()
                ->url(fn(Organization $record) => route(
                    'filament.admin.resources.approval-program-kerjas.index',
                    ['filters' => ['id_organization' => ['value' => $record->id]]]
                )),

            Action::make('approveUnit')
                ->label('Approve unit/division projects')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->button()
                // Logic Visible: Hanya muncul jika ada proker yang pending (status 4)
                ->visible(fn(Organization $record) => $record->belum_diapprove_count > 0)
                ->requiresConfirmation()
                ->modalWidth('2xl')
                ->modalHeading('Approve semua project unit/division ini?')
                ->schema(
                    fn() => [
                        ListOfCatatanExecutiveDirectorForIssuePickerFormHelper::make(),
                    ]
                )
                ->action(function (Organization $record) {
                    $updater = app(ProgramKerjaStatusUpdater::class);

                    $payload = $updater->payload(
                        toStatus: StatusApproval::DIAPPROVE_PLH,
                        actor: auth()->user(),
                        phase: null,                 // kode asli kamu tidak set status_phase
                        forceChangedBy: 'PLH'        // supaya PERSIS seperti kode asli
                    );

                    ProgramKerja::where('id_organization', $record->id)
                        ->where('status_approval', StatusApproval::DIAJUKAN_KE_PLH)
                        ->update($payload);

                    \App\Utils\Cache\CacheStd::clearProgramKerjaCache((int) $record->id);

                    Notification::make()
                        ->title('Semua project unit/division ini telah di approve.')
                        ->success()
                        ->send();
                }),
            Action::make('rejectUnit')
                ->label('Reject project unit/division')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->button()
                ->modalWidth('3xl')

                // Logic Visible: Hanya muncul jika ada proker yang pending
                ->visible(fn(Organization $record) => $record->belum_diapprove_count > 0)
                ->requiresConfirmation()
                ->modalHeading('Reject semua project unit/division ini?')
                ->modalDescription('Catatan revisi yang ditulis akan diterapkan ke SEMUA project yang diajukan oleh unit/division ini.')
                ->modalSubmitActionLabel('Reject semua')
                ->schema(function (Organization $record) {
                    static $schemaCache = [];
                    if (!isset($schemaCache[$record->id])) {
                        $result = OrganizationApprovalIssueChecker::execute(
                            organizationId: (int) $record->id,
                            status: [
                                StatusApproval::DIAJUKAN_KE_PLH,
                                StatusApproval::DIAPPROVE_PLH,
                            ],
                        );
                        $issuesList = OrganizationIssueListMapper::make($result);
                        $schemaCache[$record->id] = IssuePickerFormHelper::schema(
                            issuesList: $issuesList,
                            repeaterName: 'revisi',
                            repeaterLabel: 'Keterangan revisi',
                            maxHeight: 300,
                        );
                    }
                    return $schemaCache[$record->id];
                })
                ->action(function (Organization $record, array $data) {
                    $pendingProkers = ProgramKerja::where('id_organization', $record->id)
                        ->where('status_approval', StatusApproval::DIAJUKAN_KE_PLH)
                        ->get();

                    if ($pendingProkers->isEmpty()) {
                        Notification::make()->title('Tidak ada project yang perlu direvisi')->warning()->send();

                        return;
                    }

                    $updater = app(ProgramKerjaStatusUpdater::class);

                    foreach ($pendingProkers as $proker) {
                        foreach ($data['revisi'] as $revisiItem) {
                            RevisiProgramKerja::create([
                                'id_program_kerja' => $proker->id,
                                'id_user' => auth()->id(),
                                'bagian_yang_perlu_direvisi' => 'catatan dari Executive Director',
                                'keterangan_revisi' => $revisiItem['keterangan_revisi'],
                            ]);
                        }

                        // Update status tetap dilakukan per proker (fungsi sama)
                        try {
                            $updater->update(
                                record: $proker,
                                toStatus: StatusApproval::DIREJECT_PLH,
                                phase: null,
                                actor: auth()->user(),
                                enforceTransition: true
                            );

                            // kalau kamu MAU PERSIS string changed_by seperti dulu, bisa force via payload:
                            // $proker->update($updater->payload(StatusApproval::DIREJECT_PLH, auth()->user(), null, 'PLH'));

                        } catch (\Throwable $th) {
                            // tetap silent seperti pola kamu
                        }
                    }

                    Notification::make()
                        ->title('Semua project di unit/division ini telah di reject dan masuk ke tahap perlu revisi')
                        ->success()
                        ->send();
                }),
        ];
    }
}

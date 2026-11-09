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
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_organization'],
            ))
            ->defaultPaginationPageOption(25)
            ->recordActions(self::recordActions())
            ->defaultSort('belum_diapprove_count', 'desc')
            ->emptyStateHeading('Tidak Ada Data Unit')
            ->emptyStateDescription('Tidak ditemukan unit atau divisi yang sesuai.')
            ->emptyStateIcon('heroicon-o-building-office-2');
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

            TextColumn::make('anggaran_awal')
                ->label('Plafon Awal')
                ->money('IDR', locale: 'id')
                ->tooltip('Nilai awal pagu anggaran (Plafon Awal) yang diatur di master unit.')
                ->alignCenter(),

            TextColumn::make('anggaran_organization')
                ->label('Plafon Unit')
                ->color('gray')
                ->money('IDR', locale: 'id')
                ->state(function (Organization $record) {
                    $baseline = (float) ($record->anggaran_organization ?? 0);
                    if ($baseline <= 0) {
                        $baseline = \App\Utils\Budget\UnitBudgetCalculationHelper::getDesignTotalBudget($record->id);
                    }
                    return $baseline;
                })
                ->description(function (Organization $record) {
                    if (!isset(self::$memoizedPlafonHtml[$record->id])) {
                        $html = OrganizationValidationBadgeHelper::plafonBadge($record->id)?->toHtml() ?? '';
                        self::$memoizedPlafonHtml[$record->id] = new HtmlString("<div style='margin-top:6px;'>{$html}</div>");
                    }
                    return self::$memoizedPlafonHtml[$record->id];
                })
                ->tooltip('Nilai plafon / baseline anggaran unit saat ini (master unit dan penyesuaian approval proposal/anggaran tambahan).')
                ->alignCenter(),

            TextColumn::make('total_budget_unit')
                ->label('Total budget unit')
                ->money('IDR', locale: 'id')
                ->state(fn(Organization $record) => \App\Utils\Budget\UnitBudgetCalculationHelper::getRealTotalBudget($record->id))
                ->tooltip('Dihitung berdasarkan total budget fase Perencanaan (Excl. BOS & Investasi).')
                ->alignCenter(),

            TextColumn::make('validasi_isu')
                ->label('Business Rules')
                ->html()
                ->state(fn() => new HtmlString("
                    <div style='display:inline-flex;align-items:center;gap:6px;padding:6px 12px;font-size:12px;font-weight:600;color:#0284c7;background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;cursor:pointer;'>
                        🔍 Periksa Isu & Validasi
                    </div>
                "))
                ->action(self::viewValidationDetailsAction()),

        ];
    }

    private static function viewValidationDetailsAction(): Action
    {
        return Action::make('viewValidationDetails')
            ->modalHeading(fn(Organization $record) => OrganizationValidationModalHelper::heading($record))
            ->modalWidth('4xl')
            ->schema(fn(Organization $record) => \App\Utils\ScheduleConflict\OrganizationIssueModalFormHelper::schema($record))
            ->modalCancelAction(false)
            ->modalSubmitActionLabel('Tutup')
            ->modalSubmitAction(fn($action) => $action->color('gray')->close())
            ->closeModalByClickingAway(true);
    }

    private static function recordActions(): array
    {
        return [
            Action::make('lihatProker')
                ->label('Lihat Project untuk Approval')
                ->icon('heroicon-m-arrow-right-circle')
                ->button()
                ->outlined()
                ->tooltip(fn(Organization $record) => ($record->belum_diapprove_count ?? 0) == 0 ? 'Semua project unit ini telah diulas' : 'Lihat project yang menunggu persetujuan')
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
                            ],
                        );
                        $issuesList = OrganizationIssueListMapper::make($result);
                        $schemaCache[$record->id] = IssuePickerFormHelper::schemaForOrganization(
                            record: $record,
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

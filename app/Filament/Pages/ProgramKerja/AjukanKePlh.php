<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Enums\StatusApproval;
use App\Filament\Actions\ApproveProgramKerjaAction;
use App\Filament\Actions\CekRenstraAction;
use App\Filament\Actions\ExecutiveDirectorNotesAction;
use App\Filament\Components\Fields\ValidasiJadwalText;
use App\Utils\Budget\DisplayBudgetProjectHelper;
use App\Utils\ProgramKerja\DisplayProjectHelper;
use App\Utils\Budget\PlafonBadgeHelper;
use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Services\ProgramKerjaStatusUpdater;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Database\QueryUtils;
use App\Utils\Budget\BudgetStat;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;
use Illuminate\Database\Eloquent\Collection;


class AjukanKePlh extends Page implements HasTable
{
    use InteractsWithTable;
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected static ?string $navigationLabel = 'Ajukan Project';

    protected static string|UnitEnum|null $navigationGroup = 'Approval RKT';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Ajukan project ke Pelaksana Harian (ED)';
    protected string $view = 'filament.pages.program-kerja.ajukan-ke-plh';

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();

        if (! $user || ! $user->id_organization) {
            return null;
        }

        $count = ProgramKerja::where('id_organization', $user->id_organization)
            ->where('status_approval', StatusApproval::DIAPPROVE_KEPALA_UNIT)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total project yang bisa diajukan';
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isPlh = $user?->hasRole('PLH');

        $baseQuery = QueryUtils::applyAccessControl(ProgramKerja::query(), null)
            ->where(function ($query) use ($isPlh) {
                if ($isPlh) {
                    $query->where('status_approval', StatusApproval::DIAJUKAN_KE_PLH);
                } else {
                    $query->where('status_approval', StatusApproval::DIAPPROVE_KEPALA_UNIT);
                }
            })
            ->when(
                $user && ! $user->hasRole('SUPER_ADMIN') && ! $isPlh,
                fn($query) => $query->where('id_organization', $user->id_organization)
            );

        return $table
            ->description(fn() => new HtmlString(
                FormatAngkaJadiMataUang::rupiahHtml(
                    amount: BudgetStat::getGrandTotal([
                        'organization_id' => $user->hasRole(['PLH', 'SUPER_ADMIN'])
                            ? null
                            : $user->id_organization,
                    ]),
                    label: $user->hasRole(['PLH', 'SUPER_ADMIN'])
                        ? 'Total Budget Seluruh Unit'
                        : 'Total Budget ' . ($user->organization->nama_organization ?? 'Unit'),
                )
                    . "<div style='margin-top:6px;'>"
                    . (PlafonBadgeHelper::make($user->id_organization)?->toHtml() ?? '')
                    . "</div>"
            ))
            ->query($baseQuery)
            ->headerActions([
                CekRenstraAction::make($user),
                ExecutiveDirectorNotesAction::make('header'),
            ])
            ->columns([

                ValidasiJadwalText::textColumn($user),

                TextColumn::make('nama_program_kerja')
                    ->getStateUsing(fn(ProgramKerja $record) => DisplayProjectHelper::make($record->id))

                    ->label('Nama project')
                    ->searchable(),

                TextColumn::make('anggaran_project')
                    ->label('Budget project')
                    ->default(0)
                    ->money('IDR')
                    ->state(fn(ProgramKerja $record) => DisplayBudgetProjectHelper::make($record->id))
                    ->html(),

                // TextColumn::make('tanggal_mulai_rentang_program')
                //     ->label('Tanggal mulai')
                //     ->date('d F Y')
                //     ->sortable(),

                // TextColumn::make('tanggal_selesai_rentang_program')
                //     ->label('Tanggal selesai')
                //     ->date('d F Y')
                //     ->sortable(),

                TextColumn::make('status_approval')
                    ->label('Status approval')
                    ->badge(),

                // TextColumn::make('batas_waktu_diapprove')
                //     ->hidden(fn() => $user->hasRole('PLH'))
                //     ->label('Sisa Hari Approval')
                //     ->badge()
                //     ->formatStateUsing(function ($state, ProgramKerja $record) {
                //         if (in_array($record->status_approval, [StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH], true)) {
                //             return 'Rejected';
                //         }

                //         if (
                //             in_array($record->status_approval, [StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAJUKAN_KE_PLH], true) &&
                //             ! empty($record->stamps_diapprove_kepala_unit)
                //         ) {
                //             return 'Sudah di approve';
                //         }

                //         if (empty($state)) {
                //             return '-';
                //         }

                //         $targetDate = Carbon::parse($state)->endOfDay();
                //         $now = now();

                //         $diff = $now->diffInWeekdays($targetDate, false);

                //         if ($diff < 0) {
                //             return 'Terlewat ' . abs($diff) . ' hari kerja';
                //         }

                //         if ($diff === 0) {
                //             return $now->isWeekend() ? 'Libur' : 'Hari ini';
                //         }

                //         return $diff . ' Hari tersisa';
                //     })
                //     ->color(function ($state, ProgramKerja $record) {
                //         if (in_array($record->status_approval, [StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH], true)) {
                //             return 'danger';
                //         }

                //         if (empty($state)) {
                //             return 'gray';
                //         }

                //         $targetDate = Carbon::parse($state)->endOfDay();
                //         $now = now();

                //         $diff = $now->diffInWeekdays($targetDate, false);

                //         if ($targetDate->isPast()) {
                //             return 'danger';
                //         }

                //         if ($diff <= 2) {
                //             return 'warning';
                //         }

                //         return 'success';
                //     })
                //     ->sortable(),

                // TextColumn::make('catatanProgramKerja.catatan')
                //     ->label('Catatan pengajuan')
                //     ->default('-')
                //     ->bulleted()
                //     ->limitList(2)
                //     ->expandableLimitedList(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit/division')
                    ->relationship('organization', 'nama_organization'),
            ])
            ->recordUrl(null)
            ->recordActions([
                // Action::make('Reject project')
                //     ->color('danger')
                //     ->visible(
                //         fn(ProgramKerja $record) =>
                //         $user->hasRole('KEPALA_UNIT')
                //             && $record->status_approval == StatusApproval::DIAJUKAN
                //     )
                //     ->url(fn(ProgramKerja $record) => route('filament.admin.resources.program-kerjas.reject', [
                //         'record' => $record->id,
                //     ])),

                // ApproveProgramKerjaAction::make(),
                Action::make('ajukanProgramKU')
                    ->label('Ajukan project')
                    ->icon('heroicon-s-check-circle')
                    ->color('primary')
                    ->visible(fn(ProgramKerja $record) => $user->hasRole('KEPALA_UNIT') && $record->status_approval === StatusApproval::DIAPPROVE_KEPALA_UNIT)
                    ->requiresConfirmation()
                    ->modalHeading('Ajukan project ke Pelaksana Harian (ED)?')
                    ->action(function (ProgramKerja $record) {
                        app(ProgramKerjaStatusUpdater::class)->update(
                            record: $record,
                            toStatus: StatusApproval::DIAJUKAN_KE_PLH,
                            phase: 'Approved',
                            actor: auth()->user(),
                        );

                        Notification::make()->title('Project diajukan ke Pelaksana Harian (ED)')->success()->send();
                    })
                    ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('ajukanProgramKU')
                        ->label('Ajukan project')
                        ->icon('heroicon-s-check-circle')
                        ->color('warning')
                        ->visible(fn() => $user->hasRole('KEPALA_UNIT'))
                        ->requiresConfirmation()
                        ->modalHeading('Ajukan project ke Pelaksana Harian (ED)?')
                        ->action(function (Collection $records) {
                            $updatedCount = 0;
                            $updater = app(ProgramKerjaStatusUpdater::class);

                            $records->each(function ($record) use (&$updatedCount, $updater) {
                                if ($record->status_approval == StatusApproval::DIAPPROVE_KEPALA_UNIT) {
                                    try {
                                        $updater->update(
                                            record: $record,
                                            toStatus: StatusApproval::DIAJUKAN_KE_PLH,
                                            phase: 'Approved',
                                            actor: auth()->user(),
                                            enforceTransition: true
                                        );

                                        $updatedCount++;
                                    } catch (\Throwable $th) {
                                        // tetap silent seperti kode asli
                                    }
                                }
                            });

                            Notification::make()
                                ->title(
                                    $updatedCount > 0
                                        ? "{$updatedCount} Project diajukan ke Pelaksana Harian (ED)"
                                        : 'Tidak ada project yang diajukan ke Pelaksana Harian (ED)'
                                )
                                ->{$updatedCount > 0 ? 'success' : 'warning'}()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion()
                        ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),

                    // BulkAction::make('approveProgramKU')
                    //     ->label('Approve Project')
                    //     ->icon('heroicon-s-check-circle')
                    //     ->color('info')
                    //     ->visible(fn() => $user->hasRole('KEPALA_UNIT'))
                    //     ->requiresConfirmation()
                    //     ->modalHeading('Approve Project?')
                    //     ->action(function (Collection $records) {
                    //         $updatedCount = 0;
                    //         $updater = app(ProgramKerjaStatusUpdater::class);

                    //         $records->each(function ($record) use (&$updatedCount, $updater) {
                    //             if ($record->status_approval == StatusApproval::DIAJUKAN) {
                    //                 try {
                    //                     $updater->update(
                    //                         record: $record,
                    //                         toStatus: StatusApproval::DIAPPROVE_KEPALA_UNIT,
                    //                         phase: 'Approved',
                    //                         actor: auth()->user(),
                    //                         enforceTransition: true
                    //                     );

                    //                     // $revisiDeactivation->update(
                    //                     //     record: $record
                    //                     // );

                    //                     $updatedCount++;
                    //                 } catch (\Throwable $th) {
                    //                     // silent
                    //                 }
                    //             }
                    //         });

                    //         Notification::make()
                    //             ->title(
                    //                 $updatedCount > 0
                    //                     ? "{$updatedCount} Project di approve"
                    //                     : 'Tidak ada project yang di approve'
                    //             )
                    //             ->{$updatedCount > 0 ? 'success' : 'warning'}()
                    //             ->send();
                    //     })
                    //     ->deselectRecordsAfterCompletion()
                    //     ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),
                ]),
            ])
            ->defaultSort('batas_waktu_diapprove', 'asc');
    }
}

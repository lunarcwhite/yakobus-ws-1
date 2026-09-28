<?php

namespace App\Filament\Resources\ApprovalProgramKerjas\Tables;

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
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;

class ApprovalProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();
        $isPlh = $user?->hasRole('PLH');

        $baseQuery = QueryUtils::applyAccessControl(ProgramKerja::query(), null)
            ->with([
                'organization',
                'kategoriOutcome.penjadwalanKategori',
                'tanggalPelaksanaanKegiatan.sasaranPeserta',
                'tanggalPelaksanaanKegiatan.biWeeklyDates',
                'anggaranProgramKerja',
                'aktor.peran',
                'aktor.employee',
            ])
            ->where(function ($query) use ($isPlh) {
                if ($isPlh) {
                    $query->where('status_approval', StatusApproval::DIAJUKAN_KE_PLH);
                } else {
                    $query->where('status_approval', StatusApproval::DIAJUKAN);
                }
            })
            ->when(
                $user && ! $user->hasRole('SUPER_ADMIN') && ! $isPlh,
                fn($query) => $query->whereIn('id_organization', $user->organizationIds())
            );

        return $table
            ->description(fn() => new HtmlString(
                FormatAngkaJadiMataUang::rupiahHtml(
                    amount: BudgetStat::getGrandTotal([
                        'organization_id' => $user->hasRole(['PLH', 'SUPER_ADMIN'])
                            ? null
                            : $user->organizationId(),
                    ]),
                    label: $user->hasRole(['PLH', 'SUPER_ADMIN'])
                        ? 'Total Budget Seluruh Unit'
                        : 'Total Budget ' . ($user->unitName() ?? 'Unit'),
                )
                    . "<div style='margin-top:6px;'>"
                    . (PlafonBadgeHelper::make($user->organizationId())?->toHtml() ?? '')
                    . '</div>'
            ))
            ->query($baseQuery)
            ->headerActions([
                CekRenstraAction::make($user),
                ExecutiveDirectorNotesAction::make('header'),
            ])
            ->columns([
                ValidasiJadwalText::textColumn($user),

                TextColumn::make('nama_program_kerja')
                    ->getStateUsing(fn(ProgramKerja $record) => DisplayProjectHelper::make($record))

                    ->label('Nama project')
                    ->searchable(),

                TextColumn::make('anggaran_project')
                    ->label('Budget project')
                    ->default(0)
                    ->money('IDR')
                    ->state(fn(ProgramKerja $record) => DisplayBudgetProjectHelper::make($record))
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

                TextColumn::make('batas_waktu_diapprove')
                    ->hidden(fn() => $user->hasRole('PLH'))
                    ->label('Sisa Hari Approval')
                    ->badge()
                    ->formatStateUsing(function ($state, ProgramKerja $record) {
                        if (in_array($record->status_approval, [StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH], true)) {
                            return 'Rejected';
                        }

                        if (
                            in_array($record->status_approval, [StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAJUKAN_KE_PLH], true) &&
                            ! empty($record->stamps_diapprove_kepala_unit)
                        ) {
                            return 'Sudah di approve';
                        }

                        if (empty($state)) {
                            return '-';
                        }

                        $targetDate = Carbon::parse($state)->endOfDay();
                        $now = now();

                        $diff = $now->diffInWeekdays($targetDate, false);

                        if ($diff < 0) {
                            return 'Terlewat ' . abs($diff) . ' hari kerja';
                        }

                        if ($diff === 0) {
                            return $now->isWeekend() ? 'Libur' : 'Hari ini';
                        }

                        return $diff . ' Hari tersisa';
                    })
                    ->color(function ($state, ProgramKerja $record) {
                        if (in_array($record->status_approval, [StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH], true)) {
                            return 'danger';
                        }

                        if (empty($state)) {
                            return 'gray';
                        }

                        $targetDate = Carbon::parse($state)->endOfDay();
                        $now = now();

                        $diff = $now->diffInWeekdays($targetDate, false);

                        if ($targetDate->isPast()) {
                            return 'danger';
                        }

                        if ($diff <= 2) {
                            return 'warning';
                        }

                        return 'success';
                    })
                    ->sortable(),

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
                OrganizationSelectFilter::make(),
            ])
            ->recordUrl(null)
            ->recordActions([
                Action::make('Reject project')
                    ->color('danger')
                    ->visible(
                        fn(ProgramKerja $record) => $user->hasRole('KEPALA_UNIT')
                            && $record->status_approval == StatusApproval::DIAJUKAN
                    )
                    ->url(fn(ProgramKerja $record) => route('filament.admin.resources.program-kerjas.reject', [
                        'record' => $record->id,
                    ])),
                Action::make('Beri catatan')
                    ->color('info')
                    ->button()
                    ->visible(
                        fn(ProgramKerja $record) => $user->hasRole('PLH')
                            && $record->status_approval == StatusApproval::DIAJUKAN_KE_PLH
                    )
                    ->url(fn(ProgramKerja $record) => route('filament.admin.resources.program-kerjas.catatan', [
                        'record' => $record->id,
                    ])),

                ApproveProgramKerjaAction::make(),

                Action::make('approveProgramPlh')
                    ->label('Approve Project')
                    ->icon('heroicon-s-check-circle')
                    ->color('success')
                    ->visible(fn(ProgramKerja $record) => $user->hasRole('PLH') && $record->status_approval == StatusApproval::DIAJUKAN_KE_PLH)
                    ->requiresConfirmation()
                    ->modalHeading('Approve Project?')
                    ->action(function (ProgramKerja $record) {
                        app(ProgramKerjaStatusUpdater::class)->update(
                            record: $record,
                            toStatus: StatusApproval::DIAPPROVE_PLH,
                            phase: 'Approved',
                            actor: auth()->user(),
                        );
                        Notification::make()->title('Project Approved')->success()->send();
                    })
                    ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),

                Action::make('rejectProgramPlh')
                    ->label('Reject Project')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->visible(fn(ProgramKerja $record) => $user->hasRole('PLH') && $record->status_approval == StatusApproval::DIAJUKAN_KE_PLH)
                    ->requiresConfirmation()
                    ->modalHeading('Reject Project?')
                    ->action(function (ProgramKerja $record) {
                        app(ProgramKerjaStatusUpdater::class)->update(
                            record: $record,
                            toStatus: StatusApproval::DIREJECT_PLH,
                            phase: 'Rejected',
                            actor: auth()->user(),
                        );
                        Notification::make()->title('Project Rejected')->success()->send();
                    })
                    ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),
                // Action::make('ajukanProgramKU')
                //     ->label('Ajukan project')
                //     ->icon('heroicon-s-check-circle')
                //     ->color('primary')
                //     ->visible(fn(ProgramKerja $record) => $user->hasRole('KEPALA_UNIT') && $record->status_approval === StatusApproval::DIAPPROVE_KEPALA_UNIT)
                //     ->requiresConfirmation()
                //     ->modalHeading('Ajukan project ke Executive Director?')
                //     ->action(function (ProgramKerja $record) {
                //         app(ProgramKerjaStatusUpdater::class)->update(
                //             record: $record,
                //             toStatus: StatusApproval::DIAJUKAN_KE_PLH,
                //             phase: 'Approved',
                //             actor: auth()->user(),
                //         );

                //         Notification::make()->title('Project diajukan ke Executive Director')->success()->send();
                //     })
                //     ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // BulkAction::make('ajukanProgramKU')
                    //     ->label('Ajukan project')
                    //     ->icon('heroicon-s-check-circle')
                    //     ->color('warning')
                    //     ->visible(fn() => $user->hasRole('KEPALA_UNIT'))
                    //     ->requiresConfirmation()
                    //     ->modalHeading('Ajukan project ke Executive Director?')
                    //     ->action(function (Collection $records) {
                    //         $updatedCount = 0;
                    //         $updater = app(ProgramKerjaStatusUpdater::class);

                    //         $records->each(function ($record) use (&$updatedCount, $updater) {
                    //             if ($record->status_approval == StatusApproval::DIAPPROVE_KEPALA_UNIT) {
                    //                 try {
                    //                     $updater->update(
                    //                         record: $record,
                    //                         toStatus: StatusApproval::DIAJUKAN_KE_PLH,
                    //                         phase: 'Approved',
                    //                         actor: auth()->user(),
                    //                         enforceTransition: true
                    //                     );

                    //                     $updatedCount++;
                    //                 } catch (\Throwable $th) {
                    //                     // tetap silent seperti kode asli
                    //                 }
                    //             }
                    //         });

                    //         Notification::make()
                    //             ->title(
                    //                 $updatedCount > 0
                    //                     ? "{$updatedCount} Project diajukan ke Executive Director"
                    //                     : 'Tidak ada project yang diajukan ke Executive Director'
                    //             )
                    //             ->{$updatedCount > 0 ? 'success' : 'warning'}()
                    //             ->send();
                    //     })
                    //     ->deselectRecordsAfterCompletion()
                    //     ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),

                    BulkAction::make('approveProgramKU')
                        ->label('Approve Project')
                        ->icon('heroicon-s-check-circle')
                        ->color('info')
                        ->visible(fn() => $user->hasRole('KEPALA_UNIT'))
                        ->requiresConfirmation()
                        ->modalHeading('Approve Project?')
                        ->action(function (Collection $records) {
                            $updatedCount = 0;
                            $updater = app(ProgramKerjaStatusUpdater::class);

                            $records->each(function ($record) use (&$updatedCount, $updater) {
                                if ($record->status_approval == StatusApproval::DIAJUKAN) {
                                    try {
                                        $updater->update(
                                            record: $record,
                                            toStatus: StatusApproval::DIAPPROVE_KEPALA_UNIT,
                                            phase: 'Approved',
                                            actor: auth()->user(),
                                            enforceTransition: true
                                        );

                                        // $revisiDeactivation->update(
                                        //     record: $record
                                        // );

                                        $updatedCount++;
                                    } catch (\Throwable $th) {
                                        // silent
                                    }
                                }
                            });

                            Notification::make()
                                ->title(
                                    $updatedCount > 0
                                        ? "{$updatedCount} Project di approve"
                                        : 'Tidak ada project yang di approve'
                                )
                                ->{$updatedCount > 0 ? 'success' : 'warning'}()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion()
                        ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),

                    BulkAction::make('approveProgramPlhBulk')
                        ->label('Approve Project')
                        ->icon('heroicon-s-check-circle')
                        ->color('success')
                        ->visible(fn() => $user->hasRole('PLH'))
                        ->requiresConfirmation()
                        ->modalHeading('Approve Project?')
                        ->action(function (Collection $records) {
                            $updatedCount = 0;
                            $updater = app(ProgramKerjaStatusUpdater::class);

                            $records->each(function ($record) use (&$updatedCount, $updater) {
                                if ($record->status_approval == StatusApproval::DIAJUKAN_KE_PLH) {
                                    try {
                                        $updater->update(
                                            record: $record,
                                            toStatus: StatusApproval::DIAPPROVE_PLH,
                                            phase: 'Approved',
                                            actor: auth()->user(),
                                            enforceTransition: true
                                        );

                                        $updatedCount++;
                                    } catch (\Throwable $th) {
                                        // silent
                                    }
                                }
                            });

                            Notification::make()
                                ->title(
                                    $updatedCount > 0
                                        ? "{$updatedCount} Project di approve"
                                        : 'Tidak ada project yang di approve'
                                )
                                ->{$updatedCount > 0 ? 'success' : 'warning'}()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion()
                        ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),

                    BulkAction::make('rejectProgramPlhBulk')
                        ->label('Reject Project')
                        ->icon('heroicon-m-x-circle')
                        ->color('danger')
                        ->visible(fn() => $user->hasRole('PLH'))
                        ->requiresConfirmation()
                        ->modalHeading('Reject Project?')
                        ->action(function (Collection $records) {
                            $updatedCount = 0;
                            $updater = app(ProgramKerjaStatusUpdater::class);

                            $records->each(function ($record) use (&$updatedCount, $updater) {
                                if ($record->status_approval == StatusApproval::DIAJUKAN_KE_PLH) {
                                    try {
                                        $updater->update(
                                            record: $record,
                                            toStatus: StatusApproval::DIREJECT_PLH,
                                            phase: 'Rejected',
                                            actor: auth()->user(),
                                            enforceTransition: true
                                        );

                                        $updatedCount++;
                                    } catch (\Throwable $th) {
                                        // silent
                                    }
                                }
                            });

                            Notification::make()
                                ->title(
                                    $updatedCount > 0
                                        ? "{$updatedCount} Project di reject"
                                        : 'Tidak ada project yang di reject'
                                )
                                ->{$updatedCount > 0 ? 'success' : 'warning'}()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion()
                        ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),
                ]),
            ])
            ->defaultSort('batas_waktu_diapprove', 'asc')
            ->emptyStateHeading('Tidak Ada Project yang Perlu Direview')
            ->emptyStateDescription('Anda sudah mengulas semua project atau belum ada pengajuan baru yang membutuhkan persetujuan.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->emptyStateActions([
                Action::make('kembaliKePlh')
                    ->label('Kembali ke Unit Approval')
                    ->icon('heroicon-m-arrow-left')
                    ->button()
                    ->visible(fn() => auth()->user()?->hasRole('PLH'))
                    ->url(fn() => route('filament.admin.resources.approval-program-kerja-p-l-h-s.index')),
            ]);
    }
}

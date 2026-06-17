<?php

namespace App\Utils\Event;

use App\Enums\FasePerencanaan;
use App\Enums\StatusApprovalProposal;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;

class EventPlanningHelper
{
    /**
     * Resolve the TanggalPelaksanaanKegiatan (blueprint) from any supported record.
     * For TanggalFrekuensiPelaksanaanProject, we route through the parent blueprint.
     */
    private static function resolveBlueprint(Model $record): TanggalPelaksanaanKegiatan
    {
        if ($record instanceof TanggalFrekuensiPelaksanaanProject) {
            return $record->tanggalPelaksanaanKegiatan;
        }

        return $record;
    }

    /**
     * Build the catatan (notes) action for any planning phase.
     * Works for both TanggalPelaksanaanKegiatan and TanggalFrekuensiPelaksanaanProject.
     */
    public static function catatanAction(string $name, FasePerencanaan $fase, string $modalHeading): Action
    {
        return Action::make($name)
            ->fillForm(fn(Model $record): array => [
                'catatanEvent' => self::resolveBlueprint($record)->catatanEvent()
                    ->where('fase_perencanaan', $fase)
                    ->where('created_by', auth()->user()->id)
                    ->get()
                    ->map(fn($item) => [
                        'catatan' => $item->catatan,
                        'created_by' => $item->created_by,
                        'fase_perencanaan' => $item->fase_perencanaan
                    ])
                    ->toArray(),
            ])
            ->color('gray')
            ->label('Tambah atau lihat catatan')
            ->icon('heroicon-m-pencil-square')
            ->button()
            ->requiresConfirmation()
            ->modalWidth('4xl')
            ->schema([
                RepeatableEntry::make('createdCatatan')
                    ->label('Catatan yang dibuat')
                    ->getStateUsing(
                        fn(Model $record): array =>
                        self::resolveBlueprint($record)->catatanEvent()
                            ->where('fase_perencanaan', $fase)
                            ->get()
                            ->map(fn($item) => [
                                'catatan' => $item->catatan,
                                'created_by' => $item->user?->name ?? 'User Tidak Ditemukan',
                                'created_at' => $item->created_at,
                            ])
                            ->toArray()
                    )
                    ->table([
                        TableColumn::make('Catatan'),
                        TableColumn::make('Dibuat oleh'),
                        TableColumn::make('Dibuat tanggal')
                    ])
                    ->schema([
                        TextEntry::make('catatan')
                            ->label('Catatan event')
                            ->multiLineFormat(),
                        TextEntry::make('created_by'),
                        TextEntry::make('created_at')
                    ]),
                Repeater::make('catatanEvent')
                    ->reorderable(false)
                    ->hiddenLabel()
                    ->collapsible()
                    ->collapsed()
                    ->addActionLabel('Tambah Catatan')
                    ->live(true)
                    ->itemLabel(function (array $state): string {
                        $catatan = 'Catatan event';
                        if (! empty($state['catatan'])) {
                            $catatan = $state['catatan'];
                        }

                        return $catatan;
                    })
                    ->schema([
                        Hidden::make('created_by')
                            ->default(function () {
                                return auth()->user()->id;
                            }),
                        Hidden::make('fase_perencanaan')
                            ->default(function () use ($fase) {
                                return $fase;
                            }),
                        Textarea::make('catatan')
                            ->label('Catatan event')
                            ->rows(3)
                            ->required(),
                    ]),
            ])
            ->modalHeading($modalHeading)
            ->action(function (array $data, Model $record) use ($fase): void {
                $blueprint = self::resolveBlueprint($record);

                if (! empty($data['catatanEvent'])) {
                    // 1. Hapus catatan lama agar tidak duplikat
                    $blueprint->catatanEvent()
                        ->where('fase_perencanaan', $fase)
                        ->where('created_by', auth()->user()->id)
                        ->delete();

                    // 2. Simpan ulang semua catatan dari repeater
                    $blueprint->catatanEvent()->createMany($data['catatanEvent']);
                } else {
                    // Jika user menghapus semua repeater, hapus juga di database
                    $blueprint->catatanEvent()
                        ->where('fase_perencanaan', $fase)
                        ->where('created_by', auth()->user()->id)
                        ->delete();
                }
                Notification::make()
                    ->title('Catatan berhasil diperbarui')
                    ->success()
                    ->send();
            })
            ->closeModalByClickingAway(false);
    }

    /**
     * Check if the current user (PIC) can edit – used only for TanggalPelaksanaanKegiatan.
     */
    public static function canEdit(TanggalPelaksanaanKegiatan $record): bool
    {
        // 1. Cek Role: Jika bukan PIC, langsung sembunyikan (return false)
        if (! auth()->user()->hasRole('PIC')) {
            return false;
        }

        // 2. Cek apakah relasi approvalProposal sudah ada di database
        $hasProposal = $record->approvalProposal()->exists();

        // Jika belum ada proposal sama sekali (null), tampilkan tombol
        if (! $hasProposal) {
            return true;
        }

        // 3. Jika proposal sudah ada, cek langsung ke database apakah statusnya Reject
        return $record->approvalProposal()
            ->whereIn('status_approved', StatusApprovalProposal::rejected())
            ->exists();
    }

    /**
     * Count unread notes for any supported record type.
     * For TanggalFrekuensiPelaksanaanProject, reads from the parent blueprint.
     */
    public static function getUnreadNotesCount(Model $record, FasePerencanaan $fase): int
    {
        return self::resolveBlueprint($record)->catatanEvent()
            ->where('fase_perencanaan', $fase)
            ->whereNot('created_by', auth()->user()->id)
            ->count();
    }

    /**
     * Build the empty state footer action (add/view data button).
     */
    public static function emptyStateFooterAction(string $name, array $statusData, string $url): Action
    {
        return Action::make($name)
            ->visible(function (Model $record) {
                if ($record instanceof TanggalFrekuensiPelaksanaanProject) {
                    return auth()->user()->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']) &&
                        ($record->status_perencanaan === null || $record->status_perencanaan === \App\Enums\StatusPerencanaan::REJECTED);
                }
                return auth()->user()->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN']);
            })
            ->label('Tambah Data')
            ->url($url)
            ->color($statusData['color'])
            ->icon('heroicon-m-plus');
    }

    /**
     * Build the edit action – for blueprint only (uses canEdit).
     */
    public static function editAction(string $name, string $label, string $url): Action
    {
        return Action::make($name)
            ->hidden(fn() => auth()->user()->hasRole(['KEPALA_UNIT', 'KEUANGAN', 'UNIT']))
            ->visible(fn(TanggalPelaksanaanKegiatan $record) => self::canEdit($record))
            ->label($label)
            ->icon('heroicon-m-pencil-square')
            ->url($url);
    }

    /**
     * Copy data from TanggalPelaksanaanKegiatan to its first TanggalFrekuensiPelaksanaanProject.
     */
    public static function copyDataToFirstFrekuensi(TanggalPelaksanaanKegiatan $event): void
    {
        EventDataSyncHelper::copyDataToFirstFrekuensi($event);
    }

    /**
     * Check if budget change exceeds 20%
     */
    public static function checkBudgetRule(TanggalPelaksanaanKegiatan $event): array
    {
        return EventBudgetRuleHelper::checkBudgetRule($event);
    }

    /**
     * Cek konflik jadwal event berdasarkan tanggal frekuensi aktual.
     * Return null jika tidak ada konflik, atau HTML string jika ada.
     */
    public static function checkScheduleConflict(TanggalPelaksanaanKegiatan $event): ?string
    {
        return EventScheduleConflictHelper::checkScheduleConflict($event);
    }

    /**
     * Cek konflik jadwal dari form state (saat edit, sebelum simpan).
     */
    public static function checkScheduleConflictFromFormState(array $formState, TanggalPelaksanaanKegiatan $record): ?string
    {
        return EventScheduleConflictHelper::checkScheduleConflictFromFormState($formState, $record);
    }

    /**
     * Return badge info untuk kolom tabel.
     */
    public static function getScheduleConflictBadge(TanggalPelaksanaanKegiatan $event): array
    {
        return EventScheduleConflictHelper::getScheduleConflictBadge($event);
    }

    /**
     * Return Tab for displaying scheduling conflicts.
     */
    public static function jadwalBentrokTab(): Tab
    {
        return EventScheduleConflictHelper::jadwalBentrokTab();
    }

    /**
     * Copy sasaran peserta to all periodic frequency dates.
     */
    public static function copyPesertaToDateFrekuensi(TanggalPelaksanaanKegiatan $event): void
    {
        EventDataSyncHelper::copyPesertaToDateFrekuensi($event);
    }

    /**
     * Copy data from Planning to Preparation phase for a specific frequency record.
     */
    public static function copyPlanningToPreparation(TanggalFrekuensiPelaksanaanProject $record): void
    {
        EventDataSyncHelper::copyPlanningToPreparation($record);
    }

    /**
     * Return TextColumn Filament untuk aturan bisnis budget.
     */
    public static function getRuleBisnisColumn(bool $showDetailsAlways = false): \Filament\Tables\Columns\TextColumn
    {
        return \Filament\Tables\Columns\TextColumn::make('rule_bisnis')
            ->label('Aturan bisnis')
            ->getStateUsing(function (Model $record) use ($showDetailsAlways) {
                $orgId = $record->programKerja?->id_organization;
                $warning = '';
                if ($orgId) {
                    $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($orgId);
                    $details = 'Total Real Unit: Rp ' . number_format($check['total'], 0, ',', '.') . ' / Baseline: Rp ' . number_format($check['baseline'], 0, ',', '.') . ' (' . round($check['percentage'], 1) . '%)';
                    if ($check['exceeds']) {
                        $warning = '⚠️ WARNING: Total Anggaran Unit Melebihi Batas 5% Baseline (' . round($check['percentage'], 1) . '%)!';
                        if ($showDetailsAlways) {
                            $warning .= " \n" . $details;
                        }
                    } elseif ($showDetailsAlways) {
                        $warning = $details;
                    }
                }
                $ruleMessage = self::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['message'];
                return $warning ? $warning . " \n" . $ruleMessage : $ruleMessage;
            })
            ->color(function (Model $record) {
                $orgId = $record->programKerja?->id_organization;
                if ($orgId) {
                    $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($orgId);
                    if ($check['exceeds']) {
                        return 'danger';
                    }
                }
                return self::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['color'];
            })
            ->icon(function (Model $record) {
                $orgId = $record->programKerja?->id_organization;
                if ($orgId) {
                    $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($orgId);
                    if ($check['exceeds']) {
                        return 'heroicon-m-exclamation-triangle';
                    }
                }
                return self::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['icon'];
            })
            ->wrap();
    }

    /**
     * Return SelectFilter Filament untuk quartal.
     */
    public static function getQuartalFilter(): \Filament\Tables\Filters\SelectFilter
    {
        return \Filament\Tables\Filters\SelectFilter::make('quartal_filter')
            ->label('Filter Quartal')
            ->indicator('Quartal')
            ->options(function () {
                return \App\Models\QuartalDate::all()->mapWithKeys(function ($q) {
                    $start = \Illuminate\Support\Carbon::parse($q->tanggal_mulai)->format('d M');
                    $end = \Illuminate\Support\Carbon::parse($q->tanggal_selesai)->format('d M');
                    return [$q->id => "{$q->nama_quartal} ({$start} - {$end})"];
                });
            })
            ->query(function (\Illuminate\Database\Eloquent\Builder $query, array $data): \Illuminate\Database\Eloquent\Builder {
                if (!empty($data['value'])) {
                    $quartal = \App\Models\QuartalDate::find($data['value']);

                    if ($quartal) {
                        $start = \Illuminate\Support\Carbon::parse($quartal->tanggal_mulai)->format('m-d');
                        $end = \Illuminate\Support\Carbon::parse($quartal->tanggal_selesai)->format('m-d');

                        return $query->whereHas('tanggalPelaksanaanKegiatan', function (\Illuminate\Database\Eloquent\Builder $q) use ($start, $end) {
                            if ($start > $end) {
                                $q->where(function ($subQ) use ($start, $end) {
                                    $subQ->whereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') >= ?", [$start])
                                        ->orWhereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') <= ?", [$end]);
                                });
                            } else {
                                $q->whereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') >= ?", [$start])
                                    ->whereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') <= ?", [$end]);
                            }
                        });
                    }
                }

                return $query;
            });
    }
}


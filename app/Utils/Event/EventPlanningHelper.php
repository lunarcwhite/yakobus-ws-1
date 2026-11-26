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
        // 1. Cek Role: PIC, PIC_EVENT, atau SUPER_ADMIN
        if (! auth()->user()->hasRole(['PIC', 'PIC_EVENT', 'SUPER_ADMIN'])) {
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
     * Sinkronisasi aman untuk frekuensi pertama event yang proposalnya sudah DIAPPROVE_FINANCE.
     */
    public static function syncApprovedFirstFrequency(TanggalPelaksanaanKegiatan $event): bool
    {
        return EventDataSyncHelper::syncApprovedFirstFrequency($event);
    }

    /**
     * Sinkronkan seluruh event yang proposalnya DIAPPROVE_FINANCE namun frekuensi pertamanya belum APPROVED.
     */
    public static function syncAllApprovedFirstFrequencies(): int
    {
        return EventDataSyncHelper::syncAllApprovedFirstFrequencies();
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
    public static function copyPlanningToPreparation(TanggalFrekuensiPelaksanaanProject $record, bool $preserveExistingTimeline = false): void
    {
        EventDataSyncHelper::copyPlanningToPreparation($record, $preserveExistingTimeline);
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
     * @deprecated Gunakan \App\Filament\Filters\QuartalSelectFilter langsung.
     */
    public static function getQuartalFilter(bool $withDefault = false): \Filament\Tables\Filters\SelectFilter
    {
        $filter = \App\Filament\Filters\QuartalSelectFilter::make()
            ->forRelationship('tanggalPelaksanaanKegiatan', 'tanggal_mulai_kegiatan');

        if (!$withDefault) {
            $filter->withoutDefault();
        }

        return $filter;
    }

    /**
     * Membangun daftar opsi event sumber untuk penarikan data perencanaan (Opsi 3).
     * Hanya mengambil event yang perencanaannya sudah disetujui (Approved),
     * disertai label tanggal pelaksanaan dan status penyelesaian (Approved / Selesai LPJ).
     *
     * @param Model|null $record Record context form saat ini (bisa TanggalPelaksanaanKegiatan atau TanggalFrekuensiPelaksanaanProject)
     * @param string $sourceModel Nama kelas model sumber data (biasanya TanggalPelaksanaanKegiatan::class)
     * @param string $labelField Nama kolom yang dijadikan dasar nama event (default: 'nama_kegiatan')
     * @param string $programField Nama foreign key program kerja (default: 'id_program_kerja')
     * @param array|string|null $relasi Relasi prasyarat (whereHas)
     * @param bool $doesntHaveIdProgramKerja True jika record saat ini adalah child/frekuensi yang tidak memiliki id_program_kerja langsung
     * @return array<int|string, string>
     */
    public static function getSourceEventOptions(
        ?Model $record,
        string $sourceModel,
        string $labelField = 'nama_kegiatan',
        string $programField = 'id_program_kerja',
        array|string|null $relasi = null,
        bool $doesntHaveIdProgramKerja = false
    ): array {
        if (!$record) {
            return [];
        }

        $query = $sourceModel::query();

        // 1. Filter Program Kerja & Hindari Self-Reference
        if ($doesntHaveIdProgramKerja) {
            $programKerjaId = $record->tanggalPelaksanaanKegiatan?->{$programField};
            if (!$programKerjaId) {
                return [];
            }
            $query->where($programField, $programKerjaId);
        } else {
            $programKerjaId = $record->{$programField} ?? null;
            if (!$programKerjaId) {
                return [];
            }
            $query->where($programField, $programKerjaId)
                ->where('id', '!=', $record->id);
        }

        // 2. Filter relasi prasyarat (jika ada)
        if ($relasi) {
            foreach ((array) $relasi as $r) {
                $query->whereHas($r);
            }
        }

        // 3. Filter Opsi 3: Hanya ambil perencanaan yang sudah APPROVED
        if ($sourceModel === TanggalPelaksanaanKegiatan::class || is_subclass_of($sourceModel, TanggalPelaksanaanKegiatan::class)) {
            $query->whereHas('tanggalFrekuensiPelaksanaanProject', function ($q) {
                $q->where('status_perencanaan', \App\Enums\StatusPerencanaan::APPROVED);
            });
        } elseif (in_array('status_perencanaan', (new $sourceModel)->getFillable(), true)) {
            $query->where('status_perencanaan', \App\Enums\StatusPerencanaan::APPROVED);
        }

        // 4. Eager load relasi frekuensi untuk formatting label
        if (method_exists($sourceModel, 'tanggalFrekuensiPelaksanaanProject')) {
            $query->with('tanggalFrekuensiPelaksanaanProject');
        }

        // 5. Bangun map opsi dropdown: Nama Event - Tanggal (Status)
        return $query->get()->mapWithKeys(function ($item) use ($labelField) {
            $nama = $item->{$labelField} ?? $item->nama_kegiatan ?? 'Event';

            // Rentang Tanggal
            $tglRange = null;
            if (!empty($item->tanggal_mulai_kegiatan) && !empty($item->tanggal_selesai_kegiatan)) {
                $tglRange = \App\Utils\Formater\FormatRangeTanggal::format($item->tanggal_mulai_kegiatan, $item->tanggal_selesai_kegiatan, false);
            } elseif (!empty($item->tanggal_mulai) && !empty($item->tanggal_selesai)) {
                $tglRange = \App\Utils\Formater\FormatRangeTanggal::format($item->tanggal_mulai, $item->tanggal_selesai, false);
            }

            // Status LPJ / Approved
            $hasLpj = false;
            if ($item->relationLoaded('tanggalFrekuensiPelaksanaanProject')) {
                $hasLpj = $item->tanggalFrekuensiPelaksanaanProject->contains(fn($f) => $f->lpj_submitted_at !== null);
            } elseif (isset($item->lpj_submitted_at)) {
                $hasLpj = $item->lpj_submitted_at !== null;
            }

            $statusText = $hasLpj ? 'Approved / Selesai LPJ' : 'Approved';

            $fullLabel = $tglRange
                ? "{$nama} - {$tglRange} ({$statusText})"
                : "{$nama} ({$statusText})";

            return [$item->id => $fullLabel];
        })->toArray();
    }
}

<?php

namespace App\Filament\Helpers;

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
            ->whereIn('status_approved', [
                StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                StatusApprovalProposal::DIREJECT_FINANCE,
            ])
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
            ->visible(function () {
                return auth()->user()->hasRole(['PIC', 'SUPER_ADMIN']);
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
}

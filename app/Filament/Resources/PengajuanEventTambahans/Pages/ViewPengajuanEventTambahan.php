<?php

namespace App\Filament\Resources\PengajuanEventTambahans\Pages;

use App\Enums\StatusPengajuanEventTambahan as Status;
use App\Filament\Actions\EventTambahanAction;
use App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\PengajuanEventTambahan;
use App\Services\Event\PengajuanEventTambahanService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;

class ViewPengajuanEventTambahan extends ViewRecord
{
    protected static string $resource = PengajuanEventTambahanResource::class;

    protected static ?string $title = 'Detail Pengajuan Event Tambahan';

    protected function getHeaderActions(): array
    {
        $actions = [\App\Utils\Help\ContextualHelpAction::forPage(static::class), EventTambahanAction::make(edit: true)];
        $actions[] = Action::make('ajukanKeKepalaUnit')
            ->label('Ajukan ke Kepala Unit')
            ->icon('heroicon-o-paper-airplane')
            ->color('success')
            ->visible(function (PengajuanEventTambahan $record) {
                $actor = auth()->user();

                return $actor !== null && app(PengajuanEventTambahanService::class)->canEdit($actor, $record);
            })
            ->requiresConfirmation()
            ->modalHeading('Ajukan ke Kepala Unit?')
            ->modalDescription('Data yang sudah tersimpan akan diajukan dan dikunci untuk pemeriksaan Kepala Unit. Gunakan Ubah / Ajukan jika rincian masih perlu diperbaiki.')
            ->modalSubmitActionLabel('Ajukan ke Kepala Unit')
            ->action(function (PengajuanEventTambahan $record) {
                $actor = auth()->user();
                abort_unless($actor !== null, 403);
                EventTambahanAction::withValidationNotice(fn () => app(PengajuanEventTambahanService::class)->submit($actor, $record->id));
                $this->record->refresh();
                \Filament\Notifications\Notification::make()->success()->title('Pengajuan diteruskan ke Kepala Unit')->send();
            });
        $approvals = [];
        foreach (['unit' => Status::MENUNGGU_KEPALA_UNIT, 'ed' => Status::MENUNGGU_ED] as $stage => $status) {
            foreach ([true, false] as $approve) {
                $approvals[] = Action::make(($approve ? 'setujui_' : 'tolak_').$stage)
                    ->label($approve ? ($stage === 'unit' ? 'Setujui dan Teruskan ke ED' : 'Setujui Penambahan Event') : 'Tolak ('.($stage === 'unit' ? 'Kepala Unit' : 'ED').')')
                    ->color($approve ? 'success' : 'danger')->requiresConfirmation()
                    ->schema([Textarea::make('catatan')->label($approve ? 'Catatan keputusan (opsional)' : 'Catatan keputusan')->required(! $approve)->maxLength(10000)])
                    ->visible(function (PengajuanEventTambahan $record) use ($stage, $status) {
                        $actor = auth()->user();

                        return $actor !== null && $record->status === $status && ($stage === 'ed'
                            ? $actor->hasRole('PLH')
                            : $actor->hasRole('KEPALA_UNIT') && in_array($record->programKerja?->id_organization, $actor->organizationIds()));
                    })
                    ->action(function (array $data, PengajuanEventTambahan $record) use ($stage, $approve) {
                        $actor = auth()->user();
                        abort_unless($actor, 403);
                        $service = app(PengajuanEventTambahanService::class);
                        EventTambahanAction::withValidationNotice(function () use ($stage, $service, $actor, $record, $approve, $data) {
                            if ($stage === 'ed') {
                                $service->reviewEd($actor, $record->id, $approve, $data['catatan'] ?? null);
                            } else {
                                $service->reviewUnit($actor, $record->id, $approve, $data['catatan'] ?? null);
                            }
                        });
                        $this->record->refresh();
                        $notification = \Filament\Notifications\Notification::make();
                        if ($approve) {
                            $notification->success()->title($stage === 'unit'
                                ? 'Pengajuan disetujui dan diteruskan ke ED'
                                : 'Penambahan event disetujui');
                        } else {
                            $notification->warning()->title($stage === 'unit'
                                ? 'Pengajuan ditolak oleh Kepala Unit'
                                : 'Pengajuan ditolak oleh ED');
                        }
                        $notification->send();
                    });
            }
        }
        $actions[] = \App\Filament\Actions\PageHeaderActionGroup::make('Persetujuan', $approvals);
        $actions[] = Action::make('bukaEvent')->label('Lanjutkan Perencanaan Event')->color('info')
            ->visible(function (PengajuanEventTambahan $record): bool {
                $actor = auth()->user();
                if ($actor === null || ! $actor->hasActiveRole(['PIC', 'PIC_EVENT']) || $record->trashed() || $record->status !== Status::DISETUJUI) {
                    return false;
                }
                $event = $record->event;
                if ($event === null || $event->is_active !== \App\Enums\StatusActiveEvent::ACTIVE) {
                    return false;
                }
                $employeeId = $actor->employee?->id;
                if ($employeeId === null) {
                    return false;
                }
                $isEventPic = $actor->hasActiveRole('PIC_EVENT') && $event->id_employee !== null && (int) $event->id_employee === (int) $employeeId;
                $isProjectPic = $actor->hasActiveRole('PIC') && $record->programKerja !== null
                    && $record->programKerja->aktor()->where('id_employee', $employeeId)
                        ->whereHas('peran', fn ($query) => $query->where('peran', 'PIC Project'))->exists();
                if (! $isEventPic && ! $isProjectPic) {
                    return false;
                }

                return TanggalPelaksanaanKegiatanResource::canAccess()
                    && TanggalPelaksanaanKegiatanResource::canView($event)
                    && TanggalPelaksanaanKegiatanResource::getRecordRouteBindingEloquentQuery()->whereKey($event->getKey())->exists();
            })
            ->url(fn (PengajuanEventTambahan $record) => TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id_tanggal_pelaksanaan_kegiatan]));
        $administration = [];
        $administration[] = Action::make('hapusEvent')->label('Hapus Event yang Belum Digunakan')->color('danger')
            ->visible(fn (PengajuanEventTambahan $record) => (auth()->user()?->hasRole('SUPER_ADMIN') ?? false) && $record->id_tanggal_pelaksanaan_kegiatan !== null)
            ->requiresConfirmation()->modalDescription('Hanya event yang belum memiliki proposal atau data proses lanjutan yang dapat dihapus. Jadwal dan budget awal dihapus; riwayat pengajuan tetap tersimpan. Jika sudah digunakan, batalkan/nonaktifkan event.')
            ->schema([Textarea::make('catatan')->required()->maxLength(10000)])
            ->action(function (array $data, PengajuanEventTambahan $record) {
                $actor = auth()->user();
                abort_unless($actor, 403);
                EventTambahanAction::withValidationNotice(fn () => app(PengajuanEventTambahanService::class)->deleteEvent($actor, $record->id_tanggal_pelaksanaan_kegiatan, $data['catatan']));
                $this->record->refresh();
            });
        foreach ([false, true] as $delete) {
            $administration[] = Action::make($delete ? 'hapusPengajuan' : 'batalkanPengajuan')
                ->label($delete ? 'Hapus Pengajuan' : 'Batalkan Pengajuan / Event')->color('danger')
                ->visible(fn (PengajuanEventTambahan $record) => (auth()->user()?->hasRole('SUPER_ADMIN') ?? false) && ! $record->trashed())
                ->requiresConfirmation()->modalDescription('Event yang sudah terbentuk dinonaktifkan. Data proposal, keuangan dan riwayat tetap disimpan. Penghapusan pengajuan memakai arsip (soft delete).')
                ->schema([Textarea::make('catatan')->required()->maxLength(10000)])
                ->action(function (array $data, PengajuanEventTambahan $record) use ($delete) {
                    $actor = auth()->user();
                    abort_unless($actor, 403);
                    app(PengajuanEventTambahanService::class)->remove($actor, $record->id, $data['catatan'], $delete);
                    if ($delete) {
                        return redirect(PengajuanEventTambahanResource::getUrl('index'));
                    }
                    $this->record->refresh();
                });
        }
        $actions[] = \App\Filament\Actions\PageHeaderActionGroup::make('Administrasi', $administration);

        return $actions;
    }
}

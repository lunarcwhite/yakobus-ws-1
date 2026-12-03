<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Actions\PageHeaderActionGroup;

use App\Filament\Pages\Event\ListFrekuensiLpj;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\BiWeeklyDates;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RealisasiAnggaranRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\NotaRealisasiAnggaranRelationManager;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Filament\Notifications\Notification;
use Filament\Forms\Components\TextInput;
use App\Enums\StatusApprovalProposal;
use App\Models\NotaPenggunaanAnggaran;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Event\SuperAdminLpjStatusHelper;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ViewLpj extends ViewRecord
{
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

    protected $listeners = [
        'linimasaUpdated' => 'refreshData',
    ];

    public function refreshData()
    {
        $this->record->refresh();
        $this->record->load('linimasaProgramKerja');
    }

    public function getAllRelationManagers(): array
    {
        return [
            'linimasa' => LinimasaEventFrekuensiRelationManager::class,
            'nota_realisasi_anggaran' => NotaRealisasiAnggaranRelationManager::class,
            'realisasi_anggaran' => RealisasiAnggaranRelationManager::class,
        ];
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Data Event';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            Action::make('import_penggunaan_anggaran')
                ->label('Import dari Penggunaan Budget')
                ->color('warning')
                ->icon('heroicon-o-arrow-down-on-square-stack')
                ->requiresConfirmation()
                ->modalHeading('Import Data Penggunaan Budget')
                ->modalDescription('Apakah Anda yakin ingin mengimport data dari Nota Penggunaan Budget dan Penggunaan Budget? Data baru akan ditambahkan tanpa menghapus data realisasi yang sudah ada.')
                ->action(function (Model $record) {
                    DB::transaction(function () use ($record) {
                        // 1. Map of old nota ID => new nota model
                        $notaMapping = [];

                        // 3. Get all old notas
                        $oldNotas = NotaPenggunaanAnggaran::where('id_tanggal_frekuensi_pelaksanaan_project', $record->id)->get();
                        foreach ($oldNotas as $oldNota) {
                            $newAttachment = null;
                            if ($oldNota->attachment && Storage::disk('public')->exists($oldNota->attachment)) {
                                $extension = pathinfo($oldNota->attachment, PATHINFO_EXTENSION);
                                $newAttachment = 'nota-attachments/' . uniqid() . '.' . $extension;
                                Storage::disk('public')->copy($oldNota->attachment, $newAttachment);
                            }

                            $newNota = \App\Models\NotaRealisasiAnggaran::create([
                                'id_tanggal_frekuensi_pelaksanaan_project' => $record->id,
                                'nama_nota' => $oldNota->nama_nota,
                                'deskripsi' => $oldNota->deskripsi,
                                'attachment' => $newAttachment,
                            ]);

                            // Sync categories
                            $newNota->kategoriItemAnggaran()->sync($oldNota->kategoriItemAnggaran->pluck('id'));

                            $notaMapping[$oldNota->id] = $newNota->id;
                        }

                        // 4. Get all old penggunaan anggarans
                        $penggunaans = \App\Models\PenggunaanAnggaran::where('id_tanggal_frekuensi_pelaksanaan_project', $record->id)->get();
                        foreach ($penggunaans as $p) {
                            \App\Models\RealisasiAnggaran::create([
                                'id_tgl_frekuensi' => $record->id,
                                'id_nota_realisasi_anggaran' => $notaMapping[$p->id_nota_penggunaan_anggaran] ?? null,
                                'id_item_anggaran' => $p->id_item_anggaran,
                                'keterangan' => $p->jenis_pembayaran,
                                'q1_kuantitas' => $p->kuantitas,
                                'id_satuan_kuantitas' => $p->id_satuan_kuantitas,
                                'q2_frekuensi' => $p->frekuensi,
                                'id_satuan_frekuensi' => $p->id_satuan_frekuensi,
                                'q3_volume' => $p->volume,
                                'id_satuan_volume' => $p->id_satuan_volume,
                                'harga_satuan' => $p->harga_satuan,
                            ]);
                        }
                    });

                    Notification::make()
                        ->title('Berhasil!')
                        ->body('Data berhasil diimport dari Penggunaan Anggaran.')
                        ->success()
                        ->send();

                    $this->dispatch('refreshRelation');
                })
                // ponytail: hidden — alur penggunaan budget sudah digantikan migrasi realisasi. Hapus saat model PenggunaanAnggaran benar-benar dipensiunkan.
                ->visible(false),
            \App\Filament\Actions\PageHeaderActionGroup::make('Navigasi', [

                Action::make('go_to_pelaksanaan')
                    ->label(fn(Model $record) => $record->pelaksanaan_submitted_at !== null ? 'Pelaksanaan Event' : 'Pelaksanaan Event ⚠️')
                    ->color(fn(Model $record) => $record->pelaksanaan_submitted_at !== null ? 'success' : 'warning')
                    ->icon('heroicon-m-arrow-left')
                    ->tooltip(fn(Model $record) => $record->pelaksanaan_submitted_at !== null
                        ? 'Kembali ke halaman pelaksanaan event'
                        : 'Pelaksanaan event belum disubmit. Submit pelaksanaan agar bisa submit LPJ.')
                    ->url(fn(Model $record): string => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-pelaksanaan', ['record' => $record->id])),

                Action::make('back')
                    ->label('Kembali')
                    ->color('gray')
                    ->icon('heroicon-m-arrow-left')
                    ->url(function (?Model $record = null): string {
                        $record = $record ?? $this->getRecord();
                        $user = auth()->user();
                        if ($user && ($user->hasRole('KEPALA_UNIT') || $user->hasRole('KEUANGAN') || $user->hasRole('PLH'))) {
                            return \App\Filament\Pages\Event\ApprovalLpj::getUrl();
                        }
                        return ListFrekuensiLpj::getUrl(['record' => $record?->id_tanggal_pelaksanaan_kegiatan]);
                    }),
            ]),

            Action::make('submit_lpj')
                ->label(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    if ($record?->lpj_submitted_at !== null && $record?->approvalLpj?->status_approved?->isRejected()) {
                        return 'Submit Ulang LPJ Event';
                    }
                    return 'Submit LPJ Event';
                })
                ->color(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    if ($record?->lpj_submitted_at !== null && $record?->approvalLpj?->status_approved?->isRejected()) {
                        return 'warning';
                    }
                    return 'info';
                })
                ->icon(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    if ($record?->lpj_submitted_at !== null && $record?->approvalLpj?->status_approved?->isRejected()) {
                        return 'heroicon-o-arrow-path';
                    }
                    return 'heroicon-o-check-circle';
                })
                ->visible(function (?Model $record = null) {
                    if (auth()->user()?->hasRole('PENGURUS_YAYASAN')) {
                        return false;
                    }
                    $record = $record ?? $this->getRecord();
                    if (!$record || $record->lpj_submitted_at === null) {
                        return true;
                    }
                    if ($record->approvalLpj?->status_approved?->isRejected()) {
                        return true;
                    }
                    return false;
                })
                ->disabled(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    return !$record || !$record->canSubmitLpj();
                })
                ->tooltip(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    if (!$record) {
                        return null;
                    }
                    if (!$record->canSubmitLpj()) {
                        return $record->getLpjSubmitBlockReasonSummary();
                    }

                    $prefix = '';
                    if ($record->tanggal_selesai && $record->lpj_submitted_at === null) {
                        $tanggalSelesai = \Illuminate\Support\Carbon::parse($record->tanggal_selesai)->endOfDay();
                        if (now()->isAfter($tanggalSelesai->addDays(30))) {
                            $prefix = '⚠️ [Batas Waktu Terlewat] ';
                        }
                    }

                    if ($record->lpj_submitted_at !== null && $record->approvalLpj?->status_approved?->isRejected()) {
                        return $prefix . 'Submit ulang Laporan Pertanggungjawaban (LPJ) Event';
                    }

                    return $prefix . 'Submit Laporan Pertanggungjawaban (LPJ) Event';
                })
                ->requiresConfirmation()
                ->action(function (?Model $record = null) {
                    if (auth()->user()?->hasRole('PENGURUS_YAYASAN')) {
                        return;
                    }
                    $record = $record ?? $this->getRecord();
                    if (!$record) {
                        return;
                    }
                    if (!$record->canSubmitLpj()) {
                        Notification::make()
                            ->title('Gagal Submit LPJ')
                            ->body($record->getLpjSubmitBlockReasonSummary() ?? 'Persyaratan submit LPJ belum lengkap.')
                            ->warning()
                            ->send();
                        return;
                    }

                    if ($record->lpj_submitted_at !== null && !$record->approvalLpj?->status_approved?->isRejected()) {
                        Notification::make()
                            ->title('Gagal')
                            ->body('LPJ event sudah disubmit sebelumnya.')
                            ->warning()
                            ->send();
                        return;
                    }

                    $employeeId = $record->id_employee ?? auth()->user()?->employee?->id;
                    $tanggalSelesai = $record->tanggal_selesai;
                    $minTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->addDay() : null;
                    $maxTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->addWeeks(2) : null;

                    $isManajemen = (bool) ($record->tanggalPelaksanaanKegiatan?->programKerja?->isManajemenProject()
                        || auth()->user()?->hasRole('MANAJEMEN'));

                    $targetStatus = $isManajemen
                        ? StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT
                        : StatusApprovalProposal::DIAJUKAN;

                    $rejectedPendingCount = 0;

                    DB::transaction(function () use ($record, $employeeId, $minTanggal, $maxTanggal, $targetStatus, $isManajemen, &$rejectedPendingCount) {
                        $record->update([
                            'lpj_submitted_at' => now(),
                        ]);
                        $this->record->refresh();
                        $record->refresh();

                        \App\Models\ApprovalLpj::updateOrCreate(
                            ['id_tgl_frekuensi' => $record->id],
                            [
                                'status_lpj' => 1,
                                'status_approved' => $targetStatus,
                                'catatan' => null,
                                'stamp_waktu_under_review' => $isManajemen ? now() : null,
                            ]
                        );

                        \App\Models\LinimasaEventFrekuensi::updateOrCreate(
                            [
                                'id_tgl_frekuensi' => $record->id,
                                'kegiatan' => 'Submit LPJ Event',
                                'input_phase' => 'Reporting and Evaluation',
                            ],
                            [
                                'id_employee' => $employeeId,
                                'rencana_mulai' => $minTanggal,
                                'rencana_selesai' => $maxTanggal,
                                'output' => 'LPJ Event terupdate',
                                'status' => 1,
                                'aktual_selesai' => now(),
                                'slug' => "{$record->id}/lpj",
                            ]
                        );

                        $rejectedPendingCount = \App\Services\Budget\PencairanLpjLockService::rejectPendingRequestsForSubmittedLpj(
                            $record,
                            auth()->id()
                        );
                    });

                    $successBody = $isManajemen ? 'LPJ event berhasil disubmit langsung ke Finance.' : 'LPJ event berhasil disubmit.';
                    if ($rejectedPendingCount > 0) {
                        $successBody .= " {$rejectedPendingCount} pengajuan pencairan yang masih menunggu persetujuan otomatis ditolak.";
                    }

                    Notification::make()
                        ->title('Berhasil!')
                        ->body($successBody)
                        ->success()
                        ->send();

                    $this->dispatch('lpjSubmitted');
                    $record->load('approvalLpj');
                }),

            PageHeaderActionGroup::make('Administrasi LPJ', [
                Action::make('cancel_submit_lpj')
                    ->label('Batalkan Submit LPJ')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->visible(fn(Model $record) => SuperAdminLpjStatusHelper::canManageStatus() && $record->lpj_submitted_at !== null)
                    ->requiresConfirmation()
                    ->action(function (Model $record) {
                        $result = SuperAdminLpjStatusHelper::updateStatus(
                            $record,
                            'draft',
                            null,
                            auth()->user()
                        );

                        Notification::make()
                            ->title($result['success'] ? 'Berhasil!' : 'Gagal')
                            ->body($result['message'])
                            ->color($result['success'] ? 'warning' : 'danger')
                            ->send();

                        $this->record->refresh();
                        $this->dispatch('lpjSubmitted');
                    }),

                Action::make('ubah_status_lpj_super_admin')
                    ->label('Ubah Status LPJ (Super Admin)')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('warning')
                    ->visible(fn(?Model $record = null) => SuperAdminLpjStatusHelper::canManageStatus())
                    ->modalHeading('Ubah Status LPJ Event (Super Admin)')
                    ->modalDescription('Fitur khusus Super Admin untuk mengubah status persetujuan LPJ, mengembalikan ke draft/pending, atau me-reject LPJ dengan catatan.')
                    ->modalWidth('2xl')
                    ->schema([
                        \Filament\Forms\Components\Select::make('target_status')
                            ->label('Pilih Status Target LPJ')
                            ->options(SuperAdminLpjStatusHelper::getStatusOptions())
                            ->default(function (?Model $record = null) {
                                $record = $record ?? $this->getRecord();
                                return SuperAdminLpjStatusHelper::getCurrentStatusValue($record);
                            })
                            ->required()
                            ->live(),
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Perubahan / Alasan Reject')
                            ->placeholder('Masukkan catatan (wajib diisi jika status reject)...')
                            ->default(function (?Model $record = null) {
                                $record = $record ?? $this->getRecord();
                                return $record?->approvalLpj?->catatan;
                            })
                            ->rows(3)
                            ->required(fn(Get $get) => SuperAdminLpjStatusHelper::isRejectStatus($get('target_status')))
                            ->helperText('Catatan wajib diisi jika status yang dipilih adalah Reject.'),
                    ])
                    ->action(function (array $data, ?Model $record = null) {
                        $record = $record ?? $this->getRecord();
                        if (! $record) {
                            return;
                        }

                        $result = SuperAdminLpjStatusHelper::updateStatus(
                            $record,
                            $data['target_status'],
                            $data['catatan'] ?? null,
                            auth()->user()
                        );

                        if ($result['success']) {
                            Notification::make()
                                ->title('Berhasil!')
                                ->body($result['message'])
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Gagal Mengubah Status')
                                ->body($result['message'])
                                ->danger()
                                ->send();
                        }

                        $this->record->refresh();
                        $this->dispatch('lpjSubmitted');
                    }),

            ]),
            \App\Filament\Actions\PageHeaderActionGroup::make('Persetujuan', [
                Action::make('approve_lpj')
                    ->label('Approve LPJ')
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->modalWidth('3xl')
                    ->requiresConfirmation()
                    ->visible(function (Model $record) {
                        $user = auth()->user();
                        $approval = $record->approvalLpj;
                        if (!$approval) {
                            return false;
                        }
                        if ($user->hasRole('KEPALA_UNIT') && $approval->status_approved === StatusApprovalProposal::DIAJUKAN) {
                            return in_array($record->tanggalPelaksanaanKegiatan?->programKerja?->id_organization, $user->organizationIds());
                        }
                        if ($user->hasRole('KEUANGAN') && $approval->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            return true;
                        }
                        if ($user->hasRole('PLH') && $approval->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                            return true;
                        }
                        return false;
                    })
                    ->schema(function (Model $record) {
                        if (auth()->user()?->hasRole('KEUANGAN')) {
                            return \App\Filament\Components\Schema\SisaCashInSchema::make($record);
                        }
                        return [];
                    })
                    ->action(function (Model $record, array $data) {
                        $user = auth()->user();
                        $approval = $record->approvalLpj;
                        if (!$approval) {
                            return;
                        }

                        if ($user->hasRole('KEPALA_UNIT')) {
                            $hasBudget = $record ? (\App\Utils\Budget\LpjBudgetHelper::calculateTotalAnggaran($record) > 0) : false;

                            if ($hasBudget) {
                                $approval->update([
                                    'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                                    'stamp_waktu_under_review' => now(),
                                    'catatan' => null,
                                ]);
                            } else {
                                $approval->update([
                                    'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
                                    'stamp_waktu_under_review' => now(),
                                    'stamp_waktu_approved' => now(),
                                    'stamp_waktu_executive_director' => now(),
                                    'catatan' => null,
                                ]);
                            }
                        } elseif ($user->hasRole('KEUANGAN')) {
                            // KEUANGAN approve -> eskalasi ke PLH (Executive Director).
                            // CashIn sisa budget & sisa pencairan / Defisit diproses di sini oleh Keuangan.
                            $approval->update([
                                'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
                                'stamp_waktu_approved' => now(),
                            ]);

                            \App\Utils\Budget\LpjBudgetHelper::processSisaCashInOnApprove($record, $data);
                            \App\Utils\Budget\LpjBudgetHelper::processDefisitOnApprove($record, $data);
                        } elseif ($user->hasRole('PLH')) {
                            // PLH approve -> terminal.
                            $approval->update([
                                'status_approved' => StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR,
                                'stamp_waktu_executive_director' => now(),
                            ]);
                        }

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('LPJ berhasil diapprove.')
                            ->success()
                            ->send();

                        $this->record->refresh();
                    }),

                Action::make('reject_lpj')
                    ->label('Reject LPJ')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->requiresConfirmation()
                    ->visible(function (Model $record) {
                        $user = auth()->user();
                        $approval = $record->approvalLpj;
                        if (!$approval) {
                            return false;
                        }
                        if ($user->hasRole('KEPALA_UNIT') && $approval->status_approved === StatusApprovalProposal::DIAJUKAN) {
                            return in_array($record->tanggalPelaksanaanKegiatan?->programKerja?->id_organization, $user->organizationIds());
                        }
                        if ($user->hasRole('KEUANGAN') && $approval->status_approved === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                            return true;
                        }
                        if ($user->hasRole('PLH') && $approval->status_approved === StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR) {
                            return true;
                        }
                        return false;
                    })
                    ->schema([
                        \Filament\Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Penolakan')
                            ->placeholder('Masukkan catatan penolakan LPJ...')
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function (Model $record, array $data) {
                        $user = auth()->user();
                        $approval = $record->approvalLpj;
                        if (!$approval) {
                            return;
                        }

                        $catatan = $data['catatan'] ?? null;

                        if ($user->hasRole('KEPALA_UNIT')) {
                            $approval->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                                'catatan' => $catatan,
                            ]);
                        } elseif ($user->hasRole('KEUANGAN')) {
                            $approval->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_FINANCE,
                                'catatan' => $catatan,
                            ]);
                            \App\Utils\Budget\LpjBudgetHelper::rollbackSisaCashInOnReject($record);
                            \App\Utils\Budget\LpjBudgetHelper::rollbackDefisitOnReject($record);
                        } elseif ($user->hasRole('PLH')) {
                            $approval->update([
                                'status_approved' => StatusApprovalProposal::DIREJECT_EXECUTIVE_DIRECTOR,
                                'catatan' => $catatan,
                            ]);
                            \App\Utils\Budget\LpjBudgetHelper::rollbackSisaCashInOnReject($record);
                            \App\Utils\Budget\LpjBudgetHelper::rollbackDefisitOnReject($record);
                        }

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('LPJ berhasil direject.')
                            ->danger()
                            ->send();

                        $this->record->refresh();
                    }),
            ]),

            Action::make('status_lpj_indicator')
                ->label(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    $status = $record?->approvalLpj?->status_approved;

                    if ($status instanceof StatusApprovalProposal) {
                        if ($status->isRejected()) {
                            return 'LPJ Ditolak: ' . $status->getLabel();
                        }
                        return $status->getLabel();
                    }

                    return 'Belum Disubmit';
                })
                ->color(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    $status = $record?->approvalLpj?->status_approved;

                    if ($status instanceof StatusApprovalProposal) {
                        return $status->getColor();
                    }

                    return 'gray';
                })
                ->icon(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    if ($record?->approvalLpj?->status_approved?->isRejected()) {
                        return 'heroicon-o-x-circle';
                    }
                    return 'heroicon-o-information-circle';
                })
                ->tooltip(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    if ($record?->approvalLpj?->status_approved?->isRejected() && !empty($record?->approvalLpj?->catatan)) {
                        return 'Catatan Penolakan: ' . $record->approvalLpj->catatan;
                    }
                    return null;
                })
                ->visible(function (?Model $record = null) {
                    $record = $record ?? $this->getRecord();
                    return $record?->lpj_submitted_at !== null;
                })
                ->disabled(),
        ];
    }

    public function viewDetailPelaksanaanAction(): Action
    {
        return Action::make('viewDetailPelaksanaan')
            ->label('Lihat Data Detail')
            ->icon('heroicon-m-eye')
            ->color('primary')
            ->button()
            ->modalHeading('Rincian Detail Pelaksanaan Event')
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->modalContent(function (?Model $record = null, array $arguments = []) {
                $targetRecord = $record ?? $this->getRecord();
                $tab = $arguments['tab'] ?? 'peserta';
                $data = \App\Utils\Event\PelaksanaanDetailHelper::getDetailData($targetRecord);

                return view('filament.components.pelaksanaan-detail-modal', [
                    'record' => $targetRecord,
                    'initialTab' => $tab,
                    'data' => $data,
                ]);
            });
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                ViewEntry::make('lpj_checklist')
                    ->hiddenLabel()
                    ->view('filament.components.lpj-submit-checklist')
                    ->columnSpanFull(),
                Section::make('Event')
                    ->heading(fn($record) => $record?->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? 'Event')
                    ->description(function ($record) {
                        $notices = [];

                        if ($record && \App\Utils\Event\OutputKunciHelper::hasDiscrepancy($record)) {
                            $notices[] = '<span style="color: #0284c7; font-weight: 500;">ℹ️ Catatan: Terdapat penyesuaian Data Output Kunci dari perencanaan awal (bersifat informasi, tidak perlu diubah bila sudah sesuai pelaksanaan).</span>';
                        }

                        if ($record?->tanggal_selesai && $record?->lpj_submitted_at === null) {
                            $tanggalSelesai = \Illuminate\Support\Carbon::parse($record->tanggal_selesai)->endOfDay();
                            if (now()->isAfter($tanggalSelesai->addDays(30))) {
                                $notices[] = '<span style="color: #ef4444; font-weight: bold;">⚠️ Warning: Batas waktu submit LPJ (30 hari setelah event selesai) telah terlewati.</span>';
                            }
                        }

                        return !empty($notices) ? new HtmlString(implode('<br>', $notices)) : null;
                    })
                    ->collapsible()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('id')->hidden(),
                                TextEntry::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                                    ->belowContent(function ($record) {
                                        return $record->nama_sub_kegiatan ?? null;
                                    })
                                    ->label('Event'),
                                TextEntry::make('employee.nama')
                                    ->placeholder('Tidak diset')
                                    ->label('PIC Event'),
                                TextEntry::make('lokasi_kegiatan')
                                    ->placeholder('Tidak diset')
                                    ->label('Lokasi event')
                                    ->hintAction(
                                        Action::make('edit_lokasi')
                                            ->icon('heroicon-m-pencil-square')
                                            ->schema([
                                                TextInput::make('lokasi_kegiatan')
                                                    ->required()
                                                    ->placeholder('Lokasi event'),
                                            ])
                                            ->action(function (Model $record, array $data): void {
                                                $record->update($data);

                                                Notification::make()
                                                    ->title('Lokasi kegiatan berhasil diupdate')
                                                    ->success()
                                                    ->send();
                                            })
                                            ->visible(fn($record) => auth()->user()->employee?->id === $record->id_employee)
                                    ),
                                TextEntry::make('tanggalPelaksanaanKegiatan.frekuensi')
                                    ->label('Frekuensi pelaksanaan event')
                                    ->belowContent(function ($state, $record) {
                                        $idEvent = $record->id_tanggal_pelaksanaan_kegiatan;
                                        if ($state?->value == 4) {
                                            $biWeeklyDate = BiWeeklyDates::where('id_tgl_event', $idEvent)->first();
                                            if ($biWeeklyDate) {
                                                return new HtmlString("<strong>{$biWeeklyDate->hari1} & {$biWeeklyDate->hari2}</strong>");
                                            }
                                        }
                                        return null;
                                    }),
                                TextEntry::make('submitted_at')
                                    ->label('Perencanaan disubmit pada')
                                    ->dateTime('d F Y H:i')
                                    ->placeholder('Belum disubmit')
                                    ->color('success')
                                    ->weight('bold')
                                    ->visible(fn($record) => $record->submitted_at !== null),
                                TextEntry::make('pelaksanaan_submitted_at')
                                    ->label('Pelaksanaan disubmit pada')
                                    ->dateTime('d F Y H:i')
                                    ->placeholder('Belum disubmit')
                                    ->color('success')
                                    ->weight('bold')
                                    ->visible(fn($record) => $record->pelaksanaan_submitted_at !== null),
                                TextEntry::make('lpj_submitted_at')
                                    ->label('LPJ disubmit pada')
                                    ->dateTime('d F Y H:i')
                                    ->placeholder('Belum disubmit')
                                    ->color('success')
                                    ->weight('bold')
                                    ->visible(fn($record) => $record->lpj_submitted_at !== null),
                                TextEntry::make('approvalLpj.status_approved')
                                    ->label('Status LPJ')
                                    ->badge()
                                    ->visible(fn($record) => $record->approvalLpj?->status_approved !== null),
                                TextEntry::make('approvalLpj.catatan')
                                    ->label('Catatan Penolakan')
                                    ->placeholder('-')
                                    ->color('danger')
                                    ->weight('bold')
                                    ->visible(fn($record) => !empty($record->approvalLpj?->catatan) && $record->approvalLpj?->status_approved?->isRejected()),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('tanggalPelaksanaanKegiatan.pelaksanaan_termasuk_hari_weekend')
                                    ->hiddenLabel()
                                    ->formatStateUsing(fn() => 'Pelaksanaan event termasuk di hari weekend')
                                    ->visible(fn($state) => $state === 1)
                                    ->color('info')
                                    ->icon('heroicon-o-check-circle'),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('tanggal_mulai')
                                    ->label('Event start date')
                                    ->state(fn (Model $record) => DisplayJadwalPelaksanaan::getDetailSchedule($record)['start'])
                                    ->date('d F Y'),
                                TextEntry::make('tanggal_selesai')
                                    ->label('Event end date')
                                    ->state(fn (Model $record) => DisplayJadwalPelaksanaan::getDetailSchedule($record)['end'])
                                    ->date('d F Y'),
                                TextEntry::make('jam_mulai')
                                    ->label('Jam mulai event'),
                                TextEntry::make('jam_selesai')
                                    ->label('Jam selesai event'),
                            ]),
                        RepeatableEntry::make('outputKunciFrekuensiKegiatan')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Output kunci'),
                                TableColumn::make('Target'),
                                TableColumn::make('Aktual'),
                            ])
                            ->schema([
                                TextEntry::make('output_kunci')->label('Output kunci'),
                                TextEntry::make('target')->label('Target'),
                                TextEntry::make('aktual')->label('Aktual')->placeholder('-'),
                            ]),
                        RepeatableEntry::make('sasaranPeserta')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Peserta event'),
                                TableColumn::make('Target peserta'),
                                TableColumn::make('Realisasi peserta'),
                            ])
                            ->schema([
                                TextEntry::make('jenjang.jenjang')->label('Jenjang peserta'),
                                TextEntry::make('jumlah_peserta')->label('Target peserta')->formatStateUsing(fn($state) => $state !== null ? "{$state} Peserta" : '-'),
                                TextEntry::make('realisasi_peserta')->label('Realisasi peserta')->placeholder('Belum diisi')->formatStateUsing(fn($state) => $state !== null ? "{$state} Peserta" : '-'),
                            ])
                            ->placeholder('Event tidak memiliki peserta'),
                    ])
                    ->columnSpanFull(),
                Section::make('Tujuan event')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('tanggalPelaksanaanKegiatan.programKerja.outcome')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Outcome'),
                            ])
                            ->schema([
                                TextEntry::make('outcome')->label('Outcome project'),
                            ])
                            ->placeholder('Project tidak memiliki outcome'),
                        RepeatableEntry::make('tujuanEventFrekuensi')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Target')
                                    ->width('50px'),
                                TableColumn::make('Tujuan event'),
                                TableColumn::make('Aktual'),
                            ])
                            ->schema([
                                TextEntry::make('target')
                                    ->placeholder('-'),
                                TextEntry::make('tujuan_event')
                                    ->hiddenLabel(),
                                TextEntry::make('aktual')
                                    ->placeholder('-'),
                            ]),
                        RepeatableEntry::make('tanggalPelaksanaanKegiatan.karakterSpiritualEvent')
                            ->hiddenLabel()
                            ->visible(function ($record) {
                                return $record->tanggalPelaksanaanKegiatan->karakterSpiritualEvent()->exists();
                            })
                            ->table([
                                TableColumn::make('Karakter yang dituju'),
                            ])
                            ->schema([
                                TextEntry::make('tujuanKarakterSpiritual.tujuan')
                                    ->hiddenLabel(),
                            ]),
                    ])
                    ->columnSpanFull(),
                Section::make('Rekap Pelaksanaan')
                    ->collapsible()
                    ->headerActions([
                        $this->viewDetailPelaksanaanAction(),
                    ])
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                ViewEntry::make('rekap_peserta')
                                    ->label('')
                                    ->view('filament.components.kehadiran-rekap')
                                    ->columnSpan(1),
                                ViewEntry::make('rekap_panitia')
                                    ->label('')
                                    ->view('filament.components.kehadiran-panitia-rekap')
                                    ->columnSpan(1),
                                ViewEntry::make('rekap_sdm')
                                    ->label('')
                                    ->view('filament.components.kehadiran-sdm-rekap')
                                    ->columnSpan(1),
                                ViewEntry::make('rekap_rundown')
                                    ->label('')
                                    ->view('filament.components.realisasi-rundown-rekap')
                                    ->columnSpan(1),
                            ]),
                    ])
                    ->columnSpanFull(),
                Section::make('Catatan LPJ')
                    ->heading('Catatan LPJ dari Reviewer')
                    ->description('Catatan umum yang tidak mengubah status LPJ.')
                    ->collapsible()
                    ->visible(function (Model $record) {
                        if (! \Illuminate\Support\Facades\Schema::hasTable('approval_lpj') || ! \Illuminate\Support\Facades\Schema::hasTable('review_notes')) {
                            return false;
                        }

                        return (bool) ($record->approvalLpj?->morphMany(\App\Models\ReviewNote::class, 'notable')->whereNull('parent_id')->exists());
                    })
                    ->headerActions([
                        Action::make('resolve_lpj_notes')
                            ->label('Tandai Sudah Dibaca')
                            ->icon('heroicon-o-check-circle')
                            ->color('success')
                            ->button()
                            ->size('sm')
                            ->requiresConfirmation()
                            ->modalHeading('Tandai Catatan Selesai')
                            ->modalDescription('Catatan LPJ ini hilang dari Pusat Notifikasi Anda. Status LPJ tidak berubah.')
                            ->visible(fn (Model $record) => app(\App\Services\Lpj\LpjCatatanResolver::class)->canResolve(auth()->user(), $record))
                            ->action(function (Model $record) {
                                $count = app(\App\Services\Lpj\LpjCatatanResolver::class)->resolve(auth()->user(), $record);

                                if ($count > 0) {
                                    Notification::make()
                                        ->title('Berhasil!')
                                        ->body("{$count} catatan LPJ ditandai selesai dan hilang dari Pusat Notifikasi.")
                                        ->success()
                                        ->send();
                                    return;
                                }

                                Notification::make()
                                    ->title('Gagal menandai catatan')
                                    ->body('Anda tidak berhak menandai catatan LPJ ini selesai.')
                                    ->danger()
                                    ->send();
                            }),
                    ])
                    ->schema([
                        ViewEntry::make('lpj_review_notes')
                            ->hiddenLabel()
                            ->view('filament.components.unified-review-thread', fn (Model $record) => [
                                'notes' => $record->approvalLpj
                                    ? $record->approvalLpj->morphMany(\App\Models\ReviewNote::class, 'notable')
                                        ->whereNull('parent_id')
                                        ->with(['user', 'replies.user'])
                                        ->latest()
                                        ->get()
                                    : collect(),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Pages;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Models\GroupCek;
use App\Services\Budget\PencairanLpjLockService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;

class ViewPengajuanPencairanAnggaran extends ViewRecord
{
    protected static string $resource = PengajuanPencairanAnggaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            \App\Filament\Actions\PageHeaderActionGroup::make('Persetujuan', [
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-m-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE && auth()->user()?->hasRole('KEUANGAN', 'SUPER_ADMIN'))
                    ->schema(function ($record) {
                        if ($record->jenis_pencairan_anggaran === 'Cash') {
                            return [
                                Radio::make('group_cek_option')
                                    ->label('Opsi Group Cek')
                                    ->options([
                                        'new' => 'Buat Baru',
                                        'existing' => 'Pilih Existing',
                                    ])
                                    ->default('new')
                                    ->live(),
                                TextInput::make('no_cek')
                                    ->label('No Cek')
                                    ->required(fn(Get $get) => $get('group_cek_option') === 'new')
                                    ->visible(fn(Get $get) => $get('group_cek_option') === 'new')
                                    ->unique('group_ceks', 'no_cek', ignoreRecord: false)
                                    ->validationMessages([
                                        'unique' => 'Nomor cek sudah terdaftar. Silakan pilih "Pilih Existing" jika ingin menggabungkannya.',
                                    ]),
                                DatePicker::make('tanggal')
                                    ->label('Tanggal Cek')
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->default(now())
                                    ->visible(fn(Get $get) => $get('group_cek_option') === 'new'),
                                Select::make('id_group_cek')
                                    ->label('Pilih Group Cek')
                                    ->options(GroupCek::query()->latest()->get()->mapWithKeys(fn($item) => [$item->id => ($item->no_cek ?? 'Tanpa Nomor') . ' (' . ($item->tanggal?->format('d M Y') ?? '-') . ')']))
                                    ->searchable()
                                    ->required(fn(Get $get) => $get('group_cek_option') === 'existing')
                                    ->visible(fn(Get $get) => $get('group_cek_option') === 'existing'),
                            ];
                        }

                        if (in_array($record->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])) {
                            return [
                                Select::make('bank_sumber')
                                    ->label('Bank Sumber')
                                    ->options([
                                        'BCA' => 'BCA',
                                        'CIMB' => 'CIMB',
                                        'Mandiri' => 'Mandiri',
                                        'Permata' => 'Permata',
                                    ])
                                    ->required(),
                                DatePicker::make('tanggal_pembayaran')
                                    ->label('Tanggal Pembayaran')
                                    ->default(now())
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->required(),
                            ];
                        }

                        return [];
                    })
                    ->action(function ($record, array $data) {
                        if (PencairanLpjLockService::isPencairanLocked($record)) {
                            PencairanLpjLockService::rejectPencairanBecauseLpjSubmitted($record, auth()->id());

                            Notification::make()
                                ->title('Approval Ditolak')
                                ->body('Pengajuan pencairan otomatis ditolak karena LPJ untuk periode pelaksanaan ini telah disubmit.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $idGroupCek = null;

                        if ($record->jenis_pencairan_anggaran === 'Cash') {
                            if ($data['group_cek_option'] === 'new') {
                                $noCek = isset($data['no_cek']) ? trim($data['no_cek']) : null;
                                $groupCek = GroupCek::firstOrCreate([
                                    'no_cek' => $noCek,
                                ], [
                                    'tanggal' => $data['tanggal'] ?? null,
                                ]);
                                $idGroupCek = $groupCek->id;
                            } elseif ($data['group_cek_option'] === 'existing') {
                                $idGroupCek = $data['id_group_cek'];
                            }
                        }

                        if (in_array($record->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])) {
                            $transferInfo = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;

                            if ($transferInfo) {
                                $transferInfo->pengajuanAnggaranTransfer()->updateOrCreate(
                                    ['id_transfer_pencairan_anggaran' => $transferInfo->id],
                                    [
                                        'bank_sumber' => $data['bank_sumber'],
                                        'tanggal_pembayaran' => $data['tanggal_pembayaran'],
                                    ]
                                );
                            }
                        }

                        $record->update([
                            'approved_at' => now(),
                            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                            'id_group_cek' => $idGroupCek,
                        ]);

                        Notification::make()
                            ->title('Pengajuan Berhasil Diapprove')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE && auth()->user()?->hasRole('KEUANGAN', 'SUPER_ADMIN'))
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Alasan Reject')
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'rejected_at' => now(),
                            'status_approval' => StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
                        ]);

                        $record->catatanPengajuanPencairanAnggaran()->create([
                            'catatan' => $data['catatan'],
                            'created_by' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Pengajuan Telah Direject')
                            ->danger()
                            ->send();
                    }),
            ]),
        ];
    }
}

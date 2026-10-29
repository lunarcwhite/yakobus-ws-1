<?php

namespace App\Filament\Resources\HonorNonEkskurs\Pages;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\HonorNonEkskurs\HonorNonEkskurResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewHonorNonEkskur extends ViewRecord
{
    protected static string $resource = HonorNonEkskurResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat_event')
                ->label('Kembali')
                ->color('info')
                ->url(function () {
                    if (auth()->user()->hasRole('KEUANGAN')) {
                        return url('/admin/honor-non-ekskurs');
                    }
                    return url()->previous();
                }),
            \App\Filament\Actions\PageHeaderActionGroup::make('Persetujuan', [
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-m-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Laporan Honor')
                    ->modalDescription('Apakah Anda yakin ingin meng-approve laporan honor ini?')
                    ->visible(fn($record) => $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->action(function ($record) {
                        $record->update([
                            'approved_at' => now(),
                            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                            'rejected_at' => null,
                        ]);

                        Notification::make()
                            ->title('Laporan Honor Berhasil Diapprove')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Laporan Honor')
                    ->visible(fn($record) => $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Alasan Reject')
                            ->placeholder('Tuliskan alasan penolakan...')
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'rejected_at' => now(),
                            'status_approval' => StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
                            'approved_at' => null,
                        ]);

                        $record->catatanRincianHonor()->create([
                            'catatan' => $data['catatan'],
                            'created_by' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Laporan Honor Telah Direject')
                            ->danger()
                            ->send();
                    }),
            ]),
        ];
    }
}

<?php

namespace App\Filament\Resources\HonorEkskurs\Tables;

use App\Enums\Bulan;
use App\Models\HonorEkskur;
use App\Enums\StatusApprovalProposal;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class HonorEkskursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                // If user is Keuangan, only show DIAJUKAN (approved by Kepala Unit) and reviewed ones
                if (auth()->check() && auth()->user()->hasRole('KEUANGAN')) {
                    return $query->whereIn('status_approval', [
                        StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                        StatusApprovalProposal::DIAPPROVE_FINANCE,
                        StatusApprovalProposal::DIREJECT_FINANCE,
                    ]);
                }
                return $query;
            })
            ->columns([
                TextColumn::make('bulan')
                    ->formatStateUsing(fn($state) => Bulan::fromInt($state))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('unit')
                    ->label('Unit')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('guru_pendukung_api')
                    ->label('Pelatih / Guru Pendukung')
                    ->formatStateUsing(function ($state, HonorEkskur $record) {
                        return $record->employee?->nama
                            ?? $record->guru_pendukung_api;
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function ($q) use ($search) {
                            $q->whereHas('employee', function ($subQuery) use ($search) {
                                $subQuery->where('nama', 'like', "%{$search}%");
                            })->orWhere('guru_pendukung_api', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),

                TextColumn::make('ekstrakurikuler')
                    ->label('Ekstrakurikuler')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('pertemuan_honor_count')
                    ->counts('pertemuanHonor')
                    ->label('Jml Pertemuan')
                    ->alignCenter(),

                TextColumn::make('fee')
                    ->label('Fee Bersih per Pertemuan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                CheckboxColumn::make('transport')
                    ->alignCenter(),

                TextColumn::make('total_diterima')
                    ->label('Total Terima')
                    ->money('IDR')
                    ->state(function (HonorEkskur $record): float {
                        $count = $record->pertemuanHonor()->count();
                        $feeTransportVal = \App\Models\FeeTransport::first()?->jumlah ?? 60000;
                        $transport = $record->transport ? ($feeTransportVal * $count) : 0;

                        return ($record->fee * $count) + $transport;
                    })
                    ->alignEnd()
                    ->weight('bold')
                    ->color('success'),

                TextColumn::make('status_approval')
                    ->label('Status Approval')
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(Bulan::getOptions()),
                SelectFilter::make('unit')
                    ->label('Unit')
                    ->options([
                        'TK' => 'TK',
                        'SD' => 'SD',
                        'SMP' => 'SMP',
                        'SMA' => 'SMA',
                    ])
                    ->preload(),
                SelectFilter::make('guru_pendukung_api')
                    ->label('Pelatih / Guru Pendukung')
                    ->options(function () {
                        return HonorEkskur::query()
                            ->whereNotNull('guru_pendukung_api')
                            ->orderBy('guru_pendukung_api')
                            ->distinct()
                            ->pluck('guru_pendukung_api', 'guru_pendukung_api')
                            ->toArray();
                    })
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Laporan Honor Ekskur')
                    ->modalDescription('Apakah Anda yakin ingin menyetujui pengajuan honor ekskur ini?')
                    ->visible(fn($record) => auth()->user()?->hasRole('KEUANGAN') && $record->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                    ->action(function ($record) {
                        $record->update([
                            'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                            'approved_at' => now(),
                            'rejected_at' => null,
                        ]);
                        Notification::make()
                            ->title('Berhasil disetujui')
                            ->body('Pengajuan honor ekskur berhasil disetujui.')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Laporan Honor Ekskur')
                    ->visible(fn($record) => auth()->user()?->hasRole('KEUANGAN') && $record->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                    ->form([
                        Textarea::make('catatan')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->placeholder('Tuliskan alasan penolakan...'),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'status_approval' => StatusApprovalProposal::DIREJECT_FINANCE,
                            'rejected_at' => now(),
                            'approved_at' => null,
                            'catatan' => $data['catatan'],
                        ]);
                        Notification::make()
                            ->title('Berhasil ditolak')
                            ->body('Pengajuan honor ekskur telah ditolak.')
                            ->danger()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve_selected')
                        ->label('Approve Terpilih')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Approve Pengajuan Honor Ekskur Terpilih')
                        ->modalDescription('Apakah Anda yakin ingin menyetujui seluruh pengajuan honor ekskur terpilih?')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $records->each(function ($record) {
                                if ($record->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT) {
                                    $record->update([
                                        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                        'approved_at' => now(),
                                        'rejected_at' => null,
                                    ]);
                                }
                            });

                            Notification::make()
                                ->title('Laporan Honor Terpilih Berhasil Diapprove')
                                ->success()
                                ->send();
                        }),
                ])
                    ->visible(fn($livewire) => auth()->user()?->hasRole('KEUANGAN') && ($livewire->activeTab ?? null) === 'Diajukan'),
            ]);
    }
}

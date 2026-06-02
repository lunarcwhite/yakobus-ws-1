<?php

namespace App\Filament\Resources\HonorNonEkskurs\Tables;

use App\Enums\StatusApprovalProposal;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use App\Models\HonorNonEkskur;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Illuminate\Database\Eloquent\Builder;

class HonorNonEkskursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                return $query->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'employee',
                ])->whereIn('status_approval', [
                    StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                    StatusApprovalProposal::DIAPPROVE_FINANCE,
                    StatusApprovalProposal::DIREJECT_FINANCE,
                ]);
            })
            ->groups([
                Group::make('bulan')
                    ->label('Bulan')
                    ->collapsible(),
            ])
            ->defaultGroup('bulan')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/Division')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kegiatan')
                    ->label('Kegiatan Honor')
                    ->searchable(),
                TextColumn::make('nama_employee')
                    ->label('Nama Employee')
                    ->searchable(),
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->label('Tanggal Selesai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('jumlah_honor')
                    ->label('Jumlah Honor')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('organization')
                    ->label('Unit/Division')
                    ->relationship('tanggalPelaksanaanKegiatan.programKerja.organization', 'nama_organization')
                    ->preload(),
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(function () {
                        return HonorNonEkskur::query()
                            ->whereNotNull('bulan')
                            ->orderBy('bulan')
                            ->distinct()
                            ->pluck('bulan', 'bulan')
                            ->toArray();
                    })
                    ->searchable(),
                SelectFilter::make('nama_employee')
                    ->label('Nama Pegawai')
                    ->options(function () {
                        return HonorNonEkskur::query()
                            ->whereNotNull('nama_employee')
                            ->orderBy('nama_employee')
                            ->distinct()
                            ->pluck('nama_employee', 'nama_employee')
                            ->toArray();
                    })
                    ->searchable(),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Laporan Honor')
                    ->modalDescription('Apakah Anda yakin ingin meng-approve laporan honor ini?')
                    ->visible(fn($record) => auth()->user()->hasRole('KEUANGAN') && $record->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                    ->action(function ($record, $livewire) {
                        $record->update([
                            'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                            'approved_at' => now(),
                            'rejected_at' => null,
                        ]);
                        Notification::make()
                            ->title('Laporan Honor Berhasil Diapprove')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Laporan Honor')
                    ->visible(fn($record) => auth()->user()->hasRole('KEUANGAN') && $record->status_approval === StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Alasan Reject')
                            ->placeholder('Tuliskan alasan penolakan...')
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'status_approval' => StatusApprovalProposal::DIREJECT_FINANCE,
                            'rejected_at' => now(),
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
            ])
            ->striped()
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve_selected')
                        ->label('Approve Terpilih')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Approve Laporan Honor Terpilih')
                        ->modalDescription('Apakah Anda yakin ingin menyetujui laporan honor terpilih ini?')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $records->each(fn($record) => $record->update([
                                'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE,
                                'approved_at' => now(),
                                'rejected_at' => null,
                            ]));

                            Notification::make()
                                ->title('Laporan Honor Terpilih Berhasil Diapprove')
                                ->success()
                                ->send();
                        }),
                ])
                    ->visible(fn($livewire) => ($livewire->activeTab ?? null) === 'Diajukan'),
            ])
            ->defaultSort('tanggal_mulai', 'asc');
    }
}

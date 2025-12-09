<?php

namespace App\Filament\Resources\ApprovalProgramKerjas\Tables;

use App\Models\ProgramKerja;
use App\Utils\QueryUtils;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class ApprovalProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();

        $level = auth()->user()->level;

        return $table
            ->query(
                QueryUtils::applyAccessControl(ProgramKerja::query(), null)
                    ->where(function ($query) {
                        if (auth()->user()->hasRole('PLH')) {
                            $query->where('status_approval', 4)->where('status_changed_by', '!=', 'PLH');
                        } else {
                            $query->whereIn('status_approval', [2, 3])
                                ->orWhere(function ($subQuery) {
                                    $subQuery->where('status_approval', 1)
                                        ->where('status_changed_by', '!=', 'PLH');
                                });
                        }
                    })
                    ->when(
                        $user && ! $user->hasRole('SUPER_ADMIN') && ! $user->hasRole('PLH'),
                        fn ($query) => $query->where('id_organization', $user->id_organization)
                    )
                    ->withSum('anggaranProgramKerja', 'total')
            )
            ->columns([
                TextColumn::make('kode_program_kerja')->label('Kode Program Kerja')->searchable(),
                TextColumn::make('nama_program_kerja')->label('Nama Program Kerja')->searchable(),
                TextColumn::make('bidang.nama_bidang')->searchable()->sortable(),
                TextColumn::make('tanggal_mulai_rentang_program')->label('Tanggal Mulai Rentang Program')->date()->sortable(),
                TextColumn::make('tanggal_selesai_rentang_program')->label('Tanggal Selesai Rentang Program')->date()->sortable(),
                TextColumn::make('anggaran_program_kerja_sum_total')
                    ->default(0)
                    ->label('Jumlah Total Anggaran')
                    ->money('IDR', true) // optional formatting
                    ->sortable(),
                TextColumn::make('status_approval')
                    ->label('Status')
                    ->badge() // Made this a badge too for consistency
                    ->sortable()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        0 => 'Pending',
                        1 => 'Approved',
                        2 => 'Butuh Revisi',
                        3 => 'Diajukan',
                        4 => 'Diajukan oleh Kepala Unit',
                        default => '-',
                    })

                    ->color(fn ($state) => match ($state) {
                        0 => 'gray',
                        1 => 'success',
                        2 => 'danger',
                        3 => 'info',
                        4 => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('status_changed_by')
                    ->label('Diubah Oleh'),
                TextColumn::make('batas_waktu_diapprove')
                    ->hidden(function () {
                        return auth()->user()->hasRole('PLH');
                    })
                    ->label('Sisa Waktu')
                    ->badge() // Membuat tampilan seperti label status
                    ->formatStateUsing(function ($state) {
                        if (empty($state)) {
                            return '-';
                        }

                        $targetDate = Carbon::parse($state)->startOfDay();
                        $now = now()->startOfDay();

                        $diff = $now->diffInDays($targetDate, false);

                        if ($diff < 0) {
                            return '- '.abs($diff).' Hari';
                        }
                        if ($diff == 0) {
                            return 'Hari Ini';
                        }

                        return $diff.' Hari Lagi';
                    })
                    ->color(function ($state) {
                        if (empty($state)) {
                            return 'gray';
                        }

                        $targetDate = Carbon::parse($state)->startOfDay();
                        $now = now()->startOfDay();
                        $diff = $now->diffInDays($targetDate, false);
                        if ($diff < 0) {
                            return 'danger'; // Merah (Sudah lewat)
                        }
                        if ($diff <= 2) {
                            return 'warning'; // Kuning (Hari ini, Besok, atau Lusa)
                        }

                        return 'success'; // Hijau (Masih aman > 2 hari)
                    })

                    ->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Organization')
                    ->relationship('organization', 'nama_organization'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(
                        fn ($record) => route('filament.admin.resources.program-kerjas.view', [
                            'record' => ProgramKerja::where('id', $record->id)->value('id'),
                        ]),
                    ),
                Action::make('approveProgramKU')
                    ->label('Approve Program KU')
                    ->icon('heroicon-s-check-circle')
                    ->color('info')
                    ->visible(fn ($record) => ($level == 'kepala_unit' && $record->status_phase == 'Diajukan') && $record->status_approval != 2)  // muncul hanya jika status_approval = 0
                    ->requiresConfirmation() // tampilkan modal konfirmasi
                    ->modalHeading('Approve Program?') // judul modal
                    ->modalSubheading('Yakin ingin approve program ini?')
                    ->action(function ($record) {
                        try {
                            $record->update([
                                'status_approval' => 1,
                                'status_changed_by' => 'Kepala Unit',
                                'status_phase' => 'Approved',
                            ]); // ubah ke 3
                        } catch (\Throwable $th) {
                            dd($th->getMessage());

                            return;
                        }

                        Notification::make()
                            ->title('Program berhasil diapprove')
                            ->success()
                            ->send();
                    }),

                Action::make('ajukanProgramKU')
                    ->label('Ajukan Program KU')
                    ->icon('heroicon-s-check-circle')
                    ->color('warning')
                    ->visible(fn ($record) => ($level == 'kepala_unit' && $record->status_phase == 'Approved') && $record->status_approval == 1 && $record->status_changed_by == 'Kepala Unit')  // muncul hanya jika status_approval = 0
                    ->requiresConfirmation() // tampilkan modal konfirmasi
                    ->modalHeading('Ajukan Kembali Program?') // judul modal
                    ->modalSubheading('Yakin ingin mengajukan kembali program ini?')
                    ->action(function ($record) {
                        try {
                            $record->update([
                                'status_approval' => 4,
                                'status_changed_by' => 'Kepala Unit',
                                'status_phase' => 'Approved',
                                'stamps_diapprove_kepala_unit' => now(),
                            ]); // ubah ke 3
                        } catch (\Throwable $th) {
                            dd($th->getMessage());

                            return;
                        }

                        Notification::make()
                            ->title('Program berhasil diapprove')
                            ->success()
                            ->send();
                    }),
                // Action::make('approveProgramPLH')
                //     ->label('Approve Program PLH')
                //     ->icon('heroicon-s-check-circle')
                //     ->color('info')
                //     ->visible(fn ($record) => ($level == 'plh' && $record->status_phase == 'Approved' && $record->status_changed_by == 'Kepala Unit') && $record->status_approval != 2)  // muncul hanya jika status_approval = 0
                //     ->requiresConfirmation() // tampilkan modal konfirmasi
                //     ->modalHeading('Approve Program?') // judul modal
                //     ->modalSubheading('Yakin ingin approve program ini?')
                //     ->action(function ($record) {
                //         try {
                //             $record->update([
                //                 'status_changed_by' => 'PLH',
                //             ]); // ubah ke 3
                //         } catch (\Throwable $th) {
                //             dd($th->getMessage());

                //             return;
                //         }

                //         Notification::make()
                //             ->title('Program berhasil diapprove')
                //             ->success()
                //             ->send();
                //     }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // BulkAction::make('approveProgram')
                    //     ->label('Approve Program')
                    //     ->icon('heroicon-s-check-circle')
                    //     ->color('info')
                    //     ->visible(fn ($record) => ($user->hasRole('PLH')))  // muncul hanya jika status_approval = 0
                    //     ->requiresConfirmation() // tampilkan modal konfirmasi
                    //     ->modalHeading('Approve Program?') // judul modal
                    //     ->modalDescription('Anda akan approve semua program yang dipilih?')
                    //     ->action(function (Collection $records) {
                    //         foreach ($records as $record) {
                    //             try {
                    //                 $record->update([
                    //                     'status_changed_by' => 'PLH',
                    //                 ]); // ubah ke 3
                    //             } catch (\Throwable $th) {
                    //                 dd($th->getMessage());

                    //                 return;
                    //             }
                    //         }
                    //         Notification::make()
                    //             ->title('Program yang dipilih berhasil diapprove')
                    //             ->success()
                    //             ->send();
                    //     }),
                    BulkAction::make('ajukanProgramKU')
                        ->label('Ajukan Program KU')
                        ->icon('heroicon-s-check-circle')
                        ->color('warning')
                            // 1. Visibility: Only check the User Role here.
                            // We cannot check individual record status ($record->...) here because multiple are selected.
                        ->visible(fn () => $level == 'kepala_unit' || $user->hasRole('KEPALA_UNIT'))
                        ->requiresConfirmation()
                        ->modalHeading('Ajukan Kembali Program?')
                        ->modalSubheading('Yakin ingin mengajukan kembali program yang dipilih?')
                        ->action(function (Collection $records) {
                            $updatedCount = 0;

                            $records->each(function ($record) use (&$updatedCount) {
                                // 2. Logic Check: Apply the specific status checks here for each record
                                if (
                                    $record->status_phase == 'Approved' &&
                                    $record->status_approval == 1 &&
                                    $record->status_changed_by == 'Kepala Unit'
                                ) {
                                    try {
                                        $record->update([
                                            'status_approval' => 4,
                                            'status_changed_by' => 'Kepala Unit',
                                            'status_phase' => 'Approved',
                                            'stamps_diapprove_kepala_unit' => now(),
                                        ]);
                                        $updatedCount++;
                                    } catch (\Throwable $th) {
                                        // Optional: Log error or handle specific failures
                                    }
                                }
                            });

                            // 3. Notification: Give feedback based on how many were actually processed
                            if ($updatedCount > 0) {
                                Notification::make()
                                    ->title("$updatedCount Program berhasil diapprove")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Tidak ada program yang memenuhi syarat untuk diajukan')
                                    ->warning()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    // DeleteBulkAction::make(),
                ]),
            ])->defaultSort('batas_waktu_diapprove', 'asc');
    }
}

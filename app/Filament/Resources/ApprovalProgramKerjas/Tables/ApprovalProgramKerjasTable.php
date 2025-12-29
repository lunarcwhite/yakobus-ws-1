<?php

namespace App\Filament\Resources\ApprovalProgramKerjas\Tables;

use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanStrategis;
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
use Illuminate\Support\HtmlString;
use Livewire\Component;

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
                        fn($query) => $query->where('id_organization', $user->id_organization)
                    )
                    ->withSum('anggaranProgramKerja', 'total')
            )
            ->headerActions([
                Action::make('cekRenstra')
                    ->label('Project Strategic Objectives Check') // Label saya ubah jadi warning agar user ngeh
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('warning') // Warna merah agar mencolok karena ini warning
                    ->visible(function () use ($user) {
                        if ($user->hasRole('PLH')) {
                            return ProgramKerja::where('status_approval', 4)->exists();
                        }

                        return ProgramKerja::where('id_organization', $user->id_organization)
                            ->where('status_approval', 3)
                            ->exists();
                    })
                    ->modalHeading('Project Strategic Objectives Status')
                    ->modalSubmitAction(false)
                    ->modalContent(function (Component $livewire) use ($user) {

                        if ($user->hasRole('PLH')) {
                            $statusApprovalCheck = 4;
                            $orgId = $livewire->tableFilters['id_organization']['value'] ?? null;
                        } else {
                            $statusApprovalCheck = 3;
                            $orgId = $user->id_organization;
                        }

                        if (! $orgId) {
                            $missingRenstra = TujuanStrategis::whereDoesntHave('programKerja', function ($query) use ($statusApprovalCheck) {
                                $query
                                    ->where('status_approval', $statusApprovalCheck);
                            })->pluck('tujuan_strategis');
                        } else {
                            $missingRenstra = TujuanStrategis::whereDoesntHave('programKerja', function ($query) use ($orgId, $statusApprovalCheck) {
                                $query->where('id_organization', $orgId)
                                    ->where('status_approval', $statusApprovalCheck);
                            })->pluck('tujuan_strategis');
                        }

                        $html = "<div style='background-color: #fff7ed; border: 1px solid #ffedd5; border-radius: 6px; padding: 10px;'>
                                    <p style='color: #c2410c; font-weight: bold; margin-bottom: 5px;'>Project Strategic Objectives That Doesn't Have Any Project:</p>
                                    <ul style='list-style-type: disc; padding-left: 20px; color: #431407; font-size: 0.9rem;'>";
                        foreach ($missingRenstra as $item) {
                            $html .= "<li style='margin-bottom: 4px;'>{$item}</li>";
                        }
                        $html .= '</ul></div>';

                        return new HtmlString($html);
                    }),
            ])
            ->columns([
                TextColumn::make('validasi_jadwal')
                    ->label('Bisuness Rule')
                    ->html()
                    ->extraAttributes([
                        'style' => 'width:13em; max-width:13em; white-space:normal;',
                    ])
                    ->wrap()
                    ->state(function (ProgramKerja $record) {
                        $mySchedules = $record->tanggalPelaksanaanKegiatan;

                        if ($mySchedules->isEmpty()) {
                            return '<span class="text-gray-400 text-xs">-</span>';
                        }

                        $user = auth()->user();
                        $isPlh = $user->hasRole('PLH');

                        $hasConflict = false;
                        $conflictNames = [];
                        $holidayConflicts = [];
                        $foundationConflicts = [];

                        $conflictStatuses = [3];
                        if ($isPlh) {
                            $conflictStatuses[] = 4;
                        }

                        foreach ($mySchedules as $mySch) {
                            $startStr = $mySch->tanggal_mulai_kegiatan;
                            $endStr = $mySch->tanggal_selesai_kegiatan;

                            // --- 1. CHECK HOLIDAYS (pj_holidays) ---
                            $holidays = PenjadwalanHariLibur::query()
                                ->where('start_date', '<=', $endStr)
                                ->where('end_date', '>=', $startStr)
                                ->get();

                            foreach ($holidays as $h) {
                                $hasConflict = true;
                                $holidayConflicts[] = "Holidays: {$h->name}";
                            }

                            // --- 2. CHECK FOUNDATION DAYS (PenjadwalanHariPondasi) ---
                            $foundations = PenjadwalanHariPondasi::query()
                                ->where('start_date', '<=', $endStr)
                                ->where('end_date', '>=', $startStr)
                                ->get();

                            foreach ($foundations as $f) {
                                $hasConflict = true;
                                $foundationConflicts[] = "Foundation Board Day: {$f->name}";
                            }

                            // --- 3. CHECK EXISTING PROKER CONFLICTS ---
                            $conflictingSchedules = TanggalPelaksanaanKegiatan::query()
                                ->where('id', '!=', $mySch->id)
                                ->whereHas('programKerja', function ($q) use ($record, $conflictStatuses, $isPlh) {
                                    if (! $isPlh) {
                                        $q->where('id_organization', $record->id_organization);
                                    }
                                    $q->whereIn('status_approval', $conflictStatuses)
                                        ->where('id', '!=', $record->id);
                                })
                                ->where(function ($q) use ($mySch) {
                                    $q->where('tanggal_mulai_kegiatan', '<=', $mySch->tanggal_selesai_kegiatan)
                                        ->where('tanggal_selesai_kegiatan', '>=', $mySch->tanggal_mulai_kegiatan);
                                })
                                ->with(['programKerja.organization:id,nama_organization'])
                                ->get();

                            if ($conflictingSchedules->isNotEmpty()) {
                                $hasConflict = true;
                                foreach ($conflictingSchedules as $cs) {
                                    $name = $cs->programKerja->nama_program_kerja;
                                    if ($isPlh) {
                                        $otherOrgId = $cs->programKerja->id_organization;
                                        $otherOrgName = $cs->programKerja->organization->nama_organization ?? '-';
                                        if ($otherOrgId != $record->id_organization) {
                                            $name .= " <span style='color: #b91c1c; font-size: 0.7rem;'>(Division: {$otherOrgName})</span>";
                                        } else {
                                            $name .= " <span style='color: #4b5563; font-size: 0.7rem;'>(Internal)</span>";
                                        }
                                    }
                                    $conflictNames[] = $name;
                                }
                            }
                        }

                        // Clean up duplicates
                        $conflictNames = array_unique($conflictNames);
                        $holidayConflicts = array_unique($holidayConflicts);
                        $foundationConflicts = array_unique($foundationConflicts);

                        // AMAN
                        if (! $hasConflict) {
                            return '<div style="color: #16a34a; font-weight: 600; font-size: 0.75rem; background: #dcfce7; padding: 2px 6px; border-radius: 4px; display:inline-block; border: 1px solid #86efac;">Safe</div>';
                        }

                        // BENTROK
                        $html = '<div style="font-size: 0.75rem;">';
                        $html .= '<span style="color: #dc2626; font-weight: bold; display: block; margin-bottom: 2px;">⚠️ Date Issue:</span>';
                        $html .= '<ul style="list-style-type: disc; padding-left: 14px; margin: 0; color: #7f1d1d;">';

                        // Render Foundation Conflicts (High Priority)
                        foreach ($foundationConflicts as $name) {
                            $html .= "<li style='margin-bottom: 1px; line-height: 1.2; font-weight: 600;'>{$name}</li>";
                        }

                        // Render Holiday Conflicts
                        foreach ($holidayConflicts as $name) {
                            $html .= "<li style='margin-bottom: 1px; line-height: 1.2; color: #ea580c;'>{$name}</li>";
                        }

                        // Render Proker Conflicts
                        foreach ($conflictNames as $name) {
                            $html .= "<li style='margin-bottom: 1px; line-height: 1.2;'>{$name}</li>";
                        }

                        $html .= '</ul></div>';

                        return new HtmlString($html);
                    }),
                // TextColumn::make('kode_program_kerja')->label('Kode Program Kerja')->searchable(),
                TextColumn::make('nama_program_kerja')->label('Project Name')->searchable(),
                TextColumn::make('bidang.nama_bidang')->label('Sector')->searchable()->sortable(),
                TextColumn::make('tanggal_mulai_rentang_program')->label('Start Date')->date()->sortable(),
                TextColumn::make('tanggal_selesai_rentang_program')->label('Finish Date')->date()->sortable(),

                // TextColumn::make('anggaran_program_kerja_sum_total')
                //     ->default(0)
                //     ->label('Jumlah Total Anggaran')
                //     ->money('IDR', true) // optional formatting
                //     ->sortable(),
                TextColumn::make('status_approval')
                    ->label('Approval Status')
                    ->badge() // Made this a badge too for consistency
                    ->sortable()
                    ->formatStateUsing(fn($state) => match ($state) {
                        0 => 'Pending',
                        1 => 'Approved',
                        2 => 'Need a Revision',
                        3 => 'Submitted',
                        4 => 'Submitted To Executive Director',
                        default => '-',
                    })

                    ->color(fn($state) => match ($state) {
                        0 => 'gray',
                        1 => 'success',
                        2 => 'danger',
                        3 => 'info',
                        4 => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('status_changed_by')
                    ->label('Changed By')
                    ->formatStateUsing(fn($state) => match ($state) {
                        'Unit' => 'Divison',
                        default => $state,
                    }),
                TextColumn::make('batas_waktu_diapprove')
                    ->hidden(function () {
                        if (auth()->user()->hasRole('PLH')) {
                            return true;
                        }
                    })
                    ->label('Remaining Days for Approval')
                    ->badge() // Membuat tampilan seperti label status
                    ->formatStateUsing(function ($state, ProgramKerja $record) {

                        if ($record->status_approval == 2) {
                            return 'Rejected';
                        }

                        if (
                            in_array($record->status_approval, [1, 4]) &&
                            $record->status_phase === 'Approved' &&
                            ! empty($record->stamps_diapprove_kepala_unit)
                        ) {
                            return 'Already Approved';
                        }

                        if (empty($state)) {
                            return '-';
                        }

                        $targetDate = Carbon::parse($state)->endOfDay(); // Target di akhir hari kerja
                        $now = now();

                        // Gunakan diffInWeekdays agar Sabtu & Minggu tidak dihitung
                        // Parameter 'false' agar menghasilkan nilai negatif jika sudah lewat
                        $diff = $now->diffInWeekdays($targetDate, false);

                        if ($diff < 0) {
                            return 'Terlewat ' . abs($diff) . ' Work Days';
                        }
                        if ($diff == 0) {
                            // Cek apakah hari ini weekend?
                            if ($now->isWeekend()) {
                                return 'Holiday';
                            }

                            return 'Today';
                        }

                        return $diff . ' Days Left';
                    })
                    ->color(function ($state, ProgramKerja $record) {
                        if ($record->status_approval == 2) {
                            return 'danger';
                        }

                        if (empty($state)) {
                            return 'gray';
                        }

                        $targetDate = Carbon::parse($state)->endOfDay();
                        $now = now();

                        // Gunakan diffInWeekdays untuk logic warna juga
                        $diff = $now->diffInWeekdays($targetDate, false);

                        if ($targetDate->isPast()) {
                            return 'danger'; // Merah (Sudah lewat)
                        }

                        if ($diff <= 2) {
                            return 'warning'; // Kuning (Sisa 0-2 Hari Kerja)
                        }

                        return 'success'; // Hijau (Masih aman)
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
                        fn($record) => route('filament.admin.resources.program-kerjas.view', [
                            'record' => ProgramKerja::where('id', $record->id)->value('id'),
                        ]),
                    ),
                Action::make('approveProgramKU')
                    ->label('Approve Project')
                    ->icon('heroicon-s-check-circle')
                    ->color('info')
                    ->visible(fn($record) => ($level == 'kepala_unit' && $record->status_phase == 'Diajukan') && $record->status_approval != 2)  // muncul hanya jika status_approval = 0
                    ->requiresConfirmation() // tampilkan modal konfirmasi
                    ->modalHeading('Approve Project?') // judul modal
                    // ->modalSubheading('Yakin ingin approve program ini?')
                    ->action(function ($record) {
                        try {
                            $record->update([
                                'status_approval' => 1,
                                'status_changed_by' => 'Kepala Unit',
                                'status_phase' => 'Approved',
                                'stamps_diapprove_kepala_unit' => now(),
                            ]); // ubah ke 3
                        } catch (\Throwable $th) {
                            dd($th->getMessage());

                            return;
                        }

                        Notification::make()
                            ->title('Project Approved')
                            ->success()
                            ->send();
                    })->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),

                Action::make('ajukanProgramKU')
                    ->label('Submit Project')
                    ->icon('heroicon-s-check-circle')
                    ->color('warning')
                    ->visible(fn($record) => ($level == 'kepala_unit' && $record->status_phase == 'Approved') && $record->status_approval == 1 && $record->status_changed_by == 'Kepala Unit')  // muncul hanya jika status_approval = 0
                    ->requiresConfirmation() // tampilkan modal konfirmasi
                    ->modalHeading('Submit Project To Executive Director?') // judul modal
                    // ->modalSubheading('Yakin ingin mengajukan kembali program ini?')
                    ->action(function ($record) {
                        try {
                            $record->update([
                                'status_approval' => 4,
                                'status_changed_by' => 'Kepala Unit',
                                'status_phase' => 'Approved',
                            ]); // ubah ke 3
                        } catch (\Throwable $th) {
                            dd($th->getMessage());

                            return;
                        }

                        Notification::make()
                            ->title('Project Submited To Executive Director')
                            ->success()
                            ->send();
                    })->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),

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
                        ->label('Submit Project')
                        ->icon('heroicon-s-check-circle')
                        ->color('warning')
                        // 1. Visibility: Only check the User Role here.
                        // We cannot check individual record status ($record->...) here because multiple are selected.
                        ->visible(fn() => $level == 'kepala_unit' || $user->hasRole('KEPALA_UNIT'))
                        ->requiresConfirmation()
                        ->modalHeading('Submit Project To Executive Director?')
                        // ->modalSubheading('Yakin ingin mengajukan kembali program yang dipilih?')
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
                                    ->title("$updatedCount Project Submited to Executive Director")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('No Project Submited to Executive Director')
                                    ->warning()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion()
                        ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),

                    BulkAction::make('approveProgramKU')
                        ->label('Approve Project')
                        ->icon('heroicon-s-check-circle')
                        ->color('info')
                        ->visible(fn() => $level == 'kepala_unit' || $user->hasRole('KEPALA_UNIT'))
                        ->requiresConfirmation()
                        ->modalHeading('Approve Project?')
                        // ->modalSubheading('Yakin ingin approve program yang dipilih?')
                        ->action(function (Collection $records) {
                            $updatedCount = 0;

                            $records->each(function ($record) use (&$updatedCount) {

                                if (
                                    $record->status_phase == 'Diajukan' &&
                                    $record->status_approval == 3
                                ) {
                                    try {
                                        $record->update([
                                            'status_approval' => 1,
                                            'status_changed_by' => 'Kepala Unit',
                                            'status_phase' => 'Approved',
                                            'stamps_diapprove_kepala_unit' => now(),
                                        ]);
                                        $updatedCount++;
                                    } catch (\Throwable $th) {
                                    }
                                }
                            });

                            // 3. Notification: Give feedback based on how many were actually processed
                            if ($updatedCount > 0) {
                                Notification::make()
                                    ->title("$updatedCount Project Approved")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('No Project Approved')
                                    ->warning()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion()
                        ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),

                    // DeleteBulkAction::make(),
                ]),
            ])->defaultSort('batas_waktu_diapprove', 'asc');
    }
}

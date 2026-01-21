<?php

namespace App\Filament\Resources\ApprovalProgramKerjas\Tables;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\ProgramKerja;
use App\Models\RevisiProgramKerja;
use App\Models\StatusApproval;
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
use Illuminate\View\View;
use Livewire\Component;

use function Illuminate\Log\log;

class ApprovalProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(
                QueryUtils::applyAccessControl(ProgramKerja::query(), null)
                    ->where(function ($query) {
                        if (auth()->user()->hasRole('PLH')) {
                            $query->where('status_approval', StatusApproval::DIAJUKAN_KE_PLH);
                        } else {
                            $query->whereIn('status_approval', [StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH, StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAJUKAN]);
                        }
                    })
                    ->when(
                        $user && ! $user->hasRole('SUPER_ADMIN') && ! $user->hasRole('PLH'),
                        fn($query) => $query->where('id_organization', $user->id_organization)
                    )
            )
            ->headerActions([
                Action::make('cekRenstra')
                    ->label('Cek strategic objectives yang tidak memiliki project') // Label saya ubah jadi warning agar user ngeh
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('warning') // Warna merah agar mencolok karena ini warning
                    ->visible(function () use ($user) {
                        if ($user->hasRole('PLH')) {
                            return ProgramKerja::where('status_approval', StatusApproval::DIAJUKAN_KE_PLH)->exists();
                        }

                        return ProgramKerja::where('id_organization', $user->id_organization)
                            ->where('status_approval', StatusApproval::DIAJUKAN)
                            ->exists();
                    })
                    ->modalHeading('Status Project Strategic Objectives')
                    ->modalSubmitAction(false)
                    ->modalContent(function (Component $livewire) use ($user) {

                        if ($user->hasRole('PLH')) {
                            $statusApprovalCheck = StatusApproval::DIAJUKAN_KE_PLH;
                            $orgId = $livewire->tableFilters['id_organization']['value'] ?? null;
                        } else {
                            $statusApprovalCheck = StatusApproval::DIAJUKAN;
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
                                    <p style='color: #c2410c; font-weight: bold; margin-bottom: 5px;'>Strategic objectives yang tidak memiliki project:</p>
                                    <ul style='list-style-type: disc; padding-left: 20px; color: #431407; font-size: 0.9rem;'>";
                        foreach ($missingRenstra as $item) {
                            $html .= "<li style='margin-bottom: 4px;'>{$item}</li>";
                        }
                        $html .= '</ul></div>';

                        return new HtmlString($html);
                    }),

                Action::make('executive_director_notes')
                    ->label('Catatan dari Executive Director')
                    ->icon('heroicon-m-clipboard-document-list')
                    ->color('danger')
                    ->visible(function (): bool {
                        $organizationId = auth()->user()->id_organization;

                        return RevisiProgramKerja::query()
                            ->where('bagian_yang_perlu_direvisi', 'catatan dari Executive Director')
                            ->whereHas('programKerja', function ($q) use ($organizationId) {
                                $q->where('id_organization', $organizationId);
                            })
                            ->exists();
                    })
                    ->modalHeading('Catatan dari Executive Director')
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Tutup'))
                    ->modalContent(function (): View {
                        $organizationId = auth()->user()->id_organization;

                        $revisions = RevisiProgramKerja::query()
                            ->with('user')
                            ->where('bagian_yang_perlu_direvisi', 'catatan dari Executive Director')
                            ->whereHas('programKerja', function ($q) use ($organizationId) {
                                $q->where('id_organization', $organizationId);
                            })
                            ->latest()
                            ->get()
                            ->unique('keterangan_revisi');

                        return view('filament.components.project-executive-notes', [
                            'revisions' => $revisions,
                        ]);
                    }),

            ])
            ->columns([
                TextColumn::make('validasi_jadwal')
                    ->label('Aturan bisnis')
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

                        $conflictStatuses = [StatusApproval::DIAJUKAN];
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
                                $holidayConflicts[] = "Hari libur: {$h->name}";
                            }

                            // --- 2. CHECK FOUNDATION DAYS (PenjadwalanHariPondasi) ---
                            $foundations = PenjadwalanHariPondasi::query()
                                ->where('start_date', '<=', $endStr)
                                ->where('end_date', '>=', $startStr)
                                ->get();

                            foreach ($foundations as $f) {
                                $hasConflict = true;
                                $foundationConflicts[] = "Tanggal penting Foundation Board: {$f->name}";
                            }

                            // --- 3. CHECK EXISTING PROKER CONFLICTS ---
                            $conflictingSchedules = TanggalPelaksanaanKegiatan::query()
                                ->where('id', '!=', $mySch->id)
                                ->whereHas('programKerja', function ($q) use ($record, $conflictStatuses) {

                                    // $q->where('id_organization', $record->id_organization);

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

                                    $otherOrgId = $cs->programKerja->id_organization;
                                    $otherOrgName = $cs->programKerja->organization->nama_organization ?? '-';
                                    if ($otherOrgId != $record->id_organization) {
                                        $name .= " <span style='color: #b91c1c; font-size: 0.7rem;'>(Unit/division: {$otherOrgName})</span>";
                                    } else {
                                        $name .= " <span style='color: #4b5563; font-size: 0.7rem;'>(Internal)</span>";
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
                            return '<div style="color: #16a34a; font-weight: 600; font-size: 0.75rem; background: #dcfce7; padding: 2px 6px; border-radius: 4px; display:inline-block; border: 1px solid #86efac;">Aman</div>';
                        }

                        // BENTROK
                        $html = '<div style="font-size: 0.75rem;">';
                        $html .= '<span style="color: #dc2626; font-weight: bold; display: block; margin-bottom: 2px;">⚠️ Bentrok tanggal:</span>';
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
                TextColumn::make('nama_program_kerja')->label('Nama project')->searchable(),
                TextColumn::make('anggaran_project')
                    ->prefix('Rp ')
                    ->label(label: 'Budget project')
                    ->default(0)
                    ->description(function ($state, $record) {
                        $user = auth()->user();

                        // 1. Cek apakah user memiliki role KEPALA_UNIT atau Unit
                        $hasRightRole = $user && $user->hasRole(['KEPALA_UNIT', 'PLH']);
                        $anggaran = AnggaranProgramKerja::where(
                            'id_program_kerja',
                            $record->id
                        )->first();

                        if (! $anggaran) {
                            return null;
                        }
                        // 2. Tampilkan hanya jika role sesuai DAN budget 0
                        if ($hasRightRole && $state != 0) {
                            return new HtmlString(
                                '<a href="' . AnggaranProgramKerjaResource::getUrl('view', ['record' => $anggaran->id]) . '" 
                style="color: #d97706; text-decoration: none; font-weight: 500;"
                onmouseover="this.style.textDecoration=\'underline\'" 
                onmouseout="this.style.textDecoration=\'none\'">
                + Lihat Budget
            </a>'
                            );
                        }
                        return null;
                    }),

                // TextColumn::make('bidang.nama_bidang')->label('Sector')->searchable()->sortable(),
                TextColumn::make('tanggal_mulai_rentang_program')->label('Tanggal mulai')->date()->sortable(),
                TextColumn::make('tanggal_selesai_rentang_program')->label('Tanggal selesai')->date()->sortable(),

                // TextColumn::make('anggaran_program_kerja_sum_total')
                //     ->default(0)
                //     ->label('Jumlah Total Anggaran')
                //     ->money('IDR', true) // optional formatting
                //     ->sortable(),
                TextColumn::make('status_approval')
                    ->label('Status approval')
                    ->badge() // Made this a badge too for consistency
                    ->sortable()
                    ->formatStateUsing(fn($state) => match ($state) {
                        StatusApproval::PENDING => 'Pending',
                        StatusApproval::DIAPPROVE_KEPALA_UNIT => 'Approved oleh Kepala Unit',
                        StatusApproval::DIREJECT_KEPALA_UNIT => 'Perlu revisi dari Kepala Unit',
                        StatusApproval::DIAJUKAN => 'Diajukan',
                        StatusApproval::DIAJUKAN_KE_PLH => 'Diajukan ke Executive Director',
                        StatusApproval::DIREJECT_PLH => 'Ditolak oleh Executive Director',
                        StatusApproval::DIAPPROVE_PLH => 'Approved oleh Executive Director',
                        default => '-',
                    })

                    ->color(fn($state) => match ($state) {
                        StatusApproval::PENDING => 'gray',
                        StatusApproval::DIAPPROVE_KEPALA_UNIT => 'success',
                        StatusApproval::DIREJECT_KEPALA_UNIT => 'danger',
                        StatusApproval::DIAJUKAN => 'info',
                        StatusApproval::DIAJUKAN_KE_PLH => 'info',
                        StatusApproval::DIREJECT_PLH => 'danger',
                        StatusApproval::DIAPPROVE_PLH => 'success',
                        default => 'gray',
                    }),
                // TextColumn::make('status_changed_by')
                //     ->label('Diubah oleh')
                //     ->formatStateUsing(fn ($state) => match ($state) {
                //         'Unit' => 'Divison',
                //         default => $state,
                //     }),
                TextColumn::make('batas_waktu_diapprove')
                    ->hidden(function () {
                        if (auth()->user()->hasRole('PLH')) {
                            return true;
                        }
                    })
                    ->label('Hari tersisa untuk approval')
                    ->badge() // Membuat tampilan seperti label status
                    ->formatStateUsing(function ($state, ProgramKerja $record) {

                        if (in_array($record->status_approval, [StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH])) {
                            return 'Rejected';
                        }

                        if (
                            in_array($record->status_approval, [StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAJUKAN_KE_PLH]) &&
                            ! empty($record->stamps_diapprove_kepala_unit)
                        ) {
                            return 'Sudah di approve';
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
                            return 'Terlewat ' . abs($diff) . ' hari kerja';
                        }
                        if ($diff == 0) {
                            // Cek apakah hari ini weekend?
                            if ($now->isWeekend()) {
                                return 'Libur';
                            }

                            return 'Hari ini';
                        }

                        return $diff . ' Hari tersisa';
                    })
                    ->color(function ($state, ProgramKerja $record) {
                        if (in_array($record->status_approval, [StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH])) {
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
                TextColumn::make('catatanProgramKerja.catatan')
                    ->label('Catatan pengajuan')
                    ->default('-'),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit/division')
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
                    ->visible(fn($record) => ($user->hasRole('KEPALA_UNIT') && $record->status_approval == StatusApproval::DIAJUKAN) &&
                        ($record->status_approval != StatusApproval::DIREJECT_KEPALA_UNIT || $record->status_approval != StatusApproval::DIREJECT_PLH))  // muncul hanya jika status_approval = 0
                    ->requiresConfirmation()  // muncul hanya jika status_approval = 0
                    ->requiresConfirmation() // tampilkan modal konfirmasi
                    ->modalHeading('Approve Project?') // judul modal
                    // ->modalSubheading('Yakin ingin approve program ini?')
                    ->action(function ($record) {
                        try {
                            $record->update([
                                'status_approval' => StatusApproval::DIAPPROVE_KEPALA_UNIT,
                                'status_changed_by' => 'Kepala Unit',
                                'status_phase' => 'Approved',
                                'stamps_diapprove_kepala_unit' => now(),
                            ]);  // ubah ke 3
                        } catch (\Throwable $th) {
                            log($th->getMessage());

                            return;
                        }

                        Notification::make()
                            ->title('Project Approved')
                            ->success()
                            ->send();
                    })->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index')),

                Action::make('ajukanProgramKU')
                    ->label('Ajukan project')
                    ->icon('heroicon-s-check-circle')
                    ->color('warning')
                    ->visible(fn($record) => ($user->hasRole('KEPALA_UNIT') && $record->status_approval == StatusApproval::DIAPPROVE_KEPALA_UNIT))  // muncul hanya jika status_approval = 0
                    ->requiresConfirmation() // tampilkan modal konfirmasi
                    ->modalHeading('Ajukan project ke Executive Director?') // judul modal
                    // ->modalSubheading('Yakin ingin mengajukan kembali program ini?')
                    ->action(function ($record) {
                        try {
                            $record->update([
                                'status_approval' => StatusApproval::DIAJUKAN_KE_PLH,
                                'status_changed_by' => 'Kepala Unit',
                                'status_phase' => 'Approved',

                            ]); // ubah ke 3
                        } catch (\Throwable $th) {
                            log($th->getMessage());

                            return;
                        }

                        Notification::make()
                            ->title('Project diajukan ke Executive Director')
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
                        ->label('Ajukan project')
                        ->icon('heroicon-s-check-circle')
                        ->color('warning')
                        // 1. Visibility: Only check the User Role here.
                        // We cannot check individual record status ($record->...) here because multiple are selected.
                        ->visible(fn() => $user->hasRole('KEPALA_UNIT'))
                        ->requiresConfirmation()
                        ->modalHeading('Ajukan project ke Executive Director?')
                        // ->modalSubheading('Yakin ingin mengajukan kembali program yang dipilih?')
                        ->action(function (Collection $records) {
                            $updatedCount = 0;

                            $records->each(function ($record) use (&$updatedCount) {
                                // 2. Logic Check: Apply the specific status checks here for each record
                                if (
                                    $record->status_approval == StatusApproval::DIAPPROVE_KEPALA_UNIT
                                ) {
                                    try {
                                        $record->update([
                                            'status_approval' => StatusApproval::DIAJUKAN_KE_PLH,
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
                                    ->title("$updatedCount Project diajukan ke Executive Director")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Tidak ada project yang diajukan ke Executive Director')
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
                        ->visible(fn() => $user->hasRole('KEPALA_UNIT'))
                        ->requiresConfirmation()
                        ->modalHeading('Approve Project?')
                        // ->modalSubheading('Yakin ingin approve program yang dipilih?')
                        ->action(function (Collection $records) {
                            $updatedCount = 0;

                            $records->each(function ($record) use (&$updatedCount) {

                                if (
                                    // $record->status_phase == 'Diajukan' &&
                                    $record->status_approval == StatusApproval::DIAJUKAN
                                ) {
                                    try {
                                        $record->update([
                                            'status_approval' => StatusApproval::DIAPPROVE_KEPALA_UNIT,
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
                                    ->title("$updatedCount Project di approve")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Tidak ada project yang di approve')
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

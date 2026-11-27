<?php

namespace App\Filament\Resources\ProgramKerjas\Tables;

use App\Filament\Tables\HeaderActionGroup;
use App\Enums\StatusApproval;
use App\Enums\StatusInputProject;
use App\Filament\Actions\AjukanProgramKerjaAction;
use App\Filament\Actions\ExecutiveDirectorNotesAction;
use App\Filament\Actions\UpdateRaciAction;
use App\Filament\Components\Fields\StatusKepemilikanText;
use App\Utils\Budget\DisplayBudgetProjectHelper;
use App\Utils\ProgramKerja\DisplayProjectHelper;
use App\Utils\Budget\PlafonBadgeHelper;
use App\Filament\Filters\OrganizationSelectFilter;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Jobs\OccuranceDatesProjectJob;
use App\Models\KategoriProgramKerja;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Services\ProgramKerjaStatusUpdater;
use App\Slug\PicProject;
use App\Utils\Budget\BudgetItemCounter;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Formater\KategoriOutcomeMaper;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Utils\Database\QueryUtils;
use App\Utils\Budget\BudgetStat;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use App\Enums\StatusFrekuensi;

class ProgramKerjasTable
{
    public static function configure(Table $table): Table
    {
        $user = Auth::user();

        $pic = PicProject::get();

        return $table
            ->filters([
                SelectFilter::make('status_approval')
                    ->options(function () {
                        return StatusApproval::getOptions();
                    })
                    ->attribute('status_approval'),
                SelectFilter::make('status_input_project')
                    ->label('Status Input Project')
                    ->options(function () {
                        return StatusInputProject::getOptions();
                    })
                    ->attribute('status_input_project'),
                SelectFilter::make('id_kategori_outcome')
                    ->label('Kategori Outcome')
                    ->options(function () use ($user) {
                        return KategoriOutcomeMaper::fetch($user->organization->nama_organization ?? 'SD');
                    }),
                SelectFilter::make('kelengkapan_data')
                    ->label('Status Draft Project')
                    ->options([
                        'lengkap' => 'Lengkap',
                        'belum_lengkap' => 'Belum Lengkap',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'lengkap' => $query->complete(),
                            'belum_lengkap' => $query->incomplete(),
                            default => $query,
                        };
                    }),
                OrganizationSelectFilter::make()
                    ->visibleToRoles(['PLH', 'SUPER_ADMIN', 'PIC', 'KEUANGAN', 'YAYASAN', 'MANAJEMEN', 'PENGURUS_YAYASAN']),

                SelectFilter::make('id_kategori_program_kerja')
                    ->multiple()
                    ->label('Kategori / Kelompok Project')
                    ->options(function () {
                        // Ambil data dari DB dan tambahkan opsi manual di awal
                        return [
                            'is_null' => 'Belum Ada Kategori (Kosong)',
                        ] + KategoriProgramKerja::pluck('kategori_program_kerja', 'id')->toArray();
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        // 1. Ambil data 'values' (karena multiple), gunakan ?? [] untuk mencegah undefined array key
                        $values = $data['values'] ?? [];

                        // 2. Jika filter tidak ada yang dipilih, abaikan filter
                        if (empty($values)) {
                            return $query;
                        }

                        // 3. Cek apakah ada opsi 'is_null' dan kumpulkan ID lainnya
                        $hasIsNull = in_array('is_null', $values);
                        $realIds = array_filter($values, fn($val) => $val !== 'is_null');

                        // 4. Bungkus query dengan `where` closure agar kondisi OR tidak bocor ke filter lain
                        return $query->where(function (Builder $query) use ($hasIsNull, $realIds) {

                            if ($hasIsNull) {
                                $query->whereNull('id_kategori_program_kerja');
                            }

                            if (! empty($realIds)) {
                                if ($hasIsNull) {
                                    // Jika 'is_null' juga dipilih, gunakan orWhereIn
                                    $query->orWhereIn('id_kategori_program_kerja', $realIds);
                                } else {
                                    // Jika hanya kategori biasa yang dipilih
                                    $query->whereIn('id_kategori_program_kerja', $realIds);
                                }
                            }
                        });
                    }),
                SelectFilter::make('frekuensi')
                    ->label('Frekuensi event')
                    ->options(function () {
                        return StatusFrekuensi::getOptions();
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? [];

                        if (empty($value)) {
                            return $query;
                        }


                        return $query->whereHas('tanggalPelaksanaanKegiatan', function ($q) use ($value) {
                            $q->where('frekuensi', $value);
                        });
                    }),
            ])
            ->striped()
            ->description(function ($livewire) use ($user) {
                return \App\Utils\Budget\BudgetReconciliation::tableSummary($livewire->getFilteredTableQuery());
            })

            ->modifyQueryUsing(function (Builder $query) use ($user) {
                $query->with([
                    'anggaranProgramKerja',
                    'organization',
                    'kategoriOutcome.penjadwalanKategori',
                    'aktor.employee',
                    'aktor.peran',
                    'tanggalPelaksanaanKegiatan.sasaranPeserta',
                    'outcome.indikatorOutcome',
                    'outcome.outputOutcome',
                    'faseProgramKerja.aktivitasKunci',
                ]);

                if ($user && $user->organizationId()) {
                    $query->orderByRaw('CASE WHEN id_organization = ? THEN 0 ELSE 1 END', [$user->organizationId()]);
                }

                return QueryUtils::applyAccessControl($query);
            })
            ->columns([
                // 3. BADGE: Status Kepemilikan (Visual Separation)
                StatusKepemilikanText::textColumn($user),
                // TextColumn::make('kode_program_kerja')->label('Kode Project')->searchable()->toggleable(),
                TextColumn::make('nama_program_kerja')->label('Nama Project')
                    ->getStateUsing(fn(ProgramKerja $record) => DisplayProjectHelper::make($record))
                    ->sortable()
                    ->searchable()
                    ->wrap(), // Wrap long names
                // TextColumn::make('kriteria_sasaran_peserta')
                //     ->label('Sasaran Peserta')
                //     ->state(function ($record) {
                //         return SasaranPesertaFormatter::format($record->sasaranPeserta);
                //     })
                //     ->bulleted()
                //     ->limitList(2)
                //     ->expandableLimitedList(),
                TextColumn::make('tahunPelajaran.tahun_pelajaran')
                    ->label('Tahun Ajaran')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('organization.nama_organization')
                    ->label('Unit/Division') // Renamed for clarity
                    // ->searchable()
                    ->sortable()
                    ->toggleable(
                        function () use ($user) {
                            if ($user->hasRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN'])) {
                                return true;
                            }

                            if ($user->organizationId() != null) {
                                return false;
                            }

                            return true;
                        }
                    )
                    ->hidden(function () use ($user) {
                        if ($user->hasRole(['UNIT', 'KEPALA_UNIT'])) {
                            return true;
                        }
                    }),
                TextColumn::make('aktor.employee.nama')
                    ->getStateUsing(fn(ProgramKerja $record) => ProgramKerjaPicPicker::getRaw($record))
                    ->bulleted()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->label($pic)
                    ->toggleable()
                    ->hidden(function () use ($user) {
                        if ($user->hasRole(['PIC', 'PLH'])) {
                            return true;
                        }
                    })
                    ->searchable(),
                TextColumn::make('anggaran_project')
                    ->getStateUsing(fn(ProgramKerja $record) => DisplayBudgetProjectHelper::make($record))
                    ->label('Planning (semua sumber)')
                    ->default(0),
                TextColumn::make('status_approval')
                    ->label('Status approval')
                    ->badge() // Made this a badge too for consistency
                    ->sortable(),

                TextColumn::make('kelengkapan_data')
                    ->label('Status Draft Project')
                    ->badge()
                    ->getStateUsing(fn($record) => $record->isComplete() ? 'Lengkap' : 'Belum Lengkap')
                    ->color(fn($record) => $record->isComplete() ? 'success' : 'warning')
                    ->icon(fn($record) => $record->isComplete() ? 'heroicon-m-check-badge' : 'heroicon-m-exclamation-triangle')
                    ->tooltip(fn($record) => $record->getIncompleteTooltip()),

                SelectColumn::make('status_input_project')
                    ->label('Status Input Project')
                    ->options(StatusInputProject::class)
                    ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN')),

                TextColumn::make('created_at')
                    ->label('Tanggal Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_program_kerja', 'aktor.employee.nama'],
                optionalColumns: ['kelengkapan_data', 'status_input_project'],
            ))
            ->headerActions([
                ExecutiveDirectorNotesAction::make('header'),
                HeaderActionGroup::make('Pemeliharaan', [
                    Action::make('fixBrokenOccurrences')
                        ->label('Perbaiki Frekuensi Jadwal Rusak')
                        ->icon('heroicon-o-wrench-screwdriver')
                        ->color('danger')
                        ->visible(fn() => Auth::user()->hasRole('SUPER_ADMIN')) // Restrict to SUPER_ADMIN
                        ->requiresConfirmation()
                        ->modalHeading('Perbaiki Semua Duplikat Jadwal?')
                        ->modalDescription('Aksi ini akan menghapus semua jadwal harian/mingguan yang duplikat atau rusak, lalu membuatnya ulang dengan bersih dari data master. Lanjutkan?')
                        ->modalSubmitActionLabel('Ya, Perbaiki Sekarang')
                        ->action(function () {
                            // Prevent PHP from timing out during the Livewire request
                            set_time_limit(0);

                            $totalProcessed = 0;

                            // Process in chunks of 50 to keep RAM usage low
                            TanggalPelaksanaanKegiatan::chunkById(50, function ($kegiatans) use (&$totalProcessed) {
                                foreach ($kegiatans as $kegiatan) {
                                    DB::transaction(function () use ($kegiatan) {
                                        // 1. Wipe old/duplicate dates safely
                                        TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $kegiatan->id)
                                            ->forceDelete();

                                        // 2. Generate clean dates
                                        OccuranceDatesProjectJob::dispatch($kegiatan);
                                    });

                                    $totalProcessed++;
                                }
                            });

                            Notification::make()
                                ->success()
                                ->title('Perbaikan Selesai!')
                                ->body("Berhasil membersihkan dan membuat ulang jadwal untuk {$totalProcessed} kegiatan.")
                                ->send();
                        }),
                    Action::make('syncStatusInputProject')
                        ->label('Sync Status Input Project')
                        ->icon('heroicon-o-arrow-path')
                        ->color('warning')
                        ->visible(fn() => Auth::user()->hasRole('SUPER_ADMIN'))
                        ->requiresConfirmation()
                        ->modalHeading('Sync Status Input Project?')
                        ->modalDescription('Aksi ini akan menyelaraskan status input project (Utama / Tambahan) berdasarkan tanggal pembuatan project (created_at) dibandingkan dengan tanggal kunci design phase dari unit masing-masing. Lanjutkan?')
                        ->action(function () {
                            $organizations = Organization::all();
                            $totalUpdated = 0;

                            foreach ($organizations as $org) {
                                if ($org->tanggal_kunci_design_phase) {
                                    // Set Tambahan if created_at > tanggal_kunci_design_phase
                                    $updatedTambahan = ProgramKerja::where('id_organization', $org->id)
                                        ->where('status_input_project', '!=', StatusInputProject::DiInputExecutiveDirector->value)
                                        ->where('created_at', '>', $org->tanggal_kunci_design_phase)
                                        ->update(['status_input_project' => StatusInputProject::Tambahan->value]);

                                    // Set Utama if created_at <= tanggal_kunci_design_phase
                                    $updatedUtama = ProgramKerja::where('id_organization', $org->id)
                                        ->where('status_input_project', '!=', StatusInputProject::DiInputExecutiveDirector->value)
                                        ->where('created_at', '<=', $org->tanggal_kunci_design_phase)
                                        ->update(['status_input_project' => StatusInputProject::Utama->value]);

                                    $totalUpdated += $updatedTambahan + $updatedUtama;
                                } else {
                                    // Set Utama if tanggal_kunci_design_phase is null
                                    $updated = ProgramKerja::where('id_organization', $org->id)
                                        ->where('status_input_project', '!=', StatusInputProject::DiInputExecutiveDirector->value)
                                        ->update(['status_input_project' => StatusInputProject::Utama->value]);

                                    $totalUpdated += $updated;
                                }
                            }

                            // Also handle case where id_organization is null
                            $updatedNull = ProgramKerja::whereNull('id_organization')
                                ->where('status_input_project', '!=', StatusInputProject::DiInputExecutiveDirector->value)
                                ->update(['status_input_project' => StatusInputProject::Utama->value]);

                            $totalUpdated += $updatedNull;

                            Notification::make()
                                ->success()
                                ->title('Sync Selesai!')
                                ->body("Berhasil menyinkronkan status input project untuk {$totalUpdated} project.")
                                ->send();
                        }),
                    Action::make('syncAnggaranOrganization')
                        ->label('Sync Budget Organisasi')
                        ->icon('heroicon-o-arrow-path')
                        ->color('success')
                        ->visible(fn() => Auth::user()->hasRole('SUPER_ADMIN'))
                        ->requiresConfirmation()
                        ->modalHeading('Sync Budget Organisasi?')
                        ->modalDescription('Aksi ini akan menyinkronkan anggaran_organization pada setiap unit/organization berdasarkan total Budget Project yang dibuat sebelum atau sama dengan tanggal kunci design phase. Lanjutkan?')
                        ->action(function () {
                            $organizations = Organization::all();
                            $totalUpdated = 0;

                            foreach ($organizations as $org) {
                                if ($org->tanggal_kunci_design_phase) {
                                    $events = TanggalPelaksanaanKegiatan::whereHas('programKerja', function ($q) use ($org) {
                                        $q->where('id_organization', $org->id)
                                            ->where('created_at', '<=', $org->tanggal_kunci_design_phase);
                                    })->get();

                                    $sum = 0.0;
                                    foreach ($events as $event) {
                                        $sum += \App\Utils\Budget\BudgetPhaseCalculator::getDesignBudget($event, true);
                                    }

                                    $org->update(['anggaran_organization' => $sum]);
                                    $totalUpdated++;
                                }
                            }

                            Notification::make()
                                ->success()
                                ->title('Sync Selesai!')
                                ->body("Berhasil menyinkronkan anggaran untuk {$totalUpdated} organisasi.")
                                ->send();
                        }),
                ]),
                Action::make('export_all_pdf')
                    ->label('Export PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('info')
                    ->visible(function () {
                        return auth()->user()->hasRole(['SUPER_ADMIN']);
                    })
                    // Panggil route yang dibuat di web.php
                    ->url(fn() => route('export.program-kerja.all'))
                    // Buka di tab baru
                    ->openUrlInNewTab(),
            ])
            ->recordUrl(null)
            ->recordActions([
                \App\Filament\Actions\EventTambahanAction::make(),
                // ViewAction::make(),
                EditAction::make()
                    // Logic: You can only edit if you OWN it
                    ->visible(fn($record) => in_array($record->id_organization, $user->organizationIds()) || $user->hasRole(['PIC', 'SUPER_ADMIN']))
                    ->hidden(
                        fn($record) => ! $user->hasRole('SUPER_ADMIN') && (in_array(
                            $record->status_approval,
                            StatusApproval::hiddenForEditable()
                        ) || $user->hasRole(['KEPALA_UNIT', 'PLH']))
                    ),
                Action::make('duplicate_project')
                    ->label('Duplikasi')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('success')
                    ->visible(fn() => Auth::user()->hasRole('SUPER_ADMIN'))
                    ->requiresConfirmation()
                    ->modalHeading('Duplikasi Project')
                    ->modalDescription('Apakah Anda yakin ingin menduplikasi project ini? Semua data terkait (aktivitas, outcome, tanggal, dll) akan disalin.')
                    ->modalSubmitActionLabel('Ya, Duplikasi')
                    ->action(function (ProgramKerja $record) {
                        $newRecord = $record->replicate();
                        $newRecord->nama_program_kerja = 'duplikasi_' . $record->nama_program_kerja;
                        $newRecord->status_approval = StatusApproval::PENDING;
                        $newRecord->save();

                        if ($record->programOrganization()->exists()) {
                            $newRecord->programOrganization()->sync($record->programOrganization->pluck('id'));
                        }

                        foreach ($record->outcome as $outcome) {
                            $newOutcome = $outcome->replicate();
                            $newRecord->outcome()->save($newOutcome);

                            foreach ($outcome->indikatorOutcome as $indikator) {
                                $newIndikator = $indikator->replicate();
                                $newOutcome->indikatorOutcome()->save($newIndikator);
                            }

                            foreach ($outcome->outputOutcome as $output) {
                                $newOutput = $output->replicate();
                                $newOutcome->outputOutcome()->save($newOutput);
                            }
                        }

                        $eventMapping = [];
                        foreach ($record->tanggalPelaksanaanKegiatan as $tgl) {
                            $newTgl = $tgl->replicate();
                            $newRecord->tanggalPelaksanaanKegiatan()->save($newTgl);

                            $eventMapping[$tgl->id] = $newTgl->id;

                            foreach ($tgl->sasaranPeserta as $sasaran) {
                                $newSasaran = $sasaran->replicate();
                                $newTgl->sasaranPeserta()->save($newSasaran);
                            }

                            if ($tgl->biWeeklyDates) {
                                $newBiweekly = $tgl->biWeeklyDates->replicate();
                                $newTgl->biWeeklyDates()->save($newBiweekly);
                            }

                            OccuranceDatesProjectJob::dispatch($newTgl);
                        }

                        // Replicate anggaranProgramKerja
                        foreach ($record->anggaranProgramKerja as $anggaran) {
                            $newAnggaran = $anggaran->replicate();

                            if ($anggaran->id_tanggal_pelaksanaan_kegiatan && isset($eventMapping[$anggaran->id_tanggal_pelaksanaan_kegiatan])) {
                                $newAnggaran->id_tanggal_pelaksanaan_kegiatan = $eventMapping[$anggaran->id_tanggal_pelaksanaan_kegiatan];
                            }

                            $newRecord->anggaranProgramKerja()->save($newAnggaran);

                            // Replicate kebutuhanAnggaran
                            foreach ($anggaran->kebutuhanAnggaran as $kebutuhan) {
                                $newKebutuhan = $kebutuhan->replicate();
                                $newAnggaran->kebutuhanAnggaran()->save($newKebutuhan);

                                // Replicate rincianKebutuhanAnggaran
                                foreach ($kebutuhan->rincianKebutuhanAnggaran as $rincian) {
                                    $newRincian = $rincian->replicate();
                                    $newKebutuhan->rincianKebutuhanAnggaran()->save($newRincian);
                                }
                            }
                        }

                        foreach ($record->faseProgramKerja as $fase) {
                            $newFase = $fase->replicate();
                            $newRecord->faseProgramKerja()->save($newFase);

                            foreach ($fase->aktivitasKunci as $aktivitas) {
                                $newAktivitas = $aktivitas->replicate();
                                $newFase->aktivitasKunci()->save($newAktivitas);
                            }
                        }

                        foreach ($record->aktor as $aktor) {
                            $newAktor = $aktor->replicate();
                            $newRecord->aktor()->save($newAktor);
                        }

                        if ($record->prokerPengembanganPembinaanHR) {
                            $newRecord->prokerPengembanganPembinaanHR()->save($record->prokerPengembanganPembinaanHR->replicate());
                        }

                        if ($record->programKerjaInvestasi) {
                            $newRecord->programKerjaInvestasi()->save($record->programKerjaInvestasi->replicate());
                        }

                        Notification::make()->success()->title('Project berhasil diduplikasi!')->send();
                    }),
                Action::make('export_pdf')
                    ->label('Export PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('danger')
                    ->visible(function () {
                        return auth()->user()->hasRole(['SUPER_ADMIN']);
                    })
                    ->action(function ($record) {
                        // 1. Eager load semua relasi yang dibutuhkan agar tidak terjadi N+1 Query saat merender PDF
                        $record->load([
                            'tahunPelajaran',
                            'organization',
                            'programOrganization',
                            'kategoriOutcome',
                            'tujuanStrategis',
                            'kategoriProgramKerja', // Relasi Tab Informasi
                            'outcome.indikatorOutcome',
                            'outcome.outputOutcome', // Relasi Tab Outcome
                            'tanggalPelaksanaanKegiatan.sasaranPeserta.jenjang', // Relasi Tab Tanggal
                            'faseProgramKerja.aktivitasKunci', // Relasi Tab Phase
                            'aktor.employee',
                            'aktor.darci',
                            'aktor.peran', // Relasi Tab RACI
                        ]);

                        $result = app(BudgetItemCounter::class)->count($record->id);

                        $record->pic_project = ProgramKerjaPicPicker::get($record) ?? 'Belum di set';

                        $record['budgetGroupedTanggalPelaksanaanKegiatan'] = $result['tanggalPelaksanaanGrouped'];
                        $record['total_budget'] = $result['total_budget'];

                        // dd($record->budgetGroupedTanggalPelaksanaanKegiatan);

                        // 2. Render view ke PDF
                        $pdf = Pdf::loadView('pdf.program-kerja-export', [
                            'record' => $record,
                        ]);

                        // Set ukuran kertas (opsional)
                        $pdf->setPaper('a4', 'landscape');

                        // 3. Download PDF
                        return response()->streamDownload(
                            fn() => print($pdf->output()),
                            "Detail-Project-{$record->nama_program_kerja}.pdf"
                        );
                    }),
                AjukanProgramKerjaAction::make()->successRedirectUrl(ProgramKerjaResource::getUrl('index')),
                UpdateRaciAction::make(),
            ])
            ->defaultSort('created_at', 'desc')
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('ajukanProgramKerja')
                        ->label('Ajukan project')
                        ->icon('heroicon-s-check-circle')
                        ->color('info')
                        ->visible(fn() => auth()->user()?->hasRole(['UNIT', 'PIC']))
                        ->requiresConfirmation()
                        ->modalHeading('Ajukan kembali Project yang sebelumnya direject oleh Executive Director?')
                        ->action(function (Collection $records) {
                            $user = auth()->user();
                            if (! $user) {
                                return;
                            }

                            // Pastikan kita hanya memproses yang berstatus DIREJECT_PLH
                            $validRecords = $records->where('status_approval', StatusApproval::DIREJECT_PLH);

                            if ($validRecords->isEmpty()) {
                                Notification::make()->title('Tidak ada project yang memenuhi kriteria')->warning()->send();

                                return;
                            }

                            $updater = app(ProgramKerjaStatusUpdater::class);
                            $orgName = $user->organization?->nama_organization;

                            // Tentukan Target Status dan Phase berdasarkan Organisasi
                            $isFastTrack = in_array($orgName, ['GA1', 'GA2']);

                            $targetStatus = $isFastTrack ? StatusApproval::DIAJUKAN_KE_PLH : StatusApproval::DIAJUKAN;
                            $targetPhase = $isFastTrack ? 'Diajukan Langsung ke Executive Director' : 'Diajukan';

                            // Minta array data yang komplit (termasuk timestamp, SLA, dan role) dari Updater
                            $updatePayload = $updater->payload(
                                toStatus: $targetStatus,
                                actor: $user,
                                phase: $targetPhase
                            );

                            try {
                                // Karena validasi rules (DIREJECT_PLH -> DIAJUKAN/DIAJUKAN_KE_PLH) sudah dipastikan
                                // lewat where() dan penambahan rules di Updater, kita bisa aman pakai Mass Update.
                                $updatedCount = $validRecords->toQuery()->update($updatePayload);

                                Notification::make()
                                    ->title("{$updatedCount} Project berhasil diajukan kembali")
                                    ->success()
                                    ->send();
                            } catch (\Throwable $th) {
                                report($th);
                                Notification::make()
                                    ->title('Terjadi kesalahan saat memproses data')
                                    ->danger()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make()
                        ->visible(fn() => auth()->user()?->hasRole(['UNIT', 'PIC', 'SUPER_ADMIN'])),
                ]),
            ]);
    }
}

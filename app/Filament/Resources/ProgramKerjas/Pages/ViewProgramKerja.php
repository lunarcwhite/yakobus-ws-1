<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\FaseProgramKerjas\FaseProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use App\Models\ApprovalProposal;
use App\Models\CatatanProgramKerja;
use App\Models\ProgramKerja;
use App\Models\RevisiProgramKerja;
use App\Models\StatusApproval;
use App\Utils\ScheduleConflictChecker;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

use function Illuminate\Log\log;

class ViewProgramKerja extends ViewRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        $idProgramKerja = $this->record->id;
        $approval = ApprovalProposal::where('id_program_kerja', $this->record->id)->first();

        $alreadyApproved = $approval && $approval->status_proposal;

        $level = auth()->user()->level;
        $user = auth()->user();

        return [
            Action::make('ajukanProgram')
                ->label('Ajukan Project')
                ->color('info')
                ->visible(fn($record) => (in_array($record->status_approval, [StatusApproval::PENDING, StatusApproval::DIREJECT_KEPALA_UNIT, StatusApproval::DIREJECT_PLH])) && ! $user->hasRole('PLH') && $record->isComplete())  // muncul hanya jika status_approval = 0
                ->requiresConfirmation()
                ->modalHeading('Ajukan project?')
                ->schema(function (ProgramKerja $record) {
                    $checker = new ScheduleConflictChecker;

                    $conflictHTML = $checker
                        ->setActivities($record->tanggalPelaksanaanKegiatan)
                        ->setOrganizationId($record->id_organization)
                        ->ignoreRecordId($record->id)
                        ->getFormattedHtmlResult();

                    return [
                        // Flag to tell the action a conflict exists
                        Hidden::make('has_conflict')
                            ->default(! empty($conflictHTML)),

                        // The Warning UI
                        TextEntry::make('conflict_alert')
                            ->hiddenLabel()
                            ->color('warning')
                            ->icon('heroicon-o-exclamation-triangle')
                            ->state(new HtmlString("<p style='font-size: 0.875rem; color: #6b7280; margin-bottom: 0.5rem;'>Terdapat bentrok jadwal. Jika ingin melanjutkan, mohon isi catatan di bawah ini.</p>" . $conflictHTML))
                            ->visible(! empty($conflictHTML)),

                        // The Note Input
                        Textarea::make('catatan_bentrok')
                            ->label('Catatan Pengajuan (Wajib)')
                            ->placeholder('Jelaskan alasan pengajuan meskipun jadwal bentrok...')
                            ->rows(3)
                            ->required(fn() => ! empty($conflictHTML))
                            ->visible(fn() => ! empty($conflictHTML)),
                    ];
                })

                ->action(function ($record, array $data) use ($user) {
                    if (! empty($data['has_conflict']) && ! empty($data['catatan_bentrok'])) {
                        CatatanProgramKerja::create([
                            'id_program_kerja' => $record->id,
                            'catatan' => $data['catatan_bentrok'],
                            'created_by' => $user->id,
                        ]);
                    }

                    $record->update([
                        'status_approval' => StatusApproval::DIAJUKAN,
                        'status_changed_by' => $user->hasRole('KEPALA_UNIT') ? 'Kepala Unit' : 'Unit',
                        'status_phase' => 'Diajukan',
                        'stamps_diajukan' => now(),
                        'batas_waktu_diapprove' => now()->addWeekdays(5),
                    ]); // ubah ke 3

                    Notification::make()
                        ->title('Project diajukan')
                        ->success()
                        ->send();
                }),
            Action::make('approveProgramKU')
                ->label('Approve Project')
                ->color('info')
                ->visible(fn($record) => ($user->hasRole('KEPALA_UNIT') && $record->status_approval == StatusApproval::DIAJUKAN) &&
                    ($record->status_approval != StatusApproval::DIREJECT_KEPALA_UNIT || $record->status_approval != StatusApproval::DIREJECT_PLH))  // muncul hanya jika status_approval = 0
                ->requiresConfirmation() // tampilkan modal konfirmasi
                ->modalHeading('Approve Project?') // judul modal
                ->modalSubheading('Yakin ingin approve project ini?')
                ->action(function ($record) {
                    try {
                        $record->update([
                            'status_approval' => StatusApproval::DIAPPROVE_KEPALA_UNIT,
                            'status_changed_by' => 'Kepala Unit',
                            'status_phase' => 'Approved',
                            'stamps_diapprove_kepala_unit' => now(),
                        ]); // ubah ke 3
                    } catch (\Throwable $th) {
                        log($th->getMessage());

                        return;
                    }

                    Notification::make()
                        ->title('Project Approved')
                        ->success()
                        ->send();
                })->successRedirectUrl(ProgramKerjaResource::getUrl('index')),

            Action::make('ajukanProgramKU')
                ->label('Ajukan Project')
                ->icon('heroicon-s-check-circle')
                ->color('warning')
                ->visible(fn($record) => ($user->hasRole('KEPALA_UNIT') && $record->status_approval == StatusApproval::DIAPPROVE_KEPALA_UNIT))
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
                }),

            // Action::make('approveProgramPLH')
            //     ->label('Approve Program PLH')
            //     ->color('info')
            //     ->visible(fn ($record) => ($level == 'plh' && $record->status_phase == 'Approved' && $record->status_changed_by == 'Kepala Unit') && $record->status_approval != 2)  // muncul hanya jika status_approval = 0
            //     ->requiresConfirmation() // tampilkan modal konfirmasi
            //     ->modalHeading('Approve Program?') // judul modal
            //     ->modalSubheading('Yakin ingin approve program ini?')
            //     ->action(function ($record) {
            //         try {
            //             $record->update([
            //                 'status_changed_by' => 'PLH',
            //                 'stamps_diapprove_plh' => now(),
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

            Action::make('rejectProgramKU')
                ->label(
                    fn($record) => ($record->status_approval == StatusApproval::DIREJECT_KEPALA_UNIT)
                        ? 'Tambah revisi'
                        : 'Reject Project'
                )
                ->color('danger')
                ->visible(fn($record) => $user->hasRole('KEPALA_UNIT') && $record->status_approval == StatusApproval::DIAJUKAN)
                ->requiresConfirmation() // tampilkan modal konfirmasi
                ->modalHeading('Reject Project?') // judul modal
                ->modalButton('Reject')
                ->schema([
                    Repeater::make('revisi')
                        ->hiddenLabel()
                        ->reorderable(false)
                        ->createItemButtonLabel('Tambah catatan')
                        ->schema([
                            Select::make('bagian_yang_perlu_direvisi')
                                ->label('Bagian yang perlu perbaikan')
                                ->options([
                                    'Informasi project' => 'Informasi project',
                                    'Outcome' => 'Outcome',
                                    'Tanggal pelaksanaan event' => 'Tanggal pelaksanaan event',
                                    'Sasaran peserta' => 'Sasaran peserta',
                                    'Phase project' => 'Project phase',
                                    'Raci' => 'Raci',
                                ])
                                ->live()
                                ->native(false),
                            TextArea::make('keterangan_revisi')
                                ->label('Keterangan revisi'),
                        ])
                        ->itemNumbers()
                        ->itemLabel(fn(array $state): ?string => $state['bagian_yang_perlu_direvisi'] . ' - Catatan ' ?? 'bagian_yang_perlu_direvisi ke - '),
                ])
                ->action(function (array $data) use ($idProgramKerja) {
                    foreach ($data['revisi'] as $revisi) {
                        $revisi['id_program_kerja'] = $idProgramKerja;
                        $revisi['id_user'] = auth()->user()->id;
                        try {
                            RevisiProgramKerja::create($revisi);
                            ProgramKerja::where('id', $idProgramKerja)->update([
                                'status_approval' => StatusApproval::DIREJECT_KEPALA_UNIT,
                                'status_changed_by' => 'Kepala Unit',
                            ]);
                        } catch (\Throwable $th) {
                            dd($th->getMessage());

                            return;
                        }
                    }

                    Notification::make()->title('Project telah direject dan masuk ke tahap revisi')->success()->send();
                }),

            // Action::make('rejectProgramPLH')
            //     ->label('Reject Program PLH')
            //     ->color('danger')
            //     ->visible(fn ($record) => $level == 'plh' && $record->status_phase == 'Approved' && $record->status_changed_by == 'Kepala Unit')
            //     ->requiresConfirmation() // tampilkan modal konfirmasi
            //     ->modalHeading('Reject Program?') // judul modal
            //     ->modalButton('Reject')
            //     ->schema([
            //         Repeater::make('revisi')
            //             ->hiddenLabel()
            //             ->reorderable(false)
            //             ->createItemButtonLabel('Tambah Catatan')
            //             ->schema([
            //                 Select::make('bagian_yang_perlu_direvisi')
            //                     ->options([
            //                         'Informasi program kerja' => 'Informasi program kerja',
            //                         'Outcome' => 'Outcome',
            //                         'Tanggal pelaksanaan' => 'Tanggal pelaksanaan',
            //                         'Sasaran peserta' => 'Sasaran peserta',
            //                         'Fase program kerja' => 'Fase program kerja',
            //                         'Raci' => 'Raci',
            //                     ])
            //                     ->live()
            //                     ->native(false),
            //                 TextArea::make('keterangan_revisi'),
            //             ])
            //             ->itemNumbers()
            //             ->itemLabel(fn (array $state): ?string => $state['bagian_yang_perlu_direvisi'].' - Catatan ke ' ?? 'bagian_yang_perlu_direvisi ke - '),
            //     ])
            //     ->action(function (array $data) use ($idProgramKerja) {
            //         foreach ($data['revisi'] as $revisi) {
            //             $revisi['id_program_kerja'] = $idProgramKerja;
            //             $revisi['id_user'] = auth()->user()->id;
            //             try {
            //                 RevisiProgramKerja::create($revisi);
            //                 ProgramKerja::where('id', $idProgramKerja)->update([
            //                     'status_approval' => 2,
            //                     'status_changed_by' => 'PLH',
            //                 ]);
            //             } catch (\Throwable $th) {
            //                 dd($th->getMessage());

            //                 return;
            //             }
            //         }

            //         Notification::make()->title('Program berhasil di Reject dan masuk ke tahap Revisi')->success()->send();
            //     }),
            // Action::make($alreadyApproved ? 'Sudah Disubmit' : 'Submit')
            //     ->disabled($alreadyApproved)
            //     ->color($alreadyApproved ? 'success' : 'primary')
            //     ->action(function () use ($approval) {

            //         if (! $approval) {

            //             ApprovalProposal::create([
            //                 'id_program_kerja' => $this->record->id,
            //                 'status_proposal' => true,
            //                 'status_under_review' => false,
            //                 'status_approved' => false,

            // ->requiresConfirmation()
            // ->modalHeading('Submit Proposal Program Kerja')
            // ->modalDescription('Anda Yakin Ingin Melanjutkan?')
            // ->icon('heroicon-o-check'),
            // Action::make('Lihat Linimasa')
            //     ->icon('heroicon-m-calendar-days')
            //     ->visible(fn ($record) => $record->status_approval == 1 && $record->status_changed_by == 'PLH')
            //     ->url(fn ($record): string => FaseProgramKerjaResource::getUrl('index').'?filters[programKerja][value]='.$record->id),
            // EditAction::make()
            //     ->disabled($alreadyApproved),
            //             ]);
            //         } else {

            //             $approval->update([
            //                 'status_proposal' => true,

            //             ]);
            //         }

            //         Notification::make()
            //             ->title('Proposal Berhasil Disubmit')
            //             ->success()
            //             ->send();

            //         redirect(static::getResource()::getUrl('view', ['record' => $this->record]));

            //     })

            //     ->requiresConfirmation()
            //     ->modalHeading('Submit Proposal Program Kerja')
            //     ->modalDescription('Anda Yakin Ingin Melanjutkan?')
            //     ->icon('heroicon-o-check'),
            EditAction::make()
                ->visible(fn($record) => $record->id_organization == Auth::user()->id_organization)
                ->hidden(
                    fn($record) => in_array($record->status_approval, [StatusApproval::DIAJUKAN, StatusApproval::DIAJUKAN_KE_PLH, StatusApproval::DIAPPROVE_KEPALA_UNIT, StatusApproval::DIAPPROVE_PLH])
                ),

        ];
    }
}

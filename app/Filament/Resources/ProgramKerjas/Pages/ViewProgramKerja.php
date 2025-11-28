<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\FaseProgramKerjas\FaseProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ApprovalProposal;
use App\Models\ProgramKerja;
use App\Models\RevisiProgramKerja;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewProgramKerja extends ViewRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {
        $idProgramKerja = $this->record->id;
        $approval = ApprovalProposal::where('id_program_kerja', $this->record->id)->first();

        $alreadyApproved = $approval && $approval->status_proposal;

        return [
            Action::make('rejectProgram')
                ->label('Reject Program')
                ->color('danger')
                ->visible(fn ($record) => $record->status_approval == 3)
                ->requiresConfirmation() // tampilkan modal konfirmasi
                ->modalHeading('Reject Program?') // judul modal
                ->modalButton('Reject')
                ->schema([
                    Repeater::make('revisi')
                        ->hiddenLabel()
                        ->reorderable(false)
                        ->createItemButtonLabel('Tambah Catatan')
                        ->schema([
                            Select::make('bagian_yang_perlu_direvisi')
                                ->options([
                                    'Informasi program kerja' => 'Informasi program kerja',
                                    'Outcome' => 'Outcome',
                                    'Tanggal pelaksanaan' => 'Tanggal pelaksanaan',
                                    'Sasaran peserta' => 'Sasaran peserta',
                                    'Fase program kerja' => 'Fase program kerja',
                                    'Raci' => 'Raci',
                                ])
                                ->live()
                                ->native(false),
                            TextArea::make('catatan'),
                        ])
                        ->itemNumbers()
                        ->itemLabel(fn (array $state): ?string => $state['bagian_yang_perlu_direvisi'].' - Catatan ke ' ?? 'bagian_yang_perlu_direvisi ke - '),
                ])
                ->action(function (array $data) use ($idProgramKerja) {
                    foreach ($data['revisi'] as $revisi) {
                        $revisi['id_program_kerja'] = $idProgramKerja;
                        $revisi['id_user'] = auth()->user()->id;
                        try {
                            RevisiProgramKerja::create($revisi);
                            ProgramKerja::where('id', $idProgramKerja)->update([
                                'status_approval' => 2,
                                'status_changed_by' => auth()->user()->name,
                                'status_phase' => auth()->user()->name,
                            ]);
                        } catch (\Throwable $th) {
                            dd($th->getMessage());

                            return;
                        }
                    }

                    Notification::make()->title('Program berhasil di Reject dan masuk ke tahap Revisi')->success()->send();
                }),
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
            Action::make('Lihat Linimasa')
                ->icon('heroicon-m-calendar-days')
                ->url(fn ($record): string => FaseProgramKerjaResource::getUrl('index').'?filters[programKerja][value]='.$record->id),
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
            EditAction::make(),
            // ->disabled($alreadyApproved),
        ];
    }
}

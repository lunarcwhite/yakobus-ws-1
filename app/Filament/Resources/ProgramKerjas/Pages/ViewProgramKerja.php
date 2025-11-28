<?php

namespace App\Filament\Resources\ProgramKerjas\Pages;

use App\Filament\Resources\FaseProgramKerjas\FaseProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\ApprovalProposal;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewProgramKerja extends ViewRecord
{
    protected static string $resource = ProgramKerjaResource::class;

    protected function getHeaderActions(): array
    {

        $approval = ApprovalProposal::where('id_program_kerja', $this->record->id)->first();

        $alreadyApproved = $approval && $approval->status_proposal;

        return [
            Action::make($alreadyApproved ? 'Sudah Disubmit' : 'Submit')
                ->disabled($alreadyApproved)
                ->color($alreadyApproved ? 'success' : 'primary')
                ->action(function () use ($approval) {

                    if (! $approval) {

                        ApprovalProposal::create([
                            'id_program_kerja' => $this->record->id,
                            'status_proposal' => true,
                            'status_under_review' => false,
                            'status_approved' => false,

                        ]);
                    } else {

                        $approval->update([
                            'status_proposal' => true,

                        ]);
                    }

                    Notification::make()
                        ->title('Proposal Berhasil Disubmit')
                        ->success()
                        ->send();

                    redirect(static::getResource()::getUrl('view', ['record' => $this->record]));

                })

                ->requiresConfirmation()
                ->modalHeading('Submit Proposal Program Kerja')
                ->modalDescription('Anda Yakin Ingin Melanjutkan?')
                ->icon('heroicon-o-check'),
            Action::make('Lihat Linimasa')
                ->icon('heroicon-m-calendar-days')
                ->url(fn ($record): string => FaseProgramKerjaResource::getUrl('index').'?filters[programKerja][value]='.$record->id),
            EditAction::make()
                ->disabled($alreadyApproved),
        ];
    }
}

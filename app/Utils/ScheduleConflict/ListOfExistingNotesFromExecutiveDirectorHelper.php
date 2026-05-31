<?php

namespace App\Utils\ScheduleConflict;

use App\Enums\StatusRevisi;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\RevisiProgramKerja;
use App\Utils\Budget\CountJumlahItemAnggaranProjectTooltipHelper;
use App\Utils\ProgramKerja\TooltipProgramKerjaHelper;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class ListOfExistingNotesFromExecutiveDirectorHelper
{
    public static function make(RevisiProgramKerja $note): TextEntry
    {
        return TextEntry::make('view_note_' . $note->id)

            ->hiddenLabel()
            ->state(function () use ($note) {
                $programKerja = $note->programKerja;

                $toolTip = TooltipProgramKerjaHelper::make($programKerja, noGap: true);
                $budget = CountJumlahItemAnggaranProjectTooltipHelper::make($programKerja->id, noGap: true);

                $projectNameAndRevisionNotes = new HtmlString(
                    "<div style='font-size: 13px; line-height: 1.4; color: #374151;'>
                    <span style='font-weight: 700;'>
                        {$note->programKerja->nama_program_kerja} :
                    </span>
                    <span style='color: #4b5563;'>
                        {$note->bagian_yang_perlu_direvisi} - {$note->keterangan_revisi}
                    </span>
                </div>"
                );

                return new HtmlString("
                    <div style='display: flex; align-items: center; gap: 2px;'>
                        {$toolTip}
                        {$budget}
                        {$projectNameAndRevisionNotes}
                    </div>
                ");
            })
            ->suffixAction(
                Action::make('delete_note_' . $note->id)
                    ->icon('heroicon-m-trash')
                    ->color('danger')
                    ->tooltip('Hapus catatan ini')
                    ->requiresConfirmation()
                    ->modalHeading('Hapus Catatan?')
                    ->action(function () use ($note) {
                        $note->update([
                            'status_revisi' => StatusRevisi::Nonaktif,
                        ]);

                        Notification::make()
                            ->title('Catatan dihapus')
                            ->success()
                            ->send();
                    })
            )
            ->extraAttributes([
                'style' => 'background: #fffbeb; border: 1px dashed #fcd34d; border-radius: 6px; padding: 10px;',
            ]);
    }

    public static function getForOrganization(Organization $record): Collection
    {
        return RevisiProgramKerja::query()
            ->with('programKerja')
            ->whereHas('programKerja', function ($query) use ($record) {
                $query->where('id_organization', $record->id);
            })
            ->where('status_revisi', StatusRevisi::CatatanExecutiveDirector)
            ->get();
    }

    public static function getForProgramKerja(ProgramKerja $record): Collection
    {
        return RevisiProgramKerja::query()
            ->where('id_program_kerja', $record->id)
            ->where('status_revisi', StatusRevisi::CatatanExecutiveDirector)
            ->get();
    }
}

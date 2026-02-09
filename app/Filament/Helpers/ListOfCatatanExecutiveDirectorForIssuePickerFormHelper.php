<?php

namespace App\Filament\Helpers;

use App\Enums\StatusRevisi;
use App\Models\RevisiProgramKerja;
use Filament\Actions\Action;
// Good for grouping
use Filament\Infolists\Components\TextEntry; // Using TextEntry as requested
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ListOfCatatanExecutiveDirectorForIssuePickerFormHelper
{
    public static function make(): Group
    {
        return Group::make()
            ->schema(function (?Model $record) {
                if (! Auth::check() || ! Auth::user()->hasRole('PLH')) {
                    return [];
                }

                if (! $record) {
                    return [];
                }

                $existingNotes = RevisiProgramKerja::query()
                    ->whereHas('programKerja', function ($query) use ($record) {
                        $query->where('id_organization', $record->id);
                    })
                    ->where('status_revisi', StatusRevisi::CatatanExecutiveDirector)
                    ->with('programKerja')
                    ->get();

                if ($existingNotes->isEmpty()) {
                    return [];
                }

                foreach ($existingNotes as $note) {

                    $noteComponents[] =

                    TextEntry::make('view_note_'.$note->id)
                        ->hiddenLabel()
                        ->state(new HtmlString(
                            "<div style='font-size: 13px; line-height: 1.4; color: #374151;  display: flexx;'>
                                        <span style='font-weight: 700;'>
                                            {$note->programKerja->nama_program_kerja} : 
                                        </span>
                                        <span style='color: #4b5563;'>
                                             {$note->bagian_yang_perlu_direvisi} - {$note->keterangan_revisi}
                                        </span>
                                    </div>"
                        ))

                        ->suffixAction(
                            Action::make('delete_note_'.$note->id)
                                ->icon('heroicon-m-trash')
                                ->color('danger')
                                ->tooltip('Hapus catatan ini')
                                ->requiresConfirmation()
                                ->modalHeading('Hapus Catatan?')
                                ->action(function () use ($note) {
                                    $note->update(['status_revisi' => StatusRevisi::Nonaktif]);
                                    Notification::make()->title('Catatan dihapus')->success()->send();
                                })
                        )
                        ->extraAttributes([

                            'style' => 'background: #fffbeb; border: 1px dashed #fcd34d; border-radius: 6px; padding: 10px;',
                        ]);
                }

                return $noteComponents;
            })
            ->columnSpanFull();
    }
}

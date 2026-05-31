<?php

namespace App\Utils\ScheduleConflict;

// Good for grouping

use App\Models\Organization;
use App\Models\ProgramKerja;
use Filament\Infolists\Components\TextEntry; // Using TextEntry as requested
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ListOfCatatanExecutiveDirectorForIssuePickerFormHelper
{
    // ONLY WORKS IF ORGANIZATIONS IS THE RECORD TABLE
    public static function make(bool $forProgramKerja = false): Group
    {
        return Group::make()
            ->schema(function (?Model $record) use ($forProgramKerja) {
                if (! Auth::check() || ! Auth::user()->hasRole('PLH')) {
                    return [];
                }

                if (! $record) {
                    return [];
                }

                if ($forProgramKerja) {
                    $existingNotes =
                        ListOfExistingNotesFromExecutiveDirectorHelper::getForProgramKerja($record);
                }
                // CHECK IF MODEL GIVEN IS ORGANIZATION OR PROGRAM KERJA
                elseif ($record instanceof Organization) {
                    $existingNotes =
                        ListOfExistingNotesFromExecutiveDirectorHelper::getForOrganization($record);
                } elseif ($record instanceof ProgramKerja) {
                    $organization = Organization::find($record->id_organization);

                    if (! $organization) {
                        return [];
                    }

                    $existingNotes =
                        ListOfExistingNotesFromExecutiveDirectorHelper::getForOrganization($organization);
                } else {
                    Notification::make()
                        ->title('Terjadi Kesalahan')
                        ->body('Model bukan ProgramKerja atau Organization')
                        ->warning()
                        ->send();

                    return [];
                }

                if ($existingNotes->isEmpty()) {
                    return [];
                }

                $noteComponents = [
                    TextEntry::make('Catatan yang anda tambahkan:'),
                ];

                foreach ($existingNotes as $note) {

                    $noteComponents[] = ListOfExistingNotesFromExecutiveDirectorHelper::make($note);
                }

                return $noteComponents;
            })
            ->columnSpanFull();
    }
}

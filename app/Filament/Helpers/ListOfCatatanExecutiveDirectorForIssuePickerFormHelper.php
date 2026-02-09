<?php

namespace App\Filament\Helpers;

// Good for grouping

use App\Models\Organization;
use Filament\Infolists\Components\TextEntry; // Using TextEntry as requested
use Filament\Schemas\Components\Group;
use Illuminate\Support\Facades\Auth;

class ListOfCatatanExecutiveDirectorForIssuePickerFormHelper
{
    // ONLY WORKS IF ORGANIZATIONS IS THE RECORD TABLE
    public static function make(): Group
    {
        return Group::make()
            ->schema(function (?Organization $record) {
                if (! Auth::check() || ! Auth::user()->hasRole('PLH')) {
                    return [];
                }

                if (! $record) {
                    return [];
                }

                $existingNotes = ListOfExistingNotesFromExecutiveDirectorHelper::getForOrganization($record);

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

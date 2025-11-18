<?php

namespace App\Filament\Resources\ApprovalProposals\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ApprovalProposalInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id_program_kerja')
                    ->numeric(),
                IconEntry::make('status_proposal')
                    ->boolean(),
                IconEntry::make('status_under_review')
                    ->boolean(),
                TextEntry::make('stamp_waktu_under_review')
                    ->dateTime()
                    ->placeholder('-'),
                IconEntry::make('status_approved')
                    ->boolean(),
                TextEntry::make('stamp_waktu_approved')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}

<?php

namespace App\Filament\Resources\ApprovalProposals\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ApprovalProposalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('id_program_kerja')
                    ->searchable()
                    ->preload()
                    ->relationship('programKerja', 'nama_program_kerja')
                    ->required(),

                Toggle::make('status_proposal')
                    ->required(),
                Toggle::make('status_under_review')
                    ->required(),
                DateTimePicker::make('stamp_waktu_under_review'),
                Toggle::make('status_approved')
                    ->required(),
                DateTimePicker::make('stamp_waktu_approved'),
            ]);
    }
}

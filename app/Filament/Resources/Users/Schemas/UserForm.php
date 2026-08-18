<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([

                    Select::make('organizations')
                        ->label('Unit')
                        ->searchable()
                        ->preload()
                        ->relationship('organizations', 'nama_organization')
                        ->multiple(),
                    Select::make('roles')
                        ->relationship('roles', 'name')
                        ->preload()
                        ->multiple(),
                    TextInput::make('name')
                        ->required(),
                    TextInput::make('email')
                        ->label('Email address')
                        ->email()
                        ->required(),

                    TextInput::make('password')
                        ->password()
                        ->hiddenOn('edit')
                        ->required(),
                ])->columns(1)->columnSpanFull(),
            ]);
    }
}

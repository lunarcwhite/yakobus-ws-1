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

                    Select::make('id_organization')->label('Unit')->searchable()->preload()->relationship('organization', 'nama_organization'),
                    Select::make('roles')
                        ->relationship('roles', 'name')
                        ->multiple()
                        ->preload()
                        ->searchable(),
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

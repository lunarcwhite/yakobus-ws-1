<?php

namespace App\Filament\Resources\MessageTemplates\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MessageTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([
                    TextInput::make('name')
                        ->label('Nama Template')
                        ->required()
                        ->placeholder('Contoh: Notifikasi Approval'),
                    TextInput::make('code')
                        ->label('Kode Template')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->placeholder('Contoh: notifikasi_approval'),
                    Textarea::make('body')
                        ->label('Isi Pesan')
                        ->required()
                        ->rows(10)
                        ->placeholder('Gunakan {{nama}} untuk placeholder'),
                    Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true),
                ])->columnSpanFull(),
            ]);
    }
}

<?php

namespace App\Filament\Resources\ItemAnggarans\Pages;

use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Filament\Resources\ItemAnggarans\ItemAnggaranResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\AnggaranProgramKerja;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class ViewItemAnggaran extends ViewRecord
{
    protected static string $resource = ItemAnggaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                RepeatableEntry::make('anggaranProgramKerja')
                    ->label('Project')
                    ->table([
                        TableColumn::make('Id'),
                        TableColumn::make('Project'),
                    ])
                    ->schema([
                        TextEntry::make('id'),
                        TextEntry::make('programKerja.nama_program_kerja')
                            ->label('Nama Program Kerja')
                            ->url(function (Get $get) {
                                $idAnggaran = $get('id');
                                return AnggaranProgramKerjaResource::getUrl('edit', ['record' => $idAnggaran]);
                            })
                            ->openUrlInNewTab()
                            ->color('primary'),
                    ])
                    ->columnSpanFull()
                    ->placeholder('Jenjang ini tidak memiliki project'),
            ]);
    }
}

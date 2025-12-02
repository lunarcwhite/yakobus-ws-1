<?php

namespace App\Filament\Resources\DaftarMateris\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Repeater\TableColumn;
use Illuminate\Support\Facades\Request;
use App\Models\ProgramKerja;

class DaftarMateriForm
{
    public static function configure(Schema $schema): Schema
    {
        $recordId = Request::query('record');
        return $schema->components([
            Section::make('Program Kerja')
                ->schema([
                    Select::make('id_program_kerja')
                        ->hiddenLabel()
                        ->searchable()
                        ->relationship('programKerja', 'nama_program_kerja')
                        ->preload()
                        ->default($recordId)
                        ->disabled($recordId !== null)
                        ->dehydrated(true)
                        ->required(),
                ])
                ->columnSpanFull(),
            Section::make('Daftar Materi')
                ->schema([
                    Repeater::make('outputKunci')
                        ->reorderable(false)
                        ->label('Output kunci')
                        ->createItemButtonLabel('Tambah materi dengan output kunci berbeda')
                        ->schema([
                            Select::make('id_output_outcome')
                                ->label('Output Kunci Outcome')
                                ->options(function (callable $get) use ($recordId) {
                                    $programKerjaId = $get('../../id_program_kerja');
                                    $programKerja = ProgramKerja::with('outputOutcome')->find($programKerjaId);

                                    if (!$programKerja) {
                                        return [];
                                    }

                                    return $programKerja->outputOutcome->mapWithKeys(
                                        fn($out) => [
                                            $out->id => $out->output_kunci,
                                        ],
                                    );
                                })
                                ->required(),
                            Repeater::make('daftarMateri')
                                ->hiddenLabel()
                                ->reorderable(false)
                                ->label('Tugas panitia')
                                ->createItemButtonLabel('Tambah materi ')
                                ->table([TableColumn::make('Materi'), TableColumn::make('Tujuan'), TableColumn::make('Keterangan')])
                                ->schema([TextArea::make('materi')->rows(5), TextArea::make('tujuan')->rows(5), TextArea::make('keterangan')->rows(5)]),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }
}

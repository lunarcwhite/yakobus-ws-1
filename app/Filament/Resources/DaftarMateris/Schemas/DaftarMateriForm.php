<?php

namespace App\Filament\Resources\DaftarMateris\Schemas;

use App\Models\ProgramKerja;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Request;

class DaftarMateriForm
{
    public static function configure(Schema $schema): Schema
    {
        $recordId = Request::query('record');

        return $schema->components([
            Section::make('Project')
                ->schema([
                    Select::make('id_program_kerja')
                        ->hiddenLabel()
                        ->searchable()
                        ->relationship('programKerja', 'nama_program_kerja')
                        ->getOptionLabelFromRecordUsing(
                            fn($record) => $record->nama_program_kerja ?? '—'
                        )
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
                        ->addActionLabel('Tambah materi untuk output kunci lain')
                        ->schema([
                            Select::make('id_output_outcome')
                                ->label('Output Kunci Outcome')
                                ->options(function (callable $get) {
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
                                ->addActionLabel('Tambah materi ')
                                ->table([
                                    TableColumn::make('Materi'),
                                    TableColumn::make('Tujuan'),
                                    TableColumn::make('Keterangan')
                                ])
                                ->schema([
                                    TextArea::make('materi')->rows(5),
                                    TextArea::make('tujuan')->rows(5),
                                    TextArea::make('keterangan')->rows(5)->placeholder('Opsional')
                                ]),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }
}

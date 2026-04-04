<?php

namespace App\Filament\Resources\DaftarMateris\Schemas;

use App\Models\OutputOutcome;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Request;

class DaftarMateriForm
{
    public static function configureCreate(Schema $schema): Schema
    {
        $recordId = Request::query('record');

        return $schema->components([
            Placeholder::make('draft_manager')
                ->view('filament.components.draft-manager')
                ->columnSpanFull()
                ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                ->hiddenLabel(),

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
                        ->default(fn() => $recordId ?? null)
                        ->disabled(fn(Get $get) => $get('id_program_kerja') !== null)
                        ->dehydrated(true)
                        ->required(),
                ])
                ->columnSpanFull(),

            Repeater::make('tanggalPelaksanaanKegiatan')
                ->live()
                ->cloneable()
                ->hiddenLabel(true)
                ->addActionLabel('Buat untuk event lain')
                ->itemLabel(function (array $state): string {
                    $namaEvent = '';
                    if (! empty($state['id_tanggal_pelaksanaan_kegiatan'])) {
                        $event = TanggalPelaksanaanKegiatan::find($state['id_tanggal_pelaksanaan_kegiatan']);
                        $namaEvent = $event?->nama_event_dengan_tanggal ?? '';
                    }

                    return "Materi event " . $namaEvent;
                })
                ->reorderable(false)
                ->collapsible()
                ->schema([
                    ...static::materiFields(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function configureEdit(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Materi')
                ->hiddenLabel()
                ->collapsible()
                ->schema([
                    TextInput::make('id_program_kerja')
                        ->hidden(),

                    ...static::materiFields(),
                ])
                ->columnSpanFull(),
        ]);
    }

    private static function materiFields(): array
    {
        return [
            Select::make('id_tanggal_pelaksanaan_kegiatan')
                ->label('Nama event project')
                ->options(function (Get $get) {
                    $idProgram = $get('../../id_program_kerja');

                    if (! $idProgram) {
                        $idProgram = $get('id_program_kerja');
                        if (! $idProgram) {
                            return [];
                        }
                    }

                    return TanggalPelaksanaanKegiatan::where('id_program_kerja', $idProgram)
                        ->get()
                        ->pluck('nama_event_dengan_tanggal', 'id')
                        ->toArray();
                })
                ->disabled(fn(string $operation) => $operation === "edit")
                ->dehydrated(true)
                ->required()
                ->live(),

            Repeater::make('outputKunci')
                ->reorderable(false)
                ->label('Output kunci')
                ->addActionLabel('Tambah materi untuk output kunci lain')
                ->collapsible()
                ->cloneable(fn(string $operation) => $operation !== "edit")
                ->itemLabel(function (array $state): string {
                    $outputKunci = '';
                    if (! empty($state['id_output_outcome'])) {
                        $output = OutputOutcome::find($state['id_output_outcome']);
                        $outputKunci = $output?->output_kunci ?? '';
                    }

                    return $outputKunci;
                })
                ->schema([

                    Select::make('id_output_outcome')
                        ->label('Output Kunci')
                        ->options(function (Get $get) {
                            $programKerjaId = $get('../../../../id_program_kerja') ?? $get('../../id_program_kerja');

                            if (! $programKerjaId) {
                                return [];
                            }

                            return OutputOutcome::whereHas('outcome', function ($q) use ($programKerjaId) {
                                $q->where('id_program_kerja', $programKerjaId);
                            })
                                ->get()
                                ->pluck('output_kunci', 'id')
                                ->toArray();
                        })
                        ->required(),

                    Repeater::make('daftarMateri')
                        ->hiddenLabel()
                        ->collapsible()
                        ->cloneable(fn(string $operation) => $operation !== "edit")
                        ->reorderable(false)
                        ->itemLabel(fn(array $state): string => $state['materi'] ?? '')
                        ->addActionLabel('Tambah materi lain')
                        ->schema([

                            Textarea::make('materi')
                                ->live(true)
                                ->rows(3),

                            Repeater::make('tujuanMateri')
                                ->hiddenLabel()
                                ->reorderable(false)
                                ->addActionLabel('Tambah tujuan lain ')
                                ->table([
                                    TableColumn::make('Tujuan'),
                                    TableColumn::make('Karakter'),
                                    TableColumn::make('Indikator'),
                                ])
                                ->schema([
                                    Textarea::make('tujuan')->rows(3),
                                    Textarea::make('karakter')->rows(3),
                                    Textarea::make('indikator')->rows(3),
                                ]),
                        ]),
                ]),
        ];
    }
}

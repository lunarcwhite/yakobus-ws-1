<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Schemas;

use App\Models\PeranPanitia;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Request;

class PanitiaProgramKerjaForm
{
    public static function configureCreate(Schema $schema): Schema
    {
        $recordId = Request::query('record');

        return $schema
            ->components([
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
                            ->default(function () use ($recordId) {
                                return $recordId ?? null;
                            })
                            ->disabled(fn(Get $get) => $get('id_program_kerja') !== null)
                            ->dehydrated(true)
                            ->required(),
                    ])->columnSpanFull(),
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

                        return "Panitia event " . $namaEvent;
                    })
                    ->reorderable(false)
                    ->collapsible()
                    ->schema([
                        ...static::panitiaFields(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function configureEdit(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Data Panitia')
                ->hiddenLabel()
                ->collapsible()
                ->schema([
                    TextInput::make('id_program_kerja')
                        ->hidden(),
                    ...static::panitiaFields(),
                ])
                ->columnSpanFull(),
        ]);
    }

    private static function panitiaFields(): array
    {
        return [
            Group::make()
                ->schema([
                    Select::make('id_tanggal_pelaksanaan_kegiatan')
                        ->label('Nama event project')
                        ->options(function (Get $get) {
                            $idProgram = $get('../../id_program_kerja');

                            if (! $idProgram) {
                                $idProgram = $get('id_program_kerja');
                                if (!$idProgram) {
                                    return [];
                                }
                            }

                            return TanggalPelaksanaanKegiatan::where('id_program_kerja', $idProgram)
                                ->whereDoesntHave('panitiaEvent')
                                ->get()
                                ->pluck('nama_event_dengan_tanggal', 'id');
                        })
                        ->disabled(fn(string $operation) => $operation === "edit")
                        ->dehydrated(true)
                        ->required()
                        ->live(),
                    Repeater::make('panitiaProgramKerja')
                        ->reorderable(false)
                        ->hiddenLabel()
                        ->collapsible()
                        ->cloneable(function (string $operation) {
                            if ($operation == "edit") {
                                return false;
                            }
                            return true;
                        })
                        ->createItemButtonLabel('Buat panitia untuk peran lain')
                        ->itemLabel(function (array $state): string {
                            $peran = '';
                            if (! empty($state['id_peran_panitia'])) {
                                $namaPeran = PeranPanitia::find($state['id_peran_panitia']);
                                $peran = $namaPeran?->peran_panitia ?? '';
                            }

                            return $peran;
                        })
                        ->schema([
                            Select::make('id_peran_panitia')
                                ->label('Peran panitia')
                                ->relationship('peranPanitia', 'peran_panitia')
                                ->preload()
                                ->createOptionModalHeading('Tambah peran baru')
                                ->createOptionForm([
                                    TextInput::make('peran_panitia')
                                        ->label('Peran panitia')
                                        ->required(),
                                ])
                                ->required(),
                            Repeater::make('aktorPanitiaProgramKerja')
                                ->reorderable(false)
                                ->hiddenLabel()
                                ->label('Aktor')
                                ->createItemButtonLabel('Tambah aktor')
                                ->table([
                                    TableColumn::make('Nama panitia project'),
                                ])
                                ->schema([
                                    Select::make('id_employee')
                                        ->label('Aktor')
                                        ->required()
                                        ->searchable()
                                        ->relationship('aktorPanitiaProgramKerja.employee', 'nama')
                                        ->preload(),
                                ]),
                            Repeater::make('tugasPanitiaProgramKerja')
                                ->reorderable(false)
                                ->hiddenLabel()
                                ->label('Tugas panitia')
                                ->createItemButtonLabel('Tambah tugas panitia')
                                ->table([
                                    TableColumn::make('Tugas panitia'),
                                    // TableColumn::make('Tools'),
                                ])
                                ->schema([
                                    Textarea::make('tugas')
                                        ->rows(3),
                                    // Textarea::make('tools')
                                    //     ->rows(3),
                                ]),
                        ]),
                ])
        ];
    }
}

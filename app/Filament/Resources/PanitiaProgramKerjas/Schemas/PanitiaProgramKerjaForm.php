<?php

namespace App\Filament\Resources\PanitiaProgramKerjas\Schemas;

use App\Models\PeranPanitia;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Forms\Components\Hidden;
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
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Request;

class PanitiaProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {
        $recordId = Request::query('record');

        return $schema
            ->components([
                Placeholder::make('draft_manager')
                    ->view('filament.components.draft-manager')
                    ->columnSpanFull()
                    ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                    ->hiddenLabel(),
                Section::make('Project event')
                    ->schema([
                        Hidden::make('id_program_kerja'),
                        Select::make('id_tanggal_pelaksanaan_kegiatan')
                            ->label('Nama event project')
                            ->options(function ($state) use ($recordId) {
                                // Ambil ID dari state komponen itu sendiri atau dari query string awal
                                $id = $state ?? $recordId;

                                if (! $id) {
                                    return [];
                                }

                                $tanggal = TanggalPelaksanaanKegiatan::find($id);

                                if (! $tanggal) {
                                    return [];
                                }

                                // Return label yang sesuai kolom di database Anda
                                return [
                                    $tanggal->id => $tanggal->nama_kegiatan ?? 'Nama Event',
                                ];
                            })
                            ->placeholder('Pilih event...')
                            ->preload()
                            ->default(fn() => Request::query('record'))
                            ->required()
                            ->live() // Memastikan state tersinkronisasi
                            ->disabled(fn(string $operation) => $operation === "edit")
                            ->dehydrated(true)
                            ->afterStateHydrated(function (Set $set, $state) {
                                if ($state) {
                                    $record = TanggalPelaksanaanKegiatan::find($state);
                                    $set('id_program_kerja', $record?->id_program_kerja);
                                }
                            }),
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
                                    ->live(true)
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
                    ->columnSpanFull()
            ]);
    }
}

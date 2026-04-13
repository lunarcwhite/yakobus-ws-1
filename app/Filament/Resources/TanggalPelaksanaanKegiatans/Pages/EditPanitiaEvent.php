<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\PeranPanitia;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;


class EditPanitiaEvent extends EditRecord
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url(function () {
                    $previousUrl = url()->previous();

                    if ($previousUrl === url()->current() || $previousUrl === route('filament.admin.auth.login')) {
                        return static::getResource()::getUrl('index');
                    }

                    return $previousUrl;
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->previousUrl ?? $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project event')
                    ->schema([
                        TextEntry::make('nama_kegiatan')
                            ->label('Nama event project'),
                        Hidden::make('id'),
                        Repeater::make('panitiaEvent')
                            ->reorderable(false)
                            ->relationship('panitiaEvent')
                            ->hiddenLabel()
                            ->collapsible()
                            ->cloneable()
                            ->createItemButtonLabel('Tambah panitia')
                            ->itemLabel(function (array $state): string {
                                $peran = '';
                                if (! empty($state['id_peran_panitia'])) {
                                    $namaPeran = PeranPanitia::find($state['id_peran_panitia']);
                                    $peran = $namaPeran?->peran_panitia ?? '';
                                }

                                return $peran;
                            })
                            ->schema([
                                Hidden::make('id_program_kerja')
                                    ->formatStateUsing(function (Get $get) {
                                        $idEvent = $get('../../id');
                                        $event = TanggalPelaksanaanKegiatan::find($idEvent);
                                        return $event->id_program_kerja;
                                    }),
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
                                Group::make()
                                    ->schema([
                                        Repeater::make('aktorPanitiaProgramKerja')
                                            ->relationship('aktorPanitiaProgramKerja')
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
                                                    ->relationship('employee', 'nama')
                                                    ->preload(),
                                            ]),
                                        Repeater::make('tugasPanitiaProgramKerja')
                                            ->relationship('tugasPanitiaProgramKerja')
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
                                    ])->columns(2)
                            ]),
                    ])
                    ->columnSpanFull()
            ]);
    }
}

<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\Employee;
use App\Models\PeranPanitia;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class EditSdmNonPanitiaEvent extends EditRecord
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
                        Repeater::make('daftarSdmNonPanitia')
                            ->reorderable(false)
                            ->relationship('daftarSdmNonPanitia')
                            ->hiddenLabel()
                            ->collapsible()
                            ->cloneable()
                            ->createItemButtonLabel('Tambah SDM')
                            ->itemLabel(function (array $state): string {
                                $peran = 'Daftar SDM Bukan Panitia';
                                if (! empty($state['peran'])) {
                                    $peran = $state['peran'];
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
                                TextInput::make('peran')
                                    ->label('Peran panitia')
                                    ->live(true)
                                    ->required(),
                                Group::make()
                                    ->schema([
                                        Repeater::make('aktorSdmBukanPanitia')
                                            ->relationship('aktorSdmBukanPanitia')
                                            ->reorderable(false)
                                            ->hiddenLabel()
                                            ->label('Aktor')
                                            ->createItemButtonLabel('Tambah aktor')
                                            ->table([
                                                TableColumn::make('Nama aktor'),
                                            ])
                                            ->schema([
                                                TextInput::make('nama')
                                                    ->label('Nama aktor')
                                                    ->suffixAction(
                                                        Action::make('pickEmployee')
                                                            ->icon('heroicon-o-users')
                                                            ->tooltip('Pilih guru')
                                                            ->modalHeading('Pilih aktor')
                                                            ->modalSubmitActionLabel('Pilih')
                                                            ->modalWidth('lg')
                                                            ->schema([
                                                                Select::make('id_employee')
                                                                    ->label('Pilih aktor')
                                                                    ->options(
                                                                        Employee::pluck('nama', 'id')
                                                                            ->toArray()
                                                                    )
                                                                    ->preload()
                                                                    ->searchable(),
                                                            ])
                                                            ->action(function (array $data, Set $set) {
                                                                $employee = Employee::find($data['id_employee']);
                                                                if ($employee) {
                                                                    $set('nama', $employee->nama);
                                                                }
                                                            })
                                                    ),
                                            ]),
                                        Repeater::make('tugasSdmBukanPanitia')
                                            ->relationship('tugasSdmBukanPanitia')
                                            ->reorderable(false)
                                            ->hiddenLabel()
                                            ->label('Tugas SDM')
                                            ->createItemButtonLabel('Tambah tugas SDM')
                                            ->table([
                                                TableColumn::make('Tugas SDM'),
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

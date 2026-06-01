<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Traits\HasLoadDataAction;

class EditDaftarMateriEvent extends EditRecord
{
    use HasLoadDataAction;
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
            $this->getLoadDataAction(
                TanggalPelaksanaanKegiatan::class,
                'nama_kegiatan',
                'id_program_kerja',
                [
                    'daftarMateri' => [
                        'materi',
                        'deskripsi',
                    ],
                ],
                'daftarMateri'
            )
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]) . '?tab=Daftar Materi';
    }

    public function form(Schema $schema): Schema
    {

        return $schema
            ->components([
                Section::make('Project')
                    ->collapsible()
                    ->schema([
                        TextEntry::make('programKerja.nama_program_kerja')
                            ->label('Project'),
                        Group::make()
                            ->schema([
                                TextEntry::make('nama_kegiatan')
                                    ->label('Event'),
                                TextEntry::make('employee.nama')
                                    ->hidden(function ($record) {
                                        return $record->id_employee == null;
                                    })
                                    ->label('PIC Event'),
                            ])->columns(2),
                    ])->columnSpanFull(),

                Section::make('Materi event')
                    ->schema([
                        RepeatableEntry::make('programKerja.outcome')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Outcome'),
                            ])
                            ->schema([
                                TextEntry::make('outcome')->label('Outcome project'),
                            ])
                            ->placeholder('Project tidak memiliki outcome'),
                        RepeatableEntry::make('tujuanEvent')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Tujuan event'),
                            ])
                            ->schema([
                                TextEntry::make('tujuan_event')
                                    ->hiddenLabel(),
                            ]),
                        RepeatableEntry::make('karakterSpiritualEvent')
                            ->hiddenLabel()
                            ->visible(function ($record) {
                                return $record->karakterSpiritualEvent()->exists();
                            })
                            ->table([
                                TableColumn::make('Karakter yang dituju'),
                            ])
                            ->schema([
                                TextEntry::make('tujuanKarakterSpiritual.tujuan')
                                    ->hiddenLabel(),
                            ]),
                        Repeater::make('daftarMateri')
                            ->hiddenLabel()
                            ->relationship('daftarMateri')
                            ->collapsible()
                            ->cloneable()
                            ->reorderable(false)
                            ->itemLabel(fn(array $state): string => $state['materi'] ?? 'Daftar materi')
                            ->addActionLabel('Tambah materi')
                            ->table([
                                TableColumn::make('Materi'),
                                TableColumn::make('Deskripsi')
                            ])
                            ->schema([
                                Textarea::make('materi')
                                    ->live(true)
                                    ->rows(3),
                                Textarea::make('deskripsi')
                                    ->rows(7)
                                // Repeater::make('tujuanMateri')
                                //     ->relationship('tujuanMateri')
                                //     ->hiddenLabel()
                                //     ->reorderable(false)
                                //     ->addActionLabel('Tambah tujuan lain')
                                //     ->table([
                                //         TableColumn::make('Tujuan'),
                                //         TableColumn::make('Keterangan tambahan'),
                                //     ])
                                //     ->schema([
                                //         Textarea::make('tujuan')->rows(2),
                                //         Textarea::make('karakter')
                                //             ->placeholder('Optional')
                                //             ->rows(2),
                                //     ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        // Gunakan updateOrCreate untuk efisiensi
        $record->linimasaProgramKerja()->where('kegiatan', "Membuat daftar materi event")->update(
            [
                'aktual_selesai' => now(),
                'status' => 1
            ]
        );
    }
}

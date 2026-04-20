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
use App\Traits\HasLoadNestedDataAction;

class EditSdmNonPanitiaEvent extends EditRecord
{
    use HasLoadNestedDataAction;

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

            $this->getLoadNestedDataAction(
                TanggalPelaksanaanKegiatan::class,
                'nama_kegiatan',
                'id_program_kerja',
                [
                    'daftarSdmNonPanitia' => [
                        'fields' => [
                            'peran',
                            'tugas',
                            'id_program_kerja',
                        ],
                        'children' => [
                            'aktorSdmBukanPanitia' => [
                                'nama',
                            ],
                        ],
                    ],
                ],
                'daftarSdmNonPanitia'
            ),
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
                            ->collapsed()
                            ->cloneable()
                            ->addActionLabel('Tambah SDM')
                            ->itemLabel(function (array $state): string {
                                $peran = 'Daftar SDM Bukan Panitia';
                                if (! empty($state['peran'])) {
                                    $peran = $state['peran'];
                                }

                                return $peran;
                            })
                            ->columns(2) // 2. UX: Membagi isi repeater luar menjadi 2 kolom
                            ->schema([
                                Hidden::make('id_program_kerja')
                                    ->formatStateUsing(function (Get $get) {
                                        $idEvent = $get('../../id');
                                        $event = TanggalPelaksanaanKegiatan::find($idEvent);
                                        return $event->id_program_kerja;
                                    }),
                                Group::make()->schema([
                                    TextInput::make('peran')
                                        ->label('Peran SDM')
                                        ->live(true)
                                        ->required(),
                                    Textarea::make('tugas')
                                        ->label('Deskripsi Tugas')
                                        ->rows(5), // UX: Kurangi baris agar sejajar dengan tinggi repeater di sebelahnya
                                ])->columnSpan(1),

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
                            ]),
                    ])
                    ->columnSpanFull()
            ]);
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        // Pastikan employee tersedia untuk menghindari error 500
        $employeeId = auth()->user()?->employee?->id;

        if (!$employeeId) {
            // Logika tambahan jika employee tidak ditemukan, misal: return;
            return;
        }

        $minTanggal = $record->daftarSdmNonPanitia()->min('created_at');
        $maxTanggal = $record->daftarSdmNonPanitia()->max('updated_at');

        // Gunakan updateOrCreate untuk efisiensi
        $record->linimasaProgramKerja()->updateOrCreate(
            // Kriteria pencarian data (unik)
            ['kegiatan' => "Membuat daftar SDM non panitia"],

            // Data yang diinsert (jika baru) atau diupdate (jika ada)
            [
                'id_aktivitas_kunci' => null,
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => "Daftar SDM non panitia event",
                'aktual_selesai' => $maxTanggal,
                'url_file' => null,
                'status' => true,
                'input_phase' => 'Planning'
            ]
        );
    }
}

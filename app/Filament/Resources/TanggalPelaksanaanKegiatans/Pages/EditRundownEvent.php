<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use App\Models\DaftarMateri;
use App\Models\Employee;
use Filament\Forms\Components\Repeater\TableColumn;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Traits\HasLoadNestedDataAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

class EditRundownEvent extends EditRecord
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
                    'rundownTanggal' => [
                        'fields' => [
                            'tanggal',
                            'keterangan'
                        ],
                        'children' => [
                            'rundownEvent' => [
                                'jam_mulai',
                                'jam_selesai',
                                'aktivitas',
                                'id_daftar_materi',
                                'PIC',
                                'lokasi',
                            ],
                        ],
                    ],
                ],
                'rundownTanggal'
            ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]) . '?tab=Rundown event';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project & Event Info')
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('nama_kegiatan')
                            ->label('Event')
                            ->belowContent(fn($record) => $record->nama_sub_kegiatan ?? null),
                        TextEntry::make('tanggal_pelaksanaan')
                            ->label('Tanggal Pelaksanaan')
                            ->state(function ($record) {
                                if (!$record) {
                                    return '-';
                                }
                                $firstFrekuensi = $record->tanggalFrekuensiPelaksanaanProject()->first();
                                if (!$firstFrekuensi) {
                                    return '-';
                                }
                                $start = \Carbon\Carbon::parse($firstFrekuensi->tanggal_mulai)->translatedFormat('d M Y');
                                $end = \Carbon\Carbon::parse($firstFrekuensi->tanggal_selesai)->translatedFormat('d M Y');

                                return $start === $end ? $start : "{$start} s/d {$end}";
                            })
                            ->icon('heroicon-o-calendar'),
                    ])
                    ->columns(2),
                Hidden::make('id'),

                Repeater::make('rundownTanggal')
                    ->relationship('rundownTanggal')
                    ->cloneable()
                    ->collapsible()
                    ->addActionLabel('Tambah rundown')
                    ->itemLabel(function (array $state): string {
                        $tanggal = $state['tanggal'] ?? null;

                        return "Tanggal " . $tanggal;
                    })
                    ->schema([
                        DatePicker::make('tanggal')
                            ->label('Tanggal')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->live(true)
                            ->required(),
                        Repeater::make('rundownEvent')
                            ->relationship('rundownEvent')
                            ->reorderable(false)
                            ->cloneable()
                            ->collapsible()
                            ->collapsed()
                            ->addActionLabel('➕ Tambah aktivitas')
                            ->table([
                                TableColumn::make('Mulai'),
                                TableColumn::make('Selesai'),
                                TableColumn::make('Aktivitas'),
                                TableColumn::make('Materi')
                                    ->width('280px'),
                                TableColumn::make('PIC')
                                    ->width('230px'),
                                TableColumn::make('Lokasi')
                                    ->width('155px'),
                            ])
                            ->compact()
                            ->schema([
                                TimePicker::make('jam_mulai')
                                    ->label('Mulai')
                                    ->seconds(false)
                                    ->required(),

                                TimePicker::make('jam_selesai')
                                    ->label('Selesai')
                                    ->seconds(false)
                                    ->required(),
                                Textarea::make('aktivitas')
                                    ->label('Aktivitas')
                                    ->placeholder('Contoh: Pembukaan acara')
                                    ->rows(4)
                                    ->required(),

                                Select::make('id_daftar_materi')
                                    ->label('Materi')

                                    ->options(function (Get $get) {
                                        $idEvent = $get('../../../../id');

                                        return DaftarMateri::where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                                            ->get()
                                            ->mapWithKeys(function ($item) {
                                                // Jika materi null, tampilkan "Materi Belum Diisi"
                                                return [$item->id => $item->materi ?? 'Materi Belum Diisi'];
                                            });
                                    }),
                                TextInput::make('PIC')
                                    ->label('PIC')
                                    ->placeholder('Pilih atau isi manual')
                                    ->suffixAction(
                                        Action::make('pickEmployee')
                                            ->icon('heroicon-o-users')
                                            ->tooltip('Pilih dari daftar')
                                            ->modalHeading('Pilih PIC')
                                            ->modalSubmitActionLabel('Pilih')
                                            ->modalWidth('lg')
                                            ->schema([
                                                \App\Utils\Formater\EmployeeSelectWithUnitFilter::make(
                                                    employeeFieldName: 'id_employee',
                                                    employeeLabel: 'Pilih PIC',
                                                    employeeRequired: false,
                                                    defaultToCurrentUser: false
                                                )
                                            ])
                                            ->action(function (array $data, Set $set) {
                                                $employee = Employee::find($data['id_employee']);
                                                if ($employee) {
                                                    $set('PIC', $employee->nama);
                                                }
                                            })
                                    ),

                                TextInput::make('lokasi')
                                    ->label('Lokasi')
                                    ->placeholder('Contoh: Aula utama'),
                            ]),
                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('Opsional')
                            ->rows(2),
                    ])
                    ->columnSpanFull()
            ]);
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        // Gunakan updateOrCreate untuk efisiensi
        $record->linimasaProgramKerja()->where('kegiatan', "Membuat daftar rundown")->update(
            [
                'aktual_selesai' => now(),
                'status' => 1
            ]
        );
    }
}

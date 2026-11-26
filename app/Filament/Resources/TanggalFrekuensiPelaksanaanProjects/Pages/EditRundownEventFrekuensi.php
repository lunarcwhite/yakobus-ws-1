<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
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
use App\Models\Employee;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Schemas\Components\Grid;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\DaftarMateriEventFrekuensi;
use App\Traits\HasLoadNestedDataAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

class EditRundownEventFrekuensi extends EditRecord
{
    use HasLoadNestedDataAction;
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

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
                'rundownTanggal',
                true,
                nullifyFields: [
                    'id_daftar_materi'
                ]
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
                                    ->width('300px'),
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

                                        return DaftarMateriEventFrekuensi::where('id_tgl_frekuensi', $idEvent)
                                            ->get()
                                            ->mapWithKeys(function ($item) {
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
                                                ),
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
        $this->getRecord()->syncPlanningTaskCompletion('Membuat daftar rundown');
    }
}

<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use App\Models\DaftarMateri;
use App\Models\Employee;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Schemas\Components\Grid;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Traits\HasLoadDataAction;

class EditRundownEvent extends EditRecord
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
                    'rundownEvent' => [
                        'tanggal',
                        'jam_mulai',
                        'jam_selesai',
                        'aktivitas',
                        'id_daftar_materi',
                        'PIC',
                        'lokasi',
                        'keterangan',
                    ],
                ],
                'rundownEvent'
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
                Section::make('Event Rundown')
                    ->description('Susun alur event secara detail')
                    ->schema([
                        Hidden::make('id'),

                        Repeater::make('rundownEvent')
                            ->relationship('rundownEvent')
                            ->reorderable()
                            ->cloneable()
                            ->collapsible()
                            ->collapsed()
                            ->itemLabel(function (array $state): string {
                                $aktivitas = $state['aktivitas'] ?? 'Aktivitas';
                                $tanggal = $state['tanggal'] ?? null;

                                return $tanggal
                                    ? date('d M Y', strtotime($tanggal)) . ' - ' . $aktivitas
                                    : $aktivitas;
                            })
                            ->addActionLabel('➕ Tambah Rundown')
                            ->schema([

                                Grid::make(3)->schema([
                                    DatePicker::make('tanggal')
                                        ->label('Tanggal')
                                        ->displayFormat('d M Y')
                                        ->native(false)
                                        ->required(),

                                    TimePicker::make('jam_mulai')
                                        ->label('Mulai')
                                        ->seconds(false)
                                        ->required(),

                                    TimePicker::make('jam_selesai')
                                        ->label('Selesai')
                                        ->seconds(false)
                                        ->required(),
                                ]),

                                Textarea::make('aktivitas')
                                    ->label('Aktivitas')
                                    ->placeholder('Contoh: Pembukaan acara')
                                    ->rows(2)
                                    ->required(),

                                Select::make('id_daftar_materi')
                                    ->label('Materi')
                                    ->searchable()
                                    ->preload()
                                    ->options(function (Get $get) {
                                        $idEvent = $get('../../id');

                                        return DaftarMateri::where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                                            ->pluck('materi', 'id')
                                            ->toArray();
                                    }),
                                Grid::make(2)
                                    ->schema([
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
                                                        Select::make('id_employee')
                                                            ->label('Aktor')
                                                            ->options(Employee::pluck('nama', 'id')->toArray())
                                                            ->searchable()
                                                            ->preload(),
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

        $minTanggal = $record->rundownEvent()->min('created_at');
        $maxTanggal = $record->rundownEvent()->max('updated_at');

        // Gunakan updateOrCreate untuk efisiensi
        $record->linimasaProgramKerja()->updateOrCreate(
            // Kriteria pencarian data (unik)
            ['kegiatan' => "Membuat daftar rundown"],

            // Data yang diinsert (jika baru) atau diupdate (jika ada)
            [
                'id_aktivitas_kunci' => null,
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => "Daftar rundown event",
                'aktual_selesai' => $maxTanggal,
                'url_file' => null,
                'status' => true,
                'input_phase' => 'Planning'
            ]
        );
    }
}

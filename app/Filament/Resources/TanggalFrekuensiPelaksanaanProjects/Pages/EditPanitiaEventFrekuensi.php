<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use App\Models\Aktor;
use App\Models\Employee;
use App\Models\PeranPanitia;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use App\Traits\HasLoadNestedDataAction;
use Illuminate\Database\Eloquent\Model;

class EditPanitiaEventFrekuensi extends EditRecord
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
                ->url(function ($record) {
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
                    'panitiaEvent' => [
                        'fields' => [
                            'id_peran_panitia',
                            'tugas',
                        ],
                        'children' => [
                            'aktorPanitiaProgramKerja' => [
                                'id_employee',
                            ],
                        ],
                    ],
                ],
                'panitiaEvent',
                true
            ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]) . '?tab=Daftar Panitia';
    }

    private function mapPeranToPanitiaMulti($peranName)
    {
        $peranName = strtolower($peranName);

        $results = [];

        if (str_contains($peranName, 'keuangan')) $results[] = 'Bendahara';
        if (str_contains($peranName, 'sekretariat')) $results[] = 'Sekertaris';
        if (str_contains($peranName, 'acara')) $results[] = 'Sie. Acara';
        if (str_contains($peranName, 'akomodasi')) $results[] = 'Sie. Akomodasi';
        if (str_contains($peranName, 'transportasi')) $results[] = 'Sie. Transportasi';
        if (str_contains($peranName, 'konsumsi')) $results[] = 'Sie. Konsumsi';
        if (str_contains($peranName, 'perlengkapan')) $results[] = 'Sie. Perlengkapan';
        if (str_contains($peranName, 'dokumentasi')) $results[] = 'Sie. Dokumentasi';
        if (str_contains($peranName, 'p3k')) $results[] = 'Sie. P3K';
        if (str_contains($peranName, 'keamanan')) $results[] = 'Sie. Keamanan';
        if (str_contains($peranName, 'doa') || str_contains($peranName, 'ekaristi')) $results[] = 'Sie. Liturgi';

        // fallback
        if (empty($results)) {
            $results[] = 'Penanggung Jawab';
        }

        return $results;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Project Event')
                    ->description('Kelola informasi event dan susunan kepanitiaan di sini.')
                    ->schema([
                        // 1. KOREKSI UX: Gunakan TextInput disabled atau Placeholder di dalam Form
                        TextEntry::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                            ->label('Nama event project')
                            // ->formatStateUsing(function ($record) {
                            //     return $record->tanggalPelaksanaanKegiatan->nama_kegiatan;
                            // })
                            ->disabled() // Mencegah user mengedit jika ini hanya untuk info
                            ->columnSpanFull(),

                        Hidden::make('id'),
                        Section::make('RACI')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                RepeatableEntry::make('tanggalPelaksanaanKegiatan.programKerja.aktor')
                                    ->hiddenLabel()
                                    ->table([
                                        TableColumn::make('Nama'),
                                        TableColumn::make('RACI')
                                            ->width(110),
                                        TableColumn::make('Peran'),
                                        TableColumn::make('Unit/division terkait'),
                                        TableColumn::make('Keterangan'),
                                    ])
                                    ->schema([
                                        TextEntry::make('employee.nama')->label('Nama pegawai'),
                                        TextEntry::make('darci.darci')->label('RACI'),
                                        TextEntry::make('peran.peran')->label('Peran'),
                                        TextEntry::make('unit_bagian_terkait')->label('Unit/division terkait'),
                                        TextEntry::make('keterangan')->label('Keterangan')->placeholder('-'),
                                    ])
                                    ->columns(2)
                                    ->label('')
                                    ->placeholder('Project ini tidak memiliki aktor (RACI)'),
                            ]),
                        // OUTER REPEATER: Kepanitiaan
                        Repeater::make('panitiaEvent')
                            ->relationship('panitiaEvent')
                            ->default([])
                            ->label('Susunan Panitia')
                            ->addActionLabel('Tambah Peran Panitia') // Pengganti createItemButtonLabel di v3/v4
                            ->reorderable(false)
                            ->collapsible()
                            ->cloneable()
                            ->collapsed() // Memulai dengan kondisi tertutup agar tidak "penuh" saat load awal
                            ->itemLabel(function (array $state): string {
                                if (! empty($state['id_peran_panitia'])) {
                                    return PeranPanitia::find($state['id_peran_panitia'])?->peran_panitia ?? 'Peran Baru';
                                }
                                return 'Peran Baru';
                            })
                            ->columns(2) // 2. UX: Membagi isi repeater luar menjadi 2 kolom
                            ->afterStateHydrated(function ($component, $state, $record) {
                                if (!empty($state)) return;

                                $parentRecord = $record instanceof TanggalFrekuensiPelaksanaanProject ? $record : $this->getRecord();
                                $idProgramKerja = $parentRecord?->tanggalPelaksanaanKegiatan?->id_program_kerja;

                                if (!$idProgramKerja) return;

                                $aktors = Aktor::with(['peran'])
                                    ->where('id_program_kerja', $idProgramKerja)
                                    ->get();

                                if ($aktors->isEmpty()) return;

                                // ambil mapping sekali (performant)
                                $peranPanitiaMap = PeranPanitia::pluck('id', 'peran_panitia');

                                $grouped = [];

                                foreach ($aktors as $aktor) {
                                    $namaPeran = $aktor->peran?->peran;

                                    if (!$namaPeran) continue;

                                    // 🔥 sekarang multi-role
                                    $mappedList = $this->mapPeranToPanitiaMulti($namaPeran);

                                    foreach ($mappedList as $mapped) {

                                        $peranPanitiaId = $peranPanitiaMap[$mapped] ?? null;

                                        if (!$peranPanitiaId) continue;

                                        if (!isset($grouped[$peranPanitiaId])) {
                                            $grouped[$peranPanitiaId] = [
                                                'id_peran_panitia' => $peranPanitiaId,
                                                'id_program_kerja' => $idProgramKerja,
                                                'tugas' => [],
                                                'aktorPanitiaProgramKerja' => [],
                                            ];
                                        }

                                        // tugas bisa masuk ke banyak panitia
                                        $grouped[$peranPanitiaId]['tugas'][] = $namaPeran;

                                        // aktor juga bisa masuk ke banyak panitia
                                        $grouped[$peranPanitiaId]['aktorPanitiaProgramKerja'][] = [
                                            'id_employee' => $aktor->id_employee,
                                        ];
                                    }
                                }

                                // 🔥 normalize
                                foreach ($grouped as &$item) {
                                    // gabung & unik tugas
                                    $item['tugas'] = implode(', ', array_unique($item['tugas']));

                                    // remove duplicate employee
                                    $item['aktorPanitiaProgramKerja'] = collect($item['aktorPanitiaProgramKerja'])
                                        ->unique('id_employee')
                                        ->values()
                                        ->toArray();
                                }

                                $component->state(array_values($grouped));
                            })
                            ->schema([
                                Hidden::make('id_program_kerja')
                                    ->default(function ($livewire, ?Model $record = null) {
                                        $frekuensi = ($record instanceof TanggalFrekuensiPelaksanaanProject)
                                            ? $record
                                            : (method_exists($livewire, 'getRecord') ? $livewire->getRecord() : null);

                                        if (!$frekuensi instanceof TanggalFrekuensiPelaksanaanProject) {
                                            return null;
                                        }

                                        return $frekuensi->tanggalPelaksanaanKegiatan?->id_program_kerja
                                            ?? ($frekuensi->id_tanggal_pelaksanaan_kegiatan ? TanggalPelaksanaanKegiatan::find($frekuensi->id_tanggal_pelaksanaan_kegiatan)?->id_program_kerja : null);
                                    })
                                    ->dehydrated(false),

                                // KOLOM KIRI: Detail Peran & Tugas
                                Group::make()->schema([
                                    Select::make('id_peran_panitia')
                                        ->label('Peran panitia')
                                        ->relationship('peranPanitia', 'peran_panitia')
                                        ->preload()
                                        ->searchable() // UX: Tambahkan searchable agar user mudah mencari
                                        ->createOptionModalHeading('Tambah peran baru')
                                        ->createOptionForm([
                                            TextInput::make('peran_panitia')
                                                ->label('Peran panitia')
                                                ->required(),
                                        ])
                                        ->live(onBlur: true) // UX: Gunakan onBlur agar tidak terlalu membebani server saat mengetik
                                        ->required(),

                                    Textarea::make('tugas')
                                        ->label('Deskripsi Tugas')
                                        ->rows(5), // UX: Kurangi baris agar sejajar dengan tinggi repeater di sebelahnya
                                ])->columnSpan(1),

                                // KOLOM KANAN: INNER REPEATER (Aktor/Pegawai)
                                Repeater::make('aktorPanitiaProgramKerja')
                                    ->relationship('aktorPanitiaProgramKerja')
                                    ->label('Anggota / Aktor')
                                    ->addActionLabel('Tambah Anggota')
                                    ->itemLabel(function (array $state): string {
                                        if (! empty($state['id_employee'])) {
                                            return Employee::find($state['id_employee'])?->nama ?? 'Nama anggota';
                                        }
                                        return 'Nama anggota';
                                    })
                                    ->defaultItems(1) // UX: Otomatis sediakan 1 form kosong
                                    ->table([
                                        TableColumn::make('Nama anggota')
                                    ])
                                    ->schema([
                                        \App\Utils\Formater\EmployeeSelectWithUnitFilter::make(
                                            employeeFieldName: 'id_employee',
                                            employeeLabel: 'Nama anggota',
                                            employeeRequired: true,
                                            defaultToCurrentUser: false
                                        )->hiddenLabel(),
                                    ])
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull()
            ]);
    }

    protected function afterSave(): void
    {
        $this->getRecord()->syncPlanningTaskCompletion('Membuat daftar panitia');
    }
}

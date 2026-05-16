<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\Aktor;
use App\Models\Employee;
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
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use App\Traits\HasLoadNestedDataAction;
use App\Models\Darci;

class EditPanitiaEvent extends EditRecord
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
                    'panitiaEvent' => [
                        'fields' => [
                            'id_peran_panitia',
                            'id_program_kerja',
                            'tugas',
                        ],
                        'children' => [
                            'aktorPanitiaProgramKerja' => [
                                'id_employee',
                            ],
                        ],
                    ],
                ],
                'panitiaEvent'
            ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->previousUrl ?? $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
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
                        TextInput::make('nama_kegiatan')
                            ->label('Nama event project')
                            ->disabled() // Mencegah user mengedit jika ini hanya untuk info
                            ->columnSpanFull(),

                        Hidden::make('id'),
                        Section::make('RACI')
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                RepeatableEntry::make('programKerja.aktor')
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

                                $raci = Darci::where('darci', 'Responsible')->value('id');

                                if (!empty($state)) return;

                                $aktors = Aktor::with(['peran'])
                                    ->where('id_program_kerja', $record->id_program_kerja)
                                    ->where('id_darci', $raci)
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
                                                'id_program_kerja' => $record->id_program_kerja,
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
                                    ->default(function (Get $get) {
                                        $idEvent = $get('../../id');
                                        if (!$idEvent) return null;
                                        return TanggalPelaksanaanKegiatan::find($idEvent)?->id_program_kerja;
                                    }),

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
                                        Select::make('id_employee')
                                            ->hiddenLabel() // UX: Sembunyikan label karena sudah diwakili label Repeater
                                            ->placeholder('Pilih anggota tim...')
                                            ->required()
                                            ->searchable()
                                            ->relationship('employee', 'nama')
                                            ->preload(),
                                    ])
                            ])
                            ->columnSpanFull(),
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

        $minTanggal = $record->panitiaEvent()->min('created_at');
        $maxTanggal = $record->panitiaEvent()->max('updated_at');

        // Gunakan updateOrCreate untuk efisiensi
        $record->linimasaProgramKerja()->updateOrCreate(
            // Kriteria pencarian data (unik)
            ['kegiatan' => "Membuat daftar panitia"],

            // Data yang diinsert (jika baru) atau diupdate (jika ada)
            [
                'id_aktivitas_kunci' => null,
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => "Daftar panitia event",
                'aktual_selesai' => $maxTanggal,
                'url_file' => null,
                'status' => true,
                'input_phase' => 'Planning'
            ]
        );
    }
}

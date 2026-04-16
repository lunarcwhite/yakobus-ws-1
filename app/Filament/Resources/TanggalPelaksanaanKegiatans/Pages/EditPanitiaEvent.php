<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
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
                Section::make('Detail Project Event')
                    ->description('Kelola informasi event dan susunan kepanitiaan di sini.')
                    ->schema([
                        // 1. KOREKSI UX: Gunakan TextInput disabled atau Placeholder di dalam Form
                        TextInput::make('nama_kegiatan')
                            ->label('Nama event project')
                            ->disabled() // Mencegah user mengedit jika ini hanya untuk info
                            ->columnSpanFull(),

                        Hidden::make('id'),

                        // OUTER REPEATER: Kepanitiaan
                        Repeater::make('panitiaEvent')
                            ->relationship('panitiaEvent')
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
}

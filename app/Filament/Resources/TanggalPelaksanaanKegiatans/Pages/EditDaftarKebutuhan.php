<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Group;
use App\Models\AnggaranProgramKerja;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;

class EditDaftarKebutuhan extends EditRecord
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
                Section::make('Daftar Kebutuhan')
                    ->description('Silakan tambahkan dan lengkapi rincian kebutuhan event.')
                    ->schema([
                        Hidden::make('id'),

                        Repeater::make('daftarKebutuhan')
                            ->relationship('daftarKebutuhan')
                            ->hiddenLabel()
                            ->reorderable(true) // Diaktifkan agar user bisa menyusun prioritas (opsional)
                            ->collapsible() // ✨ UI/UX: Memungkinkan form dilipat setelah diisi
                            ->cloneable()
                            ->itemNumbers()
                            // ✨ UI/UX: Label dinamis yang lebih rapi saat dilipat
                            ->itemLabel(fn(array $state): ?string => $state['kebutuhan'] ?? 'Kebutuhan Baru')
                            ->addActionLabel('Tambahkan Kebutuhan')
                            ->schema([

                                // BARIS 1: Informasi Utama Kebutuhan (Grid 2 Kolom)
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('kebutuhan')
                                            ->label('Nama Kebutuhan')
                                            ->required()
                                            ->live(onBlur: true)
                                            ->columnSpan(2), // Memanjang penuh

                                        Select::make('id_anggaran_program_kerja')
                                            ->label('Budget Item')
                                            ->options(function (Get $get) {
                                                $idEvent = $get('../../id');
                                                if (! $idEvent) return [];
                                                return AnggaranProgramKerja::with('itemAnggaran')
                                                    ->where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                                                    ->get()
                                                    ->pluck('itemAnggaran.nama_item_anggaran', 'id');
                                            })
                                            ->native(false),

                                        Select::make('id_klasifikasi_kebutuhan')
                                            ->label('Klasifikasi')
                                            ->relationship('klasifikasiKebutuhan', 'klasifikasi_kebutuhan')
                                            ->createOptionForm([
                                                TextInput::make('klasifikasi_kebutuhan')->required(),
                                            ])
                                            ->preload()
                                            ->native(false),
                                    ]),

                                // BARIS 2: Kuantitas & Jadwal (Grid 4 Kolom)
                                Grid::make(4)
                                    ->schema([
                                        TextInput::make('jumlah')
                                            ->label('Jml')
                                            ->numeric()
                                            ->default(1)
                                            ->columnSpan(1), // 1/4 lebar

                                        Select::make('id_satuan_kuantitas')
                                            ->label('Satuan')
                                            ->relationship('satuanKuantitas', 'satuan_kuantitas')
                                            ->createOptionForm([
                                                TextInput::make('satuan_kuantitas')->required(),
                                            ])
                                            ->native(false)
                                            ->columnSpan(1), // 1/4 lebar

                                        DatePicker::make('tanggal_mulai_dibutuhkan')
                                            ->label('Mulai dibutuhkan')
                                            ->displayFormat('d M Y')
                                            ->native(false)
                                            ->live(true)
                                            ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                                if (empty($get('tanggal_selesai_dibutuhkan'))) {
                                                    $set('tanggal_selesai_dibutuhkan', $state);
                                                }
                                            })
                                            ->columnSpan(1), // 1/4 lebar

                                        DatePicker::make('tanggal_selesai_dibutuhkan')
                                            ->label('Selesai dibutuhkan')
                                            ->displayFormat('d M Y')
                                            ->native(false)
                                            ->columnSpan(1), // 1/4 lebar
                                    ]),

                                // BARIS 3: Detail Tambahan (Bisa disembunyikan dalam section jika mau, tapi ini dibuat Grid rapi)
                                Fieldset::make('Informasi Tambahan')
                                    ->schema([
                                        Select::make('id_penyedia_kebutuhan')
                                            ->label('Penyedia')
                                            ->relationship('penyediaKebutuhan', 'penyedia_kebutuhan')
                                            ->createOptionForm([
                                                TextInput::make('penyedia_kebutuhan')->required(),
                                            ])
                                            ->preload()
                                            ->native(false),

                                        Select::make('kategori')
                                            ->label('Kategori')
                                            ->options([
                                                'Kebutuhan umum' => 'Kebutuhan umum',
                                                'Kebutuhan khusus' => 'Kebutuhan khusus',
                                            ])
                                            ->native(false),

                                        TextInput::make('aktivitas'),
                                        TextInput::make('kelompok'),

                                        TextInput::make('keterangan')
                                            ->columnSpanFull(), // Text panjang diletakkan di bawah sendiri
                                    ])
                                    ->columns(2), // Fieldset dibagi 2 kolom

                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

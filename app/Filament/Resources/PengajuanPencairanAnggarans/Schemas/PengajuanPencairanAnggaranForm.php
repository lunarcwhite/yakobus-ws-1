<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Schemas;

use App\Models\AnggaranProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Carbon;


class PengajuanPencairanAnggaranForm
{
    public static function configure(Schema $schema): Schema
    {
        $idEvent = Request::query('idEvent');

        return $schema
            ->components([
                Placeholder::make('draft_manager')
                    ->view('filament.components.draft-manager')
                    ->columnSpanFull()
                    ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                    ->hiddenLabel(),
                Section::make('Informasi tanggal')
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('id_tgl_frekuensi')
                                    ->label('Tanggal pelaksanaan')
                                    ->options(
                                        function () use ($idEvent) {
                                            return TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                                                ->get()
                                                ->mapWithKeys(fn($item) => [$item->id => $item->nama_sub_kegiatan . " (" . Carbon::parse($item->tanggal_mulai)->format('d M Y') . ")" ?: $item->tanggal_mulai]);
                                        }
                                    )
                                    ->preload()
                                    ->required()
                                    ->default(function () use ($idEvent) {
                                        if ($idEvent) {
                                            return TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $idEvent)->first()->id;
                                        }
                                        return null;
                                    }),
                                DatePicker::make('tanggal_dibutuhkan')
                                    ->label('Tanggal Dibutuhkan')
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->required(),
                                Textarea::make('keterangan_kebutuhan_anggaran')
                                    ->label('Keterangan')
                                    ->rows(3),
                            ])->columns(3),
                    ])->columnSpanFull(),

                Repeater::make('rincianItemPencairanAnggaran')
                    ->relationship()
                    ->collapsible()
                    ->itemLabel(function (array $state): ?string {
                        $anggaranId = $state['id_anggaran'] ?? null;

                        if (! $anggaranId) {
                            return 'Item Rincian Baru';
                        }

                        $apk = AnggaranProgramKerja::with('itemAnggaran')->find($anggaranId);

                        if (! $apk) {
                            return null;
                        }

                        return ($apk->itemAnggaran->nama_item_anggaran ?? 'N/A') . ($apk->keterangan ? " - {$apk->keterangan}" : "");
                    })
                    ->schema([
                        Select::make('id_anggaran')
                            ->label('Item Budget')
                            ->live()
                            ->options(function () use ($idEvent) {
                                return AnggaranProgramKerja::query()
                                    ->where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                                    ->with('itemAnggaran')
                                    ->get()
                                    ->mapWithKeys(fn($apk) => [
                                        $apk->id => ($apk->itemAnggaran->nama_item_anggaran ?? 'N/A') . ($apk->keterangan ? " - {$apk->keterangan}" : "")
                                    ]);
                            })
                            ->afterStateUpdated(function ($state, $set) {

                                $budget = AnggaranProgramKerja::find($state);
                                if ($budget) {
                                    return $set('jumlah_pengajuan', $budget->total_budget_line);
                                }

                                return false;
                            })
                            ->preload()
                            ->required(),
                        TextInput::make('keterangan')
                            ->label('Keterangan Item'),
                        TextInput::make('jumlah_pengajuan')
                            ->prefix('Rp ')
                            ->live(onBlur: true)
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->afterStateUpdated(function (?string $state, Set $set, Get $get) {
                                if (blank($state)) {
                                    return;
                                }

                                // 1. Ubah inputan user menjadi angka asli (hapus koma)
                                $inputValue = (int) str_replace(',', '', $state);

                                // 2. Ambil ID Anggaran yang sedang dipilih di baris (repeater) ini
                                $idAnggaran = $get('id_anggaran');

                                if ($idAnggaran) {
                                    $budget = AnggaranProgramKerja::find($idAnggaran);

                                    // 3. Cek apakah input lebih besar dari total_budget_line
                                    if ($budget && $inputValue > $budget->total_budget_line) {

                                        // 4. Paksa set state (nilai) kembali ke nilai maksimal
                                        $set('jumlah_pengajuan', $budget->total_budget_line);

                                        // 5. Tampilkan Notifikasi Toast kepada user
                                        Notification::make()
                                            ->warning()
                                            ->title('Melebihi Batas Budget')
                                            ->body('Jumlah maksimal yang dapat diajukan untuk item ini adalah Rp ' . number_format($budget->total_budget_line, 0, ',', '.'))
                                            ->send();
                                    }
                                }
                            })
                            ->dehydrateStateUsing(function ($state) {
                                if (blank($state)) {
                                    return null;
                                }
                                return (int) str_replace(',', '', $state);
                            })
                            ->step(10000),
                    ])
                    ->columns(3)
                    ->addActionLabel('Tambah Item Rincian')
                    ->columnSpanFull(),

                Section::make('Jenis Pembayaran')
                    ->schema([
                        Select::make('jenis_pencairan_anggaran')
                            ->hiddenLabel()
                            ->options([
                                'Transfer Langsung' => 'Transfer Langsung',
                                'Transfer PIC' => 'Transfer PIC',
                                'Cash' => 'Cash',
                            ])
                            ->live()
                            ->required(),
                        Group::make()
                            ->relationship('ifJenisPengajuanPencairanAnggaranIsTransfer')
                            ->schema(fn(Get $get): array => match ($get('jenis_pencairan_anggaran')) {
                                'Transfer Langsung', 'Transfer PIC' => [
                                    TextInput::make('nama_bank')
                                        ->autocapitalize('words')
                                        ->label('Nama Bank')
                                        ->required()
                                        ->live()
                                        ->extraInputAttributes(['style' => 'text-transform: uppercase;'])
                                        ->dehydrateStateUsing(fn(string $state): string => strtoupper($state)),
                                    TextInput::make('atas_nama')
                                        ->label('Atas Nama')
                                        ->required(),
                                    TextInput::make('no_rekening')
                                        ->label('No Rekening')
                                        ->extraInputAttributes(['inputmode' => 'numeric'])
                                        ->required(),
                                ],
                                default => [],
                            })
                            ->columns(3)
                            ->columnSpanFull(),
                    ])->columnSpanFull(),
            ]);
    }
}

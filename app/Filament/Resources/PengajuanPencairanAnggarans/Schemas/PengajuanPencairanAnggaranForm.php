<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Schemas;

use App\Models\AnggaranProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Event\DisplayJadwalPelaksanaan;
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
                                    ->options(fn() => DisplayJadwalPelaksanaan::getDropdownOptionsForEvent($idEvent ? (int) $idEvent : null))
                                    ->preload()
                                    ->required()
                                    ->dehydrated()
                                    ->disabled(function () use ($idEvent) {
                                        if (!$idEvent) return false;
                                        $event = TanggalPelaksanaanKegiatan::find($idEvent);
                                        return \App\Enums\StatusFrekuensi::isSingleTanggalValue($event?->frekuensi);
                                    })
                                    ->disableOptionWhen(function (string $value, $record = null) {
                                        if ($record && (string) $record->id_tgl_frekuensi === (string) $value) {
                                            return false;
                                        }

                                        $tf = TanggalFrekuensiPelaksanaanProject::with('approvalLpj')->find($value);
                                        return $tf?->isLpjSubmittedOrApproved() ?? false;
                                    })
                                    ->rules([
                                        fn($record = null): \Closure => function (string $attribute, $value, \Closure $fail) use ($record) {
                                            if ($record && (string) $record->id_tgl_frekuensi === (string) $value) {
                                                return;
                                            }

                                            $tf = TanggalFrekuensiPelaksanaanProject::with('approvalLpj')->find($value);
                                            if ($tf?->isLpjSubmittedOrApproved()) {
                                                $fail('Tanggal/periode pelaksanaan ini tidak dapat dipilih karena LPJ telah disubmit atau selesai.');
                                            }
                                        },
                                    ])
                                    ->helperText(function () use ($idEvent) {
                                        if ($idEvent) {
                                            $event = TanggalPelaksanaanKegiatan::find($idEvent);
                                            if (\App\Enums\StatusFrekuensi::isSingleTanggalValue($event?->frekuensi)) {
                                                return 'Kegiatan satu kesatuan (single-tanggal): seluruh pencairan otomatis terhubung ke 1 LPJ kegiatan ini.';
                                            }
                                        }
                                        return 'Pencairan dana terhubung langsung dengan LPJ periode ini. Periode yang LPJ-nya sudah disubmit tidak dapat dipilih.';
                                    })
                                    ->default(function () use ($idEvent) {
                                        if ($idEvent) {
                                            $event = TanggalPelaksanaanKegiatan::find($idEvent);
                                            if (\App\Enums\StatusFrekuensi::isSingleTanggalValue($event?->frekuensi)) {
                                                return TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                                                    ->orderBy('tanggal_mulai', 'asc')
                                                    ->orderBy('id', 'asc')
                                                    ->first()
                                                    ?->id;
                                            }

                                            $today = Carbon::today();
                                            $allTf = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                                                ->with('approvalLpj')
                                                ->get();

                                            $available = $allTf->reject(fn($item) => $item->isLpjSubmittedOrApproved());
                                            $pool = $available->isNotEmpty() ? $available : $allTf;

                                            return $pool->sortBy(fn($item) => abs(Carbon::parse($item->tanggal_mulai)->diffInDays($today)))
                                                ->first()
                                                ?->id;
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
                            ->options(function (Get $get) use ($idEvent) {
                                if (!$idEvent) {
                                    return [];
                                }

                                $currentDetailId = $get('id');
                                $currentAnggaranId = $get('id_anggaran');

                                // Ambil semua id_anggaran yang sudah dipilih di baris repeater lain
                                $allRepeaterItems = $get('../../rincianItemPencairanAnggaran') ?? [];
                                $selectedOtherIds = collect($allRepeaterItems)
                                    ->pluck('id_anggaran')
                                    ->filter()
                                    ->reject(fn($id) => (string) $id === (string) $currentAnggaranId)
                                    ->map(fn($id) => (int) $id)
                                    ->all();

                                $batch = \App\Utils\Budget\SisaBudgetHelper::getSisaBudgetUmumBatch($idEvent, $currentDetailId);

                                $options = [];
                                foreach ($batch as $angId => $item) {
                                    // Sembunyikan item budget yang sudah dipilih di baris lain
                                    if (in_array((int) $angId, $selectedOtherIds, true)) {
                                        continue;
                                    }

                                    if ($item['sisa'] > 0 || (string) $angId === (string) $currentAnggaranId) {
                                        $apk = $item['model'];
                                        $nama = ($apk->itemAnggaran->nama_item_anggaran ?? 'N/A') . ($apk->keterangan ? " - {$apk->keterangan}" : "");
                                        $options[$angId] = $nama . " (Sisa: Rp " . number_format($item['sisa'], 0, ',', '.') . ")";
                                    }
                                }

                                return $options;
                            })
                            ->disableOptionWhen(function (string $value, Get $get) {
                                $currentAnggaranId = $get('id_anggaran');
                                $allRepeaterItems = $get('../../rincianItemPencairanAnggaran') ?? [];
                                $selectedOtherIds = collect($allRepeaterItems)
                                    ->pluck('id_anggaran')
                                    ->filter()
                                    ->reject(fn($id) => (string) $id === (string) $currentAnggaranId)
                                    ->map(fn($id) => (int) $id)
                                    ->all();

                                return in_array((int) $value, $selectedOtherIds, true);
                            })
                            ->helperText(function (Get $get) {
                                $idAnggaran = $get('id_anggaran');
                                if (!$idAnggaran) {
                                    return null;
                                }
                                $currentDetailId = $get('id');
                                $sisa = \App\Utils\Budget\SisaBudgetHelper::getSisaBudgetUmum($currentDetailId, $idAnggaran);
                                return "Sisa budget tersedia: Rp " . number_format($sisa, 0, ',', '.');
                            })
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                if (!$state)
                                    return;

                                $currentDetailId = $get('id');
                                $sisaBudget = \App\Utils\Budget\SisaBudgetHelper::getSisaBudgetUmum($currentDetailId, $state);

                                // Set nilai default ke sisa budget maksimal yang tersedia
                                $set('jumlah_pengajuan', max(0, (int) $sisaBudget));
                            })
                            ->preload()
                            ->required(),
                        TextInput::make('keterangan')
                            ->label('Keterangan Item'),
                        TextInput::make('jumlah_pengajuan')
                            ->moneyInput()
                            ->live(onBlur: true)
                            ->helperText('Ajukan nominal sesuai kebutuhan yang akan diambil (tidak harus mengambil seluruh sisa budget).')
                            ->afterStateUpdated(function (?string $state, Set $set, Get $get) {
                                if (blank($state)) {
                                    return;
                                }

                                // 1. Ubah inputan user menjadi angka asli (hapus koma)
                                $inputValue = (float) str_replace(',', '', (string) $state);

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
                            }),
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

<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Schemas;

use App\Enums\Hari;
use App\Enums\StatusFrekuensi;
use App\Models\Kelas;
use App\Models\OutputOutcome;
use App\Models\TanggalPelaksanaanKegiatan;
use Closure;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Repeater\TableColumn;
use Carbon\Carbon;
use Filament\Actions\Action;
use App\Utils\ScheduleConflict\RecurrenceExpander;

class TanggalPelaksanaanKegiatanForm
{
    protected static array $outputOutcomeOptionsCache = [];
    protected static array $outputOutcomeFindCache = [];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('')
                    ->heading(function (Get $get) {
                        return $get('nama_kegiatan') ?? null;
                    })
                    ->schema([
                        TextInput::make('nama_kegiatan')
                            ->label('Nama event')
                            ->live(true),
                        TextInput::make('nama_sub_kegiatan')
                            ->label('Nama sub event')
                            ->placeholder('Opsional'),
                        TextInput::make('id_program_kerja')
                            ->hiddenLabel()
                            ->hidden(),
                        Group::make()
                            ->columns(2)
                            ->schema([
                                TextInput::make('lokasi_kegiatan')
                                    ->placeholder('Optional'),
                                \App\Utils\Formater\EmployeeSelectWithUnitFilter::make(
                                    employeeFieldName: 'id_employee',
                                    employeeLabel: 'PIC Event',
                                    employeeRequired: true
                                )
                            ]),
                        Section::make()
                            ->heading('Output kunci')
                            ->collapsible()
                            ->schema([
                                Repeater::make('kegiatanOutputKunci')
                                    ->addActionLabel('Tambah output kunci')
                                    ->hiddenLabel()
                                    ->collapsible()
                                    ->collapsed()
                                    ->relationship('kegiatanOutputKunci')
                                    ->itemLabel(function (array $state): ?string {
                                        if (!empty($state['id_output_outcome'])) {
                                            $id = (int) $state['id_output_outcome'];
                                            return static::$outputOutcomeFindCache[$id] ??= OutputOutcome::find($id)?->outputKunci;
                                        }
                                        $target = !empty($state['target']) ? "{$state['target']} - " : '';
                                        return !empty($state['output_kunci']) ? "{$target}{$state['output_kunci']} (Kustom)" : null;
                                    })
                                    ->schema([
                                        Select::make('id_output_outcome')
                                            ->options(function (Get $get) {
                                                $idProgramKerja = $get('../../id_program_kerja');
                                                if (! $idProgramKerja) {
                                                    return [];
                                                }
                                                return static::$outputOutcomeOptionsCache[$idProgramKerja] ??= OutputOutcome::whereHas('outcome', function ($query) use ($idProgramKerja) {
                                                    $query->where('id_program_kerja', $idProgramKerja);
                                                })->get()->pluck('outputKunci', 'id')->toArray();
                                            })
                                            ->label('Output kunci dari Program Kerja')
                                            ->placeholder('Pilih dari daftar (kosongkan jika ingin input kustom)')
                                            ->searchable()
                                            ->live(true)
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                if (!empty($state)) {
                                                    $set('target', null);
                                                    $set('output_kunci', null);
                                                }
                                            }),
                                        TextInput::make('target')
                                            ->label('Target Output Kunci (Kustom)')
                                            ->placeholder('Contoh: 1 Dokumen / 100 Siswa')
                                            ->visible(fn(Get $get) => empty($get('id_output_outcome')))
                                            ->live(true),
                                        Textarea::make('output_kunci')
                                            ->label('Output Kunci (Kustom)')
                                            ->rows(2)
                                            ->placeholder('Tuliskan output kunci yang diharapkan...')
                                            ->visible(fn(Get $get) => empty($get('id_output_outcome')))
                                            ->required(fn(Get $get) => empty($get('id_output_outcome')))
                                            ->live(true),
                                    ])
                                    ->itemNumbers(),
                            ])
                            ->columnSpanFull(),
                        Group::make()
                            ->hidden(fn(Get $get): bool => StatusFrekuensi::isMultiTanggalValue($get('frekuensi')))
                            ->schema([
                                DatePicker::make('tanggal_mulai_kegiatan')
                                    ->label('Event start date')
                                    ->afterStateUpdated(function (Get $get, Set $set) {
                                        if (empty($get('tanggal_selesai_kegiatan'))) {
                                            $set('tanggal_selesai_kegiatan', $get('tanggal_mulai_kegiatan'));
                                        }
                                    })
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->live(),

                                DatePicker::make('tanggal_selesai_kegiatan')
                                    ->label('Event end date')
                                    ->afterOrEqual('tanggal_mulai_kegiatan')
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->live(),

                                TimePicker::make('jam_mulai')
                                    ->label('Jam mulai')

                                    ->seconds(false)
                                    ->live(),

                                TimePicker::make('jam_selesai')
                                    ->label('Jam selesai')

                                    ->seconds(false)

                                    ->rules([
                                        fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                            $tanggalMulai = $get('tanggal_mulai_kegiatan');
                                            $tanggalSelesai = $get('tanggal_selesai_kegiatan');
                                            $jamMulai = $get('jam_mulai');

                                            // Pastikan semua data ada sebelum validasi
                                            if (! $tanggalMulai || ! $tanggalSelesai || ! $jamMulai) {
                                                return;
                                            }

                                            // Logika Utama:
                                            // Jika Tanggalnya SAMA, maka Jam Selesai harus > Jam Mulai
                                            if ($tanggalMulai === $tanggalSelesai) {
                                                // Kita bisa bandingkan string waktu langsung (format H:i)
                                                if ($value <= $jamMulai) {
                                                    $fail('Jam selesai harus lebih dari jam mulai jika tanggalnya sama.');
                                                }
                                            }

                                            // Jika tanggal selesai > tanggal mulai, jam berapapun valid
                                            // (Contoh: Mulai 1 Jan 23:00, Selesai 2 Jan 01:00 -> Valid)
                                        },
                                    ]),
                            ])->columns(2),
                        Select::make('frekuensi')
                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Frekuensi pelaksanaan event')
                            ->label('Frekuensi pelaksanaan event')
                            ->options(function () {
                                return StatusFrekuensi::getOptions();
                            })
                            ->live()
                            ->disabled(function (?TanggalPelaksanaanKegiatan $record) {
                                if (! $record) {
                                    return false;
                                }

                                $proposal = $record->approvalProposal;
                                if (! $proposal) {
                                    return false;
                                }

                                return ! $proposal->status_approved?->isRejected();
                            })
                            ->dehydrated(true)
                            ->required()
                            ->default(StatusFrekuensi::Harian->value),
                        Group::make()
                            ->relationship('biWeeklyDates')
                            ->schema([
                                Select::make('hari1')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Hari pertama')
                                    ->label('Hari 1')
                                    ->options(function () {
                                        return Hari::getOptions();
                                    })
                                    ->required(),
                                Select::make('hari2')
                                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Hari kedua')
                                    ->label('Hari 2')
                                    ->options(function () {
                                        return Hari::getOptions();
                                    })
                                    ->required(),
                            ])
                            ->columns(2)
                            // TAMPILKAN HANYA JIKA frekuensi == '4'
                            ->visible(fn(Get $get): bool => $get('frekuensi') == '4')
                            ->disabled(fn(Get $get): bool => $get('frekuensi') != '4'),
                        Checkbox::make(name: 'pelaksanaan_termasuk_hari_weekend')
                            ->label('Pelaksanaan event ini dilakukan di hari weekend?')
                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Ceklis untuk menandai'),
                        Group::make()
                            ->visible(fn(Get $get): bool => StatusFrekuensi::isMultiTanggalValue($get('frekuensi')))
                            ->schema([
                                Repeater::make('tanggalFrekuensiPelaksanaanProject')
                                    ->addActionLabel('Tambah tanggal')
                                    ->label('Tanggal pelaksaan event')
                                    ->relationship('tanggalFrekuensiPelaksanaanProject')
                                    ->collapsible()
                                    ->collapsed()
                                    ->itemNumbers()
                                    ->addAction(function (Action $action) {
                                        return $action->action(function (Get $get, Set $set) {
                                            $items = $get('tanggalFrekuensiPelaksanaanProject') ?? [];
                                            $frekuensi = (int) $get('frekuensi');

                                            if ($frekuensi === 0) {
                                                return;
                                            }

                                            $firstItem = reset($items);

                                            if (!$firstItem || empty($firstItem['tanggal_mulai'])) {
                                                return;
                                            }

                                            $expander = new RecurrenceExpander();

                                            $startDate = Carbon::parse($firstItem['tanggal_mulai']);
                                            $endDate   = $startDate->copy()->addYears(2);

                                            $payload = [
                                                'tanggal_mulai_kegiatan' => $startDate->format('Y-m-d'),
                                                'tanggal_selesai_kegiatan' => $endDate->format('Y-m-d'),
                                                'jam_mulai' => $firstItem['jam_mulai'] ?? '00:00:00',
                                                'jam_selesai' => $firstItem['jam_selesai'] ?? '23:59:59',
                                                'frekuensi' => $frekuensi,
                                                'pelaksanaan_termasuk_hari_weekend' => true,
                                            ];

                                            // biweekly support
                                            $biweeklyDays = $get('../../biweekly_days');
                                            if ($frekuensi === 4 && $biweeklyDays) {
                                                $payload['biweekly_days'] = $biweeklyDays;
                                            }

                                            $slots = $expander->expandEventSlotsFromPayload($payload);

                                            $index = count($items); // ambil urutan berikutnya

                                            if (!isset($slots[$index])) {
                                                return;
                                            }

                                            $nextSlot = $slots[$index];

                                            $items[] = [
                                                'tanggal_mulai' => $nextSlot->startAt->format('Y-m-d'),
                                                'tanggal_selesai' => $nextSlot->endAt->format('Y-m-d'),
                                                'jam_mulai' => $nextSlot->startAt->format('H:i'),
                                                'jam_selesai' => $nextSlot->endAt->format('H:i'),
                                            ];

                                            $set('tanggalFrekuensiPelaksanaanProject', array_values($items));
                                        });
                                    })
                                    // ->itemLabel('Pelaksanaan event ke - ')
                                    ->table([
                                        TableColumn::make('Event start date'),
                                        TableColumn::make('Event end date'),
                                        TableColumn::make('Jam mulai'),
                                        TableColumn::make('Jam selesai'),
                                    ])

                                    ->schema([
                                        DatePicker::make('tanggal_mulai')
                                            ->label('Event start date')
                                            ->afterStateUpdated(function (Get $get, Set $set) {
                                                if (empty($get('tanggal_mulai'))) {
                                                    $set('tanggal_mulai', $get('tanggal_mulai'));
                                                }
                                            })
                                            ->displayFormat('d M Y')
                                            ->native(false)
                                            ->live(),

                                        DatePicker::make('tanggal_selesai')
                                            ->label('Event end date')
                                            ->afterOrEqual('tanggal_mulai')
                                            ->displayFormat('d M Y')
                                            ->native(false)
                                            ->live(),

                                        TimePicker::make('jam_mulai')
                                            ->label('Jam mulai')

                                            ->seconds(false)
                                            ->live(),

                                        TimePicker::make('jam_selesai')
                                            ->label('Jam selesai')

                                            ->seconds(false)

                                            ->rules([
                                                fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                                    $tanggalMulai = $get('tanggal_mulai');
                                                    $tanggalSelesai = $get('tanggal_selesai');
                                                    $jamMulai = $get('jam_mulai');

                                                    // Pastikan semua data ada sebelum validasi
                                                    if (! $tanggalMulai || ! $tanggalSelesai || ! $jamMulai) {
                                                        return;
                                                    }

                                                    // Logika Utama:
                                                    // Jika Tanggalnya SAMA, maka Jam Selesai harus > Jam Mulai
                                                    if ($tanggalMulai === $tanggalSelesai) {
                                                        // Kita bisa bandingkan string waktu langsung (format H:i)
                                                        if ($value <= $jamMulai) {
                                                            $fail('Jam selesai harus lebih dari jam mulai jika tanggalnya sama.');
                                                        }
                                                    }

                                                    // Jika tanggal selesai > tanggal mulai, jam berapapun valid
                                                    // (Contoh: Mulai 1 Jan 23:00, Selesai 2 Jan 01:00 -> Valid)
                                                },
                                            ]),

                                    ]),
                            ])
                            ->columnSpanFull(),
                        Section::make()
                            ->key('section_target_peserta')
                            ->collapsible()
                            ->collapsed()
                            ->heading(function (Get $get) {

                                $items = $get('sasaran_Peserta') ?? [];

                                $total = collect($items)->sum(function ($item) {
                                    if (is_array($item)) {
                                        return (int) ($item['jumlah_peserta'] ?? 0);
                                    }
                                    if (is_object($item)) {
                                        return (int) ($item->jumlah_peserta ?? 0);
                                    }
                                    return 0;
                                });

                                return "Total peserta: {$total} Peserta";
                            })
                            ->schema([
                                Repeater::make('sasaran_Peserta')
                                    ->addActionLabel('Tambah target peserta')
                                    ->label('Target peserta')
                                    ->relationship('sasaranPeserta')
                                    // ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                                    ->columns(2)
                                    ->schema([
                                        Select::make('id_jenjang')
                                            ->relationship('jenjang', 'jenjang')
                                            ->createOptionModalHeading('Tambah jenjang peserta')
                                            ->createOptionForm([
                                                TextInput::make('jenjang'),
                                            ])
                                            ->preload()
                                            ->searchable()
                                            ->label('Peserta event')
                                            ->live(true)
                                            ->afterStateUpdated(function ($state, $set) {
                                                $kelas = Kelas::where('id_jenjang', $state)->first();
                                                if ($kelas) {
                                                    $set('jumlah_peserta', $kelas->jumlah_peserta_didik);
                                                } else {
                                                    $set('jumlah_peserta', 0);
                                                }
                                            }),
                                        TextInput::make('jumlah_peserta')
                                            ->label('Jumlah peserta')
                                            ->numeric()
                                            ->default(0)
                                            ->live(true),
                                    ])
                                    ->itemNumbers()
                                    ->itemLabel(fn(array $state): ?string => (($state['jumlah_peserta'] ?? null) !== null && ($state['jumlah_peserta'] ?? '') !== '')
                                        ? ($state['jumlah_peserta'] . ' Peserta - Peserta nomor - ')
                                        : 'Peserta nomor - '),
                            ]),
                    ])
                    ->collapsible()
                    ->columnSpanFull()
            ]);
    }
}

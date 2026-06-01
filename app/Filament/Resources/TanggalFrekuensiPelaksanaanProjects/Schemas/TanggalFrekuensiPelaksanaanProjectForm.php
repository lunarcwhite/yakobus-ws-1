<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Schemas;

use App\Models\Kelas;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class TanggalFrekuensiPelaksanaanProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        TextInput::make('nama_sub_kegiatan')
                            ->label('Nama sub event (Opsional)')
                            ->columnSpanFull(),
                        TextInput::make('lokasi_kegiatan')
                            ->placeholder('Optional'),
                        \App\Utils\Formater\EmployeeSelectWithUnitFilter::make(
                            employeeFieldName: 'id_employee',
                            employeeLabel: 'PIC Event',
                            employeeRequired: false,
                            defaultToCurrentUser: true
                        )
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Group::make()
                    ->schema([
                        DatePicker::make('tanggal_mulai')
                            ->label('Event start date')
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                if (empty($get('tanggal_selesai'))) {
                                    $set('tanggal_selesai', $get('tanggal_mulai'));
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
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make()
                    ->collapsible()
                    ->heading(function (Get $get) {

                        $items = $get('sasaranPeserta');

                        $total = collect($items)->sum('jumlah_peserta');

                        return "Total peserta: {$total} Peserta";
                    })
                    ->schema([
                        Repeater::make('sasaranPeserta')
                            ->addActionLabel('Tambah target peserta')
                            ->label('Target peserta')
                            ->relationship('sasaranPeserta')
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
                                    ->live(true),
                            ])
                            ->itemNumbers()
                            ->itemLabel(fn(array $state): ?string => $state['jumlah_peserta'] . " Peserta" . ' - Peserta nomor - ' ?? 'Peserta nomor - '),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

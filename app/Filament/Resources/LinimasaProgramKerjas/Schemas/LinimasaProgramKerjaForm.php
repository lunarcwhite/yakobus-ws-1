<?php

namespace App\Filament\Resources\LinimasaProgramKerjas\Schemas;

use App\Models\AktivitasKunci;
use App\Models\FaseProgramKerja;
use App\Models\ProgramKerja;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Request;

class LinimasaProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {
        $recordId = Request::query('record');

        return $schema->components([
            Section::make('Program kerja')
                ->schema([
                    Select::make('id_program_kerja')
                        ->hiddenLabel()
                        ->searchable()
                        ->relationship('aktivitasKunci.faseProgramKerja.programKerja', 'nama_program_kerja')
                        ->preload()
                        ->live()
                        ->default($recordId)
                        ->disabled($recordId !== null)
                        ->dehydrated(true)
                        ->required(),
                ])
                ->columnSpanFull(),
            Section::make('Daftar kegiatan')
                ->schema([
                    Repeater::make('linimasaProgramKerja')
                        ->reorderable(false)
                        ->label('Aktivitas Kunci')
                        ->addActionLabel('Tambah kegiatan untuk aktivitas kunci lain')
                        ->schema([
                            Select::make('id_aktivitas_kunci')
                                ->label('Aktivitas Kunci')
                                ->disabled(fn(callable $get) => blank($get('../../id_program_kerja')))
                                ->options(function (callable $get) {

                                    $programKerjaId = $get('../../id_program_kerja');

                                    return ProgramKerja::find($programKerjaId)
                                        ?->aktivitasKunci()
                                        ->pluck('aktivitas_kunci', 'aktivitas_kunci.id')
                                        ->toArray() ?? [];
                                })
                                ->createOptionForm(function (callable $get) {
                                    $programKerjaId = $get('../../id_program_kerja');

                                    return [
                                        Select::make('id_fase_program_kerja')
                                            ->label('Fase program kerja')
                                            ->required()
                                            ->options(function () use ($programKerjaId) {
                                                if (! $programKerjaId) {
                                                    return [];
                                                }

                                                return FaseProgramKerja::with('faseAktifitas')
                                                    ->where('id_program_kerja', $programKerjaId)

                                                    ->whereHas('faseAktifitas', function ($query) {
                                                        $query->where('fase', '!=', 'Desain');
                                                    })

                                                    ->get()
                                                    ->mapWithKeys(function ($item) {
                                                        return [$item->id => $item->faseAktifitas->fase ?? '-'];
                                                    })
                                                    ->filter()
                                                    ->toArray();
                                            }),
                                        TextInput::make('aktivitas_kunci')
                                            ->required()
                                            ->label('Aktivitas Kunci')
                                            ->live()
                                            ->columnSpan(1),
                                        TextInput::make('target')
                                            ->label('Target Output Aktivitas')
                                            ->placeholder('100%')
                                            ->required()
                                            ->columnSpan(1),
                                        TextInput::make('output_kunci')
                                            ->label('Satuan Output Aktivitas')
                                            ->required()
                                            ->columnSpan(1),
                                        TextInput::make('keterangan')
                                            ->nullable()
                                            ->placeholder('opsional')
                                            ->label('Keterangan')
                                            ->columnSpanFull(),
                                    ];
                                })
                                ->createOptionUsing(function (array $data): int {
                                    $record = AktivitasKunci::create([
                                        'id_fase_program_kerja' => $data['id_fase_program_kerja'],
                                        'aktivitas_kunci' => $data['aktivitas_kunci'],
                                        'target' => $data['target'],
                                        'output_kunci' => $data['output_kunci'],
                                        'keterangan' => $data['keterangan'] ?? null,
                                        'input_phase' => 'Perencanaan'
                                    ]);

                                    return $record->getKey();
                                })
                                ->required(),
                            Repeater::make('daftarKegiatan')
                                ->hiddenLabel()
                                ->reorderable(false)
                                ->addActionLabel('Tambah kegiatan')
                                ->table([
                                    TableColumn::make('Kegiatan'),
                                    TableColumn::make('PIC'),
                                    TableColumn::make('Rencana Mulai'),
                                    TableColumn::make('Rencana Selesai'),
                                ])
                                ->schema([
                                    TextArea::make('kegiatan')->rows(4),
                                    Select::make('id_employee')
                                        ->label('Aktivitas Kunci')
                                        ->options(function (callable $get) {
                                            $programKerjaId = $get('../../../../id_program_kerja');

                                            if (! $programKerjaId) {
                                                return [];
                                            }

                                            return ProgramKerja::with('panitiaProgramKerja.aktorPanitiaProgramKerja.employee')
                                                ->find($programKerjaId)?->panitiaProgramKerja
                                                ?->flatMap->aktorPanitiaProgramKerja
                                                ->groupBy('id_employee')
                                                ->mapWithKeys(function ($group, $employeeId) {
                                                    $employeeName = optional($group->first()->employee)->nama ?? '-';

                                                    return [
                                                        $employeeId => $employeeName,
                                                    ];
                                                })
                                                ->toArray() ?? [];
                                        })
                                        ->required(),

                                    DatePicker::make('rencana_mulai'),
                                    DatePicker::make('rencana_selesai'),
                                ]),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }
}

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

    protected static function aktivitasKunciOptions(?int $programKerjaId): array
    {
        if (! $programKerjaId) {
            return [];
        }

        return AktivitasKunci::query()
            ->whereHas(
                'faseProgramKerja',
                fn($q) =>
                $q->where('id_program_kerja', $programKerjaId)
            )
            ->whereNotNull('aktivitas_kunci')
            ->pluck('aktivitas_kunci', 'id')
            ->toArray();
    }

    protected static function faseProgramKerjaOptions(?int $programKerjaId): array
    {
        if (! $programKerjaId) {
            return [];
        }

        return FaseProgramKerja::query()
            ->with('faseAktifitas')
            ->where('id_program_kerja', $programKerjaId)
            ->whereHas(
                'faseAktifitas',
                fn($q) =>
                $q->where('fase', '!=', 'Desain')
            )
            ->get()
            ->mapWithKeys(fn($item) => [
                $item->id => $item->faseAktifitas?->fase ?: 'Tidak ada fase',
            ])
            ->toArray();
    }

    protected static function employeeOptions(?int $programKerjaId): array
    {
        if (! $programKerjaId) {
            return [];
        }

        return ProgramKerja::with([
            'panitiaProgramKerja.aktorPanitiaProgramKerja.employee:id,nama'
        ])
            ->find($programKerjaId)
            ?->panitiaProgramKerja
            ?->flatMap->aktorPanitiaProgramKerja
            ->unique('id_employee')
            ->mapWithKeys(fn($item) => [
                $item->id_employee => $item->employee?->nama ?: 'Tanpa Nama',
            ])
            ->toArray() ?? [];
    }

    public static function configure(Schema $schema): Schema
    {
        $recordId = Request::query('record');

        return $schema->components([
            Section::make('Project')
                ->schema([
                    Select::make('id_program_kerja')
                        ->hiddenLabel()
                        ->searchable()
                        ->preload()
                        ->options(
                            fn() =>
                            ProgramKerja::query()
                                ->whereNotNull('nama_program_kerja')
                                ->pluck('nama_program_kerja', 'id')
                                ->toArray()
                        )
                        ->default($recordId)
                        ->disabled($recordId !== null)
                        ->required()
                ])
                ->columnSpanFull(),

            Section::make('Daftar sub activity')
                ->schema([
                    Repeater::make('linimasaProgramKerja')
                        ->reorderable(false)
                        ->label('Activity')
                        ->addActionLabel('Tambah sub activity untuk activity lain')
                        ->schema([

                            Select::make('id_aktivitas_kunci')
                                ->label('Activity')
                                ->disabled(
                                    fn($get) =>
                                    blank($get('../../id_program_kerja'))
                                )
                                ->options(
                                    fn($get) =>
                                    self::aktivitasKunciOptions(
                                        $get('../../id_program_kerja')
                                    )
                                )
                                ->required(),

                            Repeater::make('daftarKegiatan')
                                ->hiddenLabel()
                                ->reorderable(false)
                                ->addActionLabel('Tambah sub activity')
                                ->table([
                                    TableColumn::make('Sub activity'),
                                    TableColumn::make('PIC'),
                                    TableColumn::make('Rencana Mulai'),
                                    TableColumn::make('Rencana Selesai'),
                                ])
                                ->schema([

                                    TextArea::make('kegiatan')
                                        ->rows(4)
                                        ->required(),

                                    Select::make('id_employee')
                                        ->label('PIC')
                                        ->required()
                                        ->options(
                                            fn($get) =>
                                            self::employeeOptions(
                                                $get('../../../../id_program_kerja')
                                            )
                                        ),

                                    DatePicker::make('rencana_mulai')
                                        ->required(),

                                    DatePicker::make('rencana_selesai')
                                        ->required(),
                                ]),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }
}

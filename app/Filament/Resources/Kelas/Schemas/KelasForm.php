<?php

namespace App\Filament\Resources\Kelas\Schemas;

use App\Models\Jenjang;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KelasForm
{
    public static function configureCreate(Schema $schema): Schema
    {
        return $schema->components([
            Placeholder::make('draft_manager')
                ->view('filament.components.draft-manager')
                ->columnSpanFull()
                ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                ->hiddenLabel(),
            Repeater::make('Kelas')
                ->hiddenLabel()
                ->itemLabel(function (array $state): string {
                    $namaKelas = '';
                    if (!empty($state['id_jenjang'])) {
                        $kelas = Jenjang::find($state['id_jenjang']);
                        $namaKelas = $kelas->jenjang ?? '';
                    }

                    return "{$namaKelas}";
                })
                // ->itemLabel(function (array $state): string {
                //     return !empty($state['nama_kelas']) ? $state['nama_kelas'] : '';
                // })
                ->collapsible()
                ->reorderable(false)
                ->cloneable()
                ->addActionLabel('Tambah kelas')
                ->schema([
                    ...static::kelasFields(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function configureEdit(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data kelas')
                ->hiddenLabel()
                ->collapsible()
                ->schema([
                    ...static::kelasFields(),
                ])
                ->columnSpanFull()
        ]);
    }

    private static function kelasFields(): array
    {
        return [
            Group::make()
                ->schema([
                    // TextInput::make('nama_kelas')
                    //     ->required()
                    //     ->live(true),
                    Select::make('id_jenjang')
                        ->label('Nama kelas')
                        ->required()
                        ->live(true)
                        ->relationship('jenjang', 'jenjang'),

                    TextInput::make('jumlah_jp_per_minggu')
                        ->numeric(),

                    TextInput::make('durasi_per_jp')
                        ->label('Durasi per JP (menit)')
                        ->numeric(),
                ])->columns(3),

            Group::make()
                ->schema([
                    TimePicker::make('jam_mulai_sekolah'),
                    TimePicker::make('jam_selesai_sekolah'),
                ])->columns(2),

            Group::make()
                ->schema([
                    TimePicker::make('jam_efektif_mulai_pembelajaran'),
                    TimePicker::make('jam_efektif_selesai_pembelajaran'),
                ])->columns(2),
            Repeater::make('jamIstirahat')
                ->hiddenLabel()
                ->reorderable(false)
                ->addActionLabel('Tambah jam istirahat')
                ->collapsible()
                ->table([
                    TableColumn::make('Jam mulai istirahat'),
                    TableColumn::make('Jam selesai istirahat'),
                ])
                ->schema([
                    TimePicker::make('jam_mulai'),
                    TimePicker::make('jam_selesai'),
                ])
        ];
    }
}

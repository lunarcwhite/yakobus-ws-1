<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\Employee;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class EditPesertaEvent extends EditRecord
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
                Section::make('Peserta event')
                    ->schema([
                        Repeater::make('pesertaEvent')
                            ->relationship('pesertaEvent')
                            ->hiddenLabel()
                            ->reorderable(false)
                            ->addActionLabel('Tambah peserta')
                            ->table([
                                TableColumn::make('Kategori'),
                                TableColumn::make('Peran'),
                                TableColumn::make('Nama'),
                                TableColumn::make('Kelompok'),
                                TableColumn::make('Keterangan'),
                            ])
                            ->compact()
                            ->schema([
                                Select::make('id_internal_eksternal')
                                    ->label('Kategori')
                                    ->relationship('internalEksternal', 'kategori')
                                    ->required(),
                                Select::make('id_kategori_aktor')
                                    ->label('Kategori')
                                    ->relationship('kategoriAktor', 'kategori')
                                    ->required(),
                                TextInput::make('nama')
                                    ->label('Nama aktor')
                                    ->suffixAction(
                                        Action::make('pickEmployee')
                                            ->tooltip('Pilih guru')
                                            ->icon('heroicon-o-users')
                                            ->modalHeading('Pilih aktor')
                                            ->modalSubmitActionLabel('Pilih')
                                            ->modalWidth('lg')
                                            ->schema([
                                                Select::make('id_employee')
                                                    ->label('Pilih aktor')
                                                    ->options(
                                                        Employee::pluck('nama', 'id')
                                                            ->toArray()
                                                    )
                                                    ->preload()
                                                    ->searchable()
                                                    ->required(),
                                            ])
                                            ->action(function (array $data, Set $set) {
                                                $employee = Employee::find($data['id_employee']);
                                                if ($employee) {
                                                    $set('nama', $employee->nama);
                                                }
                                            })
                                    ),
                                TextInput::make('kelompok')
                                    ->placeholder('optional'),
                                Textarea::make('keterangan')
                                    ->label('Keterangan')
                                    ->placeholder('optional')
                                    ->rows(2),
                            ])
                            ->cloneable()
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

        $minTanggal = $record->pesertaEvent()->min('created_at');
        $maxTanggal = $record->pesertaEvent()->max('updated_at');

        // Gunakan updateOrCreate untuk efisiensi
        $record->linimasaProgramKerja()->updateOrCreate(
            // Kriteria pencarian data (unik)
            ['kegiatan' => "Membuat daftar peserta"],

            // Data yang diinsert (jika baru) atau diupdate (jika ada)
            [
                'id_aktivitas_kunci' => null,
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => "Daftar peserta event",
                'aktual_selesai' => $maxTanggal,
                'url_file' => null,
                'status' => true,
                'input_phase' => 'Planning'
            ]
        );
    }
}

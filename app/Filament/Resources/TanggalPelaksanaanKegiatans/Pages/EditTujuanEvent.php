<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanKarakterSpiritual;
use App\Traits\HasLoadDataAction;
use Filament\Actions\Action;
use Filament\Support\Exceptions\Halt;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class EditTujuanEvent extends EditRecord
{
    use HasLoadDataAction;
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
            $this->getLoadDataAction(
                TanggalPelaksanaanKegiatan::class,
                'nama_kegiatan',
                'id_program_kerja',
                [
                    'tujuanEvent' => [
                        'target',
                        'tujuan_event'
                    ],
                    'karakterSpiritualEvent' => [
                        'id_tujuan_karakter_spiritual'
                    ],
                ],
                'tujuanEvent'
            ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]) . '?tab=Tujuan Event';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project')
                    ->collapsible()
                    ->schema([
                        TextEntry::make('programKerja.nama_program_kerja')
                            ->label('Project'),
                        Group::make()
                            ->schema([
                                TextEntry::make('nama_kegiatan')
                                    ->label('Event'),
                                TextEntry::make('employee.nama')
                                    ->hidden(function ($record) {
                                        return $record?->id_employee == null;
                                    })
                                    ->label('PIC Event'),
                            ])->columns(2),
                        RepeatableEntry::make('programKerja.outcome')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Outcome'),
                            ])
                            ->schema([
                                TextEntry::make('outcome')
                                    ->label('Outcome project'),
                            ])
                            ->placeholder('Project tidak memiliki outcome'),
                    ])->columnSpanFull(),
                Section::make()
                    ->collapsible()
                    ->heading('Tujuan event')
                    ->schema([
                        Repeater::make('tujuanEvent')
                            ->addActionLabel('Tambah tujuan event')
                            ->hiddenLabel()
                            ->relationship('tujuanEvent')
                            // ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                            ->table([
                                TableColumn::make('Target (Opsional, diisi jika ada target saja)')
                                    ->width('150px'),
                                TableColumn::make('Tujuan event'),
                            ])
                            ->schema([
                                Textarea::make('target')
                                    ->rows(3)
                                    ->hiddenLabel(),
                                Textarea::make('tujuan_event')
                                    ->rows(3)
                                    ->hiddenLabel(),
                            ])
                    ])->columnSpanFull(),
                Section::make()
                    ->collapsible()
                    ->heading('Karakter yang dituju')
                    ->visible(function ($record) {
                        return $record?->programKerja?->kategoriOutcome?->id_statis === 3;
                    })
                    ->schema([
                        Repeater::make('karakterSpiritualEvent')
                            ->addActionLabel('Tambah karakter yang dituju')
                            ->hiddenLabel()
                            ->relationship('karakterSpiritualEvent')
                            // ->hintIcon('heroicon-m-information-circle', tooltip: 'Need some more information?')
                            ->table([
                                TableColumn::make('Karakter yang dituju'),
                            ])
                            ->schema([
                                Select::make('id_tujuan_karakter_spiritual')
                                    ->preload()
                                    ->required()
                                    ->options(
                                        TujuanKarakterSpiritual::pluck('tujuan', 'id')->toArray()
                                    )
                                    ->hiddenLabel(),
                            ])
                    ])->columnSpanFull(),
            ]);
    }

    protected function beforeSave(): void
    {
        $record = $this->getRecord();

        $isKarakterSpiritual = optional(optional($record->programKerja)->kategoriOutcome)->id_statis === 3;

        if ($isKarakterSpiritual) {
            $formState = $this->form->getRawState();
            $items = $formState['karakterSpiritualEvent'] ?? [];

            if (empty($items)) {
                Notification::make()
                    ->title('Karakter spiritual belum diisi')
                    ->body('Harap pilih satu karakter yang dituju sebelum menyimpan.')
                    ->danger()
                    ->send();

                throw new Halt;
            }
        }
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        // Gunakan updateOrCreate untuk efisiensi
        $record->linimasaProgramKerja()->where('kegiatan', "Membuat tujuan event")->update(
            [
                'aktual_selesai' => now(),
                'status' => 1
            ]
        );
    }
}

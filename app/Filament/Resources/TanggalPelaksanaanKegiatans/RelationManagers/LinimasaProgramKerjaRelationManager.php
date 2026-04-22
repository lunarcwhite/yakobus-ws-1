<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Models\AktivitasKunci;
use App\Models\LinimasaProgramKerja;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Schemas\Components\Group;
use Filament\Resources\Pages\Enums\ContentTabPosition;
use Illuminate\Database\Eloquent\Model;

class LinimasaProgramKerjaRelationManager extends RelationManager
{
    protected static string $relationship = 'linimasaProgramKerja';
    protected static ?string $pluralModelLabel = 'Linimasa event';

    protected static ?string $pluralLabel = 'Linimasa event';

    protected static ?string $title = 'Linimasa event';

    protected static ?string $label = 'Linimasa event';

    public function isReadOnly(): bool
    {
        if (auth()->user()->hasRole(['PIC', 'SUPER_ADMIN'])) {
            return false;
        }

        return true;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()->hasRole(['SUPER_ADMIN', 'PIC']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        Select::make('input_phase')
                            ->required()
                            ->options([
                                'Planning' => 'Planning',
                                'Preparation' => 'Preparation',
                                'Implementation and Monitoring' => 'Implementation and Monitoring',
                                'Reporting and Evaluation' => 'Reporting and Evaluation',
                            ]),
                        Select::make('id_employee')
                            ->label('PIC')
                            ->relationship('employee', 'nama')
                            ->preload()
                            ->searchable(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                DatePicker::make('rencana_mulai')
                    ->displayFormat('d M Y')
                    ->native(false),
                DatePicker::make('rencana_selesai')
                    ->displayFormat('d M Y')
                    ->native(false),
                Textarea::make('kegiatan')
                    ->rows(4),
                Textarea::make('output')
                    ->rows(4),
                DatePicker::make('aktual_selesai')
                    ->displayFormat('d M Y')
                    ->native(false),
                FileUpload::make('url_file')
                    ->label('File (opsional)')
                    ->acceptedFileTypes(['application/pdf']),
                Toggle::make('status')
                    ->label('Status selesai'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('kegiatan')
            ->modifyQueryUsing(
                fn(Builder $query) => $query->with([
                    'aktivitasKunci.faseProgramKerja.faseAktifitas',
                    'employee',
                ])->orderByRaw("
            FIELD(input_phase, 
                'Design', 
                'Planning', 
                'Preparation', 
                'Implementation and Monitoring', 
                'Reporting and Evaluation'
            )
        ")
            )
            ->striped()
            ->columns([
                TextColumn::make('input_phase')
                    ->label('Fase'),

                TextColumn::make('kegiatan')
                    ->label('Kegiatan')
                    ->wrap(),

                TextColumn::make('output')
                    ->wrap(),

                TextColumn::make('rencana_mulai')
                    ->date('d M Y'),
                TextColumn::make('rencana_selesai')
                    ->date('d M Y'),

                TextColumn::make('employee.nama')
                    ->label('PIC'),

                TextColumn::make('aktual_selesai')
                    ->date('d M Y'),

                IconColumn::make('status')->boolean(),
            ])
            ->filters([
                //
            ])
            ->recordUrl(null)
            ->headerActions([
                Action::make('sync')
                    ->label('Tarik data linimasa event')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Tarik Data Linimasa Project?')
                    ->hidden(function () {
                        $idEvent = $this->ownerRecord->id;
                        return LinimasaProgramKerja::whereNotNull('id_aktivitas_kunci')
                            ->where('id_tanggal_pelaksanaan_kegiatan', $idEvent)
                            ->exists();
                    })
                    ->action(function () {
                        $this->syncLinimasa();
                    }),
                CreateAction::make(),
                // AssociateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                // DissociateAction::make(),
                // DeleteAction::make(),
            ]);
        // ->toolbarActions([
        //     BulkActionGroup::make([
        //         DissociateBulkAction::make(),
        //         DeleteBulkAction::make(),
        //     ]),
        // ]);
    }

    protected function syncLinimasa()
    {
        $tanggalId = $this->ownerRecord->id;
        $programKerjaId = $this->ownerRecord->id_program_kerja;
        $employeeId = auth()->user()?->employee?->id;

        $aktivitasList = AktivitasKunci::query()
            ->join('fase_program_kerja', 'aktivitas_kunci.id_fase_program_kerja', '=', 'fase_program_kerja.id')
            ->join('fase_aktifitas', 'fase_program_kerja.id_fase_aktifitas', '=', 'fase_aktifitas.id')
            ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
            ->orderByRaw("
            FIELD(fase_aktifitas.fase, 
                'Design', 
                'Planning', 
                'Preparation', 
                'Implementation and Monitoring', 
                'Reporting and Evaluation'
            )
        ")
            ->select('aktivitas_kunci.*')
            ->with([
                'faseProgramKerja.faseAktifitas',
            ])
            ->get();

        foreach ($aktivitasList as $aktivitas) {
            if ($aktivitas->faseProgramKerja->faseAktifitas->fase == "Design") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        // default dari aktivitas_kunci
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => $aktivitas->created_at,
                        'rencana_selesai' => $aktivitas->updated_at,
                        'aktual_selesai' => $aktivitas->updated_at,
                        'status' => 1,
                        'id_employee' => $employeeId,
                        'input_phase' => $aktivitas->faseProgramKerja->faseAktifitas->fase
                    ]
                );
            } else {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        // default dari aktivitas_kunci
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'status' => 0,
                        'input_phase' => $aktivitas->faseProgramKerja->faseAktifitas->fase
                    ]
                );
            }
        }

        Notification::make()
            ->title('Penarikan data berhasil')
            ->success()
            ->send();
    }
}

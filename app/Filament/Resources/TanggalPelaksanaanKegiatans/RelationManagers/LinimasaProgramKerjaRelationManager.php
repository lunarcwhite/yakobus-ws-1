<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Models\AktivitasKunci;
use App\Models\LinimasaProgramKerja;
use Filament\Actions\Action;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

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
                    ->directory('linimasa')
                    ->disk('public')
                    ->maxSize(12 * 1024)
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
                Action::make('preview_pdf')
                    ->visible(fn($record) => $record->url_file)
                    ->label('Lihat PDF')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->modalHeading('Preview PDF')
                    ->modalContent(fn($record): View => view('filament.components.pdf-preview', [
                        'url' => Storage::url($record->url_file),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Close'))
                    ->modalFooterActions([
                        Action::make('download_pdf')
                            ->label('Download PDF')
                            ->icon('heroicon-o-arrow-down-tray') // Swapped to the standard heroicon v2 download icon
                            ->color('primary')
                            ->action(function ($record) {
                                $path = storage_path('app/public/' . $record->url_file);

                                if (! file_exists($path)) {
                                    Notification::make()
                                        ->title('File tidak ditemukan')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                return response()
                                    ->download($path);
                            }),
                    ]),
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
        // 1. Inisiasi Variabel Dasar
        $record = $this->ownerRecord;
        $tanggalId = $record->id;
        $programKerjaId = $record->id_program_kerja;
        $employeeId = auth()->user()?->employee?->id;

        // Pastikan employee tersedia untuk menghindari error 500 pada proses selanjutnya
        if (!$employeeId) {
            Notification::make()
                ->title('Gagal: Data Employee tidak ditemukan')
                ->danger()
                ->send();
            return;
        }

        // 2. Sync data dari Aktivitas Kunci (Bawaan Asli)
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
            ->with(['faseProgramKerja.faseAktifitas'])
            ->get();

        foreach ($aktivitasList as $aktivitas) {
            $fase = $aktivitas->faseProgramKerja->faseAktifitas->fase;

            if ($fase == "Design") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => $aktivitas->created_at,
                        'rencana_selesai' => $aktivitas->updated_at,
                        'aktual_selesai' => $aktivitas->updated_at,
                        'status' => 1,
                        'id_employee' => $employeeId,
                        'input_phase' => $fase
                    ]
                );
            } else {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'status' => 0,
                        'input_phase' => $fase
                    ]
                );
            }
        }

        // 3. Sync Data Tambahan (Dari fungsi afterSave)
        // Dibuat dalam bentuk array agar rapi dan tidak mengulang kode (DRY)
        $additionalTasks = [
            ['relation' => 'kebutuhanEvent', 'kegiatan' => 'Membuat daftar kebutuhan', 'output' => 'Daftar kebutuhan event'],
            ['relation' => 'daftarMateri', 'kegiatan' => 'Membuat daftar materi event', 'output' => 'Daftar materi event'],
            ['relation' => 'panitiaEvent', 'kegiatan' => 'Membuat daftar panitia', 'output' => 'Daftar panitia event'],
            ['relation' => 'rundownEvent', 'kegiatan' => 'Membuat daftar rundown', 'output' => 'Daftar rundown event'],
            ['relation' => 'daftarSdmNonPanitia', 'kegiatan' => 'Membuat daftar SDM non panitia', 'output' => 'Daftar SDM non panitia event'],
            ['relation' => 'tujuanEvent', 'kegiatan' => 'Membuat tujuan event', 'output' => 'Tujuan event'],
        ];

        foreach ($additionalTasks as $task) {
            $relationName = $task['relation'];

            // Ambil min dan max tanggal. Gunakan null coalescing (?? now()) agar aman jika relasi kosong
            $minTanggal = $record->$relationName()->min('created_at') ?? now();
            $maxTanggal = $record->$relationName()->max('updated_at') ?? now();

            LinimasaProgramKerja::updateOrCreate(
                // Kriteria pencarian ditambahkan id_tanggal... agar data tidak bocor/tertimpa event lain
                [
                    'kegiatan' => $task['kegiatan'],
                    'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                ],
                // Data yang diinsert/update
                [
                    'id_aktivitas_kunci' => null,
                    'id_employee' => $employeeId,
                    'rencana_mulai' => $minTanggal,
                    'rencana_selesai' => $maxTanggal,
                    'output' => $task['output'],
                    'aktual_selesai' => $maxTanggal,
                    'url_file' => null,
                    'status' => 1,
                    'input_phase' => 'Planning'
                ]
            );
        }

        // 4. Notifikasi Sukses
        Notification::make()
            ->title('Penarikan data berhasil')
            ->success()
            ->send();
    }
}

<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Models\AktivitasKunci;
use App\Models\LinimasaProgramKerja;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Hidden;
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
use App\Models\QuartalDate;
use Illuminate\Support\Carbon;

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
                            ->label('Phase')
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
                Hidden::make('status'),
                Hidden::make('aktual_selesai'),
                FileUpload::make('url_file')
                    ->label('File')
                    ->directory('linimasa')
                    ->belowContent('Maximum file size: 12 MB')
                    ->disk('public')
                    ->maxSize(12 * 1024)
                    ->acceptedFileTypes(['application/pdf'])
                    ->validationMessages([
                        'max' => 'Ukuran file terlalu besar. Silakan unggah file yang lebih kecil dari 12MB.',
                        'mimetypes' => 'Hanya file PDF yang diperbolehkan.',

                    ])
                    ->live() // Memicu update setiap kali ada perubahan pada file
                    ->afterStateUpdated(function ($set, $state) {
                        // $state akan berisi data file jika ada, atau null jika file dihapus/kosong
                        if ($state) {
                            // Jika ada file yang diunggah
                            $set('aktual_selesai', now());
                            $set('status', 1);
                        } else {
                            // Jika file kosong / dihapus
                            $set('aktual_selesai', null);
                            $set('status', 0);
                        }
                    })
                    ->columnSpanFull(),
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
                    ->wrap()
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
                    ->label('Lihat Output')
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
                DeleteAction::make(),

                // DissociateAction::make(),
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

        // Pastikan employee tersedia untuk menghindari error 500
        if (!$employeeId) {
            Notification::make()
                ->title('Gagal: Data Employee tidak ditemukan')
                ->danger()
                ->send();
            return;
        }

        // 3. Sync Data Tambahan
        $tanggalMulaiEvent = $record->tanggal_mulai_kegiatan;
        $tanggalSelesaiEvent = $record->tanggal_selesai_kegiatan;

        // Catatan: Biasanya logika mencari rentang tanggal adalah: tanggal_mulai <= event dan tanggal_selesai >= event
        $quartalDate = QuartalDate::where('tanggal_mulai', '<=', $tanggalMulaiEvent)
            ->where('tanggal_selesai', '>=', $tanggalMulaiEvent)
            ->first();

        $additionalTasks = [
            ['kegiatan' => 'Membuat tujuan event', 'output' => 'Tujuan event', 'input_phase' => 'Planning'],
            ['kegiatan' => 'Pelaksanaan event ' . $this->ownerRecord->nama_kegiatan, 'output' => 'Dokumentasi pelaksanaan event', 'input_phase' => 'Implementation and Monitoring', 'rencana_mulai' => $tanggalMulaiEvent, 'rencana_selesai' => $tanggalSelesaiEvent],
            ['kegiatan' => 'Membuat daftar materi event', 'output' => 'Daftar materi event', 'input_phase' => 'Planning'],
            ['kegiatan' => 'Membuat daftar panitia', 'output' => 'Daftar panitia event', 'input_phase' => 'Planning'],
            ['kegiatan' => 'Membuat daftar kebutuhan', 'output' => 'Daftar kebutuhan event', 'input_phase' => 'Planning'],
            ['kegiatan' => 'Membuat daftar rundown', 'output' => 'Daftar rundown event', 'input_phase' => 'Planning'],
            ['kegiatan' => 'Membuat daftar SDM non panitia', 'output' => 'Daftar SDM non panitia event', 'input_phase' => 'Planning'],
        ];

        foreach ($additionalTasks as $task) {
            $minTanggal = null;
            $maxTanggal = null;

            // Cek apakah tanggal sudah ditentukan secara manual di array (contoh: untuk Implementation)
            if (isset($task['rencana_mulai']) && isset($task['rencana_selesai'])) {
                $minTanggal = $task['rencana_mulai'];
                $maxTanggal = $task['rencana_selesai'];
            }
            // Logika khusus untuk Planning berdasarkan QuartalDate
            elseif ($task['input_phase'] === 'Planning' && $quartalDate) {
                $minTanggal = Carbon::parse($quartalDate->tanggal_mulai)->subMonth();
                $maxTanggal = Carbon::parse($quartalDate->tanggal_mulai)->subWeek();
            }
            // Fallback jika QuartalDate tidak ditemukan (menghindari error null database)
            else {
                $minTanggal = now();
                $maxTanggal = now();
            }

            LinimasaProgramKerja::updateOrCreate(
                [
                    'kegiatan' => $task['kegiatan'],
                    'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                ],
                [
                    'id_aktivitas_kunci' => null,
                    'id_employee' => $employeeId,
                    'rencana_mulai' => $minTanggal,
                    'rencana_selesai' => $maxTanggal,
                    'output' => $task['output'],
                    'url_file' => null,
                    'status' => 0,
                    // Mengambil input_phase dinamis dari array, jangan di-hardcode 'Planning'
                    'input_phase' => $task['input_phase']
                ]
            );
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
            } else if ($fase == "Planning") {
                LinimasaProgramKerja::firstOrCreate(
                    [
                        'id_aktivitas_kunci' => $aktivitas->id,
                        'id_tanggal_pelaksanaan_kegiatan' => $tanggalId,
                    ],
                    [
                        'kegiatan' => $aktivitas->aktivitas_kunci,
                        'output' => $aktivitas->output_kunci,
                        'rencana_mulai' => Carbon::parse($quartalDate->tanggal_mulai)->subMonth(),
                        'rencana_selesai' => Carbon::parse($quartalDate->tanggal_mulai)->subWeek(),
                        'status' => 0,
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

        Notification::make()
            ->title('Penarikan data berhasil')
            ->success()
            ->send();
    }
}

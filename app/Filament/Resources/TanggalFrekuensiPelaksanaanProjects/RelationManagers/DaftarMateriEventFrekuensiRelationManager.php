<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\DaftarMateriEventFrekuensiPersiapan;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Columns\IconColumn;
use Filament\Support\Icons\Heroicon;

class DaftarMateriEventFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'daftarMateriPersiapan';

    protected static ?string $title = 'Daftar Materi';

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $linimasa = $ownerRecord->linimasaProgramKerja()
            ->where('kegiatan', 'Validasi daftar materi event')
            ->first();
        $isValidated = $linimasa?->status === 1;

        $hasPlanningData = $ownerRecord->daftarMateri()->exists();

        return Tab::make('Daftar Materi')
            ->badge($hasPlanningData ? '✓' : 'i')
            ->badgeColor($hasPlanningData ? 'success' : 'gray')
            ->badgeTooltip($isValidated
                ? 'Data sudah divalidasi'
                : ($hasPlanningData ? 'Data diisi di fase Planning (Belum divalidasi)' : 'Belum ada data di fase Planning (Belum divalidasi)'))
            ->icon($isValidated ? 'heroicon-o-check-badge' : 'heroicon-o-book-open');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->daftarMateriPersiapan()->exists()
            || $ownerRecord->daftarMateri()->exists()
            || $ownerRecord->linimasaProgramKerja()
                ->where('kegiatan', 'Validasi daftar materi event')
                ->exists();
    }

    public function isReadOnly(): bool
    {
        if (auth()->user()?->employee?->id == $this->ownerRecord->id_employee || auth()->user()?->hasRole('SUPER_ADMIN')) {
            return false;
        }

        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Textarea::make('materi')
                    ->live(true)
                    ->rows(3),
                Textarea::make('deskripsi')
                    ->rows(7),
                FileUpload::make('attachment')
                    ->label('File')
                    ->directory('materi')
                    ->belowContent('Maximum file size 12 MB dengan format PDF')
                    ->disk('public')
                    ->maxSize(12 * 1024)
                    ->acceptedFileTypes(['application/pdf'])
                    ->validationMessages([
                        'max' => 'Ukuran file terlalu besar. Silakan unggah file yang lebih kecil dari 12MB.',
                        'mimetypes' => 'Hanya file PDF yang diperbolehkan.',

                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('materi')
            ->emptyStateActions([
                Action::make('sync')
                    ->label('Sinkronisasi data materi')
                    ->icon('heroicon-m-arrow-path')
                    ->button()
                    ->action(function () {
                        $record = $this->getOwnerRecord();

                        DB::transaction(function () use ($record) {
                            //Copy current data
                            $currentMateris = $record->daftarMateri()->get();

                            foreach ($currentMateris as $current) {
                                DaftarMateriEventFrekuensiPersiapan::create([
                                    'id_tgl_frekuensi' => $record->id,
                                    'id_original' => $current->id,
                                    'id_output_outcome' => $current->id_output_outcome,
                                    'materi' => $current->materi,
                                    'deskripsi' => $current->deskripsi,
                                    'keterangan' => $current->keterangan,
                                ]);
                            }
                        });

                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Berhasil disinkronkan')
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                TextColumn::make('materi')
                    ->label('Materi'),
                TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->multiLineFormat()
                    ->placeholder('-'),
                TextColumn::make('attachment')
                    ->formatStateUsing(function ($state) {
                        if ($state == null) {
                            return 'Belum mengunggah materi';
                        }

                        return "Materi sudah di unggah";
                    })
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'materi',
                    'deskripsi',
                ],
            ))
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('validate_data')
                    ->label('Validasi Data')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi data materi?')
                    ->modalDescription('Validasi data ini untuk menyelesaikan kegiatan di linimasa.')
                    ->action(function () {
                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Data materi berhasil divalidasi')
                            ->success()
                            ->send();
                    }),
                CreateAction::make()
                    ->label('Tambah materi')
                    ->after(fn() => $this->updateLinimasa()),
            ])
            ->recordActions([
                Action::make('preview_pdf')
                    ->visible(fn($record) => $record->attachment)
                    ->label('Lihat materi')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->modalHeading('Preview Materi')
                    ->modalContent(fn($record): View => view('filament.components.attachment-preview', [
                        'url' => Storage::url($record->attachment),
                        'title' => $record->nama_materi ?? 'Materi',
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Close'))
                    ->modalFooterActions([
                        Action::make('download_pdf')
                            ->label('Download PDF')
                            ->icon('heroicon-o-arrow-down-tray') // Swapped to the standard heroicon v2 download icon
                            ->color('primary')
                            ->action(function ($record) {
                                $disk = Storage::disk('public');

                                if (! $disk->exists($record->attachment)) {
                                    Notification::make()
                                        ->title('File tidak ditemukan')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                return response()
                                    ->download($disk->path($record->attachment));
                            }),
                    ]),
                EditAction::make()
                    ->after(fn() => $this->updateLinimasa()),
                DeleteAction::make()
                    ->after(fn() => $this->updateLinimasa()),
            ]);
    }

    protected function updateLinimasa(): void
    {
        $this->getOwnerRecord()->linimasaProgramKerja()
            ->where('kegiatan', 'Validasi daftar materi event')
            ->update([
                'aktual_selesai' => now(),
                'status' => 1,
            ]);

        $this->dispatch('linimasaUpdated');
    }
}

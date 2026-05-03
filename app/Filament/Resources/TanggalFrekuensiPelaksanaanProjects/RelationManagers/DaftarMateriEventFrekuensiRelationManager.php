<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\DaftarMateriEventFrekuensiPersiapan;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\HeaderAction;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DaftarMateriEventFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'daftarMateriPersiapan';

    protected static ?string $title = 'Daftar Materi';

    public function isReadOnly(): bool
    {
        return false;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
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

                        Notification::make()
                            ->title('Berhasil disinkronkan')
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                TextColumn::make('materi')
                    ->label('Materi')
                    ->limit(50),
                TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->multiLineFormat()
                    ->limit(50)
                    ->placeholder('-'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah materi'),
            ])
            ->recordActions([
                Action::make('preview_pdf')
                    ->visible(fn($record) => $record->attachment)
                    ->label('Lihat materi')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->modalHeading('Preview PDF')
                    ->modalContent(fn($record): View => view('filament.components.pdf-preview', [
                        'url' => Storage::url($record->attachment),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Close'))
                    ->modalFooterActions([
                        Action::make('download_pdf')
                            ->label('Download PDF')
                            ->icon('heroicon-o-arrow-down-tray') // Swapped to the standard heroicon v2 download icon
                            ->color('primary')
                            ->action(function ($record) {
                                $path = storage_path('app/public/' . $record->attachment);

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
            ]);
    }
}

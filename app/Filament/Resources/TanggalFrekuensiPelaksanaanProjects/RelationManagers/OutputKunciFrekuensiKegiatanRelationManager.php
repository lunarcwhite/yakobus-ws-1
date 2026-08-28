<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Schemas\Schema;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;
use App\Models\KegiatanOutputKunci;
use App\Models\OutputKunciFrekuensiKegiatan;
use Filament\Actions\Action;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OutputKunciFrekuensiKegiatanRelationManager extends RelationManager
{
    protected static string $relationship = 'outputKunciFrekuensiKegiatan';

    protected static ?string $title = 'Output Kunci';

    public function isReadOnly(): bool
    {
        if (auth()->user()?->employee?->id == $this->ownerRecord->id_employee || auth()->user()?->hasRole('SUPER_ADMIN')) {
            return false;
        }
        return true;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return Tab::make('Output Kunci')
            ->icon('heroicon-o-key');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Textarea::make('target')
                    ->rows(3)
                    ->label('Target'),
                Textarea::make('output_kunci')
                    ->label('Output Kunci')
                    ->rows(3),
                Textarea::make('aktual')
                    ->rows(3)
                    ->label('Aktual'),
                FileUpload::make('attachment')
                    ->label('Attachment')
                    ->directory('output-kunci-attachments')
                    ->belowContent('Maximum file size 12 MB dengan format PDF')
                    ->disk('public')
                    ->maxSize(12 * 1024)
                    ->acceptedFileTypes(['application/pdf'])
                    ->validationMessages([
                        'max' => 'Ukuran file terlalu besar. Silakan unggah file yang lebih kecil dari 12MB.',
                        'mimetypes' => 'Hanya file PDF yang diperbolehkan.',
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('output_kunci')
            ->emptyStateActions([
                Action::make('sync')
                    ->label('Sinkronisasi data output kunci')
                    ->icon('heroicon-m-arrow-path')
                    ->button()
                    ->action(function () {
                        $record = $this->getOwnerRecord();

                        DB::transaction(function () use ($record) {
                            $currentOutputs = KegiatanOutputKunci::where('id_tgl_event', $record->id_tanggal_pelaksanaan_kegiatan)
                                ->with('outputOutcome')
                                ->get();

                            foreach ($currentOutputs as $current) {
                                if ($current->outputOutcome) {
                                    OutputKunciFrekuensiKegiatan::create([
                                        'id_tgl_frekuensi' => $record->id,
                                        'target' => $current->outputOutcome->target,
                                        'output_kunci' => $current->outputOutcome->output_outcome,
                                    ]);
                                }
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
                TextColumn::make('target')
                    ->label('Target')
                    ->multiLineFormat(),
                TextColumn::make('output_kunci')
                    ->multiLineFormat()
                    ->label('Output Kunci'),
                TextColumn::make('attachment')
                    ->label('Attachment')
                    ->formatStateUsing(function ($state) {
                        if ($state == null) {
                            return 'Belum mengunggah file';
                        }
                        return "File sudah di unggah";
                    }),
                TextColumn::make('aktual')
                    ->label('Aktual')
                    ->multiLineFormat()
                    ->placeholder('-'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->after(fn() => $this->updateLinimasa()),
            ])
            ->recordActions([
                Action::make('preview_pdf')
                    ->visible(fn($record) => $record->attachment)
                    ->label('Lihat file')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->modalHeading('Preview Lampiran')
                    ->modalContent(fn($record): View => view('filament.components.attachment-preview', [
                        'url' => Storage::url($record->attachment),
                        'title' => $record->nama_output ?? 'Output Kunci',
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Close'))
                    ->modalFooterActions([
                        Action::make('download_pdf')
                            ->label('Download PDF')
                            ->icon('heroicon-o-arrow-down-tray')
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
                EditAction::make()
                    ->after(fn() => $this->updateLinimasa()),
                DeleteAction::make()
                    ->after(fn() => $this->updateLinimasa()),
            ]);
    }

    protected function updateLinimasa(): void
    {
        $record = $this->getOwnerRecord();
        $outputs = $record->outputKunciFrekuensiKegiatan()->get();

        $allFilled = $outputs->isNotEmpty() && $outputs->every(fn($item) => !empty($item->aktual));

        $employeeId = $record->id_employee ?? auth()->user()?->employee?->id;

        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;
        $minTanggal = $tanggalMulai ? \Illuminate\Support\Carbon::parse($tanggalMulai)->subMonth() : null;
        $maxTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->subWeeks() : null;

        \App\Models\LinimasaEventFrekuensi::updateOrCreate(
            [
                'id_tgl_frekuensi' => $record->id,
                'kegiatan' => 'Update Output Kunci',
                'input_phase' => 'Implementation and Monitoring',
            ],
            [
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => 'Output kunci terupdate',
                'status' => $allFilled ? 1 : 0,
                'aktual_selesai' => $allFilled ? now() : null,
                'slug' => "{$record->id}/pelaksanaan?relation=output_kunci",
            ]
        );

        $this->dispatch('linimasaUpdated');
    }
}

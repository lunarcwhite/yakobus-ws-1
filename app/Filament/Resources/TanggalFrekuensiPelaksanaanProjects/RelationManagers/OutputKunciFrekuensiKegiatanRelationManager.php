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
use App\Models\OutputOutcome;
use App\Models\User;
use Filament\Actions\Action;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OutputKunciFrekuensiKegiatanRelationManager extends RelationManager
{
    protected static string $relationship = 'outputKunciFrekuensiKegiatan';

    protected static ?string $title = 'Output Kunci';

    protected ?array $cachedDeletedOutputs = null;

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
            ->description(function () {
                $deletedCount = count($this->getDeletedOutputsFromPlanning());
                if ($deletedCount > 0) {
                    return "⚠️ Perhatian: Terdapat {$deletedCount} item output kunci yang dihapus dari fase Perencanaan. Klik tombol 'Riwayat Output Dihapus' di atas untuk melihat rincian audit log.";
                }
                return null;
            })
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
                                $targetVal = $current->outputOutcome?->target ?? $current->target;
                                $outputVal = $current->outputOutcome?->output_outcome ?? $current->output_kunci;

                                if (!empty($targetVal) || !empty($outputVal)) {
                                    OutputKunciFrekuensiKegiatan::create([
                                        'id_tgl_frekuensi' => $record->id,
                                        'id_output_outcome' => $current->id_output_outcome,
                                        'target' => $targetVal,
                                        'output_kunci' => $outputVal,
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
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'target',
                    'output_kunci',
                    'aktual',
                ],
            ))
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('riwayat_output_dihapus')
                    ->label(fn() => 'Riwayat Output Dihapus' . (count($this->getDeletedOutputsFromPlanning()) > 0 ? ' (' . count($this->getDeletedOutputsFromPlanning()) . ')' : ''))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->badge(fn() => count($this->getDeletedOutputsFromPlanning()) ?: null)
                    ->badgeColor('danger')
                    ->visible(fn() => count($this->getDeletedOutputsFromPlanning()) > 0)
                    ->modalHeading('Riwayat Output Kunci yang Dihapus dari Perencanaan')
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Tutup'))
                    ->modalContent(fn(): View => view('filament.components.riwayat-output-dihapus-modal', [
                        'deleted' => $this->getDeletedOutputsFromPlanning(),
                        'event' => $this->getOwnerRecord()->tanggalPelaksanaanKegiatan,
                    ])),
                Action::make('sync_perencanaan')
                    ->label('Perbarui dari Perencanaan')
                    ->icon('heroicon-m-arrow-path')
                    ->color('gray')
                    ->visible(fn() => !$this->isReadOnly() && KegiatanOutputKunci::where('id_tgl_event', $this->getOwnerRecord()->id_tanggal_pelaksanaan_kegiatan)->exists())
                    ->requiresConfirmation()
                    ->modalHeading('Sinkronkan Redaksi Output Kunci')
                    ->modalDescription('Apakah Anda yakin ingin memperbarui redaksi Target dan Output Kunci dari data Perencanaan terbaru? Nilai aktual dan lampiran file yang sudah diunggah tidak akan hilang.')
                    ->action(function () {
                        $record = $this->getOwnerRecord();
                        $targetOutputs = KegiatanOutputKunci::where('id_tgl_event', $record->id_tanggal_pelaksanaan_kegiatan)
                            ->with('outputOutcome')
                            ->get();

                        DB::transaction(function () use ($record, $targetOutputs) {
                            foreach ($targetOutputs as $target) {
                                $targetVal = $target->outputOutcome?->target ?? $target->target;
                                $outputVal = $target->outputOutcome?->output_outcome ?? $target->output_kunci;

                                if (empty($targetVal) && empty($outputVal)) {
                                    continue;
                                }

                                $existing = $record->outputKunciFrekuensiKegiatan->first(function ($actual) use ($target) {
                                    return \App\Utils\Event\OutputKunciHelper::isMatch($actual, $target);
                                });

                                if ($existing) {
                                    $existing->update([
                                        'id_output_outcome' => $target->id_output_outcome,
                                        'target' => $targetVal,
                                        'output_kunci' => $outputVal,
                                    ]);
                                } else {
                                    OutputKunciFrekuensiKegiatan::create([
                                        'id_tgl_frekuensi' => $record->id,
                                        'id_output_outcome' => $target->id_output_outcome,
                                        'target' => $targetVal,
                                        'output_kunci' => $outputVal,
                                    ]);
                                }
                            }
                        });

                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Data redaksi Output Kunci berhasil diselaraskan dengan fase perencanaan.')
                            ->success()
                            ->send();
                    }),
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

    public function getDeletedOutputsFromPlanning(): array
    {
        if ($this->cachedDeletedOutputs !== null) {
            return $this->cachedDeletedOutputs;
        }

        $record = $this->getOwnerRecord();
        $eventId = $record?->id_tanggal_pelaksanaan_kegiatan;

        if (!$eventId) {
            return $this->cachedDeletedOutputs = [];
        }

        $logs = DB::table('activity_log')
            ->where('subject_type', KegiatanOutputKunci::class)
            ->where('event', 'deleted')
            ->orderBy('id', 'desc')
            ->get();

        $deleted = [];
        foreach ($logs as $log) {
            $props = json_decode($log->properties, true) ?? [];
            $old = $props['old'] ?? $props['attributes'] ?? [];

            $evLogId = $old['Tgl Event'] ?? $old['id_tgl_event'] ?? null;
            if ((int) $evLogId !== (int) $eventId) {
                continue;
            }

            $namaOutput = trim($old['Output Outcome'] ?? $old['output_outcome'] ?? $old['Output Kunci'] ?? $old['output_kunci'] ?? '');
            if ($namaOutput === '' && !empty($old['id_output_outcome'])) {
                $namaOutput = OutputOutcome::find($old['id_output_outcome'])?->output_kunci ?? '';
            }
            if ($namaOutput === '') {
                $namaOutput = 'Output #' . ($old['Id'] ?? $log->subject_id ?? 'Unknown');
            }

            $target = $old['Target'] ?? $old['target'] ?? '-';

            $causerName = 'Sistem';
            if ($log->causer_id) {
                $user = User::find($log->causer_id);
                $causerName = $user?->name ?? "User #{$log->causer_id}";
            }

            $deleted[] = [
                'id' => $log->id,
                'nama_output' => $namaOutput,
                'target' => $target ?: '-',
                'deleted_at' => Carbon::parse($log->created_at)->format('d M Y H:i'),
                'causer_name' => $causerName,
            ];
        }

        return $this->cachedDeletedOutputs = $deleted;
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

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
use App\Models\TujuanEvent;
use App\Models\KarakterSpiritualEvent;
use App\Models\TujuanEventFrekuensi;
use Filament\Actions\Action;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TujuanEventFrekuensiRelationManager extends RelationManager
{
    protected static string $relationship = 'tujuanEventFrekuensi';

    protected static ?string $title = 'Tujuan Event';

    public function isReadOnly(): bool
    {
        $user = auth()->user();
        if ($user->hasRole('SUPER_ADMIN')) {
            return false;
        }

        if ($user->employee && $user->employee->id == $this->ownerRecord->id_employee) {
            return false;
        }

        return true;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return Tab::make('Tujuan Event')
            ->icon('heroicon-o-trophy');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Textarea::make('tujuan_event')
                    ->label('Tujuan Event')
                    ->rows(3),
                Textarea::make('target')
                    ->label('Target')
                    ->rows(3),
                Textarea::make('aktual')
                    ->label('Aktual')
                    ->rows(3),
                FileUpload::make('attachment')
                    ->label('Attachment')
                    ->directory('tujuan-event-attachments')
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
            ->recordTitleAttribute('tujuan_event')
            ->emptyStateActions([
                Action::make('sync')
                    ->label('Sinkronisasi data tujuan event')
                    ->icon('heroicon-m-arrow-path')
                    ->button()
                    ->hidden(fn() => $this->isReadOnly())
                    ->action(function () {
                        $record = $this->getOwnerRecord();

                        DB::transaction(function () use ($record) {
                            // 1. Ambil dari TujuanEvent
                            $tujuanEvents = TujuanEvent::where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan)->get();
                            foreach ($tujuanEvents as $te) {
                                TujuanEventFrekuensi::create([
                                    'id_tgl_event_frekuensi' => $record->id,
                                    'target' => $te->target,
                                    'tujuan_event' => $te->tujuan_event,
                                ]);
                            }

                            // 2. Ambil dari KarakterSpiritualEvent
                            $spiritualEvents = KarakterSpiritualEvent::where('id_tgl_event', $record->id_tanggal_pelaksanaan_kegiatan)
                                ->with('tujuanKarakterSpiritual')
                                ->get();
                            foreach ($spiritualEvents as $se) {
                                if ($se->tujuanKarakterSpiritual) {
                                    TujuanEventFrekuensi::create([
                                        'id_tgl_event_frekuensi' => $record->id,
                                        'target' => null,
                                        'tujuan_event' => $se->tujuanKarakterSpiritual->tujuan, // Map to tujuan_event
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
                TextColumn::make('tujuan_event')
                    ->multiLineFormat()
                    ->label('Tujuan Event'),
                TextColumn::make('target')
                    ->label('Target')
                    ->placeholder('-'),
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
                    ->placeholder('-'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'tujuan_event',
                    'target',
                    'aktual',
                ],
            ))
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
            ])
            ->recordActions([
                Action::make('preview_pdf')
                    ->visible(fn($record) => $record->attachment)
                    ->label('Lihat file')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->modalHeading('Preview Lampiran')
                    ->modalContent(fn($record): View => view('filament.components.attachment-preview', [
                        'url' => Storage::disk('public')->url($record->attachment),
                        'title' => $record->tujuan_event ?? 'Tujuan Event',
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

                                return response()->download($disk->path($record->attachment));
                            }),
                    ]),
                EditAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
                DeleteAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
            ]);
    }

    protected function updateLinimasa(): void
    {
        $record = $this->getOwnerRecord();
        $tujuans = $record->tujuanEventFrekuensi()->get();

        $allUploaded = $tujuans->isNotEmpty() && $tujuans->every(fn($item) => !empty($item->attachment));

        $employeeId = $record->id_employee ?? auth()->user()?->employee?->id;

        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;
        $minTanggal = $tanggalMulai ? \Illuminate\Support\Carbon::parse($tanggalMulai)->subMonth() : null;
        $maxTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->subWeeks() : null;

        \App\Models\LinimasaEventFrekuensi::updateOrCreate(
            [
                'id_tgl_frekuensi' => $record->id,
                'kegiatan' => 'Update Hasil Tujuan Event',
                'input_phase' => 'Implementation and Monitoring',
            ],
            [
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => 'Hasil tujuan event terupdate',
                'status' => $allUploaded ? 1 : 0,
                'aktual_selesai' => $allUploaded ? now() : null,
                'slug' => "{$record->id}/pelaksanaan?relation=tujuan_event",
            ]
        );

        $this->dispatch('linimasaUpdated');
    }
}

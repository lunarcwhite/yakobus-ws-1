<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Filament\Tables\HeaderActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Grouping\Group;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\SasaranPesertaEventFrekuensi;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class KehadiranPesertaRelationManager extends RelationManager
{
    protected static string $relationship = 'rincianPeserta';

    protected static ?string $title = 'Kehadiran Peserta';

    public function isReadOnly(): bool
    {
        if (auth()->user()?->employee?->id == $this->ownerRecord->id_employee || auth()->user()?->hasRole('SUPER_ADMIN')) {
            return false;
        }
        return true;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $hasProof = !empty($ownerRecord->bukti_kehadiran);
        $hasRealisasiSasaran = $ownerRecord->sasaranPeserta()->whereNotNull('realisasi_peserta')->exists();
        $hasRincianKehadiran = $ownerRecord->rincianPeserta()->exists() && $ownerRecord->rincianPeserta()->where('kehadiran', 1)->exists();

        $isDone = $hasProof || $hasRealisasiSasaran || $hasRincianKehadiran;

        return Tab::make('Kehadiran Peserta')
            ->badge($isDone ? '✓' : 'i')
            ->badgeColor($isDone ? 'success' : 'gray')
            ->badgeTooltip($isDone ? 'Kehadiran peserta sudah diisi atau bukti terunggah' : 'Belum mengisi kehadiran atau mengunggah bukti')
            ->icon('heroicon-o-check-badge');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama_peserta')
            ->modifyQueryUsing(fn(Builder $query) => $query->with('kategoriAktor'))
            ->description(fn() => view('filament.components.kehadiran-rekap', [
                'rekap' => $this->getOwnerRecord()->rincianPeserta()
                    ->select('id_kategori_aktor', 'jenjang')
                    ->selectRaw('count(*) as target')
                    ->selectRaw('sum(case when kehadiran = 1 then 1 else 0 end) as aktual')
                    ->groupBy('id_kategori_aktor', 'jenjang')
                    ->with('kategoriAktor')
                    ->get(),
                'record' => $this->getOwnerRecord(),
            ]))
            ->columns([
                TextColumn::make('kategoriAktor.kategori')
                    ->label('Kategori')
                    ->sortable(),
                TextColumn::make('jenjang')
                    ->label('Jenjang')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('nama_peserta')
                    ->label('Nama Peserta')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                CheckboxColumn::make('kehadiran')
                    ->label('Ceklis Kehadiran')
                    ->alignCenter()
                    ->disabled(fn() => $this->isReadOnly())
                    ->afterStateUpdated(function () {
                        $this->updateLinimasa();
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'kategoriAktor.kategori',
                    'jenjang',
                    'nama_peserta',
                ],
            ))
            ->groups([
                Group::make('kategoriAktor.kategori')
                    ->label('Kategori')
                    ->collapsible(),
                Group::make('jenjang')
                    ->label('Jenjang')
                    ->collapsible(),
            ])
            ->defaultGroup('kategoriAktor.kategori')
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('update_realisasi_peserta')
                    ->label(fn() => $this->getOwnerRecord()->sasaranPeserta()->whereNotNull('realisasi_peserta')->exists() ? 'Update Realisasi Peserta' : 'Input Realisasi Peserta')
                    ->icon('heroicon-m-pencil-square')
                    ->color('primary')
                    ->hidden(fn() => $this->isReadOnly())
                    ->visible(fn() => $this->getOwnerRecord()->sasaranPeserta()->exists())
                    ->modalHeading('Input Realisasi Kehadiran Peserta')
                    ->modalDescription('Masukkan jumlah kehadiran aktual (realisasi) dari target sasaran peserta.')
                    ->modalSubmitActionLabel('Simpan Realisasi')
                    ->schema(function () {
                        $sasaranList = $this->getOwnerRecord()->sasaranPeserta()->with('jenjang')->get();
                        $components = [];
                        foreach ($sasaranList as $index => $sp) {
                            $label = ($sp->jenjang?->jenjang ? "Jenjang {$sp->jenjang->jenjang}" : "Sasaran #" . ($index + 1))
                                . " — Target: {$sp->jumlah_peserta} Peserta";
                            $components[] = TextInput::make("realisasi_{$sp->id}")
                                ->label($label)
                                ->numeric()
                                ->minValue(0)
                                ->default($sp->realisasi_peserta ?? $sp->jumlah_peserta)
                                ->required();
                        }
                        return $components;
                    })
                    ->fillForm(function () {
                        $sasaranList = $this->getOwnerRecord()->sasaranPeserta()->get();
                        $data = [];
                        foreach ($sasaranList as $sp) {
                            $data["realisasi_{$sp->id}"] = $sp->realisasi_peserta ?? $sp->jumlah_peserta;
                        }
                        return $data;
                    })
                    ->action(function (array $data) {
                        $sasaranList = $this->getOwnerRecord()->sasaranPeserta()->get();
                        foreach ($sasaranList as $sp) {
                            if (array_key_exists("realisasi_{$sp->id}", $data)) {
                                $sp->update([
                                    'realisasi_peserta' => (int) $data["realisasi_{$sp->id}"],
                                ]);
                            }
                        }
                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Realisasi peserta berhasil disimpan')
                            ->success()
                            ->send();
                    }),

                HeaderActionGroup::make('Pengisian Massal', [
                    Action::make('salin_target_peserta')
                        ->label('Salin Target ke Realisasi')
                        ->icon('heroicon-m-clipboard-document-check')
                        ->color('gray')
                        ->hidden(fn() => $this->isReadOnly())
                        ->visible(fn() => $this->getOwnerRecord()->sasaranPeserta()->exists())
                        ->requiresConfirmation()
                        ->modalHeading('Salin Target ke Realisasi Peserta?')
                        ->modalDescription('Apakah Anda yakin ingin menyalin seluruh jumlah target peserta ke kolom realisasi?')
                        ->action(function () {
                            $sasaranList = $this->getOwnerRecord()->sasaranPeserta()->get();
                            foreach ($sasaranList as $sp) {
                                $sp->update([
                                    'realisasi_peserta' => $sp->jumlah_peserta,
                                ]);
                            }
                            $this->updateLinimasa();

                            Notification::make()
                                ->title('Target peserta berhasil disalin ke realisasi')
                                ->success()
                                ->send();
                        }),

                    Action::make('check_all')
                        ->label('Check All')
                        ->icon('heroicon-m-check')
                        ->color('info')
                        ->hidden(fn() => $this->isReadOnly())
                        ->visible(fn() => $this->getOwnerRecord()->rincianPeserta()->exists())
                        ->requiresConfirmation()
                        ->modalHeading('Ceklis Semua Kehadiran?')
                        ->modalDescription('Apakah Anda yakin ingin menceklis kehadiran untuk seluruh peserta?')
                        ->action(function () {
                            $this->getOwnerRecord()->rincianPeserta()->update(['kehadiran' => true]);
                            $this->updateLinimasa();

                            Notification::make()
                                ->title('Semua kehadiran peserta berhasil diceklis')
                                ->success()
                                ->send();
                        }),
                ]),
                HeaderActionGroup::make('Bukti Kehadiran', [
                    Action::make('upload_bukti')
                        ->label(fn() => $this->getOwnerRecord()->bukti_kehadiran ? 'Update Bukti Kehadiran' : 'Upload Bukti Kehadiran')
                        ->icon('heroicon-m-document-arrow-up')
                        ->color('success')
                        ->hidden(fn() => $this->isReadOnly())
                        ->form([
                            FileUpload::make('bukti_kehadiran')
                                ->label('Upload File (bukti kehadiran)')
                                ->helperText('Unggah file dokumen/foto bukti absensi kehadiran peserta. Mengunggah bukti kehadiran akan otomatis menyelesaikan kegiatan linimasa.')
                                ->directory('bukti-kehadiran')
                                ->disk('public')
                                ->required()
                                ->maxSize(12 * 1024)
                                ->acceptedFileTypes(['application/pdf', 'image/*'])
                                ->validationMessages([
                                    'max' => 'Ukuran file terlalu besar. Maksimal 12MB.',
                                ]),
                        ])
                        ->fillForm(fn() => [
                            'bukti_kehadiran' => $this->getOwnerRecord()->bukti_kehadiran,
                        ])
                        ->action(function (array $data) {
                            $record = $this->getOwnerRecord();
                            $record->update([
                                'bukti_kehadiran' => $data['bukti_kehadiran'],
                            ]);
                            $this->updateLinimasa();

                            Notification::make()
                                ->title('Bukti kehadiran berhasil diperbarui')
                                ->success()
                                ->send();
                        }),

                    Action::make('lihat_bukti')
                        ->label('Lihat Bukti Kehadiran')
                        ->icon('heroicon-m-eye')
                        ->color('gray')
                        ->visible(fn() => !empty($this->getOwnerRecord()->bukti_kehadiran))
                        ->modalHeading('Bukti Kehadiran')
                        ->modalWidth('4xl')
                        ->modalContent(fn() => view('filament.components.attachment-preview', [
                            'url' => Storage::url($this->getOwnerRecord()->bukti_kehadiran),
                            'title' => 'Bukti Kehadiran / Absensi',
                        ]))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Tutup'),
                ]),
            ])
            ->emptyStateHeading(
                fn() => $this->getOwnerRecord()->sasaranPeserta()->exists()
                    ? 'Peserta Tidak Dirincikan (Sistem Sasaran Global)'
                    : 'Belum Ada Data Peserta'
            )
            ->emptyStateDescription(
                fn() => $this->getOwnerRecord()->sasaranPeserta()->exists()
                    ? 'Kegiatan ini tidak memiliki daftar rincian peserta individual (nama per nama). Silakan gunakan tombol "Input Realisasi Peserta" di atas untuk mencatat jumlah kehadiran aktual dari target peserta.'
                    : 'Tidak ada data peserta untuk event ini.'
            )
            ->emptyStateIcon('heroicon-o-users')
            ->recordActions([])
            ->toolbarActions([]);
    }

    protected function updateLinimasa(): void
    {
        $record = $this->getOwnerRecord();
        $hasProof = !empty($record->bukti_kehadiran);
        $hasRealisasiSasaran = $record->sasaranPeserta()->whereNotNull('realisasi_peserta')->exists();
        $isCompleted = $hasProof || $hasRealisasiSasaran;

        $employeeId = $record->id_employee ?? auth()->user()?->employee?->id;

        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;
        $minTanggal = $tanggalMulai ? \Illuminate\Support\Carbon::parse($tanggalMulai)->subMonth() : null;
        $maxTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->subWeeks() : null;

        \App\Models\LinimasaEventFrekuensi::updateOrCreate(
            [
                'id_tgl_frekuensi' => $record->id,
                'kegiatan' => 'Update kehadiran peserta',
                'input_phase' => 'Implementation and Monitoring',
            ],
            [
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => 'Daftar kehadiran peserta terupdate',
                'status' => $isCompleted ? 1 : 0,
                'aktual_selesai' => $isCompleted ? now() : null,
                'slug' => "{$record->id}/pelaksanaan?relation=kehadiran_peserta",
            ]
        );

        $this->dispatch('linimasaUpdated');
    }
}

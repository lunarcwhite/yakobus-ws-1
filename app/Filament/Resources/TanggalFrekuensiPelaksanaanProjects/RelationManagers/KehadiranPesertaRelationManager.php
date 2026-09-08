<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use Filament\Forms\Components\FileUpload;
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

        return Tab::make('Kehadiran Peserta')
            ->badge($hasProof ? '✓' : 'i')
            ->badgeColor($hasProof ? 'success' : 'gray')
            ->badgeTooltip($hasProof ? 'Bukti kehadiran sudah diunggah' : 'Belum mengunggah bukti kehadiran')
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
                Action::make('check_all')
                    ->label('Check All')
                    ->icon('heroicon-m-check')
                    ->color('info')
                    ->hidden(fn() => $this->isReadOnly())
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
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    protected function updateLinimasa(): void
    {
        $record = $this->getOwnerRecord();
        $hasProof = !empty($record->bukti_kehadiran);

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
                'status' => $hasProof ? 1 : 0,
                'aktual_selesai' => $hasProof ? now() : null,
                'slug' => "{$record->id}/pelaksanaan?relation=kehadiran_peserta",
            ]
        );

        $this->dispatch('linimasaUpdated');
    }
}

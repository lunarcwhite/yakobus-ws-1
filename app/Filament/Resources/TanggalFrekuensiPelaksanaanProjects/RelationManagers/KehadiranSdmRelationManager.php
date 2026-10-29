<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Grouping\Group;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

class KehadiranSdmRelationManager extends RelationManager
{
    protected static string $relationship = 'aktorSdm';

    protected static ?string $title = 'Kehadiran SDM';

    public function isReadOnly(): bool
    {
        if (auth()->user()?->employee?->id == $this->ownerRecord->id_employee || auth()->user()?->hasRole('SUPER_ADMIN')) {
            return false;
        }
        return true;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $hasAktor = $ownerRecord->aktorSdm()->exists();

        return Tab::make('Kehadiran SDM')
            ->badge($hasAktor ? '✓' : 'i')
            ->badgeColor($hasAktor ? 'success' : 'gray')
            ->icon('heroicon-o-users');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->modifyQueryUsing(fn(Builder $query) => $query
                ->select('aktor_sdm_event_frekuensi_persiapans.*')
                ->selectRaw('daftar_sdm_event_frekuensi_persiapans.peran as nama_peran')
            )
            ->columns([
                TextColumn::make('nama')
                    ->label('Anggota')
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
                    'nama',
                ],
            ))
            ->groups([
                Group::make('nama_peran')
                    ->label('Peran')
                    ->collapsible(),
            ])
            ->defaultGroup('nama_peran')
            ->emptyStateHeading('Belum ada data kehadiran SDM')
            ->emptyStateDescription(fn() => $this->getOwnerRecord()->daftarSdmNonPanitia()->exists()
                ? 'Data SDM sudah terdata di Perencanaan. Data akan otomatis disalin ke Persiapan saat Perencanaan di-approve oleh Kepala Unit.'
                : 'Belum ada data SDM bukan panitia yang dikonfigurasi untuk event ini.')
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('check_all')
                    ->label('Check All')
                    ->icon('heroicon-m-check')
                    ->color('info')
                    ->hidden(fn() => $this->isReadOnly() || ! $this->getOwnerRecord()->aktorSdm()->exists())
                    ->requiresConfirmation()
                    ->modalHeading('Ceklis Semua Kehadiran?')
                    ->modalDescription('Apakah Anda yakin ingin menceklis kehadiran untuk seluruh SDM?')
                    ->action(function () {
                        $this->getOwnerRecord()->aktorSdm()->update(['kehadiran' => true]);
                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Semua kehadiran SDM berhasil diceklis')
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    protected function updateLinimasa(): void
    {
        $record = $this->getOwnerRecord();
        $employeeId = $record->id_employee ?? auth()->user()?->employee?->id;

        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;
        $minTanggal = $tanggalMulai ? \Illuminate\Support\Carbon::parse($tanggalMulai)->subMonth() : null;
        $maxTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->subWeeks() : null;

        \App\Models\LinimasaEventFrekuensi::updateOrCreate(
            [
                'id_tgl_frekuensi' => $record->id,
                'kegiatan' => 'Update kehadiran sdm',
                'input_phase' => 'Implementation and Monitoring',
            ],
            [
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => 'Daftar kehadiran sdm terupdate',
                'status' => 1,
                'aktual_selesai' => now(),
                'slug' => "{$record->id}/pelaksanaan?relation=kehadiran_sdm",
            ]
        );

        $this->dispatch('linimasaUpdated');
    }
}

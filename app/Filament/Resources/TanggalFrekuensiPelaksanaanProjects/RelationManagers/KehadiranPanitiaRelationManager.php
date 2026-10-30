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

class KehadiranPanitiaRelationManager extends RelationManager
{
    protected static string $relationship = 'aktorPanitia';

    protected static ?string $title = 'Kehadiran Panitia';

    public function isReadOnly(): bool
    {
        if (auth()->user()?->employee?->id == $this->ownerRecord->id_employee || auth()->user()?->hasRole('SUPER_ADMIN')) {
            return false;
        }
        return true;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $hasAktor = $ownerRecord->aktorPanitia()->exists();

        return Tab::make('Kehadiran Panitia')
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
            ->recordTitleAttribute('employee.nama')
            ->modifyQueryUsing(fn(Builder $query) => $query
                ->with('employee')
                ->select('aktor_panitia_frekuensi_persiapans.*')
                ->join('peran_panitias', 'panitia_event_frekuensi_persiapans.id_peran_panitia', '=', 'peran_panitias.id')
                ->selectRaw('peran_panitias.peran_panitia as nama_peran')
            )
            ->columns([
                TextColumn::make('employee.nama')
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
                    'employee.nama',
                ],
            ))
            ->groups([
                Group::make('nama_peran')
                    ->label('Peran')
                    ->collapsible(),
            ])
            ->defaultGroup('nama_peran')
            ->emptyStateHeading('Belum ada data kehadiran panitia')
            ->emptyStateDescription(fn() => $this->getOwnerRecord()->panitiaEvent()->exists()
                ? 'Data panitia sudah terdata di Perencanaan. Data akan otomatis disalin ke Persiapan saat Perencanaan di-approve oleh Kepala Unit.'
                : 'Belum ada data panitia yang dikonfigurasi untuk event ini.')
            ->filters([
                //
            ])
            ->headerActions([
                Action::make('check_all')
                    ->label('Check All')
                    ->icon('heroicon-m-check')
                    ->color('info')
                    ->hidden(fn() => $this->isReadOnly() || ! $this->getOwnerRecord()->aktorPanitia()->exists())
                    ->requiresConfirmation()
                    ->modalHeading('Ceklis Semua Kehadiran?')
                    ->modalDescription('Apakah Anda yakin ingin menceklis kehadiran untuk seluruh panitia?')
                    ->action(function () {
                        $this->getOwnerRecord()->aktorPanitia()->update(['kehadiran' => true]);
                        $this->updateLinimasa();

                        Notification::make()
                            ->title('Semua kehadiran panitia berhasil diceklis')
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
                'kegiatan' => 'Update kehadiran panitia',
                'input_phase' => 'Implementation and Monitoring',
            ],
            [
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => 'Daftar kehadiran panitia terupdate',
                'status' => 1,
                'aktual_selesai' => now(),
                'slug' => "{$record->id}/pelaksanaan?relation=kehadiran_panitia",
            ]
        );

        $this->dispatch('linimasaUpdated');
    }
}

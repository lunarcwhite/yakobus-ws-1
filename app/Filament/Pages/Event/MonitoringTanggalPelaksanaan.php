<?php

namespace App\Filament\Pages\Event;

use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MonitoringTanggalPelaksanaan extends Page implements HasTable
{
    use InteractsWithTable;
    protected string $view = 'filament.pages.event.monitoring-tanggal-pelaksanaan';

    protected static ?string $title = 'List Tanggal Frekuensi Persiapan';

    protected static bool $shouldRegisterNavigation = false;

    public int $record;

    protected $queryString = [
        'record' => ['except' => ''],
    ];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url('/admin/monitoring-event'),
        ];
    }

    public function table(Table $table): Table
    {
        $parentRecord = TanggalPelaksanaanKegiatan::find($this->record);
        return $table
            ->query(
                TanggalFrekuensiPelaksanaanProject::query()
                    // ->where('status_perencanaan', \App\Enums\StatusPerencanaan::APPROVED)
                    ->when($this->record, function (Builder $query) {
                        return $query->where('id_tanggal_pelaksanaan_kegiatan', $this->record);
                    })
            )
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama Kegiatan / Event')
                    ->description(fn($record) => $record->nama_sub_kegiatan ?? null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal Mulai Pelaksanaan')
                    ->alignCenter(),
                TextColumn::make('tanggal_selesai')
                    ->label('Tanggal Selesai Pelaksanaan')
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->boolean()
            ])
            ->recordActions([
                DeleteAction::make(),
                Action::make('ubah_status')
                    ->label('Ubah Status')
                    ->requiresConfirmation()
                    ->color('info')

                    ->action(fn(Model $record) => $record->update(['is_active' => $record->is_active ? 0 : 1]))
                    ->button()
                    ->successNotificationTitle('Berhasil mengubah status')
                    ->failureNotificationTitle('Gagal mengubah status'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ])
            ->defaultSort('tanggal_mulai', 'asc')
            ->striped();
    }
}

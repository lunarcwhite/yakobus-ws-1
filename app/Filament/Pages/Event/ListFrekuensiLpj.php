<?php

namespace App\Filament\Pages\Event;

use App\Enums\StatusFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\ViewAction;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;

class ListFrekuensiLpj extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.event.list-frekuensi-lpj';

    protected static ?string $title = 'List Tanggal Frekuensi LPJ';

    protected static bool $shouldRegisterNavigation = false;

    public int $record;

    protected $queryString = [
        'record' => ['except' => ''],
    ];

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->icon('heroicon-m-arrow-left')
                ->url('/admin/lpj-event'),
        ];
    }

    public function table(Table $table): Table
    {
        $parentRecord = TanggalPelaksanaanKegiatan::find($this->record);
        $frekuensi = $parentRecord ? $parentRecord->frekuensi : null;
        return $table
            ->query(
                TanggalFrekuensiPelaksanaanProject::query()
                    // ->whereNotNull('pelaksanaan_submitted_at')
                    ->where('status_perencanaan', \App\Enums\StatusPerencanaan::APPROVED)
                    ->when($this->record, function (Builder $query) {
                        return $query->where('id_tanggal_pelaksanaan_kegiatan', $this->record);
                    })

            )
            ->modifyQueryUsing(function (Builder $query) use ($frekuensi) {
                // Jika frekuensi butuh rentang (Min - Max)
                if (in_array($frekuensi, [StatusFrekuensi::Sekali, StatusFrekuensi::Harian, StatusFrekuensi::Mingguan, StatusFrekuensi::BiWeekly])) {

                    // AMBIL ID baris pertama (jadwal paling awal) untuk di-render sebagai perwakilan
                    $firstRecordId = TanggalFrekuensiPelaksanaanProject::query()
                        ->where('id_tanggal_pelaksanaan_kegiatan', $this->record)
                        ->where('status_perencanaan', \App\Enums\StatusPerencanaan::APPROVED)
                        ->orderBy('tanggal_mulai', 'asc')
                        ->value('id');

                    // Paksa query hanya menampilkan baris dengan ID tersebut (1 baris mutlak)
                    if ($firstRecordId) {
                        $query->where('id', $firstRecordId);
                    }
                }

                return $query;
            })
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama Event')
                    ->description(fn($record) => $record->nama_sub_kegiatan ?? null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('jadwal_pelaksanaan')
                    ->label('Tanggal Pelaksanaan')
                    ->state(function (Model $record) use ($frekuensi, $parentRecord) {
                        $formatDate = fn($date) => $date ? Carbon::parse($date)->translatedFormat('d M Y') : '?';

                        // Menerapkan logika min/max pada state column jika frekuensinya sesuai
                        if (in_array($frekuensi, [StatusFrekuensi::Sekali, StatusFrekuensi::Harian, StatusFrekuensi::Mingguan, StatusFrekuensi::BiWeekly])) {
                            // Ambil min max dari relasi parent
                            $relasiDates = $parentRecord->tanggalFrekuensiPelaksanaanProject;
                            $minDate = $relasiDates->min('tanggal_mulai');
                            $maxDate = $relasiDates->max('tanggal_selesai');

                            $textHari = '';
                            if ($frekuensi === StatusFrekuensi::BiWeekly && $parentRecord->biWeeklyDates) {
                                $textHari = " ({$parentRecord->biWeeklyDates->hari1}, {$parentRecord->biWeeklyDates->hari2})";
                            }

                            return $formatDate($minDate) . ' - ' . $formatDate($maxDate) . $textHari;
                        }

                        // Jika bulanan/kuartal, tampilkan baris demi baris menggunakan helper
                        return DisplayJadwalPelaksanaan::getDetailState($record);
                    })
                    ->color(fn(Model $record) => DisplayJadwalPelaksanaan::getDetailColor($record))
                    ->tooltip(fn(Model $record) => DisplayJadwalPelaksanaan::getDetailTooltip($record))
                    ->badge()
                    ->alignCenter(),
                TextColumn::make('employee.nama')
                    ->label('PIC')
                    ->searchable(),
                TextColumn::make('approvalLpj.status_approved')
                    ->label('Status LPJ')
                    ->badge()
                    ->alignCenter()
                    ->description(fn(Model $record) => $record->approvalLpj?->status_approved?->isRejected() && !empty($record->approvalLpj?->catatan) ? "Catatan: {$record->approvalLpj->catatan}" : null)
                    ->tooltip(fn(Model $record) => $record->approvalLpj?->status_approved?->isRejected() && !empty($record->approvalLpj?->catatan) ? "Catatan Penolakan: {$record->approvalLpj->catatan}" : null),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'],
            ))
            ->recordActions([
                ViewAction::make()
                    ->label(fn(Model $record) => $record->approvalLpj?->status_approved?->isRejected() ? 'Perbaiki LPJ (Ditolak) ⚠️' : ($record->lpj_submitted_at ? 'Lihat LPJ' : 'Buat LPJ'))
                    ->color(fn(Model $record) => $record->approvalLpj?->status_approved?->isRejected() ? 'danger' : ($record->lpj_submitted_at ? 'info' : 'primary'))
                    ->icon(fn(Model $record) => $record->approvalLpj?->status_approved?->isRejected() ? 'heroicon-o-exclamation-triangle' : ($record->lpj_submitted_at ? 'heroicon-o-document-magnifying-glass' : 'heroicon-o-document-plus'))
                    ->url(fn($record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $record->id])),
            ])
            ->defaultSort('tanggal_mulai', 'asc')
            ->striped();
    }
}

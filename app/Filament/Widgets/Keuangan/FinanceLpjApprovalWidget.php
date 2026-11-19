<?php

namespace App\Filament\Widgets\Keuangan;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Enums\StatusFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class FinanceLpjApprovalWidget extends TableWidget
{
    protected string|int|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()?->hasActiveRole('KEUANGAN') ?? false;
    }

    public function table(Table $table): Table
    {
        $breakdowns = new \WeakMap();
        $breakdown = static function ($record) use ($breakdowns): array {
            return $breakdowns[$record] ??= LpjBudgetHelper::calculateAnggaranBreakdown($record);
        };

        $query = TanggalFrekuensiPelaksanaanProject::query()
            ->with([
                'approvalLpj',
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject',
            ])
            ->whereHas('tanggalPelaksanaanKegiatan', function ($event) {
                $event->where(function ($budget) {
                    $budget->whereHas('anggaranProgramKerja', fn ($lines) => $lines->where('total_budget_line', '>', 0))
                        ->orWhereHas('updateAnggaranProgramKerja', fn ($lines) => $lines->where('total_budget_line', '>', 0));
                })->where(function ($frequency) {
                    $frequency->whereIn('frekuensi', StatusFrekuensi::multiTanggalValues())
                        ->orWhere(function ($single) {
                            $single->whereIn('frekuensi', StatusFrekuensi::singleTanggalValues())
                                ->where('tanggal_frekuensi_pelaksanaan_projects.id', '=', \DB::table('tanggal_frekuensi_pelaksanaan_projects as representative')
                                    ->select('representative.id')
                                    ->whereColumn('representative.id_tanggal_pelaksanaan_kegiatan', 'tanggal_pelaksanaan_kegiatan.id')
                                    ->orderByRaw('CASE WHEN representative.lpj_submitted_at IS NULL THEN 1 ELSE 0 END')
                                    ->orderBy('representative.tanggal_mulai')
                                    ->orderBy('representative.id')
                                    ->limit(1));
                        });
                });
            });

        QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');

        return $table
            ->query($query)
            ->heading('LPJ Kegiatan Beranggaran')
            ->description('Cash adalah dana yang telah diambil; transfer adalah pencairan yang disetujui Keuangan, sesuai perhitungan LPJ.')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->url(fn ($record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $record->id]))
                    ->description('Buka rincian LPJ')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('tanggal_mulai')
                    ->state(fn (TanggalFrekuensiPelaksanaanProject $record) => DisplayJadwalPelaksanaan::getDetailSchedule($record)['start'])
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->state(fn (TanggalFrekuensiPelaksanaanProject $record) => DisplayJadwalPelaksanaan::getDetailSchedule($record)['end'])
                    ->label('Selesai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('lpj_submitted_at')
                    ->label('Tanggal Diajukan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('status_lpj_dashboard')
                    ->label('Status LPJ')
                    ->getStateUsing(fn ($record) => $record->lpj_submitted_at === null
                        ? 'Belum diajukan'
                        : ($record->approvalLpj?->status_approved?->getLabel() ?? 'Status tidak tersedia'))
                    ->badge(),
                TextColumn::make('cash_lpj')
                    ->label('Cash')
                    ->getStateUsing(fn ($record) => FormatAngkaJadiMataUang::rupiah($breakdown($record)['cash'])),
                TextColumn::make('transfer_lpj')
                    ->label('Transfer')
                    ->getStateUsing(fn ($record) => FormatAngkaJadiMataUang::rupiah($breakdown($record)['transfer'])),
                TextColumn::make('nilai_dipertanggungjawabkan')
                    ->label('Total untuk LPJ')
                    ->getStateUsing(fn ($record) => FormatAngkaJadiMataUang::rupiah(array_sum($breakdown($record)))),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja'],
                optionalColumns: ['tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja'],
            ))
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }
}

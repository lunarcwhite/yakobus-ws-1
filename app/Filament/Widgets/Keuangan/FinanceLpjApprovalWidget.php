<?php

namespace App\Filament\Widgets\Keuangan;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\ApprovalLpj;
use App\Utils\Budget\LpjBudgetHelper;
use App\Utils\Database\QueryUtils;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class FinanceLpjApprovalWidget extends TableWidget
{
    protected string|int|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    public function table(Table $table): Table
    {
        $query = ApprovalLpj::query()
            ->where('status_approved', StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)
            ->with([
                'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization',
            ])
            ->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan', function ($event) {
                $event->where(function ($budget) {
                    $budget->whereHas('anggaranProgramKerja', fn ($lines) => $lines->where('total_budget_line', '>', 0))
                        ->orWhereHas('updateAnggaranProgramKerja', fn ($lines) => $lines->where('total_budget_line', '>', 0));
                });
            });

        QueryUtils::applyAccessControl($query, 'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja');

        return $table
            ->query($query)
            ->heading('LPJ Berbudget Menunggu Finance')
            ->description('LPJ yang sudah diajukan dan memerlukan proses Finance; nilai mengikuti kalkulasi LPJ Cash dan Transfer yang berlaku.')
            ->columns([
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->url(fn ($record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', ['record' => $record->id_tgl_frekuensi]))
                    ->description('Buka rincian LPJ')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('tanggalFrekuensi.lpj_submitted_at')
                    ->label('Tanggal Diajukan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('nilai_dipertanggungjawabkan')
                    ->label('Nilai untuk LPJ')
                    ->getStateUsing(function ($record) {
                        $frequency = $record->tanggalFrekuensi;
                        if (! $frequency) {
                            return null;
                        }

                        return FormatAngkaJadiMataUang::rupiah(LpjBudgetHelper::calculateTotalAnggaran($frequency));
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalFrekuensi.tanggalPelaksanaanKegiatan.nama_kegiatan', 'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja'],
                optionalColumns: ['tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja'],
            ))
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }
}

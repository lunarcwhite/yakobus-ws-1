<?php

namespace App\Filament\Pages\Anggaran;

use App\Enums\StatusApprovalProposal;
use App\Models\Organization;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use UnitEnum;

class CetakProposal extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.anggaran.cetak-proposal';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Printer;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Proposal Perencanaan';

    protected static ?string $navigationLabel = 'Cetak Proposal';

    protected static ?int $navigationSort = 10;

    protected static ?string $title = 'Cetak Proposal';

    public function table(Table $table): Table
    {
        $query = TanggalPelaksanaanKegiatan::with([
            'programKerja.organization',
            'employee',
            'approvalProposal',
        ])
            ->whereHas('approvalProposal', function ($q) {
                $q->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE);
            })
            ->withSum('anggaranProgramKerja as total_budget', 'total_budget_line');

        // Apply access control rules using QueryUtils
        $query = QueryUtils::applyAccessControl($query, 'programKerja');

        return $table
            ->query($query)
            ->striped()
            ->groups([
                Group::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->collapsible(),
            ])
            ->defaultGroup('programKerja.nama_program_kerja')
            ->columns([
                TextColumn::make('No')
                    ->getStateUsing(fn($rowLoop): string => $rowLoop->iteration),

                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/Division')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('programKerja.nama_program_kerja')
                    ->wrap()
                    ->label('Project')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('nama_kegiatan')
                    ->wrap()
                    ->label('Nama Event/Kegiatan')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('tanggal_pelaksanaan')
                    ->label('Jadwal Pelaksanaan')
                    ->getStateUsing(fn($record) => DisplayJadwalPelaksanaan::fetch($record))
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->bulleted(),

                TextColumn::make('employee.nama')
                    ->wrap()
                    ->label('PIC')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('total_budget')
                    ->label('Total Budget')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('organization')
                    ->label('Unit/Division')
                    ->options(function () {
                        return Organization::yangPerluDitampilkan()->pluck('nama_organization', 'id');
                    })
                    ->multiple()
                    ->query(function ($query, array $data) {
                        if (!empty($data['values'])) {
                            $query->whereHas('programKerja', function ($q) use ($data) {
                                $q->whereIn('id_organization', $data['values']);
                            });
                        }
                    })
                    ->preload(),
            ])
            ->recordActions([
                Action::make('cetak_anggaran')
                    ->label('Cetak Proposal')
                    ->icon('heroicon-o-printer')
                    ->color('primary')
                    ->url(fn($record) => route('submit.perencanaan.budget', [
                        'projectId' => $record->id_program_kerja,
                        'eventId' => $record->id,
                    ]))
                    ->openUrlInNewTab(),
            ])
            ->defaultSort('tanggal_mulai_kegiatan', 'asc');
    }
}

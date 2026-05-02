<?php

namespace App\Filament\Pages\KepalaUnit;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ApprovalProposal;
use App\Models\QuartalDate;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use UnitEnum;
use App\Utils\QueryUtils;
use Filament\Actions\Action;

class ApprovedEventKU extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected string $view = 'filament.pages.kepala-unit.approved-event';

    protected static ?string $navigationLabel = 'Approved event';

    protected static string|UnitEnum|null $navigationGroup = 'Approval Proposal';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Approved event';

    protected static ?string $pluralLabel = 'Approved event';


    public static function getNavigationBadge(): ?string
    {
        $count = ApprovalProposal::whereIn('status_approved', StatusApprovalProposal::approvedOrAdvancedKU())
            ->whereHas('programKerja', function ($query) {
                $query->where('id_organization', auth()->user()->id_organization);
            })->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total proposal event yang diapprove dan diajukan ke Finance & Operation';
    }

    public static function table(Table $table): Table
    {
        $query = ApprovalProposal::whereIn('status_approved', StatusApprovalProposal::approvedOrAdvancedKU())
            ->with([
                'tanggalPelaksanaanKegiatan.anggaranProgramKerja',
                'tanggalPelaksanaanKegiatan.employee',
                'tanggalPelaksanaanKegiatan.programKerja'
            ])
            ->whereHas('programKerja', function ($q) {
                $q->where('id_organization', auth()->user()->id_organization);
            });

        return $table
            ->query($query)
            ->striped()
            ->columns([
                TextColumn::make('rule_bisnis')
                    ->label('Aturan bisnis')
                    ->getStateUsing(function (Model $record) {
                        return \App\Filament\Helpers\EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['message'];
                    })
                    ->color(function (Model $record) {
                        return \App\Filament\Helpers\EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['color'];
                    })
                    ->icon(function (Model $record) {
                        return \App\Filament\Helpers\EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['icon'];
                    })
                    ->wrap(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->url(function ($record) {
                        return TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id_tanggal_pelaksanaan_kegiatan]);
                    })
                    ->description('Lihat event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->url(function ($record) {
                        return ProgramKerjaResource::getUrl('view', ['record' => $record->tanggalPelaksanaanKegiatan->id_program_kerja]);
                    })
                    ->description('Lihat project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.employee.nama')
                    ->label('PIC'),
                TextColumn::make('tanggalPelaksanaanKegiatan.tanggal_mulai_kegiatan')
                    ->date('d F Y')
                    ->label('Tanggal pelaksanaan')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('total_budget')
                    ->getStateUsing(function (Model $record) {
                        return $record->tanggalPelaksanaanKegiatan->anggaranProgramKerja()->sum('total_budget_line');
                    })
                    ->money('IDR', locale: 'id')
                    ->label('Budget'),
                TextColumn::make('total_budget')
                    ->getStateUsing(function (Model $record) {
                        return $record->tanggalPelaksanaanKegiatan->anggaranProgramKerja()->sum('total_budget_line');
                    })
                    ->money('IDR', locale: 'id')
                    ->label('Budget'),
                TextColumn::make('stamp_diapprove_kepala_unit')
                    ->label('Waktu diapprove'),
                TextColumn::make('status_approved')
                    ->alignCenter()
            ])
            ->filters([
                SelectFilter::make('quartal_filter')
                    ->label('Filter Quartal')
                    ->indicator('Quartal')
                    ->options(function () {
                        return QuartalDate::all()->mapWithKeys(function ($q) {
                            $start = Carbon::parse($q->tanggal_mulai)->format('d M');
                            $end = Carbon::parse($q->tanggal_selesai)->format('d M');
                            return [$q->id => "{$q->nama_quartal} ({$start} - {$end})"];
                        });
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['value'])) {
                            $quartal = QuartalDate::find($data['value']);

                            if ($quartal) {
                                $start = Carbon::parse($quartal->tanggal_mulai)->format('m-d');
                                $end = Carbon::parse($quartal->tanggal_selesai)->format('m-d');

                                return $query->whereHas('tanggalPelaksanaanKegiatan', function (Builder $q) use ($start, $end) {
                                    // Cek apakah tanggal menyilang tahun (misal: Des ke Jan)
                                    if ($start > $end) {
                                        // Jika menyilang, gunakan OR (Bulan >= Des ATAU Bulan <= Jan)
                                        $q->where(function ($subQ) use ($start, $end) {
                                            $subQ->whereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') >= ?", [$start])
                                                ->orWhereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') <= ?", [$end]);
                                        });
                                    } else {
                                        // Jika di tahun yang sama, gunakan AND seperti biasa
                                        $q->whereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') >= ?", [$start])
                                            ->whereRaw("DATE_FORMAT(tanggal_pelaksanaan_kegiatan.tanggal_mulai_kegiatan, '%m-%d') <= ?", [$end]);
                                    }
                                });
                            }
                        }

                        return $query;
                    }),
                SelectFilter::make('status_approval')
                    ->label('Status approval')
                    ->indicator('Quartal')
                    ->options(function () {
                        return QuartalDate::all()->mapWithKeys(function ($q) {
                            $start = Carbon::parse($q->tanggal_mulai)->format('d M');
                            $end = Carbon::parse($q->tanggal_selesai)->format('d M');
                            return [$q->id => "{$q->nama_quartal} ({$start} - {$end})"];
                        });
                    })
            ])
            ->recordUrl(null)
            ->recordActions([
                Action::make('cetak_proposal')
                    ->label('Cetak proposal')
                    ->icon('heroicon-m-printer')
                    ->color('success')
                    ->url(function ($record) {
                        return route('submit.perencanaan.budget', ['projectId' => $record->id_program_kerja, 'eventId' => $record->id_tanggal_pelaksanaan_kegiatan]);
                    })
                    ->openUrlInNewTab(),
            ]);
    }
}

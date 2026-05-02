<?php

namespace App\Filament\Pages\Finance;

use Filament\Pages\Page;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\ApprovalProposal;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use Illuminate\Support\Carbon;
use App\Models\QuartalDate;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Helpers\EventPlanningHelper;

class ApprovedEvent extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.finance.approved-event';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;


    protected static string|UnitEnum|null $navigationGroup = 'Approval Proposal Perencanaan';

    protected static ?string $navigationLabel = 'Event Approved';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Event Approved';

    protected static ?string $pluralLabel = 'Event Approved';

    protected static ?string $title = 'Event Approved';

    public static function getNavigationBadge(): ?string
    {
        $count = ApprovalProposal::where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total proposal yang diapprove';
    }

    public static function table(Table $table): Table
    {
        $query = ApprovalProposal::with([
            'tanggalPelaksanaanKegiatan.anggaranProgramKerja',
            'tanggalPelaksanaanKegiatan.employee',
            'tanggalPelaksanaanKegiatan.programKerja',
            'programKerja.organization',
            'tanggalPelaksanaanKegiatan'
        ])
            ->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE);

        return $table
            ->query($query)
            ->striped()
            ->columns([
                TextColumn::make('rule_bisnis')
                    ->label('Aturan bisnis')
                    ->getStateUsing(function (Model $record) {
                        return EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['message'];
                    })
                    ->color(function (Model $record) {
                        return EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['color'];
                    })
                    ->icon(function (Model $record) {
                        return EventPlanningHelper::checkBudgetRule($record->tanggalPelaksanaanKegiatan)['icon'];
                    })
                    ->wrap(),
                TextColumn::make('jadwal_conflict')
                    ->label('Status Jadwal')
                    ->getStateUsing(function (Model $record) {
                        return EventPlanningHelper::getScheduleConflictBadge($record->tanggalPelaksanaanKegiatan)['message'];
                    })
                    ->color(function (Model $record) {
                        return EventPlanningHelper::getScheduleConflictBadge($record->tanggalPelaksanaanKegiatan)['color'];
                    })
                    ->icon(function (Model $record) {
                        return EventPlanningHelper::getScheduleConflictBadge($record->tanggalPelaksanaanKegiatan)['icon'];
                    })
                    ->wrap(),
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/division')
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
                    ->alignCenter()

                    ->label('Tanggal pelaksanaan')
                    ->sortable(),
                TextColumn::make('total_budget')
                    ->getStateUsing(function (Model $record) {
                        return $record->tanggalPelaksanaanKegiatan->anggaranProgramKerja()->sum('total_budget_line');
                    })
                    ->money('IDR', locale: 'id')
                    ->label('Budget'),

                TextColumn::make('stamp_waktu_approved')
                    ->label('Waktu diapprove')
                    ->badge()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit')
                    ->relationship('programKerja.organization', 'nama_organization'),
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
                    })
            ])
            ->recordActions([
                Action::make('cetak_proposal')
                    ->label('Cetak proposal')
                    ->icon('heroicon-m-printer')
                    ->color('success')
                    ->url(function ($record) {
                        return route('submit.perencanaan.budget', ['projectId' => $record->id_program_kerja, 'eventId' => $record->id_tanggal_pelaksanaan_kegiatan]);
                    })
                    ->openUrlInNewTab(),
            ])
            ->defaultSort('stamp_waktu_approved', 'desc');
    }
}

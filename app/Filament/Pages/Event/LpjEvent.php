<?php

namespace App\Filament\Pages\Event;

use App\Enums\StatusApprovalProposal;
use App\Models\TanggalPelaksanaanKegiatan;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use App\Filament\Filters\BulanSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Database\QueryUtils;
use Filament\Tables\Grouping\Group;

class LpjEvent extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.event.lpj-event';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Evaluasi dan Pelaporan';

    protected static ?string $navigationLabel = 'LPJ Event';

    protected static ?int $navigationSort = 1;

    protected static ?string $pluralModelLabel = 'LPJ Event';

    protected static ?string $pluralLabel = 'LPJ Event';

    protected static ?string $title = 'LPJ Event';

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ...parent::getHeaderActions(),
        ];
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $query = TanggalPelaksanaanKegiatan::with([
            'anggaranProgramKerja',
            'employee',
            'programKerja',
            'tanggalFrekuensiPelaksanaanProject.approvalLpj',
        ])
            ->whereHas('approvalProposal', function ($q) {
                $q->whereIn('status_approved', StatusApprovalProposal::readyForPersiapan());
            });

        if ($user && $user->hasActiveRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN'])) {
            // Privileged roles can view all events
        } elseif ($user?->hasActiveRole('MANAJEMEN')) {
            QueryUtils::applyAccessControl($query, 'programKerja');
        } elseif ($user?->employee?->id) {
            $query->where('id_employee', $user->employee->id);
        } else {
            $query->whereRaw('1 = 0');
        }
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
                TextColumn::make('nama_kegiatan')
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.nama')
                    ->label('PIC'),
                TextColumn::make('tanggal_mulai_kegiatan')
                    ->date('d F Y')
                    ->alignCenter()
                    ->label('Tanggal mulai')
                    ->sortable(),
                TextColumn::make('tanggal_selesai_kegiatan')
                    ->date('d F Y')
                    ->alignCenter()
                    ->label('Tanggal selesai')
                    ->sortable(),
                TextColumn::make('jadwal_pelaksanaan')
                    ->label('Tanggal Frekuensi Pelaksanaan')
                    ->state(fn($record) => DisplayJadwalPelaksanaan::fetch($record))
                    ->color(fn($record) => DisplayJadwalPelaksanaan::getColor($record))
                    ->tooltip(fn($record) => DisplayJadwalPelaksanaan::getTooltip($record))
                    ->bulleted()
                    ->listWithLineBreaks(),
                TextColumn::make('total_budget')
                    ->getStateUsing(function (Model $record) {
                        return $record->anggaranProgramKerja()->sum('total_budget_line');
                    })
                    ->money('IDR', locale: 'id')
                    ->label('Budget'),
                TextColumn::make('status_lpj_summary')
                    ->label('Status LPJ')
                    ->badge()
                    ->alignCenter()
                    ->state(function (Model $record) {
                        $frequencies = $record->tanggalFrekuensiPelaksanaanProject;
                        if ($frequencies->isEmpty()) {
                            return 'Belum Ada Jadwal';
                        }

                        $hasRejected = $frequencies->contains(fn($f) => $f->approvalLpj?->status_approved?->isRejected());
                        if ($hasRejected) {
                            $rejectedCount = $frequencies->filter(fn($f) => $f->approvalLpj?->status_approved?->isRejected())->count();
                            return $rejectedCount > 1 ? "⚠️ {$rejectedCount} LPJ Ditolak" : '⚠️ LPJ Ditolak';
                        }

                        $allApproved = $frequencies->every(fn($f) => $f->approvalLpj?->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);
                        if ($allApproved) {
                            return 'LPJ Selesai';
                        }

                        $hasSubmitted = $frequencies->contains(fn($f) => $f->lpj_submitted_at !== null);
                        if ($hasSubmitted) {
                            return 'Menunggu Approval';
                        }

                        return 'Belum Disubmit';
                    })
                    ->color(function (Model $record) {
                        $frequencies = $record->tanggalFrekuensiPelaksanaanProject;
                        if ($frequencies->isEmpty()) {
                            return 'gray';
                        }

                        if ($frequencies->contains(fn($f) => $f->approvalLpj?->status_approved?->isRejected())) {
                            return 'danger';
                        }

                        if ($frequencies->every(fn($f) => $f->approvalLpj?->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR)) {
                            return 'success';
                        }

                        if ($frequencies->contains(fn($f) => $f->lpj_submitted_at !== null)) {
                            return 'warning';
                        }

                        return 'gray';
                    })
                    ->tooltip(function (Model $record) {
                        $rejectedFreqs = $record->tanggalFrekuensiPelaksanaanProject->filter(fn($f) => $f->approvalLpj?->status_approved?->isRejected());
                        if ($rejectedFreqs->isNotEmpty()) {
                            $messages = [];
                            foreach ($rejectedFreqs as $f) {
                                $name = $f->nama_sub_kegiatan ?: ($f->tanggal_mulai ? \Carbon\Carbon::parse($f->tanggal_mulai)->format('d M Y') : 'Event');
                                $catatan = $f->approvalLpj?->catatan ? ": \"{$f->approvalLpj->catatan}\"" : '';
                                $messages[] = "• {$name}{$catatan}";
                            }
                            return "LPJ Ditolak:\n" . implode("\n", $messages);
                        }
                        return null;
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'nama_kegiatan',
                    'employee.nama',
                    'jadwal_pelaksanaan',
                ],
                optionalColumns: [
                    'tanggal_mulai_kegiatan',
                    'tanggal_selesai_kegiatan',
                ],
            ))
            ->filters([
                BulanSelectFilter::make('bulan_pelaksanaan')
                    ->forEventSchedule(),
                SelectFilter::make('status_lpj')
                    ->label('Filter Status LPJ')
                    ->options([
                        'rejected' => 'Ada LPJ Ditolak',
                        'pending' => 'Menunggu Approval',
                        'approved' => 'LPJ Selesai (Approved)',
                        'unsubmitted' => 'Belum Disubmit',
                    ])
                    ->query(function ($query, array $data) {
                        $value = $data['value'] ?? null;
                        if (!$value) return;

                        if ($value === 'rejected') {
                            $query->whereHas('tanggalFrekuensiPelaksanaanProject.approvalLpj', function ($q) {
                                $q->whereIn('status_approved', StatusApprovalProposal::rejected());
                            });
                        } elseif ($value === 'pending') {
                            $query->whereHas('tanggalFrekuensiPelaksanaanProject.approvalLpj', function ($q) {
                                $q->whereIn('status_approved', [
                                    StatusApprovalProposal::DIAJUKAN,
                                    StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                                    StatusApprovalProposal::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
                                ]);
                            });
                        } elseif ($value === 'approved') {
                            $query->whereHas('tanggalFrekuensiPelaksanaanProject.approvalLpj', function ($q) {
                                $q->where('status_approved', StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR);
                            });
                        } elseif ($value === 'unsubmitted') {
                            $query->whereHas('tanggalFrekuensiPelaksanaanProject', function ($q) {
                                $q->whereNull('lpj_submitted_at');
                            });
                        }
                    }),
            ])
            ->recordActions([
                Action::make('lihat_persiapan')
                    ->label(function (Model $record) {
                        $hasRejected = $record->tanggalFrekuensiPelaksanaanProject->contains(fn($f) => $f->approvalLpj?->status_approved?->isRejected());
                        return $hasRejected ? 'Periksa LPJ Ditolak ⚠️' : 'Lihat Tanggal Pelaksanaan';
                    })
                    ->color(function (Model $record) {
                        $hasRejected = $record->tanggalFrekuensiPelaksanaanProject->contains(fn($f) => $f->approvalLpj?->status_approved?->isRejected());
                        return $hasRejected ? 'danger' : 'primary';
                    })
                    ->icon(function (Model $record) {
                        $hasRejected = $record->tanggalFrekuensiPelaksanaanProject->contains(fn($f) => $f->approvalLpj?->status_approved?->isRejected());
                        return $hasRejected ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-list-bullet';
                    })
                    ->url(fn(Model $record): string => ListFrekuensiLpj::getUrl(['record' => $record->id]))
                    ->button()
            ])
            ->defaultSort('tanggal_mulai_kegiatan', 'asc');
    }
}

<?php

namespace App\Filament\Pages\ProgramKerja;

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Filament\Actions\ReassignPicProjectAction;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Utils\Formater\ProgramKerjaPicPicker;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ProjectReport extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Evaluasi dan Pelaporan';

    protected static ?string $navigationLabel = 'Project Report';

    protected static ?string $pluralModelLabel = 'Project Report';

    protected static ?string $pluralLabel = 'Project Report';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.program-kerja.project-report';

    public function table(Table $table): Table
    {
        $query = ProgramKerja::with([
            'organization',
            'approvalProjectReport',
            'tanggalPelaksanaanKegiatan.tanggalFrekuensiPelaksanaanProject.approvalLpj'
        ])->latest();

        return $table
            ->query(
                function () use ($query) {
                    return QueryUtils::applyAccessControl($query);
                }
            )
            ->columns([
                TextColumn::make('No')
                    ->getStateUsing(fn($rowLoop): string => $rowLoop->iteration),

                TextColumn::make('nama_program_kerja')
                    ->label('Project Name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('tanggal_mulai_rentang_program')
                    ->label('Project Start Date')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('tanggal_selesai_rentang_program')
                    ->label('Project End Date')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('pic')
                    ->label('Project PIC')
                    ->getStateUsing(function (ProgramKerja $record) {
                        return ProgramKerjaPicPicker::get($record) ?? 'Belum menentukan PIC';
                    })
                    ->wrap(),

                TextColumn::make('event_status')
                    ->label('Event Status')
                    ->getStateUsing(function (ProgramKerja $record) {
                        $events = $record->tanggalPelaksanaanKegiatan;
                        $totalEvents = $events->count();

                        if ($totalEvents === 0) {
                            return '0 Event';
                        }

                        $approvedEventsCount = 0;
                        foreach ($events as $event) {
                            $frekuensis = $event->tanggalFrekuensiPelaksanaanProject;

                            if (\App\Enums\StatusFrekuensi::isSingleTanggalValue($event->frekuensi)) {
                                $firstFreq = $frekuensis->sortBy('tanggal_mulai')->first();
                                if ($firstFreq) {
                                    if ($firstFreq->approvalLpj && $firstFreq->approvalLpj->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR) {
                                        $approvedEventsCount++;
                                    }
                                }
                            } else {
                                $frekuensiCount = $frekuensis->count();
                                if ($frekuensiCount > 0) {
                                    $approvedFrekuensiCount = $frekuensis->filter(function ($freq) {
                                        return $freq->approvalLpj && $freq->approvalLpj->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR;
                                    })->count();

                                    if ($approvedFrekuensiCount === $frekuensiCount) {
                                        $approvedEventsCount++;
                                    }
                                }
                            }
                        }

                        return "{$totalEvents} Event(s) ({$approvedEventsCount} Approved)";
                    }),

                TextColumn::make('project_report_status')
                    ->label('Project Report Status')
                    ->badge()
                    ->getStateUsing(function (ProgramKerja $record) {
                        if ($record->approvalProjectReport && $record->approvalProjectReport->status_report) {
                            return $record->approvalProjectReport->status_approved?->getLabel() ?? 'Submitted';
                        }

                        $events = $record->tanggalPelaksanaanKegiatan;
                        if ($events->count() === 0) {
                            return 'Tidak Ada Event';
                        }

                        $totalFrekuensi = 0;
                        $approvedFrekuensi = 0;
                        $submittedFrekuensi = 0;

                        foreach ($events as $event) {
                            $frekuensis = $event->tanggalFrekuensiPelaksanaanProject;
                            if (\App\Enums\StatusFrekuensi::isSingleTanggalValue($event->frekuensi)) {
                                $firstFreq = $frekuensis->sortBy('tanggal_mulai')->first();
                                if ($firstFreq) {
                                    $totalFrekuensi++;
                                    if ($firstFreq->approvalLpj) {
                                        if ($firstFreq->approvalLpj->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR) {
                                            $approvedFrekuensi++;
                                            $submittedFrekuensi++;
                                        } elseif ($firstFreq->approvalLpj->status_lpj) {
                                            $submittedFrekuensi++;
                                        }
                                    }
                                }
                            } else {
                                foreach ($frekuensis as $freq) {
                                    $totalFrekuensi++;
                                    if ($freq->approvalLpj) {
                                        if ($freq->approvalLpj->status_approved === StatusApprovalProposal::DIAPPROVE_EXECUTIVE_DIRECTOR) {
                                            $approvedFrekuensi++;
                                            $submittedFrekuensi++;
                                        } elseif ($freq->approvalLpj->status_lpj) {
                                            $submittedFrekuensi++;
                                        }
                                    }
                                }
                            }
                        }

                        if ($totalFrekuensi === 0) {
                            return 'Belum Ada Jadwal';
                        }

                        if ($approvedFrekuensi === $totalFrekuensi) {
                            return 'Approved';
                        }

                        if ($submittedFrekuensi === 0) {
                            return 'Belum Mengajukan';
                        }

                        return "Under Review ({$approvedFrekuensi}/{$totalFrekuensi} Approved)";
                    })
                    ->color(fn(string $state): string => match (true) {
                        str_contains(strtolower($state), 'approved') => 'success',
                        str_contains(strtolower($state), 'rejected') => 'danger',
                        $state === 'Tidak Ada Event', $state === 'Belum Ada Jadwal' => 'gray',
                        $state === 'Belum Mengajukan' => 'danger',
                        default => 'info',
                    }),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'nama_program_kerja',
                    'pic',
                    'event_status',
                ],
            ))
            ->recordActions([
                ReassignPicProjectAction::make(),
                \Filament\Actions\Action::make('Lihat Project Report')
                    ->button()
                    ->icon('heroicon-m-eye')
                    ->url(function ($record) {
                        return \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view-project-report', ['record' => $record]);
                    }),
                \Filament\Actions\Action::make('Export CSV')
                    ->button()
                    ->color('success')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->url(fn($record) => route('export.project-report.csv', $record->id))
                    ->openUrlInNewTab()
                    ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN')),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('export_all_project_report_csv')
                ->label('Export Seluruh Project (CSV)')
                ->color('success')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn() => route('export.project-report.all-csv'))
                ->openUrlInNewTab()
                ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN')),
        ];
    }
}

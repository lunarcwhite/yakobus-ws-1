<?php

namespace App\Filament\Pages\Honor;

use App\Enums\StatusApprovalProposal;
use App\Models\HonorNonEkskur;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Textarea;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use UnitEnum;

use App\Utils\Formater\BulanFormatter;

class ApprovalHonorKepalaUnit extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected string $view = 'filament.pages.honor.approval-honor-kepala-unit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Report Approval';

    protected static ?string $navigationLabel = 'Honor Report Approval';

    protected static ?int $navigationSort = 1;

    protected static ?string $pluralModelLabel = 'Honor Report Approval';

    protected static ?string $pluralLabel = 'Honor Report Approval';

    protected static ?string $title = 'Honor Report Approval';

    public static function getNavigationBadge(): ?string
    {
        $query = HonorNonEkskur::query()
            ->whereHas('pengajuanHonor', function ($q) {
                $q->where('status_approval', StatusApprovalProposal::DIAJUKAN)
                  ->whereNotNull('submitted_at');
            });

        QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');

        return $query->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Honor reports pending your approval';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('KEPALA_UNIT') ?? false;
    }

    public function table(Table $table): Table
    {
        $query = HonorNonEkskur::with([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'employee',
            'pengajuanHonor',
        ])
            ->whereHas('pengajuanHonor', function ($q) {
                $q->where('status_approval', StatusApprovalProposal::DIAJUKAN)
                  ->whereNotNull('submitted_at');
            });

        QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');

        return $table
            ->query($query)
            ->striped()
            ->groups([
                Group::make('bulan')
                    ->label('Month')
                    ->getTitleFromRecordUsing(fn($record) => BulanFormatter::format($record->bulan))
                    ->collapsible(),
            ])
            ->defaultGroup('bulan')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event Name')
                    ->color('primary')
                    ->url(fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view-honor', [
                        'record' => $record->id_tanggal_pelaksanaan_kegiatan
                    ]))
                    ->sortable(),
                TextColumn::make('kegiatan')
                    ->label('Honorarium Event')
                    ->searchable(),
                TextColumn::make('nama_employee')
                    ->label('Employee Name')
                    ->searchable(),
                TextColumn::make('tanggal_mulai')
                    ->label('Start Date')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->label('End Date')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('jumlah_honor')
                    ->label('Honorarium Amount')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('bulan')
                    ->label('Month')
                    ->options(function () {
                        $dbBulan = HonorNonEkskur::query()
                            ->whereNotNull('bulan')
                            ->distinct()
                            ->pluck('bulan')
                            ->toArray();

                        return BulanFormatter::getFilterOptions($dbBulan);
                    })
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Honor Report')
                    ->modalDescription('Are you sure you want to approve this honor report?')
                    ->action(function ($record) {
                        $record->pengajuanHonor?->update([
                            'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                            'approved_ku_at' => now(),
                            'approved_at' => null,
                            'rejected_at' => null,
                        ]);
                        Notification::make()
                            ->title('Honor Report Successfully Approved')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Honor Report')
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Rejection Reason')
                            ->placeholder('Write rejection reason...')
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->pengajuanHonor?->update([
                            'status_approval' => StatusApprovalProposal::DIREJECT_KEPALA_UNIT,
                            'rejected_at' => now(),
                            'approved_at' => null,
                            'submitted_at' => null, // reset submitted_at so they can edit it in draft phase
                            'approved_ku_at' => null,
                        ]);

                        $record->catatanRincianHonor()->create([
                            'catatan' => $data['catatan'],
                            'created_by' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Honor Report Rejected')
                            ->danger()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve_selected')
                        ->label('Approve Selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Approve Selected Honor Reports')
                        ->modalDescription('Are you sure you want to approve these selected honor reports?')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $records->each(fn($record) => $record->pengajuanHonor?->update([
                                'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT,
                                'approved_ku_at' => now(),
                                'approved_at' => null,
                                'rejected_at' => null,
                            ]));

                            Notification::make()
                                ->title('Selected Honor Reports Successfully Approved')
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->defaultSort('tanggal_mulai', 'asc');
    }
}

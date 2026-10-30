<?php

namespace App\Filament\Pages\Event;

use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Schemas\Components\Tabs\Tab;
use App\Utils\Database\QueryUtils;
use UnitEnum;

class ApprovalPerencanaan extends Page implements HasTable
{
    use InteractsWithTable;
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected static ?string $navigationLabel = 'Approval Perencanaan';

    protected static string|UnitEnum|null $navigationGroup = 'Approval Proposal';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Approval Perencanaan Event';

    protected string $view = 'filament.pages.program-kerja.approval-perencanaan';

    public ?string $activeTab = 'Submitted';

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ...parent::getHeaderActions(),
        ];
    }

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    public function getTabs(): array
    {
        $baseQuery = QueryUtils::applyAccessControl(
            TanggalFrekuensiPelaksanaanProject::query()->onlyRecurringPerencanaan(),
            'tanggalPelaksanaanKegiatan.programKerja'
        );

        return [
            'Submitted' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge((clone $baseQuery)->where('status_perencanaan', StatusPerencanaan::SUBMITTED)->count()),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge((clone $baseQuery)->where('status_perencanaan', StatusPerencanaan::APPROVED)->count()),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge((clone $baseQuery)->where('status_perencanaan', StatusPerencanaan::REJECTED)->count()),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = QueryUtils::applyAccessControl(
            TanggalFrekuensiPelaksanaanProject::query()->onlyRecurringPerencanaan(),
            'tanggalPelaksanaanKegiatan.programKerja'
        )
            ->where('status_perencanaan', StatusPerencanaan::SUBMITTED)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public function table(Table $table): Table
    {
        $query = QueryUtils::applyAccessControl(
            TanggalFrekuensiPelaksanaanProject::query()->onlyRecurringPerencanaan(),
            'tanggalPelaksanaanKegiatan.programKerja'
        );

        match ($this->activeTab) {
            'Submitted' => $query->where('status_perencanaan', StatusPerencanaan::SUBMITTED),
            'Approved' => $query->where('status_perencanaan', StatusPerencanaan::APPROVED),
            'Rejected' => $query->where('status_perencanaan', StatusPerencanaan::REJECTED),
            default => $query->where('status_perencanaan', StatusPerencanaan::SUBMITTED),
        };

        return $table
            ->query($query)
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama Event')
                    ->description(fn($record) => $record->nama_sub_kegiatan)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal Pelaksanaan')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('employee.nama')
                    ->label('PIC Event'),
                TextColumn::make('status_perencanaan')
                    ->label('Status')
                    ->badge(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'employee.nama'],
            ))
            ->recordUrl(fn(TanggalFrekuensiPelaksanaanProject $record) => TanggalFrekuensiPelaksanaanProjectResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->button()
                    ->icon('heroicon-m-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn(TanggalFrekuensiPelaksanaanProject $record) => $record->status_perencanaan === StatusPerencanaan::SUBMITTED)
                    ->action(function (TanggalFrekuensiPelaksanaanProject $record) {
                        \Illuminate\Support\Facades\DB::transaction(function () use ($record) {
                            \App\Utils\Event\EventPlanningHelper::copyPlanningToPreparation(
                                $record,
                                preserveExistingTimeline: $record->linimasaProgramKerja()->exists(),
                            );
                            $record->update(['status_perencanaan' => StatusPerencanaan::APPROVED]);
                        });

                        Notification::make()->title('Perencanaan di-approve dan data persiapan telah disiapkan')->success()->send();
                    }),

                Action::make('reject')
                    ->label('Reject')
                    ->button()
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->form([
                        \Filament\Forms\Components\Textarea::make('keterangan_revisi')
                            ->label('Catatan Revisi')
                            ->required(),
                    ])
                    ->modalHeading('Reject Perencanaan?')
                    ->visible(fn(TanggalFrekuensiPelaksanaanProject $record) => $record->status_perencanaan === StatusPerencanaan::SUBMITTED)
                    ->action(function (TanggalFrekuensiPelaksanaanProject $record, array $data) {
                        $record->update(['status_perencanaan' => StatusPerencanaan::REJECTED]);

                        $record->revisiPerencanaan()->create([
                            'keterangan_revisi' => $data['keterangan_revisi'],
                            'id_user' => auth()->id(),
                        ]);

                        Notification::make()->title('Perencanaan di-reject dengan catatan')->danger()->send();
                    }),
            ]);
    }
}

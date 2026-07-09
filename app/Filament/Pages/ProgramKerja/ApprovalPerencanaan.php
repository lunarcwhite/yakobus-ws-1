<?php

namespace App\Filament\Pages\ProgramKerja;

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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;
use UnitEnum;

class ApprovalPerencanaan extends Page implements HasTable
{
    use InteractsWithTable;
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected static ?string $navigationLabel = 'Planning Approval';

    protected static string|UnitEnum|null $navigationGroup = 'Proposal Approval';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Event Planning Approval';

    protected string $view = 'filament.pages.program-kerja.approval-perencanaan';

    public ?string $activeTab = 'Submitted';

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    public function getTabs(): array
    {
        $user = auth()->user();

        if (!$user || !$user->id_organization) {
            return [];
        }

        $baseQuery = TanggalFrekuensiPelaksanaanProject::whereHas('tanggalPelaksanaanKegiatan', function (Builder $query) use ($user) {
            $query->whereHas('programKerja', function ($q) use ($user) {
                $q->where('id_organization', $user->id_organization);
            });
        });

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
        $user = auth()->user();

        if (!$user || !$user->id_organization) {
            return null;
        }

        $count = TanggalFrekuensiPelaksanaanProject::whereHas('tanggalPelaksanaanKegiatan', function (Builder $query) use ($user) {
            $query->whereHas('programKerja', function ($q) use ($user) {
                $q->where('id_organization', $user->id_organization);
            });
        })
            ->where('status_perencanaan', StatusPerencanaan::SUBMITTED)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();

        $query = TanggalFrekuensiPelaksanaanProject::query()
            ->whereHas('tanggalPelaksanaanKegiatan', function (Builder $query) use ($user) {
                $query->whereHas('programKerja', function ($q) use ($user) {
                    $q->where('id_organization', $user->id_organization);
                });
            });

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
                    ->label('Event Name')
                    ->description(fn($record) => $record->nama_sub_kegiatan)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('tanggal_mulai')
                    ->label('Implementation Date')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('employee.nama')
                    ->label('Event PIC'),
                TextColumn::make('status_perencanaan')
                    ->label('Status')
                    ->badge(),
            ])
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
                        $record->update(['status_perencanaan' => StatusPerencanaan::APPROVED]);

                        \App\Utils\Event\EventPlanningHelper::copyPlanningToPreparation($record);

                        Notification::make()->title('Planning approved and preparation data has been set up')->success()->send();
                    }),

                Action::make('reject')
                    ->label('Reject')
                    ->button()
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->form([
                        \Filament\Forms\Components\Textarea::make('keterangan_revisi')
                            ->label('Revision Notes')
                            ->required(),
                    ])
                    ->modalHeading('Reject Planning?')
                    ->visible(fn(TanggalFrekuensiPelaksanaanProject $record) => $record->status_perencanaan === StatusPerencanaan::SUBMITTED)
                    ->action(function (TanggalFrekuensiPelaksanaanProject $record, array $data) {
                        $record->update(['status_perencanaan' => StatusPerencanaan::REJECTED]);

                        $record->revisiPerencanaan()->create([
                            'keterangan_revisi' => $data['keterangan_revisi'],
                            'id_user' => auth()->id(),
                        ]);

                        Notification::make()->title('Planning rejected with notes')->danger()->send();
                    }),
            ]);
    }
}

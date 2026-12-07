<?php

namespace App\Filament\Resources\PengajuanEventTambahans;

use App\Enums\StatusPengajuanEventTambahan as Status;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Filament\Tables\TableReadability;
use App\Models\PengajuanEventTambahan;
use App\Services\Event\PengajuanEventTambahanService;
use App\Utils\Database\QueryUtils;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PengajuanEventTambahanResource extends Resource
{
    use HasRecordAccessControl {
        getRecordRouteBindingEloquentQuery as protected scopedRecordQuery;
    }

    protected static ?string $model = PengajuanEventTambahan::class;

    protected static ?string $accessControlRelation = 'programKerja';

    protected static string|\UnitEnum|null $navigationGroup = 'Perencanaan Project';

    protected static ?string $navigationLabel = 'Pengajuan Event Tambahan';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedCalendarDays;

    protected static ?string $modelLabel = 'Pengajuan Event Tambahan';

    protected static ?string $pluralModelLabel = 'Pengajuan Event Tambahan';

    protected static ?int $navigationSort = 91;

    public static function getNavigationBadge(): ?string
    {
        $actor = auth()->user();
        if ($actor === null || ! $actor->hasRole(['KEPALA_UNIT', 'PLH'])) {
            return null;
        }
        $count = app(\App\Services\Event\EventTambahanApprovalQueue::class)->query($actor)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pengajuan Event Tambahan yang menunggu persetujuan Anda';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(['PIC', 'UNIT', 'KEPALA_UNIT', 'PLH', 'SUPER_ADMIN']) ?? false;
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canView(Model $record): bool
    {
        $actor = auth()->user();

        return $actor !== null && (! $record->trashed() || $actor->hasRole('SUPER_ADMIN')) && $record->programKerja !== null
            && app(PengajuanEventTambahanService::class)->canView($actor, $record->programKerja);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        if (! static::canAccess()) {
            return $query->whereRaw('1 = 0');
        }
        if (auth()->user()?->hasRole('SUPER_ADMIN')) {
            $query->withTrashed();
        } else {
            $query->whereNull('pengajuan_event_tambahan.deleted_at');
        }

        return QueryUtils::applyAccessControl($query, 'programKerja')->with(['programKerja.organization'])->withSum('anggaran', 'total_budget_line');
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        $query = static::scopedRecordQuery();

        return auth()->user()?->hasRole('SUPER_ADMIN') ? $query->withTrashed() : $query;
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('data_event.nama_kegiatan')->label('Event'),
            TextColumn::make('programKerja.nama_program_kerja')->label('Project')->searchable(),
            TextColumn::make('programKerja.organization.nama_organization')->label('Unit'),
            TextColumn::make('data_event.tanggal_mulai_kegiatan')->label('Mulai event')->date('d M Y'),
            TextColumn::make('data_event.tanggal_selesai_kegiatan')->label('Selesai event')->date('d M Y'),
            TextColumn::make('status')->formatStateUsing(fn (Status $state) => $state->label())
                ->color(fn (Status $state) => $state->color())->badge(),
            TextColumn::make('anggaran_sum_total_budget_line')->label('Budget')
                ->formatStateUsing(fn ($state) => \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($state, maxPrecision: 5)),
            TextColumn::make('updated_at')->label('Diperbarui')->dateTime('d M Y H:i')->sortable(),
            TextColumn::make('deleted_at')->label('Diarsipkan')->dateTime('d M Y H:i')->placeholder('Aktif'),
        ])->tap(fn (Table $table) => TableReadability::apply($table,
            textColumns: ['data_event.nama_kegiatan', 'programKerja.nama_program_kerja'], optionalColumns: ['updated_at', 'deleted_at']))
            ->filters([
                \Filament\Tables\Filters\TrashedFilter::make()->visible(fn () => auth()->user()?->hasRole('SUPER_ADMIN') ?? false),
                SelectFilter::make('status')->options(collect(Status::cases())->mapWithKeys(fn (Status $status) => [$status->value => $status->label()])->all()),
                SelectFilter::make('id_program_kerja')->label('Project')->relationship('programKerja', 'nama_program_kerja', modifyQueryUsing: fn (Builder $query) => QueryUtils::applyAccessControl($query)),
            ])->persistFiltersInSession()->defaultSort('updated_at', 'desc')
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([ViewEntry::make('rincian')->view('filament.event-tambahan-detail')->columnSpanFull()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPengajuanEventTambahans::route('/'), 'view' => Pages\ViewPengajuanEventTambahan::route('/{record}')];
    }
}

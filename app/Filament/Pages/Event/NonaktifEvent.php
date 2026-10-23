<?php

namespace App\Filament\Pages\Event;

use App\Enums\StatusActiveEvent;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use App\Utils\Event\EventDeactivationHelper;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class NonaktifEvent extends Page implements HasActions, HasTable
{
    use InteractsWithTable;
    use HasPageShield;

    protected string $view = 'filament.pages.event.nonaktif-event';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::XCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';

    protected static ?string $navigationLabel = 'Nonaktif Event';

    protected static ?string $title = 'Nonaktif Event';

    protected static ?int $navigationSort = 10;

    // public static function canAccess(): bool
    // {
    //     $user = auth()->user();
    //     return $user && $user->hasRole(['PIC', 'PIC_EVENT', 'KEPALA_UNIT']);
    // }

    public function table(Table $table): Table
    {
        $query = TanggalPelaksanaanKegiatan::query()
            ->with(['programKerja.organization', 'employee', 'catatanNonaktifEvents.balasanCatatanNonaktifEvent']);

        // Apply access control (withColaboration = false)
        $query = QueryUtils::applyAccessControl($query, 'programKerja', false, true);

        return $table
            ->query($query)
            ->modifyQueryUsing(function (Builder $query) {
                if (auth()->user()->hasRole('KEPALA_UNIT')) {
                    $query->where('is_active', StatusActiveEvent::NEED_APPROVAL);
                }
            })
            ->striped()
            ->columns([
                TextColumn::make('programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->wrap(),
                TextColumn::make('nama_kegiatan')
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('employee.nama')
                    ->label('PIC'),
                TextColumn::make('jadwal_pelaksanaan')
                    ->label('Tanggal Frekuensi Pelaksanaan')
                    ->state(fn($record) => DisplayJadwalPelaksanaan::fetch($record))
                    ->color(fn($record) => DisplayJadwalPelaksanaan::getColor($record))
                    ->tooltip(fn($record) => DisplayJadwalPelaksanaan::getTooltip($record))
                    ->bulleted()
                    ->listWithLineBreaks(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->description(function ($record) {
                        if ($record->is_active === StatusActiveEvent::NEED_APPROVAL) {
                            $latest = $record->catatanNonaktifEvents()->latest()->first();
                            return $latest ? "Alasan: " . $latest->catatan : null;
                        }
                        if ($record->is_active === StatusActiveEvent::ACTIVE) {
                            $latest = $record->catatanNonaktifEvents()->latest()->first();
                            if ($latest) {
                                $reply = $latest->balasanCatatanNonaktifEvent()->latest()->first();
                                if ($reply) {
                                    return "Ditolak: " . $reply->catatan;
                                }
                            }
                        }
                        return null;
                    })
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'nama_kegiatan',
                    'programKerja.nama_program_kerja',
                    'employee.nama',
                    'jadwal_pelaksanaan',
                ],
            ))
            ->recordActions([
                Action::make('ajukan_nonaktif')
                    ->label('Ajukan Nonaktif')
                    ->color('warning')
                    ->button()
                    ->icon('heroicon-o-x-circle')
                    ->visible(fn($record) => auth()->user()->hasRole(['PIC', 'PIC_EVENT'])
                        && $record->is_active === StatusActiveEvent::ACTIVE
                        && EventDeactivationHelper::canBeDeactivated($record))
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Alasan Penonaktifan')
                            ->placeholder('Tuliskan alasan mengapa event ini dinonaktifkan...')
                            ->required()
                            ->rows(3)
                    ])
                    ->action(function ($record, array $data) {
                        $record->update(['is_active' => StatusActiveEvent::NEED_APPROVAL]);
                        $record->catatanNonaktifEvents()->create([
                            'catatan' => $data['catatan'],
                            'created_by' => auth()->id()
                        ]);

                        Notification::make()
                            ->title('Pengajuan Nonaktif Terkirim')
                            ->body('Pengajuan penonaktifan event berhasil dikirim ke Kepala Unit.')
                            ->success()
                            ->send();
                    }),

                Action::make('approve_nonaktif')
                    ->label('Approve Nonaktif')
                    ->color('success')
                    ->button()
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(fn($record) => auth()->user()->hasRole('KEPALA_UNIT')
                        && $record->is_active === StatusActiveEvent::NEED_APPROVAL)
                    ->action(function ($record) {
                        $record->update(['is_active' => StatusActiveEvent::NON_ACTIVE]);

                        Notification::make()
                            ->title('Event Dinonaktifkan')
                            ->body('Event berhasil dinonaktifkan.')
                            ->success()
                            ->send();
                    }),

                Action::make('reject_nonaktif')
                    ->label('Reject Nonaktif')
                    ->color('danger')
                    ->button()
                    ->icon('heroicon-o-x-mark')
                    ->visible(fn($record) => auth()->user()->hasRole('KEPALA_UNIT')
                        && $record->is_active === StatusActiveEvent::NEED_APPROVAL)
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Alasan Penolakan')
                            ->placeholder('Tuliskan alasan menolak pengajuan penonaktifan ini...')
                            ->required()
                            ->rows(3)
                    ])
                    ->action(function ($record, array $data) {
                        $record->update(['is_active' => StatusActiveEvent::ACTIVE]);

                        $latestCatatan = $record->catatanNonaktifEvents()->latest()->first();
                        if ($latestCatatan) {
                            $latestCatatan->balasanCatatanNonaktifEvent()->create([
                                'catatan' => $data['catatan'],
                                'created_by' => auth()->id()
                            ]);
                        }

                        Notification::make()
                            ->title('Pengajuan Ditolak')
                            ->body('Pengajuan penonaktifan event telah ditolak.')
                            ->danger()
                            ->send();
                    }),
            ])
            ->defaultSort('id', 'desc');
    }
}

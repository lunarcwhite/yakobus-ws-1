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
use Filament\Tables\Grouping\Group;

class TabelPersiapanEvent extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    protected string $view = 'filament.pages.event.tabel-persiapan-event';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Persiapan Project';

    protected static ?string $navigationLabel = 'Persiapan Event';

    protected static ?int $navigationSort = 1;

    protected static ?string $pluralModelLabel = 'Persiapan Event';

    protected static ?string $pluralLabel = 'Persiapan Event';

    protected static ?string $title = 'Persiapan Event';

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $query = TanggalPelaksanaanKegiatan::with([
            'anggaranProgramKerja',
            'employee',
            'programKerja',
        ])
            ->whereHas('approvalProposal', function ($q) {
                $q->whereIn('status_approved', StatusApprovalProposal::readyForPersiapan());
            });

        if ($user && $user->hasActiveRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN'])) {
            // Privileged roles can view all events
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
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_kegiatan', 'employee.nama', 'jadwal_pelaksanaan'],
                optionalColumns: ['tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan'],
            ))
            ->filters([
                BulanSelectFilter::make('bulan_pelaksanaan')
                    ->forEventSchedule(),
            ])
            ->recordActions([
                Action::make('lihat_persiapan')
                    ->label('Lihat Tanggal Pelaksanaan')
                    ->icon('heroicon-o-list-bullet')
                    ->url(fn(Model $record): string => ListFrekuensiPersiapan::getUrl(['record' => $record->id]))
                    ->button()
            ])
            ->defaultSort('tanggal_mulai_kegiatan', 'asc');
    }
}

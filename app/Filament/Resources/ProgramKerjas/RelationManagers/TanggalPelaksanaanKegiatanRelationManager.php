<?php

namespace App\Filament\Resources\ProgramKerjas\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Enums\StatusApproval;

class TanggalPelaksanaanKegiatanRelationManager extends RelationManager
{
    protected static string $relationship = 'tanggalPelaksanaanKegiatan';

    protected static ?string $title = 'Jadwal & Event';

    protected static ?string $pluralModelLabel = 'Jadwal & Event';

    protected static ?string $pluralLabel = 'Jadwal & Event';

    protected static ?string $modelLabel = 'Jadwal & Event';

    public function isReadOnly(): bool
    {
        return true; // Event list here is read-only
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama_kegiatan')
            ->columns([
                TextColumn::make('nama_kegiatan')
                    ->label('Nama Event')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('frekuensi')
                    ->label('Frekuensi')
                    ->badge(),
                TextColumn::make('planned_date')
                    ->label('Planned Date')
                    ->getStateUsing(function ($record) {
                        $desain = $record->tanggalPelaksanaanKegiatanDesain;
                        $mulai = $desain?->tanggal_mulai_kegiatan ?? $record->tanggal_mulai_kegiatan;
                        $selesai = $desain?->tanggal_selesai_kegiatan ?? $record->tanggal_selesai_kegiatan;
                        if (!$mulai || !$selesai) {
                            return '-';
                        }
                        $mulaiF = \Carbon\Carbon::parse($mulai)->format('d M Y');
                        $selesaiF = \Carbon\Carbon::parse($selesai)->format('d M Y');
                        return "{$mulaiF} - {$selesaiF}";
                    })
                    ->wrap(),
                TextColumn::make('actual_date')
                    ->label('Actual Date')
                    ->getStateUsing(fn($record) => \App\Utils\Event\DisplayJadwalPelaksanaan::fetch($record))
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->wrap(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'nama_kegiatan',
                ],
            ))
            ->recordActions([
                \Filament\Actions\Action::make('Lihat Event')
                    ->button()
                    ->icon('heroicon-m-eye')
                    ->url(fn($record) => \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id])),
            ]);
    }
}

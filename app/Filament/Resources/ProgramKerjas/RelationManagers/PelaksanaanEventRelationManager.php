<?php

namespace App\Filament\Resources\ProgramKerjas\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Grouping\Group;
use App\Models\KegiatanOutputKunci;
use App\Models\TujuanEvent;
use Carbon\Carbon;

class PelaksanaanEventRelationManager extends RelationManager
{
    protected static string $relationship = 'tanggalFrekuensiPelaksanaanProject';

    protected static ?string $title = 'Pelaksanaan Event';

    protected static ?string $pluralModelLabel = 'Pelaksanaan Event';

    protected static ?string $pluralLabel = 'Pelaksanaan Event';

    protected static ?string $modelLabel = 'Pelaksanaan Event';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('tanggal_mulai')
            ->modifyQueryUsing(function ($query) {
                $query->where(function ($q) {
                    $q->whereHas('tanggalPelaksanaanKegiatan', function ($sub) {
                        $sub->whereIn('frekuensi', [
                            \App\Enums\StatusFrekuensi::Bulanan->value,
                            \App\Enums\StatusFrekuensi::Bulan2->value,
                            \App\Enums\StatusFrekuensi::Kuartal->value,
                        ]);
                    })
                        ->orWhere(function ($subQ) {
                            $subQ->whereHas('tanggalPelaksanaanKegiatan', function ($sub) {
                                $sub->whereNotIn('frekuensi', [
                                    \App\Enums\StatusFrekuensi::Bulanan->value,
                                    \App\Enums\StatusFrekuensi::Bulan2->value,
                                    \App\Enums\StatusFrekuensi::Kuartal->value,
                                ]);
                            })
                                ->where('tanggal_frekuensi_pelaksanaan_projects.id', function ($rawQuery) {
                                    $rawQuery->selectRaw('MIN(id)')
                                        ->from('tanggal_frekuensi_pelaksanaan_projects as tf')
                                        ->whereColumn('tf.id_tanggal_pelaksanaan_kegiatan', 'tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan');
                                });
                        });
                });
            })
            ->columns([
                TextColumn::make('jadwal_pelaksanaan')
                    ->label('Jadwal Pelaksanaan')
                    ->getStateUsing(fn($record) => \App\Utils\Event\DisplayJadwalPelaksanaan::getDetailState($record))
                    ->color(fn($record) => \App\Utils\Event\DisplayJadwalPelaksanaan::getDetailColor($record))
                    ->tooltip(fn($record) => \App\Utils\Event\DisplayJadwalPelaksanaan::getDetailTooltip($record))
                    ->wrap(),
                TextColumn::make('ketercapaian_output')
                    ->label('Ketercapaian Output')
                    ->getStateUsing(function ($record) {
                        $targetOutputs = KegiatanOutputKunci::where('id_tgl_event', $record->id_tanggal_pelaksanaan_kegiatan)
                            ->with('outputOutcome')
                            ->get();

                        $outputDetails = [];
                        foreach ($record->outputKunciFrekuensiKegiatan as $item) {
                            $isNew = true;
                            foreach ($targetOutputs as $target) {
                                if (\App\Utils\Event\OutputKunciHelper::isMatch($item, $target)) {
                                    $isNew = false;
                                    break;
                                }
                            }

                            $label = ($item->aktual ?? '-') . ' ' . ($item->output_kunci ?? '');
                            if ($isNew) {
                                $label .= ' (Baru)';
                            }
                            $outputDetails[] = $label;
                        }
                        return !empty($outputDetails) ? implode(', ', $outputDetails) : '-';
                    })
                    ->wrap(),
                TextColumn::make('ketercapaian_tujuan')
                    ->label('Ketercapaian Tujuan')
                    ->getStateUsing(function ($record) {
                        $targetTujuan = TujuanEvent::where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan)->get();

                        $tujuanDetails = [];
                        foreach ($record->tujuanEventFrekuensi as $item) {
                            $isNew = true;
                            foreach ($targetTujuan as $target) {
                                if (
                                    $target->target === $item->target &&
                                    $target->tujuan_event === $item->tujuan_event
                                ) {
                                    $isNew = false;
                                    break;
                                }
                            }

                            $label = ($item->aktual ?? '-') . ' ' . ($item->tujuan_event ?? '');
                            if ($isNew) {
                                $label .= ' (Baru)';
                            }
                            $tujuanDetails[] = $label;
                        }
                        return !empty($tujuanDetails) ? implode(', ', $tujuanDetails) : '-';
                    })
                    ->wrap(),
                TextColumn::make('kehadiran_peserta')
                    ->label('Kehadiran Peserta')
                    ->getStateUsing(function ($record) {
                        $targetPeserta = $record->rincianPeserta ? $record->rincianPeserta->count() : 0;
                        $hadirPeserta = $record->rincianPeserta ? $record->rincianPeserta->where('kehadiran', 1)->count() : 0;

                        if ($targetPeserta === 0 && $record->sasaranPeserta && $record->sasaranPeserta->isNotEmpty()) {
                            $targetPeserta = (int) $record->sasaranPeserta->sum('jumlah_peserta');
                            $hadirPeserta = (int) $record->sasaranPeserta->sum(fn($s) => $s->realisasi_peserta ?? 0);
                        }

                        $persenPeserta = $targetPeserta > 0 ? round(($hadirPeserta / $targetPeserta) * 100) : 0;
                        return $targetPeserta > 0 ? "{$hadirPeserta} Peserta ({$persenPeserta}%)" : '0 Peserta (0%)';
                    })
                    ->wrap(),
                TextColumn::make('kehadiran_panitia')
                    ->label('Kehadiran Panitia')
                    ->getStateUsing(function ($record) {
                        $totalPanitia = $record->aktorPanitia->count();
                        $hadirPanitia = $record->aktorPanitia->where('kehadiran', 1)->count();
                        return "{$hadirPanitia}/{$totalPanitia} Panitia";
                    })
                    ->wrap(),
                TextColumn::make('kesesuaian_rundown')
                    ->label('Kesesuaian Rundown')
                    ->visible(function ($livewire) {
                        $owner = $livewire->getOwnerRecord();
                        if (!$owner) return false;
                        $frekuensiIds = $owner->tanggalFrekuensiPelaksanaanProject()->pluck('tanggal_frekuensi_pelaksanaan_projects.id');
                        if ($frekuensiIds->isEmpty()) return false;

                        $hasLinimasa = \App\Models\LinimasaEventFrekuensi::whereIn('id_tgl_frekuensi', $frekuensiIds)
                            ->whereIn('kegiatan', ['Validasi daftar rundown', 'Membuat daftar rundown'])
                            ->exists();

                        if (!$hasLinimasa) return false;

                        return \App\Models\RundownEventFrekuensiPersiapan::whereHas('rundownTanggalPersiapan', function ($q) use ($frekuensiIds) {
                            $q->whereIn('id_tgl_frekuensi', $frekuensiIds);
                        })->exists();
                    })
                    ->getStateUsing(function ($record) {
                        $totalRundown = $record->rundownEventPersiapan->count();
                        $terlaksana = 0;
                        foreach ($record->rundownEventPersiapan as $item) {
                            if ($item->aktual_mulai && $item->aktual_selesai) {
                                $terlaksana++;
                            }
                        }
                        return "{$terlaksana}/{$totalRundown} Agenda";
                    })
                    ->wrap(),
                TextColumn::make('penyampaian_materi')
                    ->label('Penyampaian Materi')
                    ->getStateUsing(function ($record) {
                        $materiTersampaikan = $record->rundownEventPersiapan->filter(fn($item) => (bool) $item->materi_tersampaikan)->count();
                        $totalMateri = $record->daftarMateriPersiapan ? $record->daftarMateriPersiapan->count() : 0;
                        if ($totalMateri === 0) {
                            $totalMateri = $record->rundownEventPersiapan->whereNotNull('id_daftar_materi_persiapan')->count();
                        }
                        if ($totalMateri === 0) {
                            $totalMateri = $materiTersampaikan;
                        } else {
                            $totalMateri = max($totalMateri, $materiTersampaikan);
                        }
                        $persenMateri = $totalMateri > 0 ? min(100, round(($materiTersampaikan / $totalMateri) * 100)) : 0;
                        return "{$materiTersampaikan} Materi ({$persenMateri}%)";
                    })
                    ->wrap(),
                TextColumn::make('ketepatan_waktu_linimasa')
                    ->label('Ketepatan Waktu Linimasa')
                    ->getStateUsing(function ($record) {
                        $linimasas = $record->linimasaProgramKerja;
                        $total = $linimasas->count();
                        if ($total === 0) {
                            return '0/0 (0%)';
                        }
                        $onTime = 0;
                        foreach ($linimasas as $task) {
                            if ($task->status == 1 && $task->aktual_selesai && $task->rencana_selesai) {
                                if (Carbon::parse($task->aktual_selesai)->startOfDay()->lte(Carbon::parse($task->rencana_selesai)->startOfDay())) {
                                    $onTime++;
                                }
                            }
                        }
                        $percent = round(($onTime / $total) * 100);
                        return "{$onTime}/{$total} Tepat Waktu ({$percent}%)";
                    })
                    ->wrap(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'jadwal_pelaksanaan',
                    'ketercapaian_output',
                    'ketercapaian_tujuan',
                    'kesesuaian_rundown',
                    'penyampaian_materi',
                ],
            ))
            ->defaultGroup('id_tanggal_pelaksanaan_kegiatan')
            ->groups([
                Group::make('id_tanggal_pelaksanaan_kegiatan')
                    ->label('Nama Event')
                    ->collapsible()
                    ->getTitleFromRecordUsing(fn($record) => $record->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? '-'),
            ]);
    }
}

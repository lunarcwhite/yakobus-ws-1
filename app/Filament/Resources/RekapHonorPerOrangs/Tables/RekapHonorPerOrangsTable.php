<?php

namespace App\Filament\Resources\RekapHonorPerOrangs\Tables;

use App\Enums\Bulan;
use App\Models\Organization;
use App\Utils\Formater\BulanFormatter;
use App\Utils\Database\QueryUtils;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RekapHonorPerOrangsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn($query) => QueryUtils::applyAccessControl(
                    $query
                        ->withCount('pengajuanHonor as total_pengajuan')
                        ->with(['employee', 'organization', 'pengajuanHonor'])
                )
            )
            ->groups([
                Group::make('bulan')
                    ->label('Bulan')
                    ->getTitleFromRecordUsing(fn($record) => BulanFormatter::format($record->bulan))
                    ->collapsible(),
                Group::make('nama')
                    ->label('Nama')
                    ->collapsible(),
                Group::make('organization.nama_organization')
                    ->label('Unit')
                    ->collapsible(),
            ])
            ->defaultGroup('bulan')
            ->defaultSort('nama', 'asc')
            ->columns([
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->formatStateUsing(fn($state) => BulanFormatter::format($state))
                    ->sortable(),

                TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit_list')
                    ->label('Unit')
                    ->getStateUsing(fn($record) => $record->unit_list)
                    ->placeholder('-')
                    ->sortable(query: function ($query, $direction) {
                        return $query->orderBy('id_organization', $direction);
                    }),

                TextColumn::make('in_out')
                    ->label('IN / OUT')
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'IN' => 'success',
                        'OUT' => 'info',
                        default => 'warning',
                    })
                    ->alignCenter(),

                TextColumn::make('total_pengajuan')
                    ->wrapHeader()
                    ->label('Jumlah Pengajuan')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('total_honor')
                    ->label('Total Honor')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),

                TextInputColumn::make('dibayarkan')
                    ->label('Dibayarkan')
                    ->moneyInput()
                    ->alignEnd()
                    ->afterStateUpdated(function ($record, $state) {
                        if (blank($state)) {
                            $record->tanggal_dibayarkan = null;
                        } elseif (!blank($state) && $record->tanggal_dibayarkan == null) {
                            $record->tanggal_dibayarkan = now();
                        }
                        $record->save();
                    })
                    ->sortable(),

                TextColumn::make('status_pembayaran')
                    ->label('Status')
                    ->badge()
                    ->state(function ($record) {
                        $dibayarkan = (float) $record->dibayarkan;
                        $total = (float) $record->total_honor;

                        if ($dibayarkan <= 0) {
                            return 'Belum Dibayar';
                        }
                        if ($dibayarkan < $total) {
                            return 'Dibayar Sebagian';
                        }
                        if ($dibayarkan > $total) {
                            return 'Kelebihan Bayar';
                        }
                        return 'Lunas';
                    })
                    ->color(fn($state) => match ($state) {
                        'Belum Dibayar' => 'danger',
                        'Dibayar Sebagian' => 'warning',
                        'Kelebihan Bayar' => 'danger',
                        'Lunas' => 'success',
                        default => 'secondary',
                    })
                    ->sortable(query: function ($query, $direction) {
                        return $query->orderByRaw('dibayarkan >= total_honor ' . $direction);
                    }),

                TextInputColumn::make('tanggal_dibayarkan')
                    ->label('Tanggal Dibayarkan')
                    ->type('date')
                    ->alignCenter()
                    ->sortable(),

                TextInputColumn::make('catatan')
                    ->label('Catatan')
                    ->extraInputAttributes([
                        'style' => 'min-width:350px',
                    ])
            ])
            ->filters([
                SelectFilter::make('nama')
                    ->label('Nama')
                    ->options(
                        fn() =>
                        \App\Models\RekapHonorPerOrang::query()
                            ->distinct()
                            ->orderBy('nama')
                            ->pluck('nama', 'nama')
                            ->toArray()
                    )
                    ->searchable(),
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(Bulan::getOptions()),
                SelectFilter::make('id_organization')
                    ->label('Unit')
                    ->options(fn() => Organization::yangPerluDitampilkan()->pluck('nama_organization', 'id')->toArray())
                    ->query(function (Builder $query, array $data) {
                        if (empty($data['value'])) {
                            return $query;
                        }
                        $orgId = (int) $data['value'];
                        $org = Organization::find($orgId);
                        $unitName = $org?->nama_organization;

                        return $query->where(function ($q) use ($orgId, $unitName) {
                            $q->where('id_organization', $orgId)
                                ->orWhereHas('pengajuanHonor', function ($sub) use ($orgId, $unitName) {
                                    $sub->where('id_organization', $orgId);
                                    if ($unitName) {
                                        $sub->orWhere('unit', $unitName);
                                    }
                                });
                        });
                    }),
                SelectFilter::make('in_out')
                    ->label('IN / OUT')
                    ->options([
                        'IN' => 'IN (Internal)',
                        'OUT' => 'OUT (Eksternal)',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (empty($data['value'])) {
                            return $query;
                        }
                        if ($data['value'] === 'IN') {
                            return $query->where(function ($q) {
                                $q->where(function ($sub) {
                                    $sub->whereNotNull('id_employee')
                                        ->whereHas('employee', function ($empQ) {
                                            $empQ->whereRaw("UPPER(TRIM(COALESCE(unit, ''))) != 'EKSTERNAL'");
                                        });
                                })->orWhereHas('pengajuanHonor', function ($subPh) {
                                    $subPh->whereNotNull('id_employee')
                                        ->whereHas('employee', function ($empQ) {
                                            $empQ->whereRaw("UPPER(TRIM(COALESCE(unit, ''))) != 'EKSTERNAL'");
                                        });
                                });
                            });
                        }
                        if ($data['value'] === 'OUT') {
                            return $query->where(function ($q) {
                                $q->whereNull('id_employee')
                                    ->orWhereNotNull('pelatih_id')
                                    ->orWhereHas('employee', function ($empQ) {
                                        $empQ->whereRaw("UPPER(TRIM(COALESCE(unit, ''))) = 'EKSTERNAL'");
                                    })
                                    ->orWhereHas('pengajuanHonor', function ($subPh) {
                                        $subPh->whereNull('id_employee')
                                            ->orWhereNotNull('pelatih_id')
                                            ->orWhereHas('employee', function ($empQ) {
                                                $empQ->whereRaw("UPPER(TRIM(COALESCE(unit, ''))) = 'EKSTERNAL'");
                                            });
                                    });
                            });
                        }
                        return $query;
                    }),
                SelectFilter::make('status_pembayaran')
                    ->label('Status Pembayaran')
                    ->options([
                        'belum_dibayar' => 'Belum Dibayar',
                        'dibayar_sebagian' => 'Dibayar Sebagian',
                        'lunas' => 'Lunas',
                        'kelebihan_bayar' => 'Kelebihan Bayar',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return match ($data['value']) {
                            'belum_dibayar' => $query->where(function ($q) {
                                $q->whereNull('dibayarkan')->orWhere('dibayarkan', '<=', 0);
                            }),
                            'dibayar_sebagian' => $query->whereColumn('dibayarkan', '<', 'total_honor')
                                ->where('dibayarkan', '>', 0),
                            'lunas' => $query->whereColumn('dibayarkan', '=', 'total_honor')
                                ->where('dibayarkan', '>', 0),
                            'kelebihan_bayar' => $query->whereColumn('dibayarkan', '>', 'total_honor'),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                \Filament\Actions\Action::make('merge_into')
                    ->label('Gabungkan ke Rekap Lain')
                    ->icon('heroicon-o-arrow-right-start-on-rectangle')
                    ->color('warning')
                    ->visible(fn() => auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                    ->modalHeading(fn(\App\Models\RekapHonorPerOrang $record) => "Gabungkan Rekap '{$record->nama}' ke Rekap Lain")
                    ->modalDescription('Seluruh rincian pengajuan honor dari rekap ini akan dipindahkan ke rekap tujuan yang Anda pilih, dan rekap saat ini akan dihapus.')
                    ->schema(function (\App\Models\RekapHonorPerOrang $record) {
                        $currentMonth = $record->bulan instanceof \BackedEnum ? $record->bulan->value : $record->bulan;
                        return [
                            \Filament\Forms\Components\Select::make('target_id')
                                ->label('Pilih Rekap Tujuan (Bulan Sama)')
                                ->options(function () use ($record, $currentMonth) {
                                    return \App\Models\RekapHonorPerOrang::query()
                                        ->where('bulan', $currentMonth)
                                        ->where('id', '!=', $record->id)
                                        ->with('organization')
                                        ->get()
                                        ->mapWithKeys(function ($r) {
                                            $totalFormatted = number_format((float)$r->total_honor, 0, ',', '.');
                                            return [$r->id => "{$r->nama} (Unit: {$r->unit_list} | Total: Rp {$totalFormatted})"];
                                        })
                                        ->toArray();
                                })
                                ->searchable()
                                ->required(),
                            \Filament\Forms\Components\TextInput::make('nama_final')
                                ->label('Nama Resmi / Standar (Opsional)')
                                ->placeholder('Biarkan kosong jika memakai nama pada rekap tujuan')
                                ->helperText('Jika diisi, nama rekap tujuan akan diperbarui dengan nama ini.'),
                        ];
                    })
                    ->action(function (\App\Models\RekapHonorPerOrang $record, array $data) {
                        $target = \App\Models\RekapHonorPerOrang::find($data['target_id']);
                        if (!$target) {
                            \Filament\Notifications\Notification::make()->title('Rekap tujuan tidak ditemukan')->danger()->send();
                            return;
                        }

                        try {
                            $merged = \App\Utils\Honor\RekapHonorMerger::merge($target, [$record], $data['nama_final'] ?? null);
                            \Filament\Notifications\Notification::make()
                                ->title("Berhasil menggabungkan ke rekap '{$merged->nama}'")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            \Filament\Notifications\Notification::make()
                                ->title('Gagal menggabungkan rekap')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\BulkAction::make('merge_rekap')
                        ->label('Gabungkan Rekap Terpilih')
                        ->icon('heroicon-o-arrows-pointing-in')
                        ->color('warning')
                        ->visible(fn() => auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                        ->modalHeading('Gabungkan Rekapitulasi Terpilih')
                        ->modalDescription('Pilih salah satu rekapitulasi sebagai data utama. Seluruh pengajuan honor dari rekap lainnya akan dialihkan ke data utama ini, dan rekap duplikat akan dihapus.')
                        ->schema(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $options = $records->mapWithKeys(function ($r) {
                                $totalFormatted = number_format((float)$r->total_honor, 0, ',', '.');
                                return [$r->id => "{$r->nama} (Unit: {$r->unit_list} | Total: Rp {$totalFormatted})"];
                            })->toArray();

                            return [
                                \Filament\Forms\Components\Select::make('target_id')
                                    ->label('Pilih Rekap Utama (Tujuan Penggabungan)')
                                    ->options($options)
                                    ->required()
                                    ->helperText('Rekap ini yang akan dipertahankan, sedangkan rekap terpilih lainnya akan digabungkan ke dalamnya.'),
                                \Filament\Forms\Components\TextInput::make('nama_final')
                                    ->label('Nama Resmi Baru (Opsional)')
                                    ->placeholder('Biarkan kosong jika ingin memakai nama pada rekap utama')
                                    ->helperText('Contoh: BUDI SANTOSO'),
                            ];
                        })
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records, array $data) {
                            if ($records->count() < 2) {
                                \Filament\Notifications\Notification::make()
                                    ->title('Pilih minimal 2 rekapitulasi untuk digabungkan')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            // Pastikan semua record berada pada bulan yang sama
                            $uniqueMonths = $records->map(fn($r) => $r->bulan instanceof \BackedEnum ? $r->bulan->value : $r->bulan)->unique();
                            if ($uniqueMonths->count() > 1) {
                                \Filament\Notifications\Notification::make()
                                    ->title('Gagal: Rekapitulasi yang dipilih memiliki periode bulan yang berbeda')
                                    ->body('Hanya rekapitulasi dalam bulan yang sama yang dapat digabungkan.')
                                    ->danger()
                                    ->send();
                                return;
                            }

                            $target = $records->firstWhere('id', $data['target_id']);
                            if (!$target) {
                                \Filament\Notifications\Notification::make()->title('Rekap utama tidak valid')->danger()->send();
                                return;
                            }

                            $sources = $records->reject(fn($r) => (int)$r->id === (int)$target->id);

                            try {
                                $merged = \App\Utils\Honor\RekapHonorMerger::merge($target, $sources, $data['nama_final'] ?? null);
                                \Filament\Notifications\Notification::make()
                                    ->title("Berhasil menggabungkan {$records->count()} rekapitulasi ke '{$merged->nama}'")
                                    ->success()
                                    ->send();
                            } catch (\Throwable $e) {
                                \Filament\Notifications\Notification::make()
                                    ->title('Gagal menggabungkan rekapitulasi')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}

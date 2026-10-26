<?php

namespace App\Filament\Resources\RekapHonorPerOrangs\Tables;

use App\Enums\Bulan;
use App\Models\Organization;
use App\Models\RekapHonorPerOrang;
use App\Utils\Formater\BulanFormatter;
use App\Utils\Database\QueryUtils;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use App\Filament\Filters\BulanSelectFilter;
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RekapHonorPerOrangsTable
{
    public static function canManage(): bool
    {
        return (bool) auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']);
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn($query) => QueryUtils::applyAccessControl(
                    $query
                        ->withCount('pengajuanHonor as total_pengajuan')
                        ->with(['employee', 'organization', 'pengajuanHonor.employee'])
                )
            )
            ->recordUrl(function ($record) {
                if (! self::canManage()) {
                    return null;
                }

                try {
                    return \App\Filament\Resources\RekapHonorPerOrangs\RekapHonorPerOrangResource::getUrl('edit', ['record' => $record]);
                } catch (\Throwable) {
                    return null;
                }
            })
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
                        return $query->orderBy(
                            Organization::select('nama_organization')
                                ->whereColumn('organization.id', 'rekap_honor_per_orangs.id_organization'),
                            $direction
                        );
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

                TextColumn::make('dibayarkan')
                    ->label('Dibayarkan')
                    ->money('IDR', locale: 'id', decimalPlaces: 5)
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('status_pembayaran')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(fn($record) => $record->status_pembayaran)
                    ->color(fn($record) => $record->status_pembayaran_color)
                    ->sortable(query: function ($query, $direction) {
                        return $query->orderByRaw("
                            CASE 
                                WHEN COALESCE(dibayarkan, 0) <= 0 THEN 1 
                                WHEN dibayarkan < total_honor THEN 2 
                                WHEN dibayarkan = total_honor THEN 3 
                                ELSE 4 
                            END {$direction}
                        ");
                    }),

                TextInputColumn::make('tanggal_dibayarkan')
                    ->label('Tanggal Dibayarkan')
                    ->dateInput()
                    ->disabled(fn() => !self::canManage())
                    ->sortable(),

                TextColumn::make('catatan')
                    ->label('Catatan')
                    ->wrap()
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama', 'unit_list', 'catatan'],
                optionalColumns: [],
            ))
            ->filters([
                SelectFilter::make('nama')
                    ->label('Nama')
                    ->options(
                        fn() =>
                        QueryUtils::applyAccessControl(
                            \App\Models\RekapHonorPerOrang::query()
                        )
                            ->distinct()
                            ->orderBy('nama')
                            ->pluck('nama', 'nama')
                            ->toArray()
                    )
                    ->searchable(),
                BulanSelectFilter::make()
                    ->defaultLatestAvailableMonth(\App\Models\RekapHonorPerOrang::class),
                OrganizationSelectFilter::make()
                    ->query(function (Builder $query, array $data) {
                        if (empty($data['value'])) {
                            return $query;
                        }
                        $orgId = (int) $data['value'];
                        $unitName = Organization::where('id', $orgId)->value('nama_organization');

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
                                            $empQ->whereRaw("UPPER(TRIM(COALESCE(employment_status, ''))) NOT IN ('PKS', 'PKH')");
                                        });
                                })->orWhereHas('pengajuanHonor', function ($subPh) {
                                    $subPh->whereNotNull('id_employee')
                                        ->whereHas('employee', function ($empQ) {
                                            $empQ->whereRaw("UPPER(TRIM(COALESCE(employment_status, ''))) NOT IN ('PKS', 'PKH')");
                                        });
                                });
                            });
                        }
                        if ($data['value'] === 'OUT') {
                            return $query->where(function ($q) {
                                $q->whereNull('id_employee')
                                    ->orWhereNotNull('pelatih_id')
                                    ->orWhereHas('employee', function ($empQ) {
                                        $empQ->whereRaw("UPPER(TRIM(COALESCE(employment_status, ''))) IN ('PKS', 'PKH')");
                                    })
                                    ->orWhereHas('pengajuanHonor', function ($subPh) {
                                        $subPh->whereNull('id_employee')
                                            ->orWhereNotNull('pelatih_id')
                                            ->orWhereHas('employee', function ($empQ) {
                                                $empQ->whereRaw("UPPER(TRIM(COALESCE(employment_status, ''))) IN ('PKS', 'PKH')");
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
                ViewAction::make(),
                Action::make('update_payment')
                    ->label('Ubah Pembayaran dan Catatan')
                    ->icon('heroicon-o-banknotes')
                    ->visible(fn() => self::canManage())
                    ->modalHeading(fn(RekapHonorPerOrang $record) => 'Pembayaran Honor - '.$record->nama)
                    ->modalSubmitActionLabel('Simpan')
                    ->schema(fn() => [
                        TextEntry::make('total_honor')->label('Total Honor')
                            ->state(fn(?RekapHonorPerOrang $record) => $record?->total_honor)
                            ->money('IDR', locale: 'id', decimalPlaces: 5),
                        TextInput::make('dibayarkan')->label('Dibayarkan')->moneyInput()
                            ->helperText('Tanggal terisi otomatis saat nominal berubah dan tanggal belum diisi. Mengosongkan nominal menghapus tanggal.'),
                        Textarea::make('catatan')->label('Catatan')->rows(3),
                    ])
                    ->fillForm(function (RekapHonorPerOrang $record): array {
                        abort_unless(self::canManage(), 403);
                        $record->refresh();
                        $current = QueryUtils::applyAccessControl(RekapHonorPerOrang::query())->findOrFail($record->getKey());

                        return ['dibayarkan' => $current->dibayarkan, 'catatan' => $current->catatan];
                    })
                    ->action(function (RekapHonorPerOrang $record, array $data, Action $action): void {
                        abort_unless(self::canManage(), 403);
                        $current = QueryUtils::applyAccessControl(RekapHonorPerOrang::query())->findOrFail($record->getKey());
                        if (array_key_exists('dibayarkan', $data) && is_string($data['dibayarkan'])) {
                            $data['dibayarkan'] = trim(str_replace(',', '', $data['dibayarkan']));
                            if ($data['dibayarkan'] === '') {
                                $data['dibayarkan'] = null;
                            }
                        }
                        $updates = validator($data, [
                            'dibayarkan' => ['present', 'nullable', 'numeric'],
                            'catatan' => ['present', 'nullable', 'string'],
                        ])->validate();
                        $updates['dibayarkan'] = $updates['dibayarkan'] === null ? null : round((float) $updates['dibayarkan'], 5);
                        $oldPayment = $current->dibayarkan === null ? null : (float) $current->dibayarkan;
                        if ($oldPayment !== $updates['dibayarkan']) {
                            if ($updates['dibayarkan'] === null) {
                                $updates['tanggal_dibayarkan'] = null;
                            } elseif ($current->tanggal_dibayarkan === null) {
                                $updates['tanggal_dibayarkan'] = now()->toDateString();
                            }
                        }
                        $current->update($updates);
                        $action->success();
                    })
                    ->successNotificationTitle('Pembayaran dan catatan diperbarui'),
                EditAction::make()
                    ->visible(fn() => self::canManage()),
                \Filament\Actions\Action::make('merge_into')
                    ->label('Gabungkan ke Rekap Lain')
                    ->icon('heroicon-o-arrow-right-start-on-rectangle')
                    ->color('warning')
                    ->visible(fn() => self::canManage())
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
                                        ->with(['organization', 'pengajuanHonor'])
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
                        ->visible(fn() => self::canManage())
                        ->modalHeading('Gabungkan Rekapitulasi Terpilih')
                        ->modalDescription('Pilih salah satu rekapitulasi sebagai data utama. Seluruh pengajuan honor dari rekap lainnya akan dialihkan ke data utama ini, dan rekap duplikat akan dihapus.')
                        ->schema(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $records->loadMissing(['organization', 'pengajuanHonor']);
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

                    \Filament\Actions\BulkAction::make('bulk_update_pembayaran')
                        ->label('Set Pembayaran Massal')
                        ->icon('heroicon-o-banknotes')
                        ->color('success')
                        ->visible(fn() => self::canManage())
                        ->modalHeading('Set Pembayaran Massal')
                        ->modalDescription('Perbarui tanggal dan nominal/status pembayaran untuk seluruh rekapitulasi honor yang dipilih.')
                        ->schema([
                            \Filament\Forms\Components\DatePicker::make('tanggal_dibayarkan')
                                ->label('Tanggal Pembayaran')
                                ->default(now()->toDateString())
                                ->required()
                                ->native(false)
                                ->displayFormat('d M Y'),

                            \Filament\Forms\Components\Radio::make('mode_pembayaran')
                                ->label('Mode Pengisian Nominal')
                                ->options([
                                    'lunas' => 'Tandai Lunas Otomatis (Dibayarkan = Total Honor masing-masing)',
                                    'nominal_sama' => 'Isi Nominal Tetap/Sama ke Seluruh Data Terpilih',
                                    'tanggal_saja' => 'Hanya Update Tanggal (Pertahankan nominal dibayarkan saat ini)',
                                ])
                                ->default('lunas')
                                ->live()
                                ->required(),

                            \Filament\Forms\Components\TextInput::make('nominal_custom')
                                ->label('Nominal Dibayarkan (Flat/Sama)')
                                ->moneyInput()
                                ->visible(fn($get) => $get('mode_pembayaran') === 'nominal_sama')
                                ->required(fn($get) => $get('mode_pembayaran') === 'nominal_sama')
                                ->helperText('Nominal ini akan diterapkan ke seluruh data terpilih.'),

                            \Filament\Forms\Components\TextInput::make('catatan')
                                ->label('Catatan Transaksi (Opsional)')
                                ->placeholder('Contoh: Transfer Payroll Bank Mandiri')
                                ->helperText('Jika diisi, catatan ini akan ditambahkan ke data masing-masing.'),
                        ])
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records, array $data) {
                            $tanggal = $data['tanggal_dibayarkan'] ? \Carbon\Carbon::parse($data['tanggal_dibayarkan'])->format('Y-m-d') : null;
                            $mode = $data['mode_pembayaran'];
                            $customNominal = isset($data['nominal_custom']) ? (float) $data['nominal_custom'] : null;
                            $catatan = filled($data['catatan'] ?? null) ? trim($data['catatan']) : null;

                            \Illuminate\Support\Facades\DB::transaction(function () use ($records, $tanggal, $mode, $customNominal, $catatan) {
                                foreach ($records as $record) {
                                    $updates = [
                                        'tanggal_dibayarkan' => $tanggal,
                                    ];

                                    if ($mode === 'lunas') {
                                        $updates['dibayarkan'] = (float) $record->total_honor;
                                    } elseif ($mode === 'nominal_sama') {
                                        $updates['dibayarkan'] = $customNominal;
                                    }

                                    if ($catatan) {
                                        $existingCatatan = trim((string) $record->catatan);
                                        $updates['catatan'] = filled($existingCatatan) ? "{$existingCatatan}; {$catatan}" : $catatan;
                                    }

                                    $record->update($updates);
                                }
                            });

                            \App\Utils\Cache\CacheStd::incrementEkskurHonorCacheVersion();
                            \App\Utils\Cache\CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();

                            \Filament\Notifications\Notification::make()
                                ->title("Berhasil memperbarui pembayaran untuk {$records->count()} rekapitulasi")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ])
                    ->visible(fn() => self::canManage()),
            ]);
    }
}

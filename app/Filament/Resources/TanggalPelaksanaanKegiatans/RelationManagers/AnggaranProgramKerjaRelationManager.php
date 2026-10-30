<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use App\Filament\Tables\HeaderActionGroup;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Hidden;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Forms\Components\Repeater\TableColumn;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Budget\CustomizedRateBadgeHelper;
use App\Utils\Budget\SuperAdminBudgetResetHelper;
use App\Utils\Budget\SuperAdminBudgetInsertionHelper;
use App\Models\KategoriItemAnggaran;
use Filament\Schemas\Components\Grid;
use App\Models\ItemAnggaran;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Illuminate\Database\Query\Builder;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Section;
use Illuminate\Support\HtmlString;
use Filament\Schemas\Components\Tabs\Tab;
use App\Models\CatatanAnggaran;
use App\Models\SumberDana;
use App\Models\AnggaranProgramKerja;
use App\Utils\Event\EventPlanningHelper;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

use function PHPUnit\Framework\isEmpty;

class AnggaranProgramKerjaRelationManager extends RelationManager
{
    protected static string $relationship = 'anggaranProgramKerja';

    protected static bool $useLimitingRule = false;

    protected static ?string $pluralModelLabel = 'Event Budget';

    protected static ?string $pluralLabel = 'Event Budget';

    protected static ?string $title = 'Event Budget';

    protected static ?string $label = 'Event Budget';

    protected $listeners = [
        'proposalCreated' => '$refresh',
    ];

    public function isReadOnly(): bool
    {
        $user = auth()->user();
        if ($user === null) {
            return true;
        }

        if ($user->hasRole('SUPER_ADMIN')) {
            return false;
        }

        $employee = $user?->employee;
        $employeeId = $employee?->id;
        $userOrgIds = $user?->organizationIds() ?? [];

        $isPic = $user->hasRole(['PIC', 'PIC_EVENT']);
        $isPicForThisEvent = $this->ownerRecord->id_employee && $employeeId && ((int) $this->ownerRecord->id_employee === (int) $employeeId);

        $isManajemen = $user->hasRole('MANAJEMEN');
        $prokerOrgId = $this->ownerRecord->programKerja?->id_organization;
        $isSameOrganization = $prokerOrgId && in_array($prokerOrgId, $userOrgIds);

        $canEdit = ($isPic && $isPicForThisEvent) || ($isManajemen && $isSameOrganization);

        if (!$canEdit) {
            return true;
        }

        // 1. Tarik relasi proposal ke dalam variabel agar lebih mudah dicek
        $proposal = $this->ownerRecord->approvalProposal;

        // 2. Jika proposal belum dibuat sama sekali, form BISA DIEDIT
        if (!$proposal) {
            return false;
        }

        // 3. Jika proposal ADA, cek apakah statusnya termasuk dalam daftar REJECT
        $isRejected = $proposal->status_approved?->isRejected() ?? false;

        // 4. Jika Direject -> kembalikan false (bisa diedit). 
        //    Jika status lain (Pending/Approved) -> kembalikan true (Read Only).
        return !$isRejected;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return Tab::make('Event Budget')
            ->badge(
                function () use ($ownerRecord) {
                    if ($ownerRecord->relationLoaded('anggaranProgramKerja') && $ownerRecord->anggaranProgramKerja->isEmpty()) {
                        return 0;
                    }

                    if (auth()->user()->hasRole('PIC')) {
                        return CatatanAnggaran::whereHas('anggaranProgramKerja', fn($q) => $q->where('id_tanggal_pelaksanaan_kegiatan', $ownerRecord->id))->count();
                    }

                    return \App\Models\BalasanCatatanAnggaran::whereHas('catatanAnggaran.anggaranProgramKerja', fn($q) => $q->where('id_tanggal_pelaksanaan_kegiatan', $ownerRecord->id))->count();
                }
            )
            ->badgeColor('info')
            ->badgeTooltip(function () {
                if (auth()->user()->hasRole('PIC')) {
                    return "Ada catatan";
                } else {
                    return "Ada balasan";
                }
            })
            ->icon('heroicon-m-document-text');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('id_program_kerja')
                    ->default(function () {
                        return $this->ownerRecord->id_program_kerja;
                    }),
                Select::make('kategori_item_anggaran_id')
                    ->label('Kategori budget item')
                    ->options(function () {
                        if (static::$useLimitingRule && $this->ownerRecord->updateAnggaranProgramKerja()->exists()) {
                            // 1. Ambil ID dari semua item anggaran yang sudah pernah dibuat/diinput di kegiatan ini
                            $usedItemAnggaranIds = $this->ownerRecord->anggaranProgramKerja()
                                ->pluck('id_item_anggaran')
                                ->filter() // Menghindari nilai null
                                ->toArray();

                            // 2. Ambil ID Kategori dari item-item tersebut
                            $usedCategoryIds = ItemAnggaran::whereIn('id', $usedItemAnggaranIds)
                                ->pluck('kategori_item_anggaran_id')
                                ->unique()
                                ->toArray();

                            // 3. Tampilkan hanya Kategori yang ID-nya ada di daftar usedCategoryIds
                            return KategoriItemAnggaran::whereIn('id', $usedCategoryIds)
                                ->pluck('nama_kategori_item_anggaran', 'id');
                        }
                        return KategoriItemAnggaran::pluck('nama_kategori_item_anggaran', 'id');
                    })
                    ->live()
                    ->hidden(function ($operation) {
                        return $operation == "edit";
                    })
                    ->required(),
                Select::make('id_item_anggaran')
                    ->label('Budget item')
                    ->options(function ($get, $operation) {

                        $usedItemAnggaranIds = $this->ownerRecord->anggaranProgramKerja()
                            ->pluck('id_item_anggaran')
                            ->filter() // Menghindari nilai null
                            ->toArray();
                        $usedCategoryIds = ItemAnggaran::whereIn('id', $usedItemAnggaranIds)
                            ->pluck('kategori_item_anggaran_id')
                            ->unique()
                            ->toArray();
                        if ($operation == "edit") {
                            if (static::$useLimitingRule) {
                                return ItemAnggaran::whereIn('kategori_item_anggaran_id', $usedCategoryIds)
                                    ->pluck('nama_item_anggaran', 'id');
                            }
                            return ItemAnggaran::pluck('nama_item_anggaran', 'id');
                        }

                        // 1. Ambil ID Kategori yang sedang dipilih saat ini
                        $categoryId = $get('kategori_item_anggaran_id');

                        // Jika kategori belum dipilih, kembalikan pilihan kosong
                        if (!$categoryId) {
                            return [];
                        }

                        // 3. Tampilkan item yang kategorinya sesuai DAN ID-nya ada di daftar yang sudah dipakai
                        if (static::$useLimitingRule && $this->ownerRecord->updateAnggaranProgramKerja()->exists()) {
                            return ItemAnggaran::where('kategori_item_anggaran_id', $categoryId)
                                ->whereIn('id', $usedItemAnggaranIds)
                                ->pluck('nama_item_anggaran', 'id');
                        }
                        return ItemAnggaran::where('kategori_item_anggaran_id', $categoryId)
                            ->pluck('nama_item_anggaran', 'id');
                    })
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, Set $set) {
                        $item = ItemAnggaran::find($state);
                        if ($item) {
                            $defaultKuantitas = $item->kategoriItemAnggaran->id_satuan_kuantitas ?? null;
                            $defaultFrekuensi = $item->kategoriItemAnggaran->id_satuan_frekuensi ?? null;
                            $defaultVolume = $item->kategoriItemAnggaran->id_satuan_volume ?? null;
                            $harga = $item->budget_item_anggaran ?? 0;

                            $set('harga_satuan', $harga);
                            $set('q1_kuantitas', 1);
                            $set('id_satuan_kuantitas', $defaultKuantitas);
                            $set('q2_frekuensi', 1);
                            $set('id_satuan_frekuensi', $defaultFrekuensi);
                            $set('q3_volume', 1);
                            $set('id_satuan_volume', $defaultVolume);
                        }
                    }),
                Textarea::make('keterangan')
                    ->columnSpanFull(),
                TextInput::make('q1_kuantitas')
                    ->live(onBlur: true)
                    ->numeric(),
                Select::make('id_satuan_kuantitas')
                    ->relationship('satuanKuantitas', 'satuan_kuantitas'),
                TextInput::make('q2_frekuensi')
                    ->live(onBlur: true)
                    ->numeric(),
                Select::make('id_satuan_frekuensi')
                    ->relationship('satuanFrekuensi', 'satuan_frekuensi'),
                TextInput::make('q3_volume')
                    ->live(onBlur: true)
                    ->numeric(),
                Select::make('id_satuan_volume')
                    ->relationship('satuanVolume', 'satuan_volume'),
                TextInput::make('harga_satuan')
                    ->label('Harga Satuan')
                    ->moneyInput()
                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                        $itemId = $get('id_item_anggaran');
                        if (! $itemId) {
                            return;
                        }

                        $item = ItemAnggaran::find($itemId);
                        if (! $item || $item->budget_item_anggaran == 0) {
                            return;
                        }

                        $maxPerubahan = $item->kategoriItemAnggaran->max_perubahan_persen ?? 0;

                        $originalPrice = (float) $item->budget_item_anggaran;

                        $maxAllowed = $originalPrice * (1 + ($maxPerubahan / 100));

                        $currentInput = (float) preg_replace('/[^0-9]/', '', (string) $state);

                        if ($currentInput > $maxAllowed) {
                            $set('harga_satuan', $maxAllowed);

                            Notification::make()
                                ->title('Batas Perubahan Terlampaui')
                                ->body(
                                    'Budget rate tidak boleh melebihi ' . $maxPerubahan . '% dari Standar Rate. '
                                        . 'Budget rate otomatis disesuaikan ke Rp ' . number_format($maxAllowed, 0, ',', '.')
                                )
                                ->warning()
                                ->persistent() // Agar user harus klik 'close' atau sadar ada perubahan
                                ->send();
                        }
                    })
                    ->belowContent(function (Get $get) {
                        $itemId = $get('id_item_anggaran');
                        if (! $itemId) {
                            return null;
                        }

                        $item = ItemAnggaran::find($itemId);
                        if ($item) {
                            $satuan = $item->satuan_item_anggaran;

                            return " 💡rate per {$satuan}";
                        }

                        return null;
                    })
                    ->required()
                    ->default(function (callable $get) {
                        $itemId = $get('id_item_anggaran');
                        if ($itemId) {
                            return ItemAnggaran::find($itemId)?->budget_item_anggaran;
                        }

                        return 0;
                    })
                    ->live(onBlur: true)
                    ->disabled(function (Get $get) {
                        $itemId = $get('id_item_anggaran');
                        if (! $itemId) {
                            return false;
                        }

                        $item = ItemAnggaran::find($itemId);

                        return $item ? ! $item->isEditable->value : false;
                    })
                    ->hint(function (Get $get) {
                        $itemId = $get('id_item_anggaran');
                        if (! $itemId) {
                            return null;
                        }

                        $item = ItemAnggaran::find($itemId);
                        if ($item && $item->isEditable->value) {
                            $currentValue = (float) $get('harga_satuan');
                            $originalValue = (float) $item->budget_item_anggaran;

                            // Hanya tampilkan hint jika nilai sudah diubah
                            if ($currentValue != $originalValue) {
                                $original = number_format($originalValue, 0, ',', '.');

                                return "Customized rate. Standard rate: Rp. {$original}";
                            }
                        }

                        return null;
                    })
                    ->dehydrated(true),
                Select::make('id_sumber_dana')
                    ->required()
                    ->default(function () {
                        return SumberDana::first()?->id ?? null;
                    })
                    ->relationship('sumberDana', 'sumber_dana'),
                Placeholder::make('grand_total')
                    ->label('Total budget line')
                    ->content(function ($get) {
                        $q1 = (int) ($get('q1_kuantitas') ?: 1);
                        $q2 = (int) ($get('q2_frekuensi') ?: 1);
                        $q3 = (int) ($get('q3_volume') ?: 1);

                        // Ambil string raw dari input
                        $hargaRaw = (string) $get('harga_satuan');

                        // Gunakan regex untuk MENGHAPUS SEMUA karakter selain angka 0-9
                        // Contoh: "3,500,000" atau "3.500.000" akan menjadi "35000000"
                        $hargaBersih = preg_replace('/[^0-9]/', '', $hargaRaw);

                        // Konversi ke integer setelah benar-benar bersih
                        $harga = (int) ($hargaBersih ?: 0);

                        $total = $q1 * $q2 * $q3 * $harga;

                        return 'Rp ' . number_format($total, 0, ',', '.');
                    })
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description(function () {
                $rule = EventPlanningHelper::checkBudgetRule($this->ownerRecord);
                if (!$rule['status']) {
                    return new HtmlString("<span class='text-danger-600 font-bold flex items-center gap-1'><x-heroicon-m-exclamation-triangle class='w-5 h-5'/> {$rule['message']}</span>");
                }
                return new HtmlString("<span class='text-success-600 flex items-center gap-1'><x-heroicon-m-check-circle class='w-5 h-5'/> {$rule['message']}</span>");
            })
            ->emptyStateActions([
                Action::make('sync')
                    ->label('Sinkronisasi data budget')
                    ->icon('heroicon-m-arrow-path')
                    ->button()
                    ->action(function (): void {
                        $result = SuperAdminBudgetResetHelper::forceSyncBaseline($this->ownerRecord);
                        Notification::make()
                            ->title($result['message'])
                            ->success()
                            ->send();
                    })
                    ->after(function () {
                        $this->dispatch('linimasaUpdated');
                    }),
            ])
            ->recordTitleAttribute('itemAnggaran.nama_item_anggaran')
            ->modifyQueryUsing(function ($query) {
                $query->with([
                    'itemAnggaran.kategoriItemAnggaran',
                    'catatanAnggaran.balasanCatatanAnggaran.user',
                    'catatanAnggaran.user',
                    'sumberDana',
                    'satuanKuantitas',
                    'satuanFrekuensi',
                    'satuanVolume',
                    'tanggalPelaksanaanKegiatan',
                    'updateAnggaranProgramKerja.satuanKuantitas',
                    'updateAnggaranProgramKerja.satuanFrekuensi',
                    'updateAnggaranProgramKerja.satuanVolume',
                    'updateAnggaranProgramKerja.sumberDana',
                ]);
                $isSynced = $this->ownerRecord->linimasaProgramKerja()
                    ->where('kegiatan', 'Sinkronisasi budget event')
                    ->whereNotNull('aktual_selesai')
                    ->exists()
                    || $this->ownerRecord->updateAnggaranProgramKerja()->exists();

                if (!$isSynced) {
                    $query->whereRaw('1 = 0');
                }
            })
            ->groups([
                Group::make('itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->collapsible()
                    ->label('Kategori budget item'),
            ])
            ->defaultGroup('itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
            ->columns([
                TextColumn::make('itemAnggaran.nama_item_anggaran')
                    ->label('Item Budget')
                    ->searchable()
                    ->sortable()
                    ->description(fn(Model $record): string => $record->keterangan ?? ''),

                TextColumn::make('q1_kuantitas')
                    ->label('Kuantitas (Q1)')
                    ->formatStateUsing(fn(Model $record) => "{$record->q1_kuantitas} {$record->satuanKuantitas?->satuan_kuantitas}")
                    ->description(function ($record) {
                        $original = $record->updateAnggaranProgramKerja;
                        if ($original !== null && $record->q1_kuantitas != $original->q1_kuantitas) {
                            return "Design: {$original->q1_kuantitas} {$original->satuanKuantitas?->satuan_kuantitas}";
                        }
                        return null;
                    })
                    ->color(fn($record) => ($record->updateAnggaranProgramKerja !== null && $record->q1_kuantitas != $record->updateAnggaranProgramKerja->q1_kuantitas) ? 'warning' : null),

                TextColumn::make('q2_frekuensi')
                    ->label('Frekuensi (Q2)')
                    ->formatStateUsing(fn(Model $record) => "{$record->q2_frekuensi} {$record->satuanFrekuensi?->satuan_frekuensi}")
                    ->description(function ($record) {
                        $original = $record->updateAnggaranProgramKerja;
                        if ($original !== null && $record->q2_frekuensi != $original->q2_frekuensi) {
                            return "Design: {$original->q2_frekuensi} {$original->satuanFrekuensi?->satuan_frekuensi}";
                        }
                        return null;
                    })
                    ->color(fn($record) => ($record->updateAnggaranProgramKerja !== null && $record->q2_frekuensi != $record->updateAnggaranProgramKerja->q2_frekuensi) ? 'warning' : null),

                TextColumn::make('q3_volume')
                    ->label('Volume (Q3)')
                    ->formatStateUsing(fn(Model $record) => "{$record->q3_volume} {$record->satuanVolume?->satuan_volume}")
                    ->description(function ($record) {
                        $original = $record->updateAnggaranProgramKerja;
                        if ($original !== null && $record->q3_volume != $original->q3_volume) {
                            return "Design: {$original->q3_volume} {$original->satuanVolume?->satuan_volume}";
                        }
                        return null;
                    })
                    ->color(fn($record) => ($record->updateAnggaranProgramKerja !== null && $record->q3_volume != $record->updateAnggaranProgramKerja->q3_volume) ? 'warning' : null),

                TextColumn::make('harga_satuan')
                    ->label('Harga Satuan')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable()
                    ->description(function ($record) {
                        $originalBudget = $record->updateAnggaranProgramKerja?->harga_satuan;
                        if ($originalBudget !== null && $record->harga_satuan != $originalBudget) {
                            return "Design: " . FormatAngkaJadiMataUang::rupiah($originalBudget);
                        }

                        return CustomizedRateBadgeHelper::make($record->id_item_anggaran, (float) $record->harga_satuan);
                    })
                    ->html()
                    ->color(fn($record) => ($record->updateAnggaranProgramKerja?->harga_satuan != $record->harga_satuan) ? 'warning' : null),

                TextColumn::make('sumberDana.sumber_dana')
                    ->label('Sumber Dana')
                    ->badge()
                    ->sortable()
                    ->description(function ($record) {
                        $original = $record->updateAnggaranProgramKerja;
                        // Membandingkan ID sumber dana agar lebih akurat daripada membandingkan string
                        if ($original !== null && $record->id_sumber_dana != $original->id_sumber_dana) {
                            return "Design: " . $original->sumberDana?->sumber_dana;
                        }
                        return null;
                    })
                    ->color(function ($record) {
                        // Jika berbeda, berikan warna warning, jika sama biarkan default badge warnanya
                        if ($record->updateAnggaranProgramKerja !== null && $record->id_sumber_dana != $record->updateAnggaranProgramKerja->id_sumber_dana) {
                            return 'warning';
                        }
                        return 'primary'; // Atau sesuaikan dengan warna default badge Anda
                    }),

                TextColumn::make('total_budget_line')
                    ->label('Total Budget')
                    ->money('IDR', locale: 'id')
                    ->badge(function ($record) {
                        $originalBudget = $record->updateAnggaranProgramKerja?->total_budget_line;
                        if ($originalBudget > 0) {
                            $persentase = (($record->total_budget_line - $originalBudget) / $originalBudget) * 100;
                            // Munculkan style badge hanya jika ada perubahan
                            return $persentase != 0;
                        }
                        return false;
                    })
                    ->sortable()
                    ->alignRight()
                    ->description(function ($record) {
                        $originalBudget = $record->updateAnggaranProgramKerja?->total_budget_line;
                        $currentBudget = $record->total_budget_line;

                        if ($record->updateAnggaranProgramKerja) {
                            if ($originalBudget !== null && $currentBudget != $originalBudget) {

                                // Hitung persentase perubahan
                                $persentase = 0;
                                if ($originalBudget > 0) {
                                    $persentase = (($currentBudget - $originalBudget) / $originalBudget) * 100;
                                }

                                // Format string (contoh: +25% atau -10%)
                                $simbol = $persentase > 0 ? "+" : "";
                                $teksPersentase = $simbol . round($persentase, 1) . "%";

                                $formatAsli = FormatAngkaJadiMataUang::rupiah($originalBudget);
                                $deskripsi = "Design: {$formatAsli} ({$teksPersentase})";

                                return $deskripsi;
                            }
                            return null;
                        } else {
                            return "Budget line baru";
                        }
                    })
                    ->color(function ($record) {
                        $originalBudget = $record->updateAnggaranProgramKerja?->total_budget_line;
                        $currentBudget = $record->total_budget_line;

                        if ($originalBudget > 0) {
                            $persentase = (($currentBudget - $originalBudget) / $originalBudget) * 100;

                            if ($persentase > 20) {
                                // Beri warna merah (danger) jika kenaikan di atas 20%
                                return 'danger';
                            } elseif ($currentBudget != $originalBudget) {
                                // Beri warna kuning (warning) jika ada perubahan tapi masih di bawah 20%
                                return 'warning';
                            }
                        }

                        return 'primary'; // Warna default jika sama persis
                    })
                    ->summarize(
                        Summarizer::make()
                            ->label('Total budget')
                            ->html()
                            ->using(function (Builder $query) {
                                // 1. Hitung total dari data yang sedang difilter/tampil di grup tabel saat ini
                                $totalSekarang = (float) $query->sum('total_budget_line');

                                // Ambil ID dari record-record yang tergabung dalam grup/filter saat ini
                                $recordIdsInGroup = $query->pluck('id')->toArray();
                                $itemCategoryIds = [];
                                if (count($recordIdsInGroup) > 0) {
                                    $itemCategoryIds = \App\Models\AnggaranProgramKerja::whereIn('anggaran_program_kerja.id', $recordIdsInGroup)
                                        ->join('item_anggaran', 'anggaran_program_kerja.id_item_anggaran', '=', 'item_anggaran.id')
                                        ->pluck('item_anggaran.kategori_item_anggaran_id')
                                        ->filter()
                                        ->unique()
                                        ->toArray();
                                }

                                // 2. Hitung total dari relasi updateAnggaranProgramKerja termasuk item yang didelete
                                $hasBackup = $this->ownerRecord->updateAnggaranProgramKerja()->exists();
                                if ($hasBackup) {
                                    $backupQuery = $this->ownerRecord->updateAnggaranProgramKerja();
                                    $totalActiveCount = $this->ownerRecord->anggaranProgramKerja()->count();

                                    // Jika ini adalah subgroup (bukan grand total keseluruhan table), filter berdasarkan kategori aktif di group ini
                                    if (count($recordIdsInGroup) > 0 && count($recordIdsInGroup) < $totalActiveCount) {
                                        $backupQuery->whereIn('id_item_anggaran', function ($q) use ($itemCategoryIds) {
                                            $q->select('id')
                                                ->from('item_anggaran')
                                                ->whereIn('kategori_item_anggaran_id', $itemCategoryIds);
                                        });
                                    }
                                    $totalDesain = (float) $backupQuery->sum('total_budget_line');
                                } else {
                                    $desainQuery = $this->ownerRecord->anggaranProgramKerja()
                                        ->where(function ($q) {
                                            $q->whereNull('input_phase')
                                                ->orWhere('input_phase', '!=', 'Planning');
                                        });

                                    $totalActiveCount = $this->ownerRecord->anggaranProgramKerja()->count();
                                    if (count($recordIdsInGroup) > 0 && count($recordIdsInGroup) < $totalActiveCount) {
                                        $desainQuery->whereIn('id_item_anggaran', function ($q) use ($itemCategoryIds) {
                                            $q->select('id')
                                                ->from('item_anggaran')
                                                ->whereIn('kategori_item_anggaran_id', $itemCategoryIds);
                                        });
                                    }
                                    $totalDesain = (float) $desainQuery->sum('total_budget_line');
                                }

                                // 3. Format secara manual karena kita mereturn string HTML
                                $formatSekarang = 'Rp ' . number_format($totalSekarang, 0, ',', '.');
                                $formatDesain = 'Rp ' . number_format($totalDesain, 0, ',', '.');

                                // 4. Hitung persentase untuk warning
                                $htmlPersentase = '';
                                if ($totalDesain > 0 && $totalSekarang != $totalDesain) {
                                    $persentase = (($totalSekarang - $totalDesain) / $totalDesain) * 100;

                                    // Format teks persentase (misal: +25.5% atau -10%)
                                    $simbol = $persentase > 0 ? "+" : "";
                                    $teksPersen = $simbol . round($persentase, 1) . "%";

                                    // Tentukan warna berdasarkan persentase
                                    $warnaText = '#f59e0b';
                                    if ($persentase > 20) {
                                        $warnaText = '#ef4444';
                                    } elseif ($persentase < 0) {
                                        $warnaText = '#10b981';
                                    }

                                    // Bungkus persentase dengan tag span berwarna
                                    $htmlPersentase = " <span style='color: {$warnaText}; font-weight: 600;'>({$teksPersen})</span>";
                                }

                                return "
                                    <div style='font-size: 1rem; font-weight: 800; color: #111827;'>
                                        Planning {$formatSekarang}
                                    </div>
                                    <div style='font-size: 0.875rem; color: #4b5563; font-weight: normal; margin-top: 2px;'>
                                        Design: {$formatDesain}{$htmlPersentase}
                                    </div>
                                ";
                            })
                    )
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'itemAnggaran.nama_item_anggaran',
                    'sumberDana.sumber_dana',
                ],
            ))
            ->filters([
                //
            ])
            ->defaultPaginationPageOption(50)
            ->headerActions([
                Action::make('cetak_proposal')
                    ->label('Cetak Proposal')
                    ->icon('heroicon-o-printer')
                    ->color('primary')
                    ->url(fn() => route('submit.perencanaan.budget', [
                        'projectId' => $this->ownerRecord->id_program_kerja,
                        'eventId' => $this->ownerRecord->id,
                    ]))
                    ->openUrlInNewTab(),
                Action::make('view_design_budget_details_header')
                    ->label('Detail Budget Design')
                    ->icon('heroicon-m-eye')
                    ->color('info')
                    ->modalHeading('Detail Budget Awal (Design) Event')
                    ->modalWidth('7xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->schema(fn() => \App\Utils\Event\EventBudgetDetailsHelper::getDesignBudgetDetailsSchema($this->ownerRecord, showPrint: false)),
                CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['input_phase'] = 'Planning';
                        return $data;
                    })
                    ->after(
                        fn() => $this->updateLinimasa()
                    ),
                Action::make('sisip_anggaran_post_approval')
                    ->label('Sisip Pos Anggaran (Super Admin)')
                    ->icon('heroicon-m-plus-circle')
                    ->color('success')
                    ->model(AnggaranProgramKerja::class)
                    ->visible(fn() => SuperAdminBudgetInsertionHelper::canInsertPostApproval($this->ownerRecord, auth()->user()))
                    ->modalHeading('Sisip Pos Anggaran Pasca-Approval Finance')
                    ->modalDescription('Tindakan khusus Super Admin. Menambahkan pos anggaran baru pada event yang proposalnya sudah disetujui Finance tanpa membatalkan status proposal dan tanpa menghapus data persiapan.')
                    ->modalWidth('4xl')
                    ->modalSubmitActionLabel('Simpan Pos Anggaran')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('kategori_item_anggaran_id')
                                ->label('Kategori Item Anggaran')
                                ->options(fn() => KategoriItemAnggaran::pluck('nama_kategori_item_anggaran', 'id'))
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live(),
                            Select::make('id_item_anggaran')
                                ->label('Budget Item')
                                ->options(fn(Get $get) => $get('kategori_item_anggaran_id')
                                    ? ItemAnggaran::where('kategori_item_anggaran_id', $get('kategori_item_anggaran_id'))->pluck('nama_item_anggaran', 'id')
                                    : []
                                )
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set) {
                                    $item = ItemAnggaran::with('kategoriItemAnggaran')->find($state);
                                    if ($item) {
                                        $set('harga_satuan', $item->budget_item_anggaran ?? 0);
                                        $set('id_satuan_kuantitas', $item->kategoriItemAnggaran?->id_satuan_kuantitas);
                                        $set('id_satuan_frekuensi', $item->kategoriItemAnggaran?->id_satuan_frekuensi);
                                        $set('id_satuan_volume', $item->kategoriItemAnggaran?->id_satuan_volume);
                                    }
                                }),
                        ]),
                        TextInput::make('keterangan')
                            ->label('Keterangan / Uraian Pos')
                            ->placeholder('Contoh: Honor Pembina Ekstrakurikuler')
                            ->required(),
                        Grid::make(3)->schema([
                            TextInput::make('q1_kuantitas')
                                ->label('Kuantitas (Q1)')
                                ->numeric()
                                ->default(1)
                                ->required()
                                ->live(onBlur: true),
                            TextInput::make('q2_frekuensi')
                                ->label('Frekuensi (Q2)')
                                ->numeric()
                                ->default(1)
                                ->required()
                                ->live(onBlur: true),
                            TextInput::make('q3_volume')
                                ->label('Volume (Q3)')
                                ->numeric()
                                ->default(1)
                                ->required()
                                ->live(onBlur: true),
                        ]),
                        Grid::make(3)->schema([
                            Select::make('id_satuan_kuantitas')
                                ->label('Satuan Q1')
                                ->relationship('satuanKuantitas', 'satuan_kuantitas')
                                ->searchable()
                                ->preload(),
                            Select::make('id_satuan_frekuensi')
                                ->label('Satuan Q2')
                                ->relationship('satuanFrekuensi', 'satuan_frekuensi')
                                ->searchable()
                                ->preload(),
                            Select::make('id_satuan_volume')
                                ->label('Satuan Q3')
                                ->relationship('satuanVolume', 'satuan_volume')
                                ->searchable()
                                ->preload(),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('harga_satuan')
                                ->label('Harga Satuan')
                                ->moneyInput()
                                ->required()
                                ->live(onBlur: true),
                            Select::make('id_sumber_dana')
                                ->label('Sumber Dana')
                                ->relationship('sumberDana', 'sumber_dana')
                                ->searchable()
                                ->preload()
                                ->default(function () {
                                    return SumberDana::firstWhere('slug', 'yayasan')?->id ?? SumberDana::first()?->id;
                                })
                                ->required(),
                        ]),
                        Placeholder::make('total_preview')
                            ->label('Total Nominal Pos Anggaran')
                            ->content(function (Get $get) {
                                $q1 = (float) ($get('q1_kuantitas') ?: 1);
                                $q2 = (float) ($get('q2_frekuensi') ?: 1);
                                $q3 = (float) ($get('q3_volume') ?: 1);
                                $harga = (float) ($get('harga_satuan') ?: 0);
                                $total = $q1 * $q2 * $q3 * $harga;
                                return new HtmlString('<span class="text-lg font-bold text-primary-600 dark:text-primary-400">Rp ' . number_format($total, 0, ',', '.') . '</span>');
                            }),
                        Placeholder::make('plafon_warning')
                            ->label('Status Plafon Baseline Organisasi')
                            ->visible(function (Get $get) {
                                $q1 = (float) ($get('q1_kuantitas') ?: 1);
                                $q2 = (float) ($get('q2_frekuensi') ?: 1);
                                $q3 = (float) ($get('q3_volume') ?: 1);
                                $harga = (float) ($get('harga_satuan') ?: 0);
                                $total = $q1 * $q2 * $q3 * $harga;
                                if ($total <= 0) return false;
                                $check = SuperAdminBudgetInsertionHelper::checkPlafonLimit($this->ownerRecord, $total);
                                return $check['exceeds'];
                            })
                            ->content(function (Get $get) {
                                $q1 = (float) ($get('q1_kuantitas') ?: 1);
                                $q2 = (float) ($get('q2_frekuensi') ?: 1);
                                $q3 = (float) ($get('q3_volume') ?: 1);
                                $harga = (float) ($get('harga_satuan') ?: 0);
                                $total = $q1 * $q2 * $q3 * $harga;
                                $check = SuperAdminBudgetInsertionHelper::checkPlafonLimit($this->ownerRecord, $total);
                                return new HtmlString('<div class="p-3 bg-warning-50 border border-warning-200 text-warning-800 rounded-lg text-sm dark:bg-warning-950 dark:border-warning-800 dark:text-warning-200">⚠️ ' . e($check['message']) . '</div>');
                            }),
                        Textarea::make('alasan_penyisipan')
                            ->label('Alasan / Catatan Penyisipan Pos Anggaran')
                            ->placeholder('Jelaskan urgensi atau alasan penambahan pos anggaran pasca-approval...')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (array $data): void {
                        $result = SuperAdminBudgetInsertionHelper::insertBudgetLine($this->ownerRecord, $data, auth()->user());
                        if ($result['success']) {
                            Notification::make()
                                ->title('Pos Anggaran Berhasil Disisipkan')
                                ->body($result['message'])
                                ->success()
                                ->send();
                            $this->dispatch('linimasaUpdated');
                        } else {
                            Notification::make()
                                ->title('Gagal Menyisipkan Anggaran')
                                ->body($result['message'] ?? 'Terjadi kesalahan')
                                ->danger()
                                ->send();
                        }
                    }),
                HeaderActionGroup::make('Pemeliharaan', [
                    Action::make('reset_to_design_budget')
                        ->label('Reset ke Budget Desain')
                        ->icon('heroicon-m-arrow-uturn-left')
                        ->color('danger')
                        ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN') && $this->ownerRecord->updateAnggaranProgramKerja()->exists())
                        ->requiresConfirmation()
                        ->modalHeading('Reset Budget Event ke Desain Awal')
                        ->modalDescription('Tindakan khusus Super Admin. Seluruh item budget event saat ini akan dikembalikan ke data baseline Desain awal (dari update_anggaran_program_kerja). Perubahan atau penambahan budget di fase perencanaan akan dibatalkan/direset. Apakah Anda yakin?')
                        ->modalSubmitActionLabel('Ya, Reset ke Desain')
                        ->action(function (): void {
                            $result = SuperAdminBudgetResetHelper::resetToDesign($this->ownerRecord);
                            if ($result['success']) {
                                Notification::make()
                                    ->title('Budget Berhasil Direset')
                                    ->body($result['message'])
                                    ->success()
                                    ->send();
                                $this->dispatch('linimasaUpdated');
                            } else {
                                Notification::make()
                                    ->title('Reset Gagal')
                                    ->body($result['message'])
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Action::make('force_sync_baseline')
                        ->label('Sinkronisasi Baseline Event')
                        ->icon('heroicon-m-arrow-path')
                        ->color('warning')
                        ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN'))
                        ->requiresConfirmation()
                        ->modalHeading('Sinkronisasi Ulang Baseline Budget Event')
                        ->modalDescription('Tindakan khusus Super Admin. Seluruh item budget event yang ada saat ini akan disimpan sebagai baseline Desain (update_anggaran_program_kerja). Label "Budget line baru" akan hilang dan penelusuran deviasi desain/perencanaan kembali aktif. Lanjutkan?')
                        ->modalSubmitActionLabel('Ya, Sinkronisasi Baseline')
                        ->action(function (): void {
                            $result = SuperAdminBudgetResetHelper::forceSyncBaseline($this->ownerRecord);
                            if ($result['success']) {
                                Notification::make()
                                    ->title('Baseline Berhasil Disinkronkan')
                                    ->body($result['message'])
                                    ->success()
                                    ->send();
                                $this->dispatch('linimasaUpdated');
                            } else {
                                Notification::make()
                                    ->title('Sinkronisasi Gagal')
                                    ->body($result['message'])
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Action::make('set_all_as_new_planning_budget')
                        ->label('Set ke Budget Baru (Desain Rp 0)')
                        ->icon('heroicon-m-sparkles')
                        ->color('gray')
                        ->visible(fn() => auth()->user()?->hasRole('SUPER_ADMIN'))
                        ->requiresConfirmation()
                        ->modalHeading('Jadikan Seluruh Anggaran Sebagai Budget Line Baru')
                        ->modalDescription('Tindakan khusus Super Admin. Seluruh item budget event ini akan ditandai sebagai fase Planning (Budget line baru) dan baseline Desain direset menjadi Rp 0 (snapshot update_anggaran_program_kerja dihapus). Lanjutkan?')
                        ->modalSubmitActionLabel('Ya, Jadikan Budget Line Baru')
                        ->action(function (): void {
                            $result = SuperAdminBudgetResetHelper::convertToNewPlanningBudget($this->ownerRecord);
                            if ($result['success']) {
                                Notification::make()
                                    ->title('Berhasil Diubah ke Budget Line Baru')
                                    ->body($result['message'])
                                    ->success()
                                    ->send();
                                $this->dispatch('linimasaUpdated');
                            } else {
                                Notification::make()
                                    ->title('Gagal Mengubah Budget')
                                    ->body($result['message'])
                                    ->danger()
                                    ->send();
                            }
                        }),
                ]),
            ])
            ->recordActions([
                Action::make('add_notes')
                    ->hidden(function () {
                        return auth()->user()->hasRole(['PIC']);
                    })
                    ->hiddenLabel()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->badge(function (Model $record) {
                        return $record->catatanAnggaran->sum(function ($catatan) {
                            return $catatan->balasanCatatanAnggaran->filter(fn($b) => ($b->status?->value ?? $b->status) == 1)->count();
                        });
                    })
                    ->requiresConfirmation()
                    ->fillForm(fn(Model $record): array => [
                        'catatanAnggaran' => $record->catatanAnggaran->map(fn($item) => [
                            'id' => $item->id,
                            'catatan' => $item->catatan,
                            'balasanCatatanAnggaran' => $item->balasanCatatanAnggaran->map(fn($balasan) => [
                                'id' => $balasan->id,
                                'created_by' => $balasan->user->name,
                                'catatan' => $balasan->catatan,
                                'created_at' => $balasan->created_at
                            ])->toArray(),
                        ])->toArray(),
                    ])
                    ->modalWidth('3xl')
                    ->schema([
                        Section::make('Rincian budget item')
                            ->description('Data budget saat ini beserta perbandingannya dengan design awal.')
                            ->icon('heroicon-m-document-magnifying-glass')
                            ->collapsible()
                            ->compact()
                            ->columns(3) // Dibagi menjadi 3 kolom agar rapi
                            ->schema([
                                Placeholder::make('item_anggaran')
                                    ->label('Budget item')
                                    ->columnSpanFull() // Mengambil lebar penuh
                                    ->content(function (Model $record) {
                                        $nama = $record->itemAnggaran?->nama_item_anggaran ?? '-';
                                        $keterangan = $record->keterangan ? "<br><span class='text-sm text-gray-500'>{$record->keterangan}</span>" : '';
                                        return new HtmlString("<strong>{$nama}</strong>{$keterangan}");
                                    }),

                                Placeholder::make('q1_kuantitas')
                                    ->label('Kuantitas (Q1)')
                                    ->content(function (Model $record) {
                                        $current = "{$record->q1_kuantitas} {$record->satuanKuantitas?->satuan_kuantitas}";
                                        $original = $record->updateAnggaranProgramKerja;

                                        if ($original !== null && $record->q1_kuantitas != $original->q1_kuantitas) {
                                            $desain = "{$original->q1_kuantitas} {$original->satuanKuantitas?->satuan_kuantitas}";
                                            return new HtmlString("{$current}<br><span class='text-sm text-warning-600 font-medium'>Design: {$desain}</span>");
                                        }
                                        return $current;
                                    }),

                                Placeholder::make('q2_frekuensi')
                                    ->label('Frekuensi (Q2)')
                                    ->content(function (Model $record) {
                                        $current = "{$record->q2_frekuensi} {$record->satuanFrekuensi?->satuan_frekuensi}";
                                        $original = $record->updateAnggaranProgramKerja;

                                        if ($original !== null && $record->q2_frekuensi != $original->q2_frekuensi) {
                                            $desain = "{$original->q2_frekuensi} {$original->satuanFrekuensi?->satuan_frekuensi}";
                                            return new HtmlString("{$current}<br><span class='text-sm text-warning-600 font-medium'>Design: {$desain}</span>");
                                        }
                                        return $current;
                                    }),

                                Placeholder::make('q3_volume')
                                    ->label('Volume (Q3)')
                                    ->content(function (Model $record) {
                                        $current = "{$record->q3_volume} {$record->satuanVolume?->satuan_volume}";
                                        $original = $record->updateAnggaranProgramKerja;

                                        if ($original !== null && $record->q3_volume != $original->q3_volume) {
                                            $desain = "{$original->q3_volume} {$original->satuanVolume?->satuan_volume}";
                                            return new HtmlString("{$current}<br><span class='text-sm text-warning-600 font-medium'>Design: {$desain}</span>");
                                        }
                                        return $current;
                                    }),

                                Placeholder::make('harga_satuan')
                                    ->label('Harga Satuan')
                                    ->content(function (Model $record) {
                                        $current = FormatAngkaJadiMataUang::rupiah($record->harga_satuan);
                                        $originalBudget = $record->updateAnggaranProgramKerja?->harga_satuan;

                                        if ($originalBudget !== null && $record->harga_satuan != $originalBudget) {
                                            $desain = FormatAngkaJadiMataUang::rupiah($originalBudget);
                                            return new HtmlString("{$current}<br><span class='text-sm text-warning-600 font-medium'>Design: {$desain}</span>");
                                        }
                                        return $current;
                                    }),

                                Placeholder::make('sumber_dana')
                                    ->label('Sumber Dana')
                                    ->content(function (Model $record) {
                                        $current = $record->sumberDana?->sumber_dana ?? '-';
                                        $original = $record->updateAnggaranProgramKerja;

                                        if ($original !== null && $record->id_sumber_dana != $original->id_sumber_dana) {
                                            $desain = $original->sumberDana?->sumber_dana ?? '-';
                                            return new HtmlString("{$current}<br><span class='text-sm text-warning-600 font-medium'>Design: {$desain}</span>");
                                        }
                                        return $current;
                                    }),

                                Placeholder::make('total_budget_line')
                                    ->label('Total Budget')
                                    ->content(function (Model $record) {
                                        $currentBudget = $record->total_budget_line;
                                        $currentFormat = FormatAngkaJadiMataUang::rupiah($currentBudget);

                                        $original = $record->updateAnggaranProgramKerja;
                                        if ($original) {
                                            $originalBudget = $original->total_budget_line;
                                            if ($originalBudget !== null && $currentBudget != $originalBudget) {
                                                $persentase = $originalBudget > 0 ? (($currentBudget - $originalBudget) / $originalBudget) * 100 : 0;
                                                $simbol = $persentase > 0 ? "+" : "";
                                                $teksPersentase = $simbol . round($persentase, 1) . "%";

                                                $warnaText = 'text-warning-600';
                                                if ($persentase > 20) {
                                                    $warnaText = 'text-danger-600';
                                                } elseif ($persentase < 0) {
                                                    $warnaText = 'text-success-600';
                                                }

                                                $desainFormat = FormatAngkaJadiMataUang::rupiah($originalBudget);
                                                return new HtmlString("<strong>{$currentFormat}</strong><br><span class='text-sm text-gray-500'>Design: {$desainFormat}</span> <span class='text-sm font-bold {$warnaText}'>({$teksPersentase})</span>");
                                            }
                                        } else {
                                            return new HtmlString("<strong>{$currentFormat}</strong><br><span class='text-sm text-success-600 font-medium'>Budget line baru</span>");
                                        }

                                        return new HtmlString("<strong>{$currentFormat}</strong>");
                                    }),
                            ]),
                        Repeater::make('catatanAnggaran')
                            ->reorderable(false)
                            ->hiddenLabel()
                            ->collapsible()
                            ->cloneable()
                            ->addActionLabel('Tambah Catatan')
                            ->live(true)
                            ->itemLabel(function (array $state): string {
                                $catatan = 'Catatan budget';
                                if (!empty($state['catatan'])) {
                                    $catatan = $state['catatan'];
                                }

                                return $catatan;
                            })
                            ->schema([
                                Hidden::make('id'),
                                Textarea::make('catatan')
                                    ->label('Catatan budget')
                                    ->rows(3)
                                    ->required(),
                                RepeatableEntry::make('balasanCatatanAnggaran')
                                    ->label('Balasan')
                                    ->table([
                                        TableColumn::make('Catatan'),
                                        TableColumn::make('Dibuat oleh'),
                                        TableColumn::make('Created_at')

                                    ])
                                    ->schema([
                                        TextEntry::make('catatan'),
                                        TextEntry::make('created_by'),
                                        TextEntry::make('created_at')
                                    ])
                            ]),
                    ])
                    ->modalHeading('Catatan budget')
                    ->action(function (array $data, Model $record): void {
                        if (empty($data['catatanAnggaran'])) {
                            return;
                        }

                        $userId = auth()->id();
                        $catatanBaru = [];

                        foreach ($data['catatanAnggaran'] as $item) {
                            if (empty($item['id'])) {
                                $catatanBaru[] = [
                                    'catatan' => $item['catatan'],
                                    'created_by' => $userId,
                                ];
                            } else {
                                $record->catatanAnggaran()->where('id', $item['id'])->update(['catatan' => $item['catatan']]);
                            }
                        }

                        if (!empty($catatanBaru)) {
                            $record->catatanAnggaran()->createMany($catatanBaru);
                        }

                        Notification::make()
                            ->title('Catatan berhasil ditambahkan')
                            ->success()
                            ->send();
                    })
                    ->closeModalByClickingAway(false),
                Action::make('answer_notes')
                    ->visible(function ($record) {
                        return auth()->user()->hasRole(['PIC'])
                            && $record->catatanAnggaran->isNotEmpty();
                    })
                    ->hiddenLabel()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->badge(function (Model $record) {
                        return $record->catatanAnggaran->filter(fn($c) => ($c->status?->value ?? $c->status) == 1)->count();
                    })
                    ->requiresConfirmation()
                    ->modalWidth('3xl')
                    ->fillForm(fn(Model $record): array => [
                        'catatanAnggaran' => $record->catatanAnggaran->map(fn($item) => [
                            'id' => $item->id,
                            'catatan_dari' => $item->user->name ?? '-',
                            'catatan_text' => $item->catatan,
                            'created_at' => $item->created_at,
                            'balasanCatatanAnggaran' => $item->balasanCatatanAnggaran->map(fn($balasan) => [
                                'id' => $balasan->id,
                                'created_by' => $balasan->user->name ?? '--',
                                'catatan' => $balasan->catatan,
                                'created_at' => $balasan->created_at,

                            ])->toArray(),
                        ])->toArray(),
                    ])
                    ->schema([
                        Section::make('Rincian budget item')
                            ->description('Data budget saat ini beserta perbandingannya dengan design awal.')
                            ->icon('heroicon-m-document-magnifying-glass')
                            ->collapsible()
                            ->compact()
                            ->columns(3) // Dibagi menjadi 3 kolom agar rapi
                            ->schema([
                                Placeholder::make('item_anggaran')
                                    ->label('Budget item')
                                    ->columnSpanFull() // Mengambil lebar penuh
                                    ->content(function (Model $record) {
                                        $nama = $record->itemAnggaran?->nama_item_anggaran ?? '-';
                                        $keterangan = $record->keterangan ? "<br><span class='text-sm text-gray-500'>{$record->keterangan}</span>" : '';
                                        return new HtmlString("<strong>{$nama}</strong>{$keterangan}");
                                    }),

                                Placeholder::make('q1_kuantitas')
                                    ->label('Kuantitas (Q1)')
                                    ->content(function (Model $record) {
                                        $current = "{$record->q1_kuantitas} {$record->satuanKuantitas?->satuan_kuantitas}";
                                        $original = $record->updateAnggaranProgramKerja;

                                        if ($original !== null && $record->q1_kuantitas != $original->q1_kuantitas) {
                                            $desain = "{$original->q1_kuantitas} {$original->satuanKuantitas?->satuan_kuantitas}";
                                            return new HtmlString("{$current}<br><span class='text-sm text-warning-600 font-medium'>Design: {$desain}</span>");
                                        }
                                        return $current;
                                    }),

                                Placeholder::make('q2_frekuensi')
                                    ->label('Frekuensi (Q2)')
                                    ->content(function (Model $record) {
                                        $current = "{$record->q2_frekuensi} {$record->satuanFrekuensi?->satuan_frekuensi}";
                                        $original = $record->updateAnggaranProgramKerja;

                                        if ($original !== null && $record->q2_frekuensi != $original->q2_frekuensi) {
                                            $desain = "{$original->q2_frekuensi} {$original->satuanFrekuensi?->satuan_frekuensi}";
                                            return new HtmlString("{$current}<br><span class='text-sm text-warning-600 font-medium'>Design: {$desain}</span>");
                                        }
                                        return $current;
                                    }),

                                Placeholder::make('q3_volume')
                                    ->label('Volume (Q3)')
                                    ->content(function (Model $record) {
                                        $current = "{$record->q3_volume} {$record->satuanVolume?->satuan_volume}";
                                        $original = $record->updateAnggaranProgramKerja;

                                        if ($original !== null && $record->q3_volume != $original->q3_volume) {
                                            $desain = "{$original->q3_volume} {$original->satuanVolume?->satuan_volume}";
                                            return new HtmlString("{$current}<br><span class='text-sm text-warning-600 font-medium'>Design: {$desain}</span>");
                                        }
                                        return $current;
                                    }),

                                Placeholder::make('harga_satuan')
                                    ->label('Harga Satuan')
                                    ->content(function (Model $record) {
                                        $current = FormatAngkaJadiMataUang::rupiah($record->harga_satuan);
                                        $originalBudget = $record->updateAnggaranProgramKerja?->harga_satuan;

                                        if ($originalBudget !== null && $record->harga_satuan != $originalBudget) {
                                            $desain = FormatAngkaJadiMataUang::rupiah($originalBudget);
                                            return new HtmlString("{$current}<br><span class='text-sm text-warning-600 font-medium'>Design: {$desain}</span>");
                                        }
                                        return $current;
                                    }),

                                Placeholder::make('sumber_dana')
                                    ->label('Sumber Dana')
                                    ->content(function (Model $record) {
                                        $current = $record->sumberDana?->sumber_dana ?? '-';
                                        $original = $record->updateAnggaranProgramKerja;

                                        if ($original !== null && $record->id_sumber_dana != $original->id_sumber_dana) {
                                            $desain = $original->sumberDana?->sumber_dana ?? '-';
                                            return new HtmlString("{$current}<br><span class='text-sm text-warning-600 font-medium'>Design: {$desain}</span>");
                                        }
                                        return $current;
                                    }),

                                Placeholder::make('total_budget_line')
                                    ->label('Total Budget')
                                    ->content(function (Model $record) {
                                        $currentBudget = $record->total_budget_line;
                                        $currentFormat = FormatAngkaJadiMataUang::rupiah($currentBudget);

                                        $original = $record->updateAnggaranProgramKerja;
                                        if ($original) {
                                            $originalBudget = $original->total_budget_line;
                                            if ($originalBudget !== null && $currentBudget != $originalBudget) {
                                                $persentase = $originalBudget > 0 ? (($currentBudget - $originalBudget) / $originalBudget) * 100 : 0;
                                                $simbol = $persentase > 0 ? "+" : "";
                                                $teksPersentase = $simbol . round($persentase, 1) . "%";

                                                $warnaText = 'text-warning-600';
                                                if ($persentase > 20) {
                                                    $warnaText = 'text-danger-600';
                                                } elseif ($persentase < 0) {
                                                    $warnaText = 'text-success-600';
                                                }

                                                $desainFormat = FormatAngkaJadiMataUang::rupiah($originalBudget);
                                                return new HtmlString("<strong>{$currentFormat}</strong><br><span class='text-sm text-gray-500'>Design: {$desainFormat}</span> <span class='text-sm font-bold {$warnaText}'>({$teksPersentase})</span>");
                                            }
                                        } else {
                                            return new HtmlString("<strong>{$currentFormat}</strong><br><span class='text-sm text-success-600 font-medium'>Budget line baru</span>");
                                        }

                                        return new HtmlString("<strong>{$currentFormat}</strong>");
                                    }),
                            ]),
                        Repeater::make('catatanAnggaran')
                            ->schema([
                                Hidden::make('id'),
                                TextInput::make('catatan_dari')
                                    ->disabled()
                                    ->columnSpan(1),
                                TextInput::make('created_at')
                                    ->disabled()
                                    ->columnSpan(1),
                                Textarea::make('catatan_text')
                                    ->disabled()
                                    ->columnSpanFull(),
                                Repeater::make('balasanCatatanAnggaran')
                                    ->reorderable(false)
                                    ->hiddenLabel()
                                    ->collapsible()
                                    ->addActionLabel('Tambah balasan')
                                    ->live(true)
                                    ->itemLabel(function (array $state): string {
                                        $catatan = 'Catatan budget';
                                        if (!empty($state['catatan'])) {
                                            $catatan = $state['catatan'];
                                        }

                                        return $catatan;
                                    })
                                    ->schema([
                                        Hidden::make('id_catatan_anggaran')
                                            ->default(function ($get) {
                                                return $get('../../id');
                                            }),
                                        Hidden::make('created_by')
                                            ->default(function () {
                                                return auth()->user()->id;
                                            }),
                                        Textarea::make('catatan')
                                            ->label('Balasan')
                                            ->rows(3)
                                            ->required(),
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false),
                    ])
                    ->action(function (array $data, Model $record): void {
                        $userId = auth()->id();

                        // Looping setiap catatan yang ada di modal
                        foreach ($data['catatanAnggaran'] ?? [] as $catatanData) {
                            $catatanId = $catatanData['id'];
                            $balasanBaru = [];

                            // Looping balasannya
                            foreach ($catatanData['balasanCatatanAnggaran'] ?? [] as $balasanData) {
                                // Filter: Hanya simpan balasan yang ID-nya kosong (berarti data baru)
                                if (empty($balasanData['id'])) {
                                    $balasanBaru[] = [
                                        'catatan' => $balasanData['catatan'],
                                        'created_by' => $userId,
                                    ];
                                }
                            }

                            // Jika ada balasan baru pada catatan tersebut, simpan ke database
                            if (!empty($balasanBaru)) {
                                $catatan = CatatanAnggaran::find($catatanId);
                                if ($catatan) {
                                    $catatan->balasanCatatanAnggaran()->createMany($balasanBaru);
                                }
                            }
                        }

                        Notification::make()
                            ->title('Balasan berhasil disimpan')
                            ->success()
                            ->send();
                    })
                    ->modalHeading('Catatan budget')

                    ->closeModalByClickingAway(false),

                EditAction::make()
                    ->after(
                        fn() => $this->updateLinimasa()
                    ),
                DeleteAction::make()
                    ->after(
                        fn() => $this->updateLinimasa()
                    ),
            ]);
    }

    protected function updateLinimasa(): void
    {
        // Pastikan baris linimasa sinkronisasi ada sebelum di-update statusnya
        $linimasa = $this->getOwnerRecord()->linimasaProgramKerja()->firstOrCreate(
            ['kegiatan' => 'Sinkronisasi budget event'],
            [
                'id_employee' => auth()->user()?->employee?->id ?? $this->getOwnerRecord()->id_employee,
                'rencana_mulai' => now(),
                'rencana_selesai' => now(),
                'output' => 'Budget event tersinkronisasi',
                'status' => 0,
                'input_phase' => 'Planning',
                'slug' => "{$this->getOwnerRecord()->id}?relation=budget"
            ]
        );

        $linimasa->update([
            'aktual_selesai' => now(),
            'status' => 1,
        ]);

        $this->dispatch('linimasaUpdated');
    }
}

<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans\Tables;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\PenjadwalanHariLibur;
use Carbon\CarbonPeriod;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use App\Filament\Filters\BulanSelectFilter;
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Illuminate\Database\Eloquent\Collection;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use App\Models\GroupCek;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Storage;
use App\Services\Budget\PencairanLpjLockService;
use App\Services\WhatsAppUrlGenerator;
use Illuminate\Support\HtmlString;

use App\Utils\Database\QueryUtils;

class PengajuanPencairanAnggaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                $query->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalPelaksanaanKegiatan.employee',
                    'tanggalFrekuensiPelaksanaanProject',
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
                    'ifJenisPengajuanPencairanAnggaranIsTransfer',
                    'groupCek',
                ])->where('pengajuan_pencairan_anggarans.status_approval', '!=', StatusApprovalPencairanAnggaran::PENDING);

                return QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');
            })
            ->groups([
                Group::make('tanggal_dibutuhkan')
                    ->label('Tanggal dibutuhkan')
                    ->collapsible(),
            ])
            ->defaultGroup('tanggal_dibutuhkan')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama event')
                    ->wrap()
                    ->searchable()
                    ->description(function ($record) {
                        return $record->tanggalFrekuensiPelaksanaanProject->nama_sub_kegiatan ?? null;
                    })
                    ->tooltip('Klik untuk melihat semua list pengajuan event')
                    ->url(function ($record) {
                        return TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', [
                            'record' => $record->id_tanggal_pelaksanaan_kegiatan
                        ]);
                    })
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('tanggal_dibutuhkan')
                    ->alignCenter()
                    ->date('d M Y')
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('jenis_pencairan_anggaran')
                    ->label('Jenis pencairan budget')
                    ->alignCenter()
                    ->wrapHeader()
                    ->badge()
                    ->formatStateUsing(fn($state) => $state === 'Transfer Langsung' ? 'Transfer' : $state)
                    ->description(fn($record) => $record->pengajuanAnggaranTambahan ? 'Anggaran Tambahan' : null),
                TextColumn::make('rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->alignStart()
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->bulleted()
                    ->label('Budget item'),
                TextColumn::make('keterangan_kebutuhan_anggaran')
                    ->multiLineFormat()
                    ->label('Keterangan kebutuhan budget')
                    ->toggleable()
                    ->searchable(),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank')
                    ->label('Informasi Pembayaran')
                    ->getStateUsing(fn ($record) => $record->jenis_pencairan_anggaran === 'Cash'
                        ? ($record->id_group_cek === null ? 'Belum terhubung ke cek' : $record->groupCek?->no_cek)
                        : $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->nama_bank)
                    ->wrap()
                    ->toggleable()
                    ->description(function ($record) {
                        $transfer = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;
                        if (!$transfer)
                            return null;
                        $noRekening = $transfer->no_rekening;
                        if (is_numeric($noRekening) && stripos((string) $noRekening, 'e') !== false) {
                            $noRekening = sprintf('%.0f', (float) $noRekening);
                        }
                        return new HtmlString("{$noRekening} <br/> {$transfer->atas_nama} ");
                    }),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Jumlah yang diperlukan'),
                TextColumn::make('submitted_at')
                    ->label('Sisa Hari Approval')
                    ->badge()
                    ->alignCenter()
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->status_approval === StatusApprovalPencairanAnggaran::DIREJECT_FINANCE) {
                            return 'Rejected';
                        }

                        if ($record->status_approval === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE) {
                            return 'Sudah diapprove';
                        }

                        if (empty($state)) {
                            return '-';
                        }

                        // 1. Ambil & Ekstrak semua tanggal libur (Di-cache 1 jam agar web tidak lemot)
                        $holidayDates = Cache::remember('holiday_dates_array', 3600, function () {
                            $holidays = PenjadwalanHariLibur::all();
                            $dates = [];
                            foreach ($holidays as $holiday) {
                                // CarbonPeriod otomatis menjabarkan rentang start_date sampai end_date
                                $period = CarbonPeriod::create($holiday->start_date, $holiday->end_date);
                                foreach ($period as $date) {
                                    $dates[] = $date->format('Y-m-d');
                                }
                            }
                            return array_unique($dates);
                        });

                        $now = now();

                        // 2. Kalkulasi Deadline (Waktu diajukan + 7 Hari Kerja valid)
                        $deadline = Carbon::parse($state);
                        $daysAdded = 0;

                        while ($daysAdded < 7) {
                            $deadline->addDay();
                            $isHoliday = in_array($deadline->format('Y-m-d'), $holidayDates);

                            // Tambahkan hitungan hanya jika BUKAN weekend DAN BUKAN hari libur
                            if (!$deadline->isWeekend() && !$isHoliday) {
                                $daysAdded++;
                            }
                        }
                        $deadline->endOfDay();

                        // 3. Jika sudah MELEWATI deadline
                        if ($now->isAfter($deadline)) {
                            $terlewat = 0;
                            $current = $deadline->copy()->startOfDay();
                            $end = $now->copy()->startOfDay();

                            // Hitung berapa hari kerja yang sudah terlewat
                            while ($current->isBefore($end)) {
                                $current->addDay();
                                $isHoliday = in_array($current->format('Y-m-d'), $holidayDates);
                                if (!$current->isWeekend() && !$isHoliday) {
                                    $terlewat++;
                                }
                            }

                            $isTodayHoliday = in_array($now->format('Y-m-d'), $holidayDates);
                            if ($terlewat === 0 && ($now->isWeekend() || $isTodayHoliday)) {
                                return 'Menunggu hari kerja (Batas waktu terlewat)';
                            }

                            return 'Terlewat ' . abs($terlewat) . ' hari kerja (Eskalasi ke Executive Director)';
                        }

                        // 4. Jika MASIH DALAM masa deadline (Hitung sisa hari)
                        $diff = 0;
                        $current = $now->copy()->startOfDay();
                        $end = $deadline->copy()->startOfDay();

                        while ($current->isBefore($end)) {
                            $current->addDay();
                            $isHoliday = in_array($current->format('Y-m-d'), $holidayDates);
                            if (!$current->isWeekend() && !$isHoliday) {
                                $diff++;
                            }
                        }

                        $isTodayHoliday = in_array($now->format('Y-m-d'), $holidayDates);

                        // Pesan jika dibuka pada weekend atau hari libur nasional
                        if ($now->isWeekend() || $isTodayHoliday) {
                            return 'Libur/Akhir Pekan (Sisa ' . $diff . ' hari kerja)';
                        }

                        if ($diff === 0) {
                            return 'Hari terakhir approval!';
                        }

                        return $diff . ' Hari kerja tersisa';
                    })
                    ->color(function ($state, $record) {
                        if ($record->status_approval === StatusApprovalPencairanAnggaran::DIREJECT_FINANCE) {
                            return 'danger';
                        }

                        if ($record->status_approval === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE) {
                            return 'success';
                        }

                        if (empty($state)) {
                            return 'gray';
                        }

                        // Ambil array libur dari Cache (instan, karena sudah di-load di formatStateUsing)
                        $holidayDates = Cache::get('holiday_dates_array', []);

                        $deadline = Carbon::parse($state);
                        $daysAdded = 0;

                        while ($daysAdded < 7) {
                            $deadline->addDay();
                            if (!$deadline->isWeekend() && !in_array($deadline->format('Y-m-d'), $holidayDates)) {
                                $daysAdded++;
                            }
                        }
                        $deadline->endOfDay();
                        $now = now();

                        if ($now->isAfter($deadline)) {
                            return 'danger'; // Lewat deadline -> Merah
                        }

                        // Estimasi peringatan jika deadline mepet (<= 2 hari normal)
                        $diffRaw = $now->diffInDays($deadline, false);
                        if ($diffRaw <= 2) {
                            return 'warning'; // Kuning
                        }

                        return 'info'; // Biru
                    })
                    ->sortable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.nama_kegiatan', 'keterangan_kebutuhan_anggaran'],
                optionalColumns: [
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran',
                ],
            ))
            ->filters([
                OrganizationSelectFilter::make('organization')
                    ->forRelationship('tanggalPelaksanaanKegiatan.programKerja'),
                BulanSelectFilter::make('bulan')
                    ->dateColumn('tanggal_dibutuhkan'),
                SelectFilter::make('jenis_pencairan_anggaran')
                    ->label('Tipe Pengajuan')
                    ->options([
                        'Cash' => 'Cash',
                        'Transfer' => 'Transfer',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            if ($data['value'] === 'Transfer') {
                                $query->whereIn('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', ['Transfer Langsung', 'Transfer PIC']);
                            } else {
                                $query->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', $data['value']);
                            }
                        }
                    })
                    ->visible(fn($livewire) => ($livewire->activeTab ?? null) === 'Approved'),
            ])
            ->recordActions([
                Action::make('lihat_invoice')
                    ->label('Lihat Invoice')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->visible(function ($record) {
                        return $record->jenis_pencairan_anggaran === 'Transfer Langsung'
                            && $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->invoice_pembayaran;
                    })
                    ->modalHeading('Invoice Pembayaran')
                    ->modalContent(function ($record): View {
                        $invoice = $record->ifJenisPengajuanPencairanAnggaranIsTransfer->invoice_pembayaran;
                        $url = $invoice ? Storage::url($invoice) : null;
                        return view('filament.components.attachment-preview', [
                            'url' => $url,
                            'title' => 'Invoice Pembayaran',
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Close'))
                    ->modalFooterActions([
                        Action::make('download_invoice')
                            ->label('Download')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->color('primary')
                            ->action(function ($record) {
                                $path = storage_path('app/public/' . $record->ifJenisPengajuanPencairanAnggaranIsTransfer->invoice_pembayaran);

                                if (!file_exists($path)) {
                                    Notification::make()
                                        ->title('File tidak ditemukan')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                return response()
                                    ->download($path);
                            }),
                    ]),
                ViewAction::make()
                    ->label('Lihat catatan'),
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE && auth()->user()->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                    ->schema(function ($record, $livewire) {
                        $activeTab = $livewire->activeTab ?? null;
                        $isCash = ($activeTab === 'Cash') || ($record?->jenis_pencairan_anggaran === 'Cash');
                        $isTransfer = ($activeTab === 'Transfer') || in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'], true);

                        if ($isCash) {
                            return [
                                Radio::make('group_cek_option')
                                    ->label('Opsi Group Cek')
                                    ->options([
                                        // 'none' => 'Tidak Ada',
                                        'new' => 'Buat Baru',
                                        'existing' => 'Pilih Existing',
                                    ])
                                    ->default('new')
                                    ->live(),
                                TextInput::make('no_cek')
                                    ->label('No Cek')
                                    ->required(fn(Get $get) => $get('group_cek_option') === 'new')
                                    ->visible(fn(Get $get) => $get('group_cek_option') === 'new')
                                    ->unique('group_ceks', 'no_cek', ignoreRecord: false)
                                    ->validationMessages([
                                        'unique' => 'Nomor cek sudah terdaftar. Silakan pilih "Pilih Existing" jika ingin menggabungkannya.',
                                    ]),
                                DatePicker::make('tanggal')
                                    ->label('Tanggal Cek')
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->default(now())
                                    ->visible(fn(Get $get) => $get('group_cek_option') === 'new'),
                                Select::make('id_group_cek')
                                    ->label('Pilih Group Cek')
                                    ->options(GroupCek::query()->latest()->get()->mapWithKeys(fn($item) => [$item->id => ($item->no_cek ?? 'Tanpa Nomor') . ' (' . ($item->tanggal?->format('d M Y') ?? '-') . ')']))
                                    ->searchable()
                                    ->required(fn(Get $get) => $get('group_cek_option') === 'existing')
                                    ->visible(fn(Get $get) => $get('group_cek_option') === 'existing'),
                            ];
                        }

                        if ($isTransfer) {
                            return [
                                Select::make('bank_sumber')
                                    ->label('Bank Sumber')
                                    ->options([
                                        'BCA' => 'BCA',
                                        'CIMB' => 'CIMB',
                                        'Mandiri' => 'Mandiri',
                                        'Permata' => 'Permata',
                                    ])
                                    ->required(),
                                DatePicker::make('tanggal_pembayaran')
                                    ->label('Tanggal Pembayaran')
                                    ->default(now())
                                    ->displayFormat('d M Y')
                                    ->native(false)
                                    ->required(),
                                // FileUpload::make('bukti_transfer')
                                //     ->label('Bukti Transfer')
                                //     ->directory('bukti-transfer')
                                //     ->image(),
                            ];
                        }

                        return [];
                    })
                    ->action(function ($record, array $data, $livewire) {
                        if (PencairanLpjLockService::isPencairanLocked($record)) {
                            PencairanLpjLockService::rejectPencairanBecauseLpjSubmitted($record, auth()->id());

                            Notification::make()
                                ->title('Approval Ditolak')
                                ->body('Pengajuan pencairan otomatis ditolak karena LPJ untuk periode pelaksanaan ini telah disubmit.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $idGroupCek = null;
                        $activeTab = $livewire->activeTab ?? null;
                        $isCash = ($activeTab === 'Cash') || ($record->jenis_pencairan_anggaran === 'Cash');
                        $isTransfer = ($activeTab === 'Transfer') || in_array($record->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'], true);

                        if ($isCash) {
                            if (($data['group_cek_option'] ?? 'new') === 'new') {
                                $noCek = isset($data['no_cek']) ? trim($data['no_cek']) : null;
                                $groupCek = GroupCek::firstOrCreate([
                                    'no_cek' => $noCek,
                                ], [
                                    'tanggal' => $data['tanggal'] ?? null,
                                ]);
                                $idGroupCek = $groupCek->id;
                            } elseif (($data['group_cek_option'] ?? '') === 'existing') {
                                $idGroupCek = $data['id_group_cek'] ?? null;
                            }
                        }

                        if ($isTransfer) {
                            $transferInfo = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;

                            if ($transferInfo) {
                                $transferInfo->pengajuanAnggaranTransfer()->updateOrCreate(
                                    ['id_transfer_pencairan_anggaran' => $transferInfo->id],
                                    [
                                        'bank_sumber' => $data['bank_sumber'] ?? null,
                                        'tanggal_pembayaran' => $data['tanggal_pembayaran'] ?? now(),
                                        'bukti_transfer' => $data['bukti_transfer'] ?? null,
                                    ]
                                );
                            }
                        }

                        $record->update([
                            'approved_at' => now(),
                            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                            'id_group_cek' => $idGroupCek,
                        ]);

                        Notification::make()
                            ->title('Pengajuan Berhasil Diapprove' . ($idGroupCek ? ' dan dikelompokkan ke Group Cek' : ''))
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE && auth()->user()->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Alasan Reject')
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'rejected_at' => now(),
                            'status_approval' => StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
                        ]);

                        $record->catatanPengajuanPencairanAnggaran()->create([
                            'catatan' => $data['catatan'],
                            'created_by' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Pengajuan Telah Direject')
                            ->danger()
                            ->send();
                    }),
                Action::make('whatsapp')
                    ->label('Kirim WA')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(fn($record) => WhatsAppUrlGenerator::generate($record))
                    ->openUrlInNewTab()
                    ->visible(
                        fn($record) =>
                        auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) &&
                            $record->status_approval === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE &&
                            !empty($record->tanggalPelaksanaanKegiatan?->employee?->mobile_phone)
                    ),
                Action::make('unapprove')
                    ->label('Batal Approve')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn($record) => auth()->user()?->hasRole(['SUPER_ADMIN']) && in_array($record->status_approval, [
                        StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                        StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
                    ]))
                    ->action(function ($record) {
                        $record->update([
                            'approved_at' => null,
                            'rejected_at' => null,
                            'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
                            'id_group_cek' => null,
                        ]);

                        Notification::make()
                            ->title('Status approval berhasil dibatalkan')
                            ->success()
                            ->send();
                    }),
                Action::make('setGroupCek')
                    ->label('Set Group Cek')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->color('success')
                    ->visible(fn($livewire, $record) => ($livewire->activeTab ?? null) === 'Cash Belum Group Cek' && auth()->user()->hasRole(['KEUANGAN', 'SUPER_ADMIN']))
                    ->schema([
                        Radio::make('group_cek_option')
                            ->label('Opsi Group Cek')
                            ->options([
                                'new' => 'Buat Baru',
                                'existing' => 'Pilih Existing',
                            ])
                            ->default('new')
                            ->live(),
                        TextInput::make('no_cek')
                            ->label('No Cek')
                            ->required(fn(Get $get) => $get('group_cek_option') === 'new')
                            ->visible(fn(Get $get) => $get('group_cek_option') === 'new')
                            ->unique('group_ceks', 'no_cek', ignoreRecord: false)
                            ->validationMessages([
                                'unique' => 'Nomor cek sudah terdaftar. Silakan pilih "Pilih Existing" jika ingin menggabungkannya.',
                            ]),
                        DatePicker::make('tanggal')
                            ->label('Tanggal Cek')
                            ->displayFormat('d M Y')
                            ->native(false)
                            ->default(now())
                            ->visible(fn(Get $get) => $get('group_cek_option') === 'new'),
                        Select::make('id_group_cek')
                            ->label('Pilih Group Cek')
                            ->options(GroupCek::query()->latest()->get()->mapWithKeys(fn($item) => [$item->id => ($item->no_cek ?? 'Tanpa Nomor') . ' (' . ($item->tanggal?->format('d M Y') ?? '-') . ')']))
                            ->searchable()
                            ->required(fn(Get $get) => $get('group_cek_option') === 'existing')
                            ->visible(fn(Get $get) => $get('group_cek_option') === 'existing'),
                    ])
                    ->action(function ($record, array $data) {
                        $idGroupCek = null;
                        if ($data['group_cek_option'] === 'new') {
                            $noCek = isset($data['no_cek']) ? trim($data['no_cek']) : null;
                            $groupCek = GroupCek::firstOrCreate([
                                'no_cek' => $noCek,
                            ], [
                                'tanggal' => $data['tanggal'] ?? null,
                            ]);
                            $idGroupCek = $groupCek->id;
                        } elseif ($data['group_cek_option'] === 'existing') {
                            $idGroupCek = $data['id_group_cek'];
                        }

                        $record->update([
                            'id_group_cek' => $idGroupCek,
                        ]);

                        Notification::make()
                            ->title('Berhasil mengelompokkan ke Group Cek')
                            ->success()
                            ->send();
                    }),
                Action::make('delete')
                    ->label('Hapus')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn() => auth()->user()?->hasRole(['SUPER_ADMIN']))
                    ->action(function ($record) {
                        $record->delete();

                        Notification::make()
                            ->title('Data berhasil dihapus')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkApprove')
                        ->label('Bulk Approve')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->schema([
                            Radio::make('group_cek_option')
                                ->label('Opsi Group Cek')
                                ->options([
                                    // 'none' => 'Tidak Ada',
                                    'new' => 'Buat Baru',
                                    'existing' => 'Pilih Existing',
                                ])
                                ->default('new')
                                ->live(),
                            TextInput::make('no_cek')
                                ->label('No Cek')
                                ->required(fn(Get $get) => $get('group_cek_option') === 'new')
                                ->visible(fn(Get $get) => $get('group_cek_option') === 'new')
                                ->unique('group_ceks', 'no_cek', ignoreRecord: false)
                                ->validationMessages([
                                    'unique' => 'Nomor cek sudah terdaftar. Silakan pilih "Pilih Existing" jika ingin menggabungkannya.',
                                ]),
                            DatePicker::make('tanggal')
                                ->label('Tanggal Cek')
                                ->displayFormat('d M Y')
                                ->native(false)
                                ->default(now())
                                ->visible(fn(Get $get) => $get('group_cek_option') === 'new'),
                            Select::make('id_group_cek')
                                ->label('Pilih Group Cek')
                                ->options(GroupCek::query()->latest()->get()->mapWithKeys(fn($item) => [$item->id => ($item->no_cek ?? 'Tanpa Nomor') . ' (' . ($item->tanggal?->format('d M Y') ?? '-') . ')']))
                                ->searchable()
                                ->required(fn(Get $get) => $get('group_cek_option') === 'existing')
                                ->visible(fn(Get $get) => $get('group_cek_option') === 'existing'),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $lockedRecords = $records->filter(fn ($record) => PencairanLpjLockService::isPencairanLocked($record));
                            $eligibleRecords = $records->reject(fn ($record) => PencairanLpjLockService::isPencairanLocked($record));

                            foreach ($lockedRecords as $lockedRecord) {
                                PencairanLpjLockService::rejectPencairanBecauseLpjSubmitted($lockedRecord, auth()->id());
                            }

                            if ($eligibleRecords->isEmpty()) {
                                Notification::make()
                                    ->title('Approval Ditolak')
                                    ->body("{$lockedRecords->count()} pengajuan pencairan otomatis ditolak karena LPJ untuk periode pelaksanaan terkait telah disubmit.")
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $idGroupCek = null;
                            if ($data['group_cek_option'] === 'new') {
                                $noCek = isset($data['no_cek']) ? trim($data['no_cek']) : null;
                                $groupCek = GroupCek::firstOrCreate([
                                    'no_cek' => $noCek,
                                ], [
                                    'tanggal' => $data['tanggal'] ?? null,
                                ]);
                                $idGroupCek = $groupCek->id;
                            } elseif ($data['group_cek_option'] === 'existing') {
                                $idGroupCek = $data['id_group_cek'];
                            }

                            $eligibleRecords->each(function ($record) use ($idGroupCek) {
                                $record->update([
                                    'approved_at' => now(),
                                    'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                                    'id_group_cek' => $idGroupCek,
                                ]);
                            });
                            Notification::make()
                                ->title('Pengajuan Berhasil Diapprove' . ($idGroupCek ? ' dan dikelompokkan ke Group Cek' : ''))
                                ->success()
                                ->send();

                            if ($lockedRecords->isNotEmpty()) {
                                Notification::make()
                                    ->title('Sebagian Pengajuan Ditolak Otomatis')
                                    ->body("{$lockedRecords->count()} pengajuan ditolak karena LPJ periode terkait telah disubmit.")
                                    ->warning()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('bulkReject')
                        ->label('Bulk Reject')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->schema([
                            Textarea::make('catatan')
                                ->label('Alasan Reject')
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $records->each(function ($record) use ($data) {
                                $record->update([
                                    'rejected_at' => now(),
                                    'status_approval' => StatusApprovalPencairanAnggaran::DIREJECT_FINANCE,
                                ]);

                                $record->catatanPengajuanPencairanAnggaran()->create([
                                    'catatan' => $data['catatan'],
                                    'created_by' => auth()->id(),
                                ]);
                            });

                            Notification::make()
                                ->title('Pengajuan Telah Direject')
                                ->danger()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ])->visible(fn($livewire) => auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) && ($livewire->activeTab ?? null) === 'Cash'),
                BulkActionGroup::make([
                    BulkAction::make('bulkSetGroupCek')
                        ->label('Bulk Set Group Cek')
                        ->icon('heroicon-o-clipboard-document-list')
                        ->color('success')
                        ->schema([
                            Radio::make('group_cek_option')
                                ->label('Opsi Group Cek')
                                ->options([
                                    'new' => 'Buat Baru',
                                    'existing' => 'Pilih Existing',
                                ])
                                ->default('new')
                                ->live(),
                            TextInput::make('no_cek')
                                ->label('No Cek')
                                ->required(fn(Get $get) => $get('group_cek_option') === 'new')
                                ->visible(fn(Get $get) => $get('group_cek_option') === 'new')
                                ->unique('group_ceks', 'no_cek', ignoreRecord: false)
                                ->validationMessages([
                                    'unique' => 'Nomor cek sudah terdaftar. Silakan pilih "Pilih Existing" jika ingin menggabungkannya.',
                                ]),
                            DatePicker::make('tanggal')
                                ->label('Tanggal Cek')
                                ->displayFormat('d M Y')
                                ->native(false)
                                ->default(now())
                                ->visible(fn(Get $get) => $get('group_cek_option') === 'new'),
                            Select::make('id_group_cek')
                                ->label('Pilih Group Cek')
                                ->options(GroupCek::query()->latest()->get()->mapWithKeys(fn($item) => [$item->id => ($item->no_cek ?? 'Tanpa Nomor') . ' (' . ($item->tanggal?->format('d M Y') ?? '-') . ')']))
                                ->searchable()
                                ->required(fn(Get $get) => $get('group_cek_option') === 'existing')
                                ->visible(fn(Get $get) => $get('group_cek_option') === 'existing'),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $idGroupCek = null;
                            if ($data['group_cek_option'] === 'new') {
                                $noCek = isset($data['no_cek']) ? trim($data['no_cek']) : null;
                                $groupCek = GroupCek::firstOrCreate([
                                    'no_cek' => $noCek,
                                ], [
                                    'tanggal' => $data['tanggal'] ?? null,
                                ]);
                                $idGroupCek = $groupCek->id;
                            } elseif ($data['group_cek_option'] === 'existing') {
                                $idGroupCek = $data['id_group_cek'];
                            }

                            $records->each(function ($record) use ($idGroupCek) {
                                $record->update([
                                    'id_group_cek' => $idGroupCek,
                                ]);
                            });

                            Notification::make()
                                ->title('Berhasil mengelompokkan ke Group Cek')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ])->visible(fn($livewire) => auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN']) && ($livewire->activeTab ?? null) === 'Cash Belum Group Cek'),
            ])
            ->striped()
            ->defaultSort('tanggal_dibutuhkan', 'asc');
    }
}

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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

class PengajuanPencairanAnggaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                return $query->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalFrekuensiPelaksanaanProject',
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
                    'ifJenisPengajuanPencairanAnggaranIsTransfer'
                ])->where('status_approval', '!=', StatusApprovalPencairanAnggaran::PENDING);
            })
            ->groups([
                Group::make('jenis_pencairan_anggaran')
                    ->label('Jenis pencairan')
                    ->collapsible(),
                Group::make('tanggal_dibutuhkan')
                    ->label('Tanggal dibutuhkan')
                    ->collapsible(),
            ])
            ->defaultGroup('jenis_pencairan_anggaran')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama event')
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
                    ->sortable(),
                TextColumn::make('jenis_pencairan_anggaran')
                    ->alignCenter()

                    ->badge(),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank')
                    ->label('Informasi Transfer')
                    ->description(function ($record) {
                        $transfer = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;
                        if (!$transfer) return null;
                        return "{$transfer->no_rekening} - {$transfer->atas_nama} ";
                    })
                    ->placeholder('-'),
                TextColumn::make('rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->alignStart()
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->label('Budget item'),
                TextColumn::make('keterangan_kebutuhan_anggaran')
                    ->multiLineFormat()
                    ->label('Keterangan kebutuhan anggaran')
                    ->searchable(),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Jumlah yang diperlukan'),
                TextColumn::make('status_approval')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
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
            ->filters([
                SelectFilter::make('organization')
                    ->label('Unit/Division')
                    ->relationship('tanggalPelaksanaanKegiatan.programKerja.organization', 'nama_organization')
                    ->preload(),
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options([
                        '01' => 'Januari',
                        '02' => 'Februari',
                        '03' => 'Maret',
                        '04' => 'April',
                        '05' => 'Mei',
                        '06' => 'Juni',
                        '07' => 'Juli',
                        '08' => 'Agustus',
                        '09' => 'September',
                        '10' => 'Oktober',
                        '11' => 'November',
                        '12' => 'Desember',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            $query->whereMonth('tanggal_dibutuhkan', $data['value']);
                        }
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat catatan'),
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
                    ->action(function ($record) {
                        $record->update([
                            'approved_at' => now(),
                            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
                        ]);
                        Notification::make()
                            ->title('Pengajuan Berhasil Diapprove')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record->status_approval === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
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
            ])
            ->striped()
            ->defaultSort('tanggal_dibutuhkan', 'asc');
    }
}

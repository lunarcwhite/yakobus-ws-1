<?php

namespace App\Filament\Resources\ApprovalProgramKerjaPLHS\Tables;

use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\RevisiProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalTerakhirApprovalPlh;
use App\Models\TujuanStrategis;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class ApprovalProgramKerjaPLHSTable
{
    public static function configure(Table $table): Table
    {

        $approvalDeadline = TanggalTerakhirApprovalPlh::first();

        if ($approvalDeadline && ! empty($approvalDeadline->tanggal)) {

            $formattedDate = Carbon::parse($approvalDeadline->tanggal)
                ->translatedFormat('d F Y  H:i');

            $headerText = "Batas Terakhir Approval: <span class='font-bold text-danger-600'>{$formattedDate}</span>";
        } else {
            $headerText = "Batas Terakhir Approval: <span class='text-gray-500'>Belum ditentukan</span>";
        }

        return $table
            ->description(new HtmlString($headerText))
            ->query(
                Organization::query()
                    ->withCount([
                        'programKerja',
                        'programKerja as belum_diapprove_count' => function ($query) {
                            $query->where('status_approval', 4)
                                ->where('status_changed_by', 'Kepala Unit')
                                ->where('status_phase', 'Approved');
                        },
                    ])
            )
            ->columns([
                TextColumn::make('nama_organization')
                    ->label('Nama Unit')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('program_kerja_count')
                    ->label('Total Proker')
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),

                TextColumn::make('belum_diapprove_count')
                    ->label('Belum Approve')
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')
                    ->alignCenter(),

                TextColumn::make('validasi_isu')
                    ->label('Aturan Bisnis')
                    ->html()
                    ->wrap()
                    ->width('40%')
                    ->state(function (Organization $record) {
                        // OPTIMASI: Jika tidak ada yang perlu diapprove, skip validasi berat ini
                        if ($record->belum_diapprove_count == 0) {
                            return '<span class="text-gray-400">-</span>';
                        }

                        // --- LOGIC 1: RENSTRA CHECK ---
                        // Cek apakah batch yang diajukan ini memenuhi Renstra (atau logic lain sesuai kebutuhan)
                        // Disini kita filter scope hanya ke proker yang sedang diajukan
                        $missingRenstra = TujuanStrategis::whereDoesntHave('programKerja', function ($query) use ($record) {
                            $query->where('id_organization', $record->id)
                                  // FILTER TAMBAHAN SESUAI REQUEST
                                ->where('status_approval', 4)
                                ->where('status_changed_by', 'Kepala Unit')
                                ->where('status_phase', 'Approved');
                        })->pluck('tujuan_strategis');

                        // --- LOGIC 2: JADWAL BENTROK CHECK ---
                        // Hanya ambil jadwal dari program kerja yang sedang diajukan
                        $orgId = $record->id;

                        // 1. Ambil semua jadwal dari Unit INI
                        $mySchedules = TanggalPelaksanaanKegiatan::query()
                            ->whereHas('programKerja', function ($q) use ($orgId) {
                                $q->where('id_organization', $orgId)
                                    ->where('status_approval', 4)
                                    ->where('status_changed_by', 'Kepala Unit')
                                    ->where('status_phase', 'Approved');
                            })
                            ->with('programKerja:id,nama_program_kerja,id_organization')
                            ->get();

                        $conflicts = [];
                        $processedPairs = []; // Array bantu untuk mencegah duplikat notifikasi

                        foreach ($mySchedules as $mySch) {

                            // 2. Cari jadwal LAWAN (Bebas dari unit mana saja, kecuali jadwal diri sendiri)
                            $clashingSchedules = TanggalPelaksanaanKegiatan::query()
                                ->where('id', '!=', $mySch->id)
                                ->whereHas('programKerja', function ($q) {
                                    $q->where('status_approval', 4)
                                        ->where('status_changed_by', 'Kepala Unit')
                                        ->where('status_phase', 'Approved');
                                })
                                // Cek Tanggal Overlap
                                ->where(function ($q) use ($mySch) {
                                    $q->where('tanggal_mulai_kegiatan', '<=', $mySch->tanggal_selesai_kegiatan)
                                        ->where('tanggal_selesai_kegiatan', '>=', $mySch->tanggal_mulai_kegiatan);
                                })
                                ->with(['programKerja.organization:id,nama_organization'])
                                ->get();

                            foreach ($clashingSchedules as $other) {
                                // A. Cek Duplikat Pasangan
                                // Buat key unik (misal: "10-55" selalu id kecil-besar) agar A vs B dianggap sama dengan B vs A
                                $ids = [$mySch->id, $other->id];
                                sort($ids);
                                $pairKey = implode('-', $ids);

                                if (in_array($pairKey, $processedPairs)) {
                                    continue; // Skip jika pasangan ini sudah dicatat
                                }
                                $processedPairs[] = $pairKey;

                                // B. Tentukan Label (Internal atau Unit Lain?)
                                $otherOrgId = $other->programKerja->id_organization;
                                $otherOrgName = $other->programKerja->organization->nama_organization ?? 'Unknown';

                                if ($otherOrgId == $orgId) {
                                    $sourceLabel = '(Internal Unit Ini)';
                                } else {
                                    $sourceLabel = "(Unit: {$otherOrgName})";
                                }

                                // C. Simpan Pesan Konflik
                                $conflicts[] = "<b>{$mySch->programKerja->nama_program_kerja}</b> bentrok dengan <b>{$other->programKerja->nama_program_kerja}</b> {$sourceLabel}";
                            }
                        }

                        // --- RENDER HTML ---
                        if ($missingRenstra->isEmpty() && empty($conflicts)) {
                            return '<div style="font-size: 0.80rem; color: #16a34a; background-color: #dcfce7; border: 1px solid #86efac; padding: 4px 8px; border-radius: 4px; display: inline-block; font-weight: 500;">✅ Data Aman</div>';
                        }

                        $totalIssues = $missingRenstra->count() + count($conflicts);

                        $html = '<div style="font-size: 0.80rem; line-height: 1.25rem;">';
                        $html .= "<details><summary style='cursor: pointer; color: #dc2626; font-weight: bold; list-style: none; display: flex; align-items: center; gap: 4px;'><span style='margin-right: 4px;'>⚠️ Ditemukan {$totalIssues} Isu<</span><span style='font-size: 14px; color: #9ca3af;'>(Detail)</span></summary><div style='margin-top: 8px; padding-left: 8px; border-left: 2px solid #fecaca;'>";

                        if ($missingRenstra->isNotEmpty()) {
                            $html .= "<div style='margin-bottom: 8px;'><p style='color: #ea580c; font-weight: 600; margin-bottom: 2px; text-size: 12px;'>Renstra Tidak Terpenuhi:</p><ul style='list-style-type: disc; padding-left: 16px; margin: 0; color: #4b5563;'>";
                            foreach ($missingRenstra as $item) {
                                $html .= "<li style='margin-bottom: 2px;'>{$item}</li>";
                            }
                            $html .= '</ul></div>';
                        }

                        if (! empty($conflicts)) {
                            $html .= "<div><p style='color: #ea580c; font-weight: 600; margin-bottom: 2px; text-size: 12px;'>Jadwal Proker Bentrok:</p><ul style='list-style-type: disc; padding-left: 16px; margin: 0; color: #4b5563;'>";
                            foreach ($conflicts as $c) {
                                $html .= "<li style='margin-bottom: 2px;'>{$c}</li>";
                            }
                            $html .= '</ul></div>';
                        }
                        $html .= '</div></details></div>';

                        return new HtmlString($html);
                    }),
            ])
            ->recordActions([
                Action::make('lihatProker')
                    ->label('Lihat Proker Unit')
                    ->icon('heroicon-m-arrow-right-circle')
                    ->button()
                    ->outlined()
                    ->url(fn (Organization $record) => route(
                        'filament.admin.resources.approval-program-kerjas.index',
                        ['filters' => ['id_organization' => ['value' => $record->id]]]
                    )),

                Action::make('approveUnit')
                    ->label('Approve Unit')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->button()
                // Logic Visible: Hanya muncul jika ada proker yang pending (status 4)
                    ->visible(fn (Organization $record) => $record->belum_diapprove_count > 0)
                    ->requiresConfirmation()
                    ->modalHeading('Approve Semua Proker Unit Ini?')
                    ->modalDescription('Tindakan ini akan menyetujui semua program kerja yang berstatus diajukan oleh Kepala Unit ini.')
                    ->action(function (Organization $record) {
                        // Update Massal
                        ProgramKerja::where('id_organization', $record->id)
                            ->where('status_approval', 4)
                            ->where('status_changed_by', 'Kepala Unit')
                            ->where('status_phase', 'Approved')
                            ->update([
                                'status_approval' => 1,
                                'status_changed_by' => 'PLH',
                                'stamps_diapprove_plh' => now(),

                            ]);

                        Notification::make()
                            ->title('Semua program kerja unit berhasil di-approve')
                            ->success()
                            ->send();
                    }),

                Action::make('rejectUnit')
                    ->label('Reject Unit')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->button()

                // Logic Visible: Hanya muncul jika ada proker yang pending
                    ->visible(fn (Organization $record) => $record->belum_diapprove_count > 0)
                    ->requiresConfirmation()
                    ->modalHeading('Reject & Revisi Program Unit?')
                    ->modalDescription('Catatan revisi yang ditulis akan diterapkan ke SEMUA program kerja yang diajukan oleh Kepala Unit ini.')
                    ->modalSubmitActionLabel('Reject Semua')
                    ->schema([
                        Repeater::make('revisi')
                            ->compact(true)
                            ->reorderable(false)
                            ->createItemButtonLabel('Tambah Catatan Revisi')
                            ->schema([

                                Textarea::make('keterangan_revisi')
                                    ->required(),
                            ])
                            ->itemNumbers(),
                    ])
                    ->action(function (Organization $record, array $data) {
                        // 1. Ambil semua proker yang pending di unit ini
                        $pendingProkers = ProgramKerja::where('id_organization', $record->id)
                            ->where('status_approval', 4)
                            ->where('status_changed_by', 'Kepala Unit')
                            ->where('status_phase', 'Approved')
                            ->get();

                        if ($pendingProkers->isEmpty()) {
                            Notification::make()->title('Tidak ada program kerja yang perlu direvisi')->warning()->send();

                            return;
                        }

                        // 2. Loop Proker
                        foreach ($pendingProkers as $proker) {

                            // 3. Loop Item Repeater Revisi
                            foreach ($data['revisi'] as $revisiItem) {
                                RevisiProgramKerja::create([
                                    'id_program_kerja' => $proker->id,
                                    'id_user' => auth()->id(), // ID PLH yang login
                                    'bagian_yang_perlu_direvisi' => 'Catatan dari PLH',
                                    'keterangan_revisi' => $revisiItem['keterangan_revisi'],
                                ]);
                            }

                            // 4. Update Status Proker
                            $proker->update([
                                'status_approval' => 2,
                                'status_changed_by' => 'PLH',

                            ]);
                        }

                        Notification::make()
                            ->title('Program berhasil di-reject dan masuk ke tahap revisi')
                            ->success()
                            ->send();
                    }),

            ]);
    }
}

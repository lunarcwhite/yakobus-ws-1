<?php

namespace App\Filament\Resources\ApprovalProgramKerjaPLHS\Tables;

use App\Models\Organization;
use App\Models\PenjadwalanHariLibur;
use App\Models\PenjadwalanHariPondasi;
use App\Models\ProgramKerja;
use App\Models\RevisiProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TanggalTerakhirApprovalPlh;
use App\Models\TujuanStrategis;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ApprovalProgramKerjaPLHSTable
{
    public static function configure(Table $table): Table
    {

        $approvalDeadline = TanggalTerakhirApprovalPlh::first();

        if ($approvalDeadline && ! empty($approvalDeadline->tanggal)) {

            $formattedDate = Carbon::parse($approvalDeadline->tanggal)
                ->translatedFormat('d F Y  H:i');

            $headerText = "Tanggal terakhir approval: <span class='font-bold text-danger-600'>{$formattedDate}</span>";
        } else {
            $headerText = "Tanggal terakhir approval: <span class='text-gray-500'>Belum diatur</span>";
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
                    ->label('Nama unit/division')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('program_kerja_count')
                    ->label('Total project unit/division')
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),

                TextColumn::make('belum_diapprove_count')
                    ->label('Project unit/division yang perlu di approve')
                    ->badge()
                    ->color(fn($state) => $state > 0 ? 'danger' : 'success')
                    ->alignCenter(),

                TextColumn::make('validasi_isu')
                    ->label('Aturan bisnis')
                    ->html()
                    ->wrap()
                    ->width('40%')
                    ->state(function (Organization $record) {
                        if ($record->belum_diapprove_count == 0) {
                            return '<span class="text-gray-400">-</span>';
                        }

                        $orgId = $record->id;
                        $conflicts = [];
                        $globalIssues = [];

                        // 1. Get all schedules for the Prokers being proposed by this Unit
                        $mySchedules = TanggalPelaksanaanKegiatan::query()
                            ->whereHas('programKerja', function ($q) use ($orgId) {
                                $q->where('id_organization', $orgId)
                                    ->where('status_approval', 4)
                                    ->where('status_changed_by', 'Kepala Unit')
                                    ->where('status_phase', 'Approved');
                            })
                            ->with('programKerja:id,nama_program_kerja,id_organization')
                            ->get();

                        if ($mySchedules->isNotEmpty()) {
                            $minDate = $mySchedules->min('tanggal_mulai_kegiatan');
                            $maxDate = $mySchedules->max('tanggal_selesai_kegiatan');

                            // --- CATEGORY: GLOBAL CHECKS (Foundation & Holidays) ---
                            // We check if ANY of the proposed schedules hit a Foundation Day
                            $foundationClashes = PenjadwalanHariPondasi::query()
                                ->where('start_date', '<=', $maxDate)
                                ->where('end_date', '>=', $minDate)
                                ->get();

                            foreach ($foundationClashes as $f) {
                                $globalIssues[] = "<span style='color: #b91c1c; font-weight: bold;'>[Tanggal penting Foundation Board]</span> {$f->name}";
                            }

                            // We check if ANY of the proposed schedules hit a Holiday
                            $holidayClashes = PenjadwalanHariLibur::query()
                                ->where('start_date', '<=', $maxDate)
                                ->where('end_date', '>=', $minDate)
                                ->get();

                            foreach ($holidayClashes as $h) {
                                $globalIssues[] = "<span style='color: #ea580c; font-weight: bold;'>[Hari libur]</span> {$h->name}";
                            }

                            // --- CATEGORY: DYNAMIC CHECKS (Proker Overlaps) ---
                            $processedPairs = [];
                            foreach ($mySchedules as $mySch) {
                                $clashingSchedules = TanggalPelaksanaanKegiatan::query()
                                    ->where('id', '!=', $mySch->id)
                                    ->whereHas('programKerja', function ($q) use ($orgId) {
                                        $q->where('id_organization', $orgId)
                                            ->where('status_approval', 4)
                                            ->where('status_changed_by', 'Kepala Unit')
                                            ->where('status_phase', 'Approved');
                                    })
                                    ->where('tanggal_mulai_kegiatan', '<=', $mySch->tanggal_selesai_kegiatan)
                                    ->where('tanggal_selesai_kegiatan', '>=', $mySch->tanggal_mulai_kegiatan)
                                    ->with(['programKerja.organization:id,nama_organization'])
                                    ->get();

                                foreach ($clashingSchedules as $other) {
                                    $ids = [$mySch->id, $other->id];
                                    sort($ids);
                                    $pairKey = implode('-', $ids);

                                    if (in_array($pairKey, $processedPairs)) {
                                        continue;
                                    }
                                    $processedPairs[] = $pairKey;

                                    $conflicts[] = "<b>{$mySch->programKerja->nama_program_kerja}</b> vs <b>{$other->programKerja->nama_program_kerja}</b>";

                                    // $otherOrgName = $other->programKerja->organization->nama_organization ?? 'Unknown';
                                    // $sourceLabel = ($other->programKerja->id_organization == $orgId) ? '(Internal)' : "({$otherOrgName})";

                                    // $conflicts[] = "<b>{$mySch->programKerja->nama_program_kerja}</b> vs <b>{$other->programKerja->nama_program_kerja}</b> <span style='font-size: 0.7rem; color: #6b7280;'>$sourceLabel</span>";
                                }
                            }
                        }

                        // --- RENSTRA CHECK ---
                        $missingRenstra = TujuanStrategis::whereDoesntHave('programKerja', function ($query) use ($orgId) {
                            $query->where('id_organization', $orgId)
                                ->where('status_approval', 4)
                                ->where('status_changed_by', 'Kepala Unit')
                                ->where('status_phase', 'Approved');
                        })->pluck('tujuan_strategis');

                        // --- RENDER HTML ---
                        if ($missingRenstra->isEmpty() && empty($globalIssues) && empty($conflicts)) {
                            return new HtmlString('<div style="font-size: 0.80rem; color: #16a34a; background-color: #dcfce7; border: 1px solid #86efac; padding: 4px 8px; border-radius: 4px; display: inline-block; font-weight: 500;">✅ Aman</div>');
                        }

                        $totalIssues = $missingRenstra->count() + count($globalIssues) + count($conflicts);
                        $html = '<div style="font-size: 0.80rem; line-height: 1.25rem;">';
                        $html .= "<details><summary style='cursor: pointer; color: #dc2626; font-weight: bold; list-style: none; display: flex; align-items: center; gap: 4px;'>⚠️ {$totalIssues} Isu ditemukan <span style='font-size: 11px; color: #9ca3af;'>(Klik Detail)</span></summary><div style='margin-top: 8px; padding-left: 8px; border-left: 2px solid #fecaca;'>";

                        // Section 1: Global Issues
                        if (! empty($globalIssues)) {
                            $html .= "<div style='margin-bottom: 8px;'><p style='color: #b91c1c; font-weight: 700; text-transform: uppercase; font-size: 12px; margin-bottom: 2px;'>Tanggal bentrok:</p><ul style='list-style-type: disc; padding-left: 16px; margin: 0; color: #4b5563;'>";
                            foreach (array_unique($globalIssues) as $issue) {
                                $html .= "<li>{$issue}</li>";
                            }
                            $html .= '</ul></div>';
                        }

                        // Section 2: Renstra
                        if ($missingRenstra->isNotEmpty()) {
                            $html .= "<div style='margin-bottom: 8px;'><p style='color: #ea580c; font-weight: 700; text-transform: uppercase; font-size: 12px; margin-bottom: 2px;'>Strategic objectives yang tidak memiliki project:</p><ul style='list-style-type: disc; padding-left: 16px; margin: 0; color: #4b5563;'>";
                            foreach ($missingRenstra as $item) {
                                $html .= "<li>{$item}</li>";
                            }
                            $html .= '</ul></div>';
                        }

                        // Section 3: Schedule Conflicts
                        if (! empty($conflicts)) {
                            $html .= "<div><p style='color: #ea580c; font-weight: 700; text-transform: uppercase; font-size: 12px; margin-bottom: 2px;'>List bentrok tanggal project:</p><ul style='list-style-type: disc; padding-left: 16px; margin: 0; color: #4b5563;'>";
                            foreach ($conflicts as $c) {
                                $html .= "<li style='margin-bottom: 4px;'>{$c}</li>";
                            }
                            $html .= '</ul></div>';
                        }

                        $html .= '</div></details></div>';

                        return new HtmlString($html);
                    }),
            ])
            ->recordActions([
                Action::make('lihatProker')
                    ->label('Lihat project unit/division')
                    ->icon('heroicon-m-arrow-right-circle')
                    ->button()
                    ->outlined()
                    ->url(fn(Organization $record) => route(
                        'filament.admin.resources.approval-program-kerjas.index',
                        ['filters' => ['id_organization' => ['value' => $record->id]]]
                    )),

                Action::make('approveUnit')
                    ->label('Approve Unit/division Project')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->button()
                    // Logic Visible: Hanya muncul jika ada proker yang pending (status 4)
                    ->visible(fn(Organization $record) => $record->belum_diapprove_count > 0)
                    ->requiresConfirmation()
                    ->modalHeading('Approve semua project unit/division ini?')
                    // ->modalDescription('This action will approve all project in this division.')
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
                            ->title('Semua project unit/division ini telah di approve.')
                            ->success()
                            ->send();
                    }),

                Action::make('rejectUnit')
                    ->label('Reject project unit/division')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->button()
                    ->modalWidth('lg')

                    // Logic Visible: Hanya muncul jika ada proker yang pending
                    ->visible(fn(Organization $record) => $record->belum_diapprove_count > 0)
                    ->requiresConfirmation()
                    ->modalHeading('Reject semua project unit/division ini?')
                    ->modalDescription('Catatan revisi yang ditulis akan diterapkan ke SEMUA project yang diajukan oleh unit/division ini.')
                    ->modalSubmitActionLabel('Reject semua')
                    ->schema(function (Organization $record) {
                        $orgId = $record->id;

                        // --- 1. DATA GATHERING (Logic unchanged) ---
                        $mySchedules = TanggalPelaksanaanKegiatan::query()
                            ->whereHas('programKerja', function ($q) use ($orgId) {
                                $q->where('id_organization', $orgId)
                                    ->where('status_approval', 4)
                                    ->where('status_changed_by', 'Kepala Unit')
                                    ->where('status_phase', 'Approved');
                            })
                            ->with('programKerja')
                            ->get();

                        $issuesList = [];

                        if ($mySchedules->isNotEmpty()) {
                            $minDate = $mySchedules->min('tanggal_mulai_kegiatan');
                            $maxDate = $mySchedules->max('tanggal_selesai_kegiatan');

                            // Global Issues
                            $foundationClashes = PenjadwalanHariPondasi::query()
                                ->where('start_date', '<=', $maxDate)->where('end_date', '>=', $minDate)->get();
                            foreach ($foundationClashes as $f) {
                                $issuesList[] = [
                                    'label' => "[Foundation board] {$f->name}",
                                    'color' => '#dc2626',
                                    'text' => "Bentrok dengan tanggal penting foundation board: {$f->name}",
                                ];
                            }

                            $holidayClashes = PenjadwalanHariLibur::query()
                                ->where('start_date', '<=', $maxDate)->where('end_date', '>=', $minDate)->get();
                            foreach ($holidayClashes as $h) {
                                $issuesList[] = [
                                    'label' => "[Hari libur] {$h->name}",
                                    'color' => '#ea580c',
                                    'text' => "Bentrok dengan hari libur: {$h->name}",
                                ];
                            }

                            // Internal Conflicts
                            $processedPairs = [];
                            foreach ($mySchedules as $mySch) {
                                $clashingSchedules = TanggalPelaksanaanKegiatan::query()
                                    ->where('id', '!=', $mySch->id)
                                    ->whereHas('programKerja', function ($q) use ($orgId) {
                                        $q->where('id_organization', $orgId)
                                            ->where('status_approval', 4)
                                            ->where('status_changed_by', 'Kepala Unit')
                                            ->where('status_phase', 'Approved');
                                    })
                                    ->where('tanggal_mulai_kegiatan', '<=', $mySch->tanggal_selesai_kegiatan)
                                    ->where('tanggal_selesai_kegiatan', '>=', $mySch->tanggal_mulai_kegiatan)
                                    ->with('programKerja')
                                    ->get();

                                foreach ($clashingSchedules as $other) {
                                    $ids = [$mySch->id, $other->id];
                                    sort($ids);
                                    $pairKey = implode('-', $ids);
                                    if (in_array($pairKey, $processedPairs)) {
                                        continue;
                                    }
                                    $processedPairs[] = $pairKey;

                                    $str = "{$mySch->programKerja->nama_program_kerja} vs {$other->programKerja->nama_program_kerja}";
                                    $issuesList[] = [
                                        'label' => "Bentrok Internal: $str",
                                        'color' => '#4b5563',
                                        'text' => "Bentrok Internal: $str",
                                    ];
                                }
                            }
                        }

                        $missingRenstra = TujuanStrategis::whereDoesntHave('programKerja', function ($query) use ($orgId) {
                            $query->where('id_organization', $orgId)
                                ->where('status_approval', 4)
                                ->where('status_changed_by', 'Kepala Unit')
                                ->where('status_phase', 'Approved');
                        })->pluck('tujuan_strategis');

                        foreach ($missingRenstra as $item) {
                            $issuesList[] = [
                                'label' => "Strategic objectives tidak terpenuhi: {$item}",
                                'color' => '#6b7280',
                                'text' => "Strategic objectives tidak terpenuhi: {$item}",
                            ];
                        }

                        // --- 2. BUILD COMPACT COMPONENT ---
                        $components = [];

                        if (! empty($issuesList)) {
                            // Header
                            $components[] = TextEntry::make('header_issues')
                                ->hiddenLabel()
                                ->label('')
                                ->state(new HtmlString("<div style='font-weight: 700; color: #374151; font-size: 13px; margin-bottom: 4px; display: flex; align-items: center; gap: 4px;'>Terdeteksi masalah: <span style='font-weight: 400; color: #9ca3af; font-size: 11px;'>(Scroll untuk melihat selengkapnya)</span></div>"));

                            // Generate Issue Rows
                            $issueRows = [];
                            foreach ($issuesList as $index => $issue) {
                                $issueRows[] = Group::make([
                                    TextEntry::make("issue_text_{$index}")
                                        ->hiddenLabel()
                                        ->label('')
                                        ->state(new HtmlString("<span style='color: {$issue['color']}; font-size: 14px; font-weight: 500; display: block; overflow: hidden;'>{$issue['label']}</span>"))
                                        ->extraAttributes(['style' => 'flex: 1; overflow: hidden;']),

                                    Actions::make([
                                        Action::make("add_issue_{$index}")
                                            ->icon('heroicon-m-plus-circle')
                                            ->label('Tambah')
                                            ->size('sm')
                                            ->color('gray')
                                            ->tooltip('Tambahkan ke catatan')
                                            ->action(function (Get $get, Set $set) use ($issue) {
                                                $currentData = $get('revisi') ?? [];
                                                $uuid = (string) Str::uuid();
                                                $currentData[$uuid] = ['keterangan_revisi' => $issue['text']];
                                                $set('revisi', $currentData);
                                                Notification::make()->title('Ditambahkan ke catatan revisi')->success()->duration(1500)->send();
                                            }),
                                    ])->extraAttributes(['style' => 'margin-left: 8px; flex-shrink: 0;']),
                                ])->extraAttributes([
                                    // Styling for the individual row (Compact)
                                    'style' => 'display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #e5e7eb; padding: 2px 4px; min-height: 28px;',
                                ]);
                            }

                            // Wrap all rows in a Scrollable Container Group
                            $components[] = Group::make($issueRows)
                                ->extraAttributes([
                                    'style' => 'max-height: 300px; overflow-y: auto; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 4px; margin-bottom: 10px;',
                                ]);
                        }

                        // Spacer
                        // $components[] = Placeholder::make('spacer')->label('')->content(new HtmlString("<div style='height: 4px;'></div>"));

                        // Repeater
                        $components[] = Repeater::make('revisi')
                            ->label('Keterangan revisi')
                            ->compact(true)
                            ->defaultItems(0)
                            ->createItemButtonLabel('Tambah catatan manual')
                            ->schema([
                                Textarea::make('keterangan_revisi')
                                    ->required()
                                    ->rows(2)
                                    ->placeholder('Detail masalah...'),
                            ])
                            ->itemNumbers();

                        return $components;
                    })
                    ->action(function (Organization $record, array $data) {
                        // 1. Ambil semua proker yang pending di unit ini
                        $pendingProkers = ProgramKerja::where('id_organization', $record->id)
                            ->where('status_approval', 4)
                            ->where('status_changed_by', 'Kepala Unit')
                            ->where('status_phase', 'Approved')
                            ->get();

                        if ($pendingProkers->isEmpty()) {
                            Notification::make()->title('Tidak ada project yang perlu direvisi')->warning()->send();

                            return;
                        }

                        // 2. Loop Proker
                        foreach ($pendingProkers as $proker) {

                            // 3. Loop Item Repeater Revisi
                            foreach ($data['revisi'] as $revisiItem) {
                                RevisiProgramKerja::create([
                                    'id_program_kerja' => $proker->id,
                                    'id_user' => auth()->id(), // ID PLH yang login
                                    'bagian_yang_perlu_direvisi' => 'catatan dari Executive Director',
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
                            ->title('Semua project di unit/division ini telah di reject dan masuk ke tahap perlu revisi')
                            ->success()
                            ->send();
                    }),

            ]);
    }
}

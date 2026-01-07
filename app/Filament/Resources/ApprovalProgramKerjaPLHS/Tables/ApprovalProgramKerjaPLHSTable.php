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

                // TextColumn::make('validasi_isu')
                //     ->label('Aturan bisnis')
                //     ->html()
                //     ->wrap()
                //     ->width('40%')
                //     ->state(function (Organization $record) {
                //         if ($record->belum_diapprove_count == 0) {
                //             return '<span class="text-gray-400">-</span>';
                //         }

                //         $orgId = $record->id;
                //         $conflicts = [];
                //         $globalIssues = [];

                //         // 1. Get all schedules for the Prokers being proposed by this Unit
                //         $mySchedules = TanggalPelaksanaanKegiatan::query()
                //             ->whereHas('programKerja', function ($q) use ($orgId) {
                //                 $q->where('id_organization', $orgId)
                //                     ->where('status_approval', 4)
                //                     ->where('status_changed_by', 'Kepala Unit')
                //                     ->where('status_phase', 'Approved');
                //             })
                //             ->with('programKerja:id,nama_program_kerja,id_organization')
                //             ->get();

                //         if ($mySchedules->isNotEmpty()) {
                //             $minDate = $mySchedules->min('tanggal_mulai_kegiatan');
                //             $maxDate = $mySchedules->max('tanggal_selesai_kegiatan');

                //             // --- CATEGORY: GLOBAL CHECKS (Foundation & Holidays) ---
                //             // We check if ANY of the proposed schedules hit a Foundation Day
                //             $foundationClashes = PenjadwalanHariPondasi::query()
                //                 ->where('start_date', '<=', $maxDate)
                //                 ->where('end_date', '>=', $minDate)
                //                 ->get();

                //             foreach ($foundationClashes as $f) {
                //                 $globalIssues[] = "<span style='color: #b91c1c; font-weight: bold;'>[Tanggal penting Foundation Board]</span> {$f->name}";
                //             }

                //             // We check if ANY of the proposed schedules hit a Holiday
                //             $holidayClashes = PenjadwalanHariLibur::query()
                //                 ->where('start_date', '<=', $maxDate)
                //                 ->where('end_date', '>=', $minDate)
                //                 ->get();

                //             foreach ($holidayClashes as $h) {
                //                 $globalIssues[] = "<span style='color: #ea580c; font-weight: bold;'>[Hari libur]</span> {$h->name}";
                //             }

                //             // --- CATEGORY: DYNAMIC CHECKS (Proker Overlaps) ---
                //             $processedPairs = [];
                //             foreach ($mySchedules as $mySch) {
                //                 $clashingSchedules = TanggalPelaksanaanKegiatan::query()
                //                     ->where('id', '!=', $mySch->id)
                //                     ->whereHas('programKerja', function ($q) use ($orgId) {
                //                         $q->where('id_organization', $orgId)
                //                             ->where('status_approval', 4)
                //                             ->where('status_changed_by', 'Kepala Unit')
                //                             ->where('status_phase', 'Approved');
                //                     })
                //                     ->where('tanggal_mulai_kegiatan', '<=', $mySch->tanggal_selesai_kegiatan)
                //                     ->where('tanggal_selesai_kegiatan', '>=', $mySch->tanggal_mulai_kegiatan)
                //                     ->with(['programKerja.organization:id,nama_organization'])
                //                     ->get();

                //                 foreach ($clashingSchedules as $other) {
                //                     $ids = [$mySch->id, $other->id];
                //                     sort($ids);
                //                     $pairKey = implode('-', $ids);

                //                     if (in_array($pairKey, $processedPairs)) {
                //                         continue;
                //                     }
                //                     $processedPairs[] = $pairKey;

                //                     $conflicts[] = "<b>{$mySch->programKerja->nama_program_kerja}</b> vs <b>{$other->programKerja->nama_program_kerja}</b>";

                //                     // $otherOrgName = $other->programKerja->organization->nama_organization ?? 'Unknown';
                //                     // $sourceLabel = ($other->programKerja->id_organization == $orgId) ? '(Internal)' : "({$otherOrgName})";

                //                     // $conflicts[] = "<b>{$mySch->programKerja->nama_program_kerja}</b> vs <b>{$other->programKerja->nama_program_kerja}</b> <span style='font-size: 0.7rem; color: #6b7280;'>$sourceLabel</span>";
                //                 }
                //             }
                //         }

                //         // --- RENSTRA CHECK ---
                //         $missingRenstra = TujuanStrategis::whereDoesntHave('programKerja', function ($query) use ($orgId) {
                //             $query->where('id_organization', $orgId)
                //                 ->where('status_approval', 4)
                //                 ->where('status_changed_by', 'Kepala Unit')
                //                 ->where('status_phase', 'Approved');
                //         })->pluck('tujuan_strategis');

                //         // --- RENDER HTML ---
                //         if ($missingRenstra->isEmpty() && empty($globalIssues) && empty($conflicts)) {
                //             return new HtmlString('<div style="font-size: 0.80rem; color: #16a34a; background-color: #dcfce7; border: 1px solid #86efac; padding: 4px 8px; border-radius: 4px; display: inline-block; font-weight: 500;">✅ Aman</div>');
                //         }

                //         $totalIssues = $missingRenstra->count() + count($globalIssues) + count($conflicts);
                //         $html = '<div style="font-size: 0.80rem; line-height: 1.25rem;">';
                //         $html .= "<details><summary style='cursor: pointer; color: #dc2626; font-weight: bold; list-style: none; display: flex; align-items: center; gap: 4px;'>⚠️ {$totalIssues} Isu ditemukan <span style='font-size: 11px; color: #9ca3af;'>(Klik Detail)</span></summary><div style='margin-top: 8px; padding-left: 8px; border-left: 2px solid #fecaca;'>";

                //         // Section 1: Global Issues
                //         if (! empty($globalIssues)) {
                //             $html .= "<div style='margin-bottom: 8px;'><p style='color: #b91c1c; font-weight: 700; text-transform: uppercase; font-size: 12px; margin-bottom: 2px;'>Tanggal bentrok:</p><ul style='list-style-type: disc; padding-left: 16px; margin: 0; color: #4b5563;'>";
                //             foreach (array_unique($globalIssues) as $issue) {
                //                 $html .= "<li>{$issue}</li>";
                //             }
                //             $html .= '</ul></div>';
                //         }

                //         // Section 2: Renstra
                //         if ($missingRenstra->isNotEmpty()) {
                //             $html .= "<div style='margin-bottom: 8px;'><p style='color: #ea580c; font-weight: 700; text-transform: uppercase; font-size: 12px; margin-bottom: 2px;'>Strategic objectives yang tidak memiliki project:</p><ul style='list-style-type: disc; padding-left: 16px; margin: 0; color: #4b5563;'>";
                //             foreach ($missingRenstra as $item) {
                //                 $html .= "<li>{$item}</li>";
                //             }
                //             $html .= '</ul></div>';
                //         }

                //         // Section 3: Schedule Conflicts
                //         if (! empty($conflicts)) {
                //             $html .= "<div><p style='color: #ea580c; font-weight: 700; text-transform: uppercase; font-size: 12px; margin-bottom: 2px;'>List bentrok tanggal project:</p><ul style='list-style-type: disc; padding-left: 16px; margin: 0; color: #4b5563;'>";
                //             foreach ($conflicts as $c) {
                //                 $html .= "<li style='margin-bottom: 4px;'>{$c}</li>";
                //             }
                //             $html .= '</ul></div>';
                //         }

                //         $html .= '</div></details></div>';

                //         return new HtmlString($html);
                //     }),
                TextColumn::make('validasi_isu')
                    ->label('Aturan bisnis')
                    ->html()
                    ->wrap()
                    ->width('40%')
                    ->state(function (Organization $record) {
                        if ($record->belum_diapprove_count == 0) {
                            return '<span style="color: #9ca3af;">-</span>';
                        }

                        $orgId = $record->id;
                        $totalIssues = 0;

                        // Quick check to determine if there are issues
                        $mySchedules = TanggalPelaksanaanKegiatan::query()
                            ->whereHas('programKerja', function ($q) use ($orgId) {
                                $q->where('id_organization', $orgId)
                                    ->where('status_approval', 4)
                                    ->where('status_changed_by', 'Kepala Unit')
                                    ->where('status_phase', 'Approved');
                            })
                            ->get();

                        if ($mySchedules->isNotEmpty()) {
                            $minDate = $mySchedules->min('tanggal_mulai_kegiatan');
                            $maxDate = $mySchedules->max('tanggal_selesai_kegiatan');

                            $foundationClashes = PenjadwalanHariPondasi::query()
                                ->where('start_date', '<=', $maxDate)
                                ->where('end_date', '>=', $minDate)
                                ->count();

                            $holidayClashes = PenjadwalanHariLibur::query()
                                ->where('start_date', '<=', $maxDate)
                                ->where('end_date', '>=', $minDate)
                                ->count();

                            $totalIssues += $foundationClashes + $holidayClashes;
                        }

                        $missingRenstraCount = TujuanStrategis::whereDoesntHave('programKerja', function ($query) use ($orgId) {
                            $query->where('id_organization', $orgId)
                                ->where('status_approval', 4)
                                ->where('status_changed_by', 'Kepala Unit')
                                ->where('status_phase', 'Approved');
                        })->count();

                        $totalIssues += $missingRenstraCount;

                        if ($totalIssues == 0) {
                            return '<div style="display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; font-size: 12px; font-weight: 600; color: #15803d; background-color: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <svg style="width: 16px; height: 16px;" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                Semua Aman
            </div>';
                        }

                        return "<div style='display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; font-size: 12px; font-weight: 600; color: #b91c1c; background-color: #fef2f2; border: 1px solid #fca5a5; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); cursor: pointer; transition: all 0.2s;'>
            <svg style='width: 16px; height: 16px;' fill='currentColor' viewBox='0 0 20 20'>
                <path fill-rule='evenodd' d='M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z' clip-rule='evenodd'/>
            </svg>
            <span>{$totalIssues} Isu Ditemukan <br>(Klik untuk melihat detailnya)</br></span>
            <svg style='width: 12px; height: 12px; opacity: 0.7;' fill='none' stroke='currentColor' viewBox='0 0 24 24'>
                <path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M9 5l7 7-7 7'/>
            </svg>
        </div>";
                    })
                    ->action(
                        Action::make('viewValidationDetails')
                            ->modalHeading(fn(Organization $record) => new HtmlString('
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="display: flex; align-items: center; justify-content: center; width: 48px; height: 48px; background-color: #fee2e2; border-radius: 50%;">
                        <svg style="width: 24px; height: 24px; color: #dc2626;" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <div>
                        <h3 style="font-size: 20px; font-weight: 700; color: #111827;">Detail Validasi Aturan Bisnis</h3>
                        <p style="font-size: 14px; color: #6b7280; margin-top: 2px;">' . $record->nama_organization . '</p>
                    </div>
                </div>
            '))
                            ->modalContent(function (Organization $record) {
                                $orgId = $record->id;
                                $conflicts = [];
                                $globalIssues = [];

                                // Get all schedules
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

                                    // Foundation clashes
                                    $foundationClashes = PenjadwalanHariPondasi::query()
                                        ->where('start_date', '<=', $maxDate)
                                        ->where('end_date', '>=', $minDate)
                                        ->get();

                                    foreach ($foundationClashes as $f) {
                                        $globalIssues[] = [
                                            'type' => 'foundation',
                                            'label' => 'Tanggal Penting Foundation Board',
                                            'name' => $f->name,
                                        ];
                                    }

                                    // Holiday clashes
                                    $holidayClashes = PenjadwalanHariLibur::query()
                                        ->where('start_date', '<=', $maxDate)
                                        ->where('end_date', '>=', $minDate)
                                        ->get();

                                    foreach ($holidayClashes as $h) {
                                        $globalIssues[] = [
                                            'type' => 'holiday',
                                            'label' => 'Hari Libur',
                                            'name' => $h->name,
                                        ];
                                    }

                                    // Proker overlaps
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

                                            $conflicts[] = [
                                                'proker1' => $mySch->programKerja->nama_program_kerja,
                                                'proker2' => $other->programKerja->nama_program_kerja
                                            ];
                                        }
                                    }
                                }

                                // Renstra check
                                $missingRenstra = TujuanStrategis::whereDoesntHave('programKerja', function ($query) use ($orgId) {
                                    $query->where('id_organization', $orgId)
                                        ->where('status_approval', 4)
                                        ->where('status_changed_by', 'Kepala Unit')
                                        ->where('status_phase', 'Approved');
                                })->pluck('tujuan_strategis');

                                // Build HTML with inline styles
                                $html = '<div style="display: flex; flex-direction: column; gap: 24px; padding: 8px;">';

                                // Global Issues Section
                                if (!empty($globalIssues)) {
                                    $html .= '<div style="background: linear-gradient(to right, #fef2f2, #fee2e2); border-radius: 12px; padding: 20px; border-left: 4px solid #ef4444; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px;">
                            <div style="display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; background-color: #ef4444; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                <svg style="width: 20px; height: 20px; color: white;" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <h4 style="font-size: 14px; font-weight: 700; color: #7f1d1d; text-transform: uppercase; letter-spacing: 0.05em; margin: 0;">Tanggal Bentrok</h4>
                            <span style="margin-left: auto; background-color: #fecaca; color: #991b1b; font-size: 12px; font-weight: 700; padding: 2px 10px; border-radius: 9999px;">' . count($globalIssues) . ' Isu</span>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 12px;">';

                                    foreach ($globalIssues as $issue) {
                                        $borderColor = $issue['type'] === 'foundation' ? '#fca5a5' : '#fdba74';
                                        $iconColor = $issue['type'] === 'foundation' ? '#dc2626' : '#ea580c';
                                        $labelBg = $issue['type'] === 'foundation' ? '#fee2e2' : '#ffedd5';
                                        $labelColor = $issue['type'] === 'foundation' ? '#991b1b' : '#9a3412';

                                        $html .= "<div style='display: flex; align-items: flex-start; gap: 12px; background-color: white; border-radius: 8px; padding: 16px; border: 1px solid {$borderColor}; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: box-shadow 0.2s;'>
                            <div style='flex-shrink: 0; color: {$iconColor}; margin-top: 2px;'>
                                <svg style='width: 20px; height: 20px;' fill='currentColor' viewBox='0 0 20 20'>
                                    <path fill-rule='evenodd' d='M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z' clip-rule='evenodd'/>
                                </svg>
                            </div>
                            <div style='flex: 1; min-width: 0;'>
                                <span style='display: inline-block; padding: 4px 8px; font-size: 12px; font-weight: 600; color: {$labelColor}; background-color: {$labelBg}; border-radius: 4px; margin-bottom: 4px;'>
                                    {$issue['label']}
                                </span>
                                <p style='font-size: 14px; color: #1f2937; font-weight: 500; margin: 0;'>{$issue['name']}</p>
                            </div>
                        </div>";
                                    }

                                    $html .= '</div></div>';
                                }

                                // Missing Renstra Section
                                if ($missingRenstra->isNotEmpty()) {
                                    $html .= '<div style="background: linear-gradient(to right, #fff7ed, #ffedd5); border-radius: 12px; padding: 20px; border-left: 4px solid #f97316; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px;">
                            <div style="display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; background-color: #f97316; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                <svg style="width: 20px; height: 20px; color: white;" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                                    <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <h4 style="font-size: 14px; font-weight: 700; color: #7c2d12; text-transform: uppercase; letter-spacing: 0.05em; margin: 0;">Strategic objectives yang belum memiliki project</h4>
                            <span style="margin-left: auto; background-color: #fed7aa; color: #9a3412; font-size: 12px; font-weight: 700; padding: 2px 10px; border-radius: 9999px;">' . $missingRenstra->count() . ' Item</span>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 8px;">';

                                    foreach ($missingRenstra as $index => $item) {
                                        $html .= "<div style='display: flex; align-items: flex-start; gap: 12px; background-color: white; border-radius: 8px; padding: 16px; border: 1px solid #fdba74; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: box-shadow 0.2s;'>
                            <div style='display: flex; align-items: center; justify-content: center; width: 24px; height: 24px; background-color: #ffedd5; color: #c2410c; border-radius: 50%; font-size: 12px; font-weight: 700; flex-shrink: 0; margin-top: 2px;'>
                                " . ($index + 1) . "
                            </div>
                            <p style='font-size: 14px; color: #1f2937; flex: 1; line-height: 1.5; margin: 0;'>{$item}</p>
                        </div>";
                                    }

                                    $html .= '</div></div>';
                                }

                                // Conflicts Section
                                if (!empty($conflicts)) {
                                    $html .= '<div style="background: linear-gradient(to right, #fffbeb, #fef3c7); border-radius: 12px; padding: 20px; border-left: 4px solid #f59e0b; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px;">
                            <div style="display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; background-color: #f59e0b; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                <svg style="width: 20px; height: 20px; color: white;" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M3 4a1 1 0 011-1h4a1 1 0 010 2H6.414l2.293 2.293a1 1 0 01-1.414 1.414L5 6.414V8a1 1 0 01-2 0V4zm9 1a1 1 0 010-2h4a1 1 0 011 1v4a1 1 0 01-2 0V6.414l-2.293 2.293a1 1 0 11-1.414-1.414L13.586 5H12zm-9 7a1 1 0 012 0v1.586l2.293-2.293a1 1 0 011.414 1.414L6.414 15H8a1 1 0 010 2H4a1 1 0 01-1-1v-4zm13-1a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 010-2h1.586l-2.293-2.293a1 1 0 011.414-1.414L15 13.586V12a1 1 0 011-1z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <h4 style="font-size: 14px; font-weight: 700; color: #78350f; text-transform: uppercase; letter-spacing: 0.05em; margin: 0;">Konflik Jadwal Project</h4>
                            <span style="margin-left: auto; background-color: #fde68a; color: #92400e; font-size: 12px; font-weight: 700; padding: 2px 10px; border-radius: 9999px;">' . count($conflicts) . ' Konflik</span>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 12px;">';

                                    foreach ($conflicts as $index => $c) {
                                        $html .= "<div style='background-color: white; border-radius: 8px; padding: 16px; border: 1px solid #fcd34d; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: box-shadow 0.2s;'>
                            <div style='display: flex; align-items: center; gap: 12px;'>
                                <div style='display: flex; align-items: center; justify-content: center; width: 24px; height: 24px; background-color: #fef3c7; color: #b45309; border-radius: 50%; font-size: 12px; font-weight: 700; flex-shrink: 0;'>
                                    " . ($index + 1) . "
                                </div>
                                <div style='flex: 1; display: grid; grid-template-columns: 1fr auto 1fr; gap: 8px; align-items: center;'>
                                    <div style='padding: 8px 12px; background-color: #dbeafe; border-radius: 8px; border: 1px solid #bfdbfe;'>
                                        <p style='font-size: 11px; color: #1e40af; font-weight: 600; margin: 0 0 2px 0;'>Project A</p>
                                        <p style='font-size: 14px; color: #1f2937; font-weight: 500; margin: 0;'>{$c['proker1']}</p>
                                    </div>
                                    <div style='display: flex; justify-content: center;'>
                                        <div style='display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; background-color: #fee2e2; border-radius: 50%;'>
                                            <svg style='width: 16px; height: 16px; color: #dc2626;' fill='currentColor' viewBox='0 0 20 20'>
                                                <path fill-rule='evenodd' d='M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z' clip-rule='evenodd'/>
                                            </svg>
                                        </div>
                                    </div>
                                    <div style='padding: 8px 12px; background-color: #f3e8ff; border-radius: 8px; border: 1px solid #e9d5ff;'>
                                        <p style='font-size: 11px; color: #7c3aed; font-weight: 600; margin: 0 0 2px 0;'>Project B</p>
                                        <p style='font-size: 14px; color: #1f2937; font-weight: 500; margin: 0;'>{$c['proker2']}</p>
                                    </div>
                                </div>
                            </div>
                        </div>";
                                    }

                                    $html .= '</div></div>';
                                }

                                // Summary card
                                $totalAllIssues = count($globalIssues) + $missingRenstra->count() + count($conflicts);
                                if ($totalAllIssues > 0) {
                                    $html .= '<div style="background: linear-gradient(to right, #f3f4f6, #e5e7eb); border-radius: 12px; padding: 16px; border: 1px solid #d1d5db;">
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <svg style="width: 24px; height: 24px; color: #4b5563;" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                                    <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm9.707 5.707a1 1 0 00-1.414-1.414L9 12.586l-1.293-1.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                <span style="font-size: 14px; font-weight: 600; color: #374151;">Total Isu yang Perlu Ditangani</span>
                            </div>
                            <span style="background-color: #1f2937; color: white; font-size: 18px; font-weight: 700; padding: 8px 16px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">' . $totalAllIssues . '</span>
                        </div>
                    </div>';
                                }

                                $html .= '</div>';

                                return new HtmlString($html);
                            })
                            ->modalWidth('xxl')
                            ->modalCancelAction(false)
                            ->modalSubmitActionLabel('Tutup')
                            ->modalSubmitAction(
                                fn($action) => $action
                                    ->color('gray')
                                    ->close()
                            )
                            ->closeModalByClickingAway(true)
                    ),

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
                    ->modalWidth('xxl')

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
                                'label' => "Strategic objectives belum memiliki project: {$item}",
                                'color' => '#6b7280',
                                'text' => "Strategic objectives belum memiliki project: {$item}",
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

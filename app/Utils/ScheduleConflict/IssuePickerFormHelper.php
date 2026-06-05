<?php

namespace App\Utils\ScheduleConflict;

use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class IssuePickerFormHelper
{
    /**
     * Universal schema builder:
     * - Menampilkan daftar isu (scrollable)
     * - Tiap isu ada tombol "Tambah" untuk push ke repeater (catatan revisi)
     * - Menyediakan repeater untuk catatan manual
     */
    public static function schema(
        array $issuesList,
        string $repeaterName = 'revisi',
        string $repeaterLabel = 'Keterangan revisi',
        int $maxHeight = 300,
        bool $canAddManually = true,
        bool $forProgramKerja = false
    ): array {
        $components = [];

        if (empty($issuesList)) {
            $components[] = TextEntry::make('header_issues')
                ->hiddenLabel()
                ->state(new HtmlString(
                    "<div style='font-weight:700;color:#374151;font-size:13px;margin-bottom:6px;'>
                        Terdeteksi masalah:
                        <span style='font-weight:400;color:#9ca3af;font-size:11px;'>(Belum ada masalah terdeteksi)</span>
                    </div>"
                ));

            return $components;
        }

        $slicedIssues = $issuesList;

        // Add filter select at the top
        $components[] = Select::make('filter_issue_category')
            ->label('Filter Kategori Masalah')
            ->options([
                'all' => 'Pilih kategori',
                'holiday' => 'Hari Libur / Cuti Bersama',
                'foundation' => 'Tanggal Penting Foundation Board',
                'school_hours' => 'Bentrok Jam Sekolah',
                'event' => 'Konflik Jadwal Event',
                'activity' => 'Konflik Aktivitas',
            ])
            ->default('all')
            ->selectablePlaceholder(false)
            ->live();

        $conflictOptions = [];
        foreach ($issuesList as $issue) {
            if (!empty($issue['draft_key']) && !empty($issue['event_title'])) {
                $conflictOptions[$issue['draft_key']] = $issue['event_title'];
            }
        }

        if (!empty($conflictOptions)) {
            $formattedOptions = [];
            $totalPages = count($conflictOptions);
            $index = 1;
            foreach ($conflictOptions as $key => $title) {
                $formattedOptions[$key] = "Event {$index} dari {$totalPages} ({$title})";
                $index++;
            }

            $components[] = Select::make('filter_conflict_page')
                ->label('Pilih Event Bentrok')
                ->options($formattedOptions)
                ->default(array_key_first($formattedOptions))
                ->selectablePlaceholder(false)
                ->live()
                ->visible($totalPages > 1);
        }

        $components[] = TextEntry::make('header_issues')
            ->hiddenLabel()
            ->state(new HtmlString(
                "<div style='font-weight:700;color:#374151;font-size:13px;margin-top:12px;margin-bottom:6px;'>
                        Terdeteksi masalah:
                    </div>"
            ));

        // Rows isu
        $rows = [];

        foreach ($slicedIssues as $index => $issue) {
            $label = e($issue['label'] ?? '-');
            $color = $issue['color'] ?? '#374151';
            $text = $issue['text'] ?? ($issue['label'] ?? '');
            $type = $issue['type'] ?? 'other';

            $rows[] = Group::make([
                TextEntry::make("issue_text_{$index}")
                    ->hiddenLabel()
                    ->state(new HtmlString(
                        "<span style='color: {$color}; font-size: 13px; font-weight: 600; display: block; overflow: hidden;'>
                                {$label}
                            </span>"
                    ))
                    ->extraAttributes(['style' => 'flex: 1; overflow: hidden;']),

                Actions::make([
                    Action::make("add_issue_{$index}")
                        ->icon('heroicon-m-plus-circle')
                        ->label('Tambah')
                        ->size('sm')
                        ->color('gray')
                        ->tooltip('Tambahkan ke catatan')
                        ->action(function (Get $get, Set $set) use ($repeaterName, $text) {
                            $currentData = $get($repeaterName) ?? [];
                            $uuid = (string) Str::uuid();

                            // Pastikan format repeater sesuai schema: ['keterangan_revisi' => '...']
                            $currentData[$uuid] = ['keterangan_revisi' => $text];

                            $set($repeaterName, $currentData);

                            Notification::make()
                                ->title('Ditambahkan ke catatan revisi')
                                ->success()
                                ->duration(1500)
                                ->send();
                        }),
                ])->extraAttributes(['style' => 'margin-left: 8px; flex-shrink: 0;']),
            ])
                ->visible(
                    fn(Get $get) =>
                    ($get('filter_issue_category') === 'all' || $get('filter_issue_category') === $type) &&
                    (empty($issue['draft_key']) || !$get('filter_conflict_page') || $get('filter_conflict_page') == $issue['draft_key'])
                )
                ->extraAttributes([
                    'style' => 'display:flex;justify-content:space-between;align-items:center;border-bottom:1px dashed #e5e7eb;padding:6px 8px;min-height:34px;',
                ]);
        }



        $components[] = Group::make($rows)->extraAttributes([
            'style' => "max-height: {$maxHeight}px; overflow-y: auto; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 6px; margin-bottom: 12px;",
        ]);
        if (Auth::user()->hasRole('PLH')) {
            $components[] = ListOfCatatanExecutiveDirectorForIssuePickerFormHelper::make($forProgramKerja);
        }

        $components[] = Repeater::make($repeaterName)
            ->hiddenLabel()
            ->label($repeaterLabel)
            ->compact(true)
            ->defaultItems(0)
            ->addActionLabel('Tambah catatan manual')
            ->schema([
                Textarea::make('keterangan_revisi')
                    ->required()
                    ->rows(2)
                    ->placeholder('Detail masalah...'),
            ])
            ->addable(function () use ($canAddManually) {
                return $canAddManually;
            })
            ->itemNumbers();

        // Repeater catatan revisi
        return $components;
    }

    public static function schemaForOrganization(
        \App\Models\Organization $record,
        array $issuesList,
        string $repeaterName = 'revisi',
        string $repeaterLabel = 'Keterangan revisi',
        int $maxHeight = 300,
        bool $canAddManually = true
    ): array {
        $components = [];

        // 1) Category, Project and Kegiatan selection dropdowns
        $components[] = Select::make('category_issue')
            ->label('Kategori Isu Aturan Bisnis')
            ->options([
                'renstra' => '1. Strategic Objective Yang Belum Terpenuhi',
                'budget' => '2. Masalah budget / plafon',
                'conflict' => '3. Program kerja / Project (Jadwal Kegiatan)',
            ])
            ->default('renstra')
            ->selectablePlaceholder(false)
            ->live();

        $components[] = Select::make('selected_project_id')
            ->label('Pilih Project')
            ->options(function () use ($record) {
                $cacheKey = \App\Utils\Cache\CacheStd::key('org_projects_diajukan_plh', $record->id);
                return \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($record) {
                    return \App\Models\ProgramKerja::where('id_organization', $record->id)
                        ->where('status_approval', \App\Enums\StatusApproval::DIAJUKAN_KE_PLH)
                        ->pluck('nama_program_kerja', 'id')
                        ->toArray();
                }, 10);
            })
            ->placeholder('Pilih salah satu project')
            ->live()
            ->visible(fn (Get $get) => $get('category_issue') === 'conflict');

        $components[] = Select::make('selected_kegiatan_id')
            ->label('Pilih Tanggal Pelaksanaan Kegiatan')
            ->options(function (Get $get) {
                $projectId = $get('selected_project_id');
                if (!$projectId) {
                    return [];
                }
                $cacheKey = \App\Utils\Cache\CacheStd::key('project_kegiatans', $projectId);
                return \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($projectId) {
                    $project = \App\Models\ProgramKerja::find($projectId);
                    if (!$project) {
                        return [];
                    }
                    return $project->tanggalPelaksanaanKegiatan()
                        ->pluck('nama_kegiatan', 'id')
                        ->mapWithKeys(fn($name, $id) => [$id => $name ?: 'Kegiatan #' . $id])
                        ->toArray();
                }, 10);
            })
            ->placeholder('Pilih salah satu kegiatan')
            ->live()
            ->visible(fn (Get $get) => $get('category_issue') === 'conflict' && !empty($get('selected_project_id')));

        $components[] = TextEntry::make('header_issues')
            ->hiddenLabel()
            ->state(new HtmlString(
                "<div style='font-weight:700;color:#374151;font-size:13px;margin-top:12px;margin-bottom:6px;'>
                        Terdeteksi masalah:
                    </div>"
            ));

        // Rows isu
        $rows = [];

        foreach ($issuesList as $index => $issue) {
            $label = e($issue['label'] ?? '-');
            $color = $issue['color'] ?? '#374151';
            $text = $issue['text'] ?? ($issue['label'] ?? '');
            $type = $issue['type'] ?? 'other';

            $rows[] = Group::make([
                TextEntry::make("issue_text_{$index}")
                    ->hiddenLabel()
                    ->state(new HtmlString(
                        "<span style='color: {$color}; font-size: 13px; font-weight: 600; display: block; overflow: hidden;'>
                                {$label}
                            </span>"
                    ))
                    ->extraAttributes(['style' => 'flex: 1; overflow: hidden;']),

                Actions::make([
                    Action::make("add_issue_{$index}")
                        ->icon('heroicon-m-plus-circle')
                        ->label('Tambah')
                        ->size('sm')
                        ->color('gray')
                        ->tooltip('Tambahkan ke catatan')
                        ->action(function (Get $get, Set $set) use ($repeaterName, $text) {
                            $currentData = $get($repeaterName) ?? [];
                            $uuid = (string) Str::uuid();
                            $currentData[$uuid] = ['keterangan_revisi' => $text];
                            $set($repeaterName, $currentData);

                            Notification::make()
                                ->title('Ditambahkan ke catatan revisi')
                                ->success()
                                ->duration(1500)
                                ->send();
                        }),
                ])->extraAttributes(['style' => 'margin-left: 8px; flex-shrink: 0;']),
            ])
                ->visible(
                    fn(Get $get) =>
                    ($get('category_issue') === 'renstra' && $type === 'renstra') ||
                    ($get('category_issue') === 'budget' && $type === 'budget') ||
                    ($get('category_issue') === 'conflict' && in_array($type, ['event', 'activity', 'holiday', 'foundation', 'school_hours', 'other']) &&
                        (!empty($get('selected_project_id')) && ($get('selected_project_id') == ($issue['project_id'] ?? null))) &&
                        (!empty($get('selected_kegiatan_id')) && ($get('selected_kegiatan_id') == ($issue['kegiatan_id'] ?? null)))
                    )
                )
                ->extraAttributes([
                    'style' => 'display:flex;justify-content:space-between;align-items:center;border-bottom:1px dashed #e5e7eb;padding:6px 8px;min-height:34px;',
                ]);
        }

        $components[] = Group::make($rows)->extraAttributes([
            'style' => "max-height: {$maxHeight}px; overflow-y: auto; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 6px; margin-bottom: 12px;",
        ]);

        if (Auth::user()->hasRole('PLH')) {
            $components[] = ListOfCatatanExecutiveDirectorForIssuePickerFormHelper::make(false);
        }

        $components[] = Repeater::make($repeaterName)
            ->hiddenLabel()
            ->label($repeaterLabel)
            ->compact(true)
            ->defaultItems(0)
            ->addActionLabel('Tambah catatan manual')
            ->schema([
                Textarea::make('keterangan_revisi')
                    ->required()
                    ->rows(2)
                    ->placeholder('Detail masalah...'),
            ])
            ->addable(function () use ($canAddManually) {
                return $canAddManually;
            })
            ->itemNumbers();

        return $components;
    }
}

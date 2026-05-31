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

        // 1) Group and slice issues to max 20 per category for absolute safety
        $groupedIssues = [];
        foreach ($issuesList as $issue) {
            $type = $issue['type'] ?? 'other';
            $groupedIssues[$type][] = $issue;
        }

        $slicedIssues = [];
        $hasMoreAnywhere = false;
        $categoryRemainingCounts = [];

        foreach ($groupedIssues as $type => $list) {
            $typeCount = count($list);
            if ($typeCount > 20) {
                $groupedIssues[$type] = array_slice($list, 0, 20);
                $hasMoreAnywhere = true;
                $categoryRemainingCounts[$type] = $typeCount - 20;
            }
            foreach ($groupedIssues[$type] as $item) {
                $slicedIssues[] = $item;
            }
        }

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
                'renstra' => 'Strategic Objectives Belum Terpenuhi',
                'budget' => 'Masalah Budget / Plafon',
                'other' => 'Lainnya',
            ])
            ->default('all')
            ->selectablePlaceholder(false)
            ->live();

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
                    $get('filter_issue_category') === 'all' ||
                        $get('filter_issue_category') === $type
                )
                ->extraAttributes([
                    'style' => 'display:flex;justify-content:space-between;align-items:center;border-bottom:1px dashed #e5e7eb;padding:6px 8px;min-height:34px;',
                ]);
        }

        if ($hasMoreAnywhere) {
            foreach ($categoryRemainingCounts as $type => $remaining) {
                $rows[] = Group::make([
                    TextEntry::make("more_issues_notice_{$type}")
                        ->hiddenLabel()
                        ->state(new HtmlString(
                            "<div style='font-size: 12px; font-weight: 700; color: #b45309; text-align: center; width: 100%; padding: 4px;'>
                                ⚠️ Dan {$remaining} isu kategori ini lainnya tidak ditampilkan untuk menjaga performa.
                            </div>"
                        ))
                ])
                    ->visible(
                        fn(Get $get) =>
                        $get('filter_issue_category') === 'all' ||
                            $get('filter_issue_category') === $type
                    )
                    ->extraAttributes([
                        'style' => 'display:flex;justify-content:center;align-items:center;background:#fffbeb;border:1px solid #fef3c7;border-radius:8px;padding:6px;margin-top:8px;',
                    ]);
            }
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
}

<?php

namespace App\Utils\ScheduleConflict;

use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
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
        bool $canAddManually = true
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

        $components[] = TextEntry::make('header_issues')
            ->hiddenLabel()
            ->state(new HtmlString(
                "<div style='font-weight:700;color:#374151;font-size:13px;margin-bottom:6px;'>
                        Terdeteksi masalah:
                        <span style='font-weight:400;color:#9ca3af;font-size:11px;'></span>
                    </div>"
                // (Scroll untuk melihat selengkapnya)
            ));

        // Rows isu
        $rows = [];

        foreach ($issuesList as $index => $issue) {
            $label = e($issue['label'] ?? '-');
            $color = $issue['color'] ?? '#374151';
            $text = $issue['text'] ?? ($issue['label'] ?? '');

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
            ])->extraAttributes([
                'style' => 'display:flex;justify-content:space-between;align-items:center;border-bottom:1px dashed #e5e7eb;padding:6px 8px;min-height:34px;',
            ]);
        }

        $components[] = Group::make($rows)->extraAttributes([
            'style' => "max-height: {$maxHeight}px; overflow-y: auto; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 6px; margin-bottom: 12px;",
        ]);
        if (Auth::user()->hasRole('PLH')) {
            $components[] = ListOfCatatanExecutiveDirectorForIssuePickerFormHelper::make();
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

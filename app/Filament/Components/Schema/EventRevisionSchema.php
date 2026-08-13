<?php

namespace App\Filament\Components\Schema;

use App\Models\ApprovalProposal;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Hidden;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Section;
use Filament\Actions\Action;

class EventRevisionSchema
{
    public static function make(ApprovalProposal $record): array
    {
        return [
            Section::make('Catatan Reject Proposal')
                ->description('Riwayat catatan dan balasan untuk proses approval proposal ini.')
                ->collapsible()
                ->schema([
                    RepeatableEntry::make('revisiEvent')
                        ->label('Daftar Catatan')
                        ->state(
                            fn() => $record->revisiEvent()->orderBy('created_at', 'desc')->get()
                        )
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('keterangan_revisi')
                                ->label('Catatan Reject')
                                ->weight('bold')
                                ->formatStateUsing(function ($state, $record) {
                                    $senderName = $record->user->name ?? 'User';
                                    return $state . ' (oleh ' . $senderName . ')';
                                }),
                            TextEntry::make('balasan_terakhir')
                                ->label('Riwayat Balasan')
                                ->html()
                                ->state(function ($record) {
                                    $balasanList = $record->balasanRevisiEvent;
                                    if ($balasanList->isEmpty()) {
                                        return '-';
                                    }
                                    return $balasanList->map(function ($b) {
                                        $senderName = $b->user->name ?? 'User';
                                        $roleLabel = $b->user->hasRole('PLH') ? 'PLH' : ($b->user->hasRole('KEPALA_UNIT') ? 'Kepala Unit' : ($b->user->hasRole('KEUANGAN') ? 'Finance' : 'Unit/PIC'));
                                        $time = $b->created_at->format('d M Y H:i');
                                        return "<div style='margin-bottom: 8px; padding: 8px; background: #f3f4f6; border-radius: 6px;'>
                                            <span style='font-weight: 600; color: #1e3a8a;'>{$senderName} ({$roleLabel})</span> 
                                            <span style='font-size: 11px; color: #6b7280; float: right;'>{$time}</span>
                                            <p style='margin: 4px 0 0 0; color: #374151;'>{$b->catatan}</p>
                                        </div>";
                                    })->join('');
                                })
                                ->suffixAction(function ($record) {
                                    return Action::make('balas_revisi_' . $record->id)
                                        ->label('Balas Catatan')
                                        ->icon('heroicon-m-chat-bubble-left-right')
                                        ->color('success')
                                        ->button()
                                        ->modalHeading('Balas Catatan')
                                        ->modalDescription('Balas catatan reject dari proses approval.')
                                        ->modalWidth('3xl')
                                        ->modalSubmitActionLabel('Simpan Balasan')
                                        ->fillForm(function () use ($record): array {
                                            return [
                                                'balasanRevisi' => $record->balasanRevisiEvent->map(fn($balasan) => [
                                                    'id' => $balasan->id,
                                                    'created_by' => $balasan->user->name ?? '--',
                                                    'catatan' => $balasan->catatan,
                                                    'created_at' => $balasan->created_at->format('d M Y H:i'),
                                                ])->toArray(),
                                            ];
                                        })
                                        ->schema([
                                            TextEntry::make('keterangan_revisi_info')
                                                ->label('Catatan yang dibalas')
                                                ->state(fn() => $record->keterangan_revisi),
                                            Repeater::make('balasanRevisi')
                                                ->label('Riwayat Balasan')
                                                ->reorderable(false)
                                                ->collapsible()
                                                ->addActionLabel('Tambah Balasan')
                                                ->live(true)
                                                ->itemLabel(function (array $state): string {
                                                    $catatan = 'Balasan';
                                                    if (! empty($state['catatan'])) {
                                                        $catatan = $state['catatan'];
                                                    }
                                                    if (! empty($state['created_by'])) {
                                                        $catatan .= ' (Oleh: ' . $state['created_by'] . ')';
                                                    }
                                                    return $catatan;
                                                })
                                                ->schema([
                                                    Hidden::make('created_by')
                                                        ->default(function () {
                                                            return auth()->user()->id;
                                                        }),
                                                    Textarea::make('catatan')
                                                        ->label('Isi Balasan')
                                                        ->rows(2)
                                                        ->required(),
                                                ])
                                                ->columnSpanFull(),
                                        ])
                                        ->action(function (array $data) use ($record): void {
                                            $userId = auth()->id();
                                            $balasanBaru = [];

                                            foreach ($data['balasanRevisi'] ?? [] as $balasanData) {
                                                if (empty($balasanData['id'])) {
                                                    $balasanBaru[] = [
                                                        'catatan' => $balasanData['catatan'],
                                                        'created_by' => $userId,
                                                        'status' => 1,
                                                    ];
                                                }
                                            }

                                            if (!empty($balasanBaru)) {
                                                $record->balasanRevisiEvent()->createMany($balasanBaru);
                                            }

                                            \Filament\Notifications\Notification::make()
                                                ->title('Balasan berhasil disimpan')
                                                ->success()
                                                ->send();
                                        });
                                }),
                        ])
                ])
                ->columnSpanFull()
                ->visible(fn() => $record->revisiEvent()->exists())
                ->extraAttributes([
                    'style' => 'background-color: #fffbeb; border: 1px solid #fef3c7; border-left: 6px solid #d97706; margin-bottom: 1rem; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);',
                ]),
        ];
    }
}

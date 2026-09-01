<?php

namespace App\Filament\Components\Schema;

use App\Enums\ReviewNoteStatus;
use App\Enums\ReviewNoteType;
use App\Models\ReviewNote;
use App\Services\ReviewNotes\ReviewNoteService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;

class UnifiedReviewThreadSchema
{
    public static function make(
        Model $record,
        ?string $section = null,
        string $heading = 'Catatan Review & Revisi'
    ): Section {
        return Section::make($heading)
            ->icon('heroicon-m-chat-bubble-left-right')
            ->collapsible()
            ->compact()
            ->headerActions([
                self::getAddNoteAction($record, $section),
                self::getReplyNoteAction($record, $section),
            ])
            ->schema([
                ViewEntry::make('unified_review_notes')
                    ->hiddenLabel()
                    ->view('filament.components.unified-review-thread', function () use ($record, $section) {
                        $query = $record->morphMany(ReviewNote::class, 'notable')
                            ->whereNull('parent_id')
                            ->with(['user', 'replies.user'])
                            ->latest();

                        if ($section !== null) {
                            $query->where('section', $section);
                        }

                        return [
                            'notes' => $query->get(),
                        ];
                    })
                    ->columnSpanFull(),
            ])
            ->columnSpanFull();
    }

    public static function getAddNoteAction(Model $record, ?string $section = null): Action
    {
        return Action::make('addReviewNote' . ($section ? '_' . str($section)->slug() : ''))
            ->label('Tambah Catatan')
            ->icon('heroicon-m-plus-circle')
            ->color('primary')
            ->button()
            ->size('sm')
            ->modalHeading('Tambah Catatan Review')
            ->modalWidth('2xl')
            ->form([
                Select::make('type')
                    ->label('Tipe Catatan')
                    ->options(ReviewNoteType::getOptions())
                    ->default(ReviewNoteType::REVISION_REJECT->value)
                    ->required(),
                TextInput::make('section')
                    ->label('Bagian / Seksi')
                    ->default($section)
                    ->placeholder('Contoh: Latar Belakang, Anggaran, Jadwal')
                    ->visible($section === null),
                Textarea::make('note')
                    ->label('Isi Catatan')
                    ->rows(4)
                    ->placeholder('Tuliskan catatan arahan, koreksi, atau alasan penolakan...')
                    ->required(),
            ])
            ->action(function (array $data) use ($record, $section) {
                $targetSection = $section ?? ($data['section'] ?? null);

                app(ReviewNoteService::class)->createNote(
                    notable: $record,
                    note: $data['note'],
                    type: $data['type'],
                    section: $targetSection
                );

                Notification::make()
                    ->title('Catatan review berhasil ditambahkan')
                    ->success()
                    ->send();
            });
    }

    public static function getReplyNoteAction(Model $record, ?string $section = null): Action
    {
        return Action::make('replyReviewNote' . ($section ? '_' . str($section)->slug() : ''))
            ->label('Balas Catatan')
            ->icon('heroicon-m-arrow-uturn-left')
            ->color('success')
            ->button()
            ->size('sm')
            ->visible(function () use ($record, $section) {
                $query = $record->morphMany(ReviewNote::class, 'notable')
                    ->whereNull('parent_id')
                    ->where('status', ReviewNoteStatus::OPEN);

                if ($section !== null) {
                    $query->where('section', $section);
                }

                return $query->exists();
            })
            ->modalHeading('Balas Catatan Review')
            ->modalWidth('2xl')
            ->form(function () use ($record, $section) {
                $query = $record->morphMany(ReviewNote::class, 'notable')
                    ->whereNull('parent_id')
                    ->where('status', ReviewNoteStatus::OPEN);

                if ($section !== null) {
                    $query->where('section', $section);
                }

                $options = $query->get()->mapWithKeys(function ($note) {
                    $shortNote = str($note->note)->limit(60);
                    $author = $note->user->name ?? 'Reviewer';
                    $sec = $note->section ? " [{$note->section}]" : '';
                    return [$note->id => "{$author}{$sec}: \"{$shortNote}\""];
                })->toArray();

                return [
                    Select::make('parent_id')
                        ->label('Pilih Catatan yang Ingin Dibalas')
                        ->options($options)
                        ->required(),
                    Textarea::make('reply_note')
                        ->label('Isi Balasan / Konfirmasi')
                        ->rows(4)
                        ->placeholder('Tuliskan tanggapan, penjelasan, atau konfirmasi perbaikan...')
                        ->required(),
                ];
            })
            ->action(function (array $data) {
                $parentNote = ReviewNote::findOrFail($data['parent_id']);

                app(ReviewNoteService::class)->createReply(
                    parentNote: $parentNote,
                    replyNote: $data['reply_note']
                );

                Notification::make()
                    ->title('Balasan berhasil disimpan')
                    ->success()
                    ->send();
            });
    }
}

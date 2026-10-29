<?php

namespace App\Filament\Resources\ProgramKerjas\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Grouping\Group;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;
use App\Models\Outcome;
use App\Utils\Formater\ProgramKerjaPicPicker;

class IndikatorOutcomeRelationManager extends RelationManager
{
    protected static string $relationship = 'indikatorOutcome';

    protected static ?string $title = 'Indikator Outcome';

    protected static ?string $pluralModelLabel = 'Indikator Outcome';

    protected static ?string $pluralLabel = 'Indikator Outcome';

    protected static ?string $modelLabel = 'Indikator Outcome';

    public function isReadOnly(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return true;
        }

        $programKerja = $this->getOwnerRecord();
        if (!$programKerja) {
            return true;
        }

        $picActors = ProgramKerjaPicPicker::getPicAktor($programKerja);
        $isPic = $picActors->contains(function ($aktor) use ($user) {
            return $aktor->employee?->user_id == $user->id;
        });

        if (!$isPic) {
            return true;
        }

        $approval = $programKerja->approvalProjectReport;
        if (!$approval || !$approval->status_report) {
            return false;
        }

        if (in_array($approval->status_approved, \App\Enums\StatusApproval::showForEditable())) {
            return false;
        }

        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextArea::make('indikator_outcome')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull()
                    ->disabled(), // Disable editing of the plan text
                Textarea::make('aktual')
                    ->label('Aktual')
                    ->placeholder('Isi persentase atau angka realisasi (contoh: 100% atau 80)')
                    ->columnSpanFull()
                    ->rows(4),
                FileUpload::make('attachment')
                    ->label('Attachment')
                    ->directory('indikator-outcome-attachments')
                    ->disk('public')
                    ->maxSize(12 * 1024)
                    ->acceptedFileTypes(['application/pdf'])
                    ->validationMessages([
                        'max' => 'Ukuran file terlalu besar. Silakan unggah file yang lebih kecil dari 12MB.',
                        'mimetypes' => 'Hanya file PDF yang diperbolehkan.',
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('indikator_outcome')
            ->columns([
                TextColumn::make('indikator_outcome')
                    ->multiLineFormat()
                    ->label('Indikator Outcome')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('aktual')
                    ->label('Aktual')
                    ->placeholder('-')
                    ->multiLineFormat()
                    ->wrap(),
                TextColumn::make('attachment')
                    ->label('Attachment')
                    ->formatStateUsing(fn($state) => $state ? 'Lihat' : '-')
                    ->url(fn($record) => $record->attachment ? \Illuminate\Support\Facades\Storage::disk('public')->url($record->attachment) : null)
                    ->openUrlInNewTab()
                    ->color(fn($state) => $state ? 'primary' : 'gray')
                    ->icon(fn($state) => $state ? 'heroicon-o-document-arrow-down' : null),
                TextColumn::make('capaian_score')
                    ->label('% Capaian')
                    ->formatStateUsing(fn($state) => (int)$state . '%')
                    ->badge()
                    ->color(fn($state) => match ((int)$state) {
                        100 => 'success',
                        50 => 'warning',
                        default => 'gray',
                    })
                    ->alignCenter(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'indikator_outcome',
                    'aktual',
                ],
            ))
            ->defaultGroup('id_outcome')
            ->groups([
                Group::make('id_outcome')
                    ->label('Outcome')
                    ->collapsible()
                    ->getTitleFromRecordUsing(function ($record) {
                        $outcome = $record->outcome?->outcome ?? '-';
                        $short = \Illuminate\Support\Str::limit($outcome, 100);
                        if (strlen($outcome) > 100) {
                            return new \Illuminate\Support\HtmlString("<span title=\"" . e($outcome) . "\">" . e($short) . "</span>");
                        }
                        return $outcome;
                    }),
            ])
            ->recordActions([
                \Filament\Actions\EditAction::make()
                    ->visible(fn() => !$this->isReadOnly()),
            ]);
    }
}

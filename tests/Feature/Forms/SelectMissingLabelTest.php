<?php

use App\Models\ApprovalProposal;
use App\Models\ProgramKerja;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Tests\Fixtures\TableActionsComponent;

it('fills only null labels in native options, grouped options and search results', function () {
    $htmlLabel = new HtmlString('<strong>Project</strong>');
    $select = Select::make('project')
        ->container(Schema::make())
        ->searchable()
        ->options(fn () => collect([
            'Group' => [11 => null, 12 => 'Project 12'],
            13 => $htmlLabel,
            14 => '',
        ]))
        ->getSearchResultsUsing(fn (string $search) => collect([15 => null, 16 => $search]))
        ->disableOptionWhen(fn (string $value): bool => $value === '11');

    expect($select->getOptions())->toBe([
        'Group' => [11 => 'Nama belum diisi', 12 => 'Project 12'],
        13 => $htmlLabel,
        14 => '',
    ])->and($select->getOptionsForJs()[0]['options'][0])->toBe([
        'label' => 'Nama belum diisi',
        'value' => '11',
        'isDisabled' => true,
    ])->and($select->getSearchResultsForJs('Project 16'))->toBe([
        ['label' => 'Nama belum diisi', 'value' => '15', 'isDisabled' => false],
        ['label' => 'Project 16', 'value' => '16', 'isDisabled' => false],
    ]);
});

it('fills selected labels while preserving the distinction between a null label and a missing record', function () {
    $livewire = new TableActionsComponent;
    $livewire->selectedRecord = '11';
    $schema = Schema::make($livewire)->model(ApprovalProposal::class);
    $select = Select::make('selectedRecord')
        ->container($schema)
        ->relationship('programKerja', 'nama_program_kerja')
        ->getSelectedRecordUsing(fn () => new ProgramKerja(['nama_program_kerja' => null]));

    expect($select->getOptionLabel(withDefault: false))->toBe('Nama belum diisi');

    $missing = Select::make('selectedRecord')
        ->container($schema)
        ->relationship('programKerja', 'nama_program_kerja')
        ->getSelectedRecordUsing(fn () => null);

    expect($missing->getOptionLabel(withDefault: false))->toBeNull();

    $multiple = Select::make('projects')
        ->container($schema)
        ->multiple()
        ->getOptionLabelsUsing(fn () => collect([11 => null, 12 => 'Project 12']))
        ->getOptionLabelFromRecordUsing(fn (ProgramKerja $record) => $record->nama_program_kerja);

    expect($multiple->getOptionLabels(withDefaults: false))->toBe([
        11 => 'Nama belum diisi',
        12 => 'Project 12',
    ])->and($multiple->getOptionLabelsForJs()[0]['label'])->toBe('Nama belum diisi')
        ->and($multiple->getOptionLabelFromRecord(new ProgramKerja))->toBe('Nama belum diisi');
});

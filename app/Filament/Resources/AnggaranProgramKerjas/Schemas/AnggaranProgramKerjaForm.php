<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Schemas;

use App\Utils\Budget\DisplayBudgetWithJustifyContentHelper;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetCalculation;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Request;

class AnggaranProgramKerjaForm
{
    public static function configure(Schema $schema): Schema
    {
        $recordId = Request::query('record');

        return $schema
            ->components([
                Placeholder::make('draft_manager')
                    ->view('filament.components.draft-manager')
                    ->columnSpanFull()
                    ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                    ->hiddenLabel(),
                Section::make()->schema([

                    Select::make('id_program_kerja')
                        ->label('Project')
                        ->searchable()
                        ->options(function () use ($recordId) {
                            return ProgramKerja::pluck('nama_program_kerja', 'id');
                        })
                        ->default(function () use ($recordId) {
                            return $recordId ?? null;
                        })
                        ->disabled(fn(Get $get) => $get('id_program_kerja') !== null)
                        ->dehydrated(true)
                        ->required(),
                ])->columnSpanFull(),
                Repeater::make('tanggalPelaksanaanKegiatan')
                    ->live(onBlur: true)
                    ->hiddenLabel(true)
                    // ->label('🔵 Event Budget')
                    ->addActionLabel('🔵 Tambah Event')
                    ->itemLabel(function (array $state): string {
                        $namaEvent = '';
                        if (! empty($state['id_tanggal_pelaksanaan_kegiatan'])) {
                            $event = TanggalPelaksanaanKegiatan::find($state['id_tanggal_pelaksanaan_kegiatan']);
                            $namaEvent = $event?->nama_event_dengan_tanggal ?? '';
                        }

                        $total = BudgetCalculation::calculateEvent($state);

                        return "🔵 Total {$namaEvent} Budget : Rp " . number_format($total, 0, ',', '.');
                    })
                    ->reorderable(false)
                    ->collapsible()
                    ->schema([
                        Select::make('id_tanggal_pelaksanaan_kegiatan')
                            ->label('Nama event project')
                            ->options(function (Get $get) {
                                $idProgram = $get('../../id_program_kerja');

                                if (! $idProgram) {
                                    return [];
                                }

                                return TanggalPelaksanaanKegiatan::where('id_program_kerja', $idProgram)
                                    ->get()
                                    ->pluck('nama_event_dengan_tanggal', 'id')
                                    ->toArray();
                            })
                            ->required()
                            ->live(onBlur: true),
                        \App\Filament\Components\Schema\ProjectBudgetCategoryFields::make(),
                        TextEntry::make('total_event')
                            ->hiddenLabel()
                            ->color('info')
                            ->state(function (Get $get) {

                                $eventId = $get('id_tanggal_pelaksanaan_kegiatan');

                                // Ambil nama event
                                $namaEvent = '';
                                if ($eventId) {
                                    $event = TanggalPelaksanaanKegiatan::find($eventId);
                                    $namaEvent = $event?->nama_event_dengan_tanggal ?? '';
                                }

                                // Hitung total event
                                $total = BudgetCalculation::calculateEvent($get());

                                $display = "Total budget {$namaEvent} : Rp " . number_format($total, 0, ',', '.');

                                return DisplayBudgetWithJustifyContentHelper::render($display, 'end');
                            }),

                    ])
                    ->cloneable()
                    ->columnSpanFull(),
                Section::make('Total project budget')
                    ->schema([
                        TextEntry::make('grand_total_display')
                            ->hiddenLabel()
                            ->formatStateUsing(fn ($state) => \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($state))
                            ->state(function (Get $get) {
                                return BudgetCalculation::calculateGrandTotal(
                                    $get('tanggalPelaksanaanKegiatan') ?? []
                                );
                            }),
                    ])->columnSpanFull(),
            ]);
    }
}

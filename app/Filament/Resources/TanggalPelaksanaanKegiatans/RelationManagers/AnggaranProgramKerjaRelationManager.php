<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use App\Enums\StatusApproval;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Forms\Components\Repeater\TableColumn;
use App\Enums\StatusApprovalProposal;


class AnggaranProgramKerjaRelationManager extends RelationManager
{
    protected static string $relationship = 'anggaranProgramKerja';

    protected static ?string $pluralModelLabel = 'Event Budget';

    protected static ?string $pluralLabel = 'Event Budget';

    protected static ?string $title = 'Event Budget';

    protected static ?string $label = 'Event Budget';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()->hasRole(['SUPER_ADMIN', 'KEUANGAN']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('id_program_kerja')
                    ->required()
                    ->numeric(),
                TextInput::make('id_item_anggaran')
                    ->required()
                    ->numeric(),
                Textarea::make('keterangan')
                    ->columnSpanFull(),
                TextInput::make('q1_kuantitas')
                    ->numeric(),
                TextInput::make('q2_frekuensi')
                    ->numeric(),
                TextInput::make('q3_volume')
                    ->numeric(),
                TextInput::make('harga_satuan')
                    ->numeric(),
                TextInput::make('id_satuan_kuantitas')
                    ->numeric(),
                TextInput::make('id_satuan_frekuensi')
                    ->numeric(),
                TextInput::make('id_satuan_volume')
                    ->numeric(),
                TextInput::make('id_sumber_dana')
                    ->numeric(),
                TextInput::make('input_phase')
                    ->required()
                    ->default('Desain'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('itemAnggaran.nama_item_anggaran')
            ->modifyQueryUsing(function ($query) {
                $query->with([
                    'itemAnggaran.kategoriItemAnggaran',
                    'catatanAnggaran.balasanCatatanAnggaran',
                    'sumberDana',
                    'satuanKuantitas',
                    'satuanFrekuensi',
                    'satuanVolume'
                ]);
            })
            ->groups([
                Group::make('itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->collapsible()
                    ->label('Kategori budget item'),
            ])
            ->defaultGroup('itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
            ->columns([
                TextColumn::make('itemAnggaran.nama_item_anggaran')
                    ->label('Item Anggaran')
                    ->searchable()
                    ->sortable()
                    ->description(fn(Model $record): string => $record->keterangan ?? ''),
                TextColumn::make('q1_kuantitas')
                    ->label('Kuantitas (Q1)')
                    ->formatStateUsing(fn(Model $record) => "{$record->q1_kuantitas} {$record->satuanKuantitas?->satuan_kuantitas}"),

                TextColumn::make('q2_frekuensi')
                    ->label('Frekuensi (Q2)')
                    ->formatStateUsing(fn(Model $record) => "{$record->q2_frekuensi} {$record->satuanFrekuensi?->satuan_frekuensi}"),

                TextColumn::make('q3_volume')
                    ->label('Volume (Q3)')
                    ->formatStateUsing(fn(Model $record) => "{$record->q3_volume} {$record->satuanVolume?->satuan_volume}"),
                TextColumn::make('harga_satuan')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
                TextColumn::make('sumberDana.sumber_dana')
                    ->badge()
                    ->sortable(),
                TextColumn::make('total_budget_line')
                    ->label('Total Budget')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->alignRight()
                    ->summarize(
                        Summarizer::make()
                            ->label('Total Keseluruhan')
                            ->money('IDR', locale: 'id')
                            ->using(function (Builder $query) {
                                return $query->sum(
                                    DB::raw('COALESCE(q1_kuantitas,1) * COALESCE(q2_frekuensi,1) * COALESCE(q3_volume,1) * COALESCE(harga_satuan,0)')
                                );
                            })
                    ),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
                Action::make('Approve')
                    ->visible(function () {
                        return auth()->user()->hasRole(['KEUANGAN'])
                            && $this->getOwnerRecord()->approvalProposal()->exists();
                    })
                    ->button()
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Approve event budget')
                    ->action(function () {
                        $this->getOwnerRecord()->approvalProposal()->update([
                            'status_approved' => StatusApprovalProposal::DIAPPROVE,
                            'stamp_waktu_approved' => now(),
                            'status_under_review' => StatusApprovalProposal::DIAPPROVE
                        ]);

                        Notification::make()
                            ->title('Event budget berhasil diapprove')
                            ->success()
                            ->send();
                        return $this->redirect('admin/approved-event');
                    })
                    ->closeModalByClickingAway(false)
                    ->successRedirectUrl(url('admin/approval-event')),
                Action::make('Reject')
                    ->visible(function () {
                        return auth()->user()->hasRole(['KEUANGAN'])
                            && $this->getOwnerRecord()->approvalProposal()->exists();
                    })
                    ->button()
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject event budget')
                    ->action(function () {
                        $this->getOwnerRecord()->approvalProposal()->update([
                            'status_approved' => StatusApprovalProposal::DIREJECT,
                            'stamp_waktu_under_review' => null,
                            'status_under_review' => StatusApprovalProposal::DIREJECT
                        ]);

                        Notification::make()
                            ->title('Event budget berhasil direject')
                            ->success()
                            ->send();
                    })
                    ->closeModalByClickingAway(false)
                    ->successRedirectUrl(url('admin/approval-proposals')),
            ])
            ->recordActions([
                Action::make('add_notes')
                    ->visible(function () {
                        return auth()->user()->hasRole(['KEUANGAN'])
                            && $this->getOwnerRecord()->approvalProposal()->exists();;
                    })
                    ->hiddenLabel()
                    ->fillForm(fn(Model $record): array => [
                        'catatanAnggaran' => $record->catatanAnggaran->map(fn($item) => [
                            'catatan' => $item->catatan,
                            'balasanCatatanAnggaran' => $item->balasanCatatanAnggaran->map(fn($balasan) => [
                                'catatan' => $balasan->catatan,
                            ])
                        ])->toArray(),
                    ])
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->badge(function (Model $record) {
                        return $record->catatanAnggaran->sum(function ($catatan) {
                            return $catatan->balasanCatatanAnggaran()->where('status', 1)->count();
                        });
                    })
                    ->requiresConfirmation()
                    ->modalWidth('3xl')
                    ->schema([
                        Repeater::make('catatanAnggaran')
                            ->reorderable(false)
                            ->hiddenLabel()
                            ->collapsible()
                            ->cloneable()
                            ->addActionLabel('Tambah Catatan')
                            ->live(true)
                            ->itemLabel(function (array $state): string {
                                $catatan = 'Catatan budget';
                                if (! empty($state['catatan'])) {
                                    $catatan = $state['catatan'];
                                }

                                return $catatan;
                            })
                            ->schema([
                                Textarea::make('catatan')
                                    ->label('Catatan budget')
                                    ->rows(3)
                                    ->required(),
                                RepeatableEntry::make('balasanCatatanAnggaran')
                                    ->label('Balasan')
                                    ->table([
                                        TableColumn::make('Catatan'),
                                        TableColumn::make('Dibuat oleh'),
                                        TableColumn::make('Created_at')

                                    ])
                                    ->schema([
                                        TextEntry::make('catatan'),
                                        TextEntry::make('employee.nama'),
                                        TextEntry::make('created_at')
                                    ])
                            ]),
                    ])
                    ->modalHeading('Catatan budget')
                    ->action(function (array $data, Model $record): void {
                        if (! empty($data['catatanAnggaran'])) {
                            $record->catatanAnggaran()->delete();

                            $record->catatanAnggaran()->createMany($data['catatanAnggaran']);
                        } else {
                            $record->catatanAnggaran()->delete();
                        }

                        Notification::make()
                            ->title('Catatan berhasil diperbarui')
                            ->success()
                            ->send();
                    })
                    ->closeModalByClickingAway(false),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

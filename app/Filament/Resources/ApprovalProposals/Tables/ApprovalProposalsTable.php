<?php

namespace App\Filament\Resources\ApprovalProposals\Tables;

use App\Models\ApprovalProposal;
use App\Utils\QueryUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ApprovalProposalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(ApprovalProposal::query(), 'programKerja')
            )
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Program Kerja')
                    ->searchable()
                    ->sortable(),
                CheckboxColumn::make('status_proposal')
                    ->label('Status Proposal')
                    ->sortable()->afterStateUpdated(function ($record, $state) {

                        if (! $state) {
                            $record->status_under_review = false;
                            $record->stamp_waktu_under_review = null;

                            $record->status_approved = false;
                            $record->stamp_waktu_approved = null;

                            $record->save();
                        }
                    }),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->label('Waktu Proposal Disetujui')
                    ->sortable(),
                CheckboxColumn::make('status_under_review')
                    ->label('Status Under Review')
                    ->sortable()
                    ->disabled(fn ($record) => ! $record->status_proposal)
                    ->afterStateUpdated(function ($record, $state) {
                        $record->stamp_waktu_under_review = $state ? now() : null;
                        $record->save();
                    }),
                TextColumn::make('stamp_waktu_under_review')
                    ->label('Waktu Under Review')
                    ->dateTime()
                    ->sortable(),
                CheckboxColumn::make('status_approved')
                    ->label('Status Approved')
                    ->sortable()
                    ->disabled(fn ($record) => ! $record->status_under_review)
                    ->beforeStateUpdated(function ($record, $state) {
                        if (! $record->status_under_review) {

                            Notification::make()
                                ->title('Tidak bisa Approved')
                                ->body('Status Under Review harus aktif terlebih dahulu!')
                                ->danger()
                                ->send();

                            return false;
                        }
                    })
                    ->afterStateUpdated(function ($record, $state) {
                        $record->stamp_waktu_approved = $state ? now() : null;
                        $record->save();
                    }),
                TextColumn::make('stamp_waktu_approved')
                    ->label('Waktu Approved')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),

            ])
            ->filters([
                SelectFilter::make('program_kerja_id')
                    ->label('Program Kerja')
                    ->relationship('programKerja', 'nama_program_kerja')
                    ->searchable()
                    ->preload(),

            ])
            ->recordUrl(fn ($record) => route('filament.admin.resources.program-kerjas.view', $record->id_program_kerja))
            ->recordActions([
                // ViewAction::make(),
                // EditAction::make(),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ]);
    }
}

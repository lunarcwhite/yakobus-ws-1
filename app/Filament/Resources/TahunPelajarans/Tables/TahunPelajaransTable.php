<?php

namespace App\Filament\Resources\TahunPelajarans\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TahunPelajaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('tahun_pelajaran', 'desc')
            ->columns([
                TextColumn::make('tahun_pelajaran')
                    ->label('Tahun Pelajaran')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                IconColumn::make('is_active')
                    ->label('Status Aktif')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->sortable(),

                TextColumn::make('status_badge')
                    ->label('Keterangan')
                    ->badge()
                    ->state(fn ($record) => $record->is_active ? 'Tahun Ajaran Aktif' : 'Non-Aktif')
                    ->color(fn ($record) => $record->is_active ? 'success' : 'gray'),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tahun_pelajaran'],
            ))
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Tahun')
                    ->placeholder('Semua Tahun')
                    ->trueLabel('Hanya Tahun Aktif')
                    ->falseLabel('Tahun Non-Aktif'),
            ])
            ->recordActions([
                Action::make('set_active')
                    ->label('Jadikan Aktif')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Jadikan Tahun Ajaran Aktif')
                    ->modalDescription(fn ($record) => "Apakah Anda yakin ingin mengaktifkan tahun pelajaran {$record->tahun_pelajaran}? Tahun ajaran aktif lainnya akan otomatis dinonaktifkan.")
                    ->hidden(fn ($record) => (bool) $record->is_active)
                    ->action(function ($record) {
                        $record->update(['is_active' => true]);
                        Notification::make()
                            ->title('Tahun Pelajaran Diaktifkan')
                            ->body("Tahun pelajaran {$record->tahun_pelajaran} berhasil dijadikan tahun ajaran aktif.")
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, $record) {
                        if ($record->is_active) {
                            Notification::make()
                                ->title('Tidak Dapat Menghapus')
                                ->body('Tahun pelajaran yang sedang aktif tidak dapat dihapus. Aktifkan tahun pelajaran lain terlebih dahulu.')
                                ->danger()
                                ->send();
                            $action->cancel();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

<?php

namespace App\Filament\Resources\Organizations\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;

class OrganizationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_organization')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('nama_organization_full')
                    ->label('Full name'),
                TextColumn::make('kategori')
                    ->formatStateUsing(fn($state) => $state->label()),
                TextColumn::make('anggaran_awal')
                    ->label('Budget Awal')
                    ->money('IDR', locale: 'id')
                    ->toggleable(),
                TextColumn::make('anggaran_organization')
                    ->label('Budget')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('jumlah_siswa'),
                TextColumn::make('anggaran_per_siswa')
                    ->label('Budget per siswa')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('anggaran_event_peserta_didik')
                    ->label('Budget Event Peserta Didik')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                CheckboxColumn::make('is_active')
                    ->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN'))
                    ->label('Active'),
                TextColumn::make('tanggal_kunci_design_phase')
                    ->label('Kunci Design Phase')
                    ->date()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_organization', 'nama_organization_full'],
                optionalColumns: [
                    'nama_organization_full',
                    'jumlah_siswa',
                    'anggaran_per_siswa',
                    'anggaran_event_peserta_didik',
                    'tanggal_kunci_design_phase',
                ],
            ))
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make()
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('setTanggalKunci')
                        ->label('Set Tanggal Kunci Design Phase')
                        ->icon('heroicon-o-calendar')
                        ->schema([
                            DatePicker::make('tanggal_kunci_design_phase')
                                ->label('Tanggal Kunci Design Phase')
                                ->required(),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data): void {
                            $tanggal = $data['tanggal_kunci_design_phase'];
                            foreach ($records as $record) {
                                $record->update([
                                    'tanggal_kunci_design_phase' => $tanggal,
                                ]);
                            }

                            Notification::make()
                                ->success()
                                ->title('Tanggal Kunci Design Phase berhasil diupdate!')
                                ->send();
                        }),
                    DeleteBulkAction::make()->after(function () {}),
                ])->visible(fn() => auth()->user()->hasRole('SUPER_ADMIN')),
            ]);
    }
}

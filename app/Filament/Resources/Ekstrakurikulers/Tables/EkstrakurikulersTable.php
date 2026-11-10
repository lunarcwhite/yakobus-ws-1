<?php

namespace App\Filament\Resources\Ekstrakurikulers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\TextInput;
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Filters\SelectFilter;

class EkstrakurikulersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'organization',
                'programKerja.anggaranProgramKerja',
            ]))
            ->columns([
                TextColumn::make('nama_ekskul')
                    ->label('Nama Ekskul')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->searchable(query: function ($query, string $search) {
                        $query->where('ekstrakurikulers.kategori', 'like', "%{$search}%");
                    })
                    ->placeholder('-'),

                TextColumn::make('tempat_pelaksanaan')
                    ->label('Tempat')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('kuota')
                    ->label('Kuota')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('minimal_kuota')
                    ->label('Min. Kuota')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('fee_pertemuan')
                    ->label('Fee / Pertemuan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                TextColumn::make('fee_alternate')->label('Fee Alternate')->money('IDR', locale: 'id')->sortable(),

                IconColumn::make('is_wajib')
                    ->label('Wajib')
                    ->boolean(),

                IconColumn::make('is_pilihan_1')
                    ->label('Pilihan 1')
                    ->boolean(),

                IconColumn::make('is_pilihan_2')
                    ->label('Pilihan 2')
                    ->boolean(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('programKerja.anggaran')
                    ->label('Anggaran Project')
                    ->getStateUsing(function ($record) {
                        if ($record->programKerja) {
                            return \App\Utils\Budget\DisplayBudgetProjectHelper::make($record->programKerja);
                        }
                        return '-';
                    })
                    ->placeholder('-'),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_ekskul', 'tempat_pelaksanaan', 'programKerja.nama_program_kerja'],
                optionalColumns: [
                    'tempat_pelaksanaan',
                    'minimal_kuota',
                    'is_pilihan_1',
                    'is_pilihan_2',
                    'programKerja.anggaran',
                ],
            ))
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),

                TernaryFilter::make('is_wajib')
                    ->label('Wajib')
                    ->trueLabel('Wajib')
                    ->falseLabel('Tidak Wajib'),

                TernaryFilter::make('is_pilihan_1')
                    ->label('Pilihan 1'),

                TernaryFilter::make('is_pilihan_2')
                    ->label('Pilihan 2'),

                OrganizationSelectFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('update_fee')
                        ->label('Update Fee')
                        ->icon('heroicon-o-currency-dollar')
                        ->schema([
                            TextInput::make('fee_pertemuan')
                                ->label('Fee per Pertemuan')
                                ->moneyInput()
                                ->required(),
                        ])
                        ->action(fn(\Illuminate\Database\Eloquent\Collection $records, array $data) => $records->each(fn($record) => $record->update(['fee_pertemuan' => $data['fee_pertemuan']])))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->groups([
                Group::make('organization.nama_organization')
                    ->label('Unit')
                    ->collapsible(),
            ])
            ->defaultGroup('organization.nama_organization')
            ->defaultSort('nama_ekskul');
    }
}

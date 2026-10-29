<?php

namespace App\Filament\Resources\Siswas\Tables;

use App\Models\Organization;
use App\Utils\Database\QueryUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Table;
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class SiswasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => QueryUtils::applyAccessControl($query)->with([
                'organization',
                'kelas',
                'branchKelas.employee',
                'tahunPelajaran',
            ]))
            ->columns([
                TextColumn::make('nama_lengkap')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nis')
                    ->label('NIS')
                    ->searchable(),
                TextColumn::make('jenis_kelamin')
                    ->label('JK'),
                TextColumn::make('nama_rombongan_belajar')
                    ->label('Kelas'),
                TextColumn::make('organization.nama_organization')
                    ->label('Unit')
                    ->sortable(),
                TextColumn::make('kelas.nama_kelas')
                    ->label('Tingkat')
                    ->sortable(),
                TextColumn::make('branchKelas.employee.nama')
                    ->label('Wali Kelas'),
                TextColumn::make('tahunPelajaran.tahun_pelajaran')
                    ->label('Tahun Pelajaran'),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['nama_lengkap', 'nama_rombongan_belajar', 'organization.nama_organization', 'kelas.nama_kelas', 'branchKelas.employee.nama'],
                optionalColumns: ['jenis_kelamin', 'branchKelas.employee.nama'],
            ))
            ->filters([
                OrganizationSelectFilter::make()
                    ->pendidikanOnly(),
                SelectFilter::make('id_kelas')
                    ->label('Tingkat')
                    ->relationship('kelas', 'nama_kelas'),
                SelectFilter::make('id_tahun_pelajaran')
                    ->label('Tahun Pelajaran')
                    ->options(fn () => \App\Models\TahunPelajaran::withoutGlobalScopes()->orderBy('id', 'desc')->pluck('tahun_pelajaran', 'id'))
                    ->query(function ($query, array $data) {
                        if (!empty($data['value'])) {
                            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                                  ->where('siswas.id_tahun_pelajaran', $data['value']);
                        }
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

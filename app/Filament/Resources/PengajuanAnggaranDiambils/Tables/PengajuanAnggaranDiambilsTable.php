<?php

namespace App\Filament\Resources\PengajuanAnggaranDiambils\Tables;

use App\Models\PengajuanAnggaranDiambil;
use App\Utils\Database\QueryUtils;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PengajuanAnggaranDiambilsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(
                    PengajuanAnggaranDiambil::query()->with([
                        'pengajuanPencairanAnggaran.programKerja.organization',
                    ]),
                    'pengajuanPencairanAnggaran.programKerja'
                )
            )
            ->columns([
                TextColumn::make('pengajuanPencairanAnggaran.programKerja.organization.nama_organization')
                    ->searchable()
                    ->label('Unit')
                    ->sortable(),
                TextColumn::make('pengajuanPencairanAnggaran.programKerja.kode_program_kerja')
                    ->searchable()
                    ->label('Kode Program')
                    ->sortable(),
                TextColumn::make('pengajuanPencairanAnggaran.programKerja.nama_program_kerja')
                    ->searchable()
                    ->label('Nama Program')
                    ->sortable(),
                TextColumn::make('tanggal_diambil')
                    ->label('Tanggal Diambil')
                    ->dateTime('d M Y')
                    ->placeholder('Atur Tanggal Diambil')
                    ->icon(fn($state) => $state ? 'heroicon-m-calendar' : 'heroicon-m-plus-circle') // Calendar if exists, Plus if null
                    ->iconColor(fn($state) => $state ? 'primary' : 'gray')
                    ->color(fn($state) => $state ? 'primary' : 'gray')->sortable(),
                // ->action(
                //     Action::make('updateDate')
                //         ->label('Atur Tanggal Diambil')
                //         ->form([
                //             DatePicker::make('tanggal_diambil')
                //                 ->hiddenLabel()
                //                 ->required(),
                //         ])
                //         ->action(function ($record, array $data) {

                //             $record->update($data);

                //         })
                //         ->modalWidth('sm')
                // ),
                TextColumn::make('nama_yang_mengambil')
                    ->sortable()
                    ->label('Nama Yang Mengambil')
                    ->searchable(),
                TextColumn::make('no_kwitansi')
                    ->label('Nomor Kwitansi')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('pengajuanPencairanAnggaran.total_pencairan')
                    ->label('Budget')
                    ->money('IDR')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('keterangan')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()->modalHeading('Atur Pengajuan Anggaran Diambil'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

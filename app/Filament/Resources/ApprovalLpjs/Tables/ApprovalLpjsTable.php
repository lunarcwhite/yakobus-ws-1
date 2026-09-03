<?php

namespace App\Filament\Resources\ApprovalLpjs\Tables;

use App\Models\ApprovalLpj;
use App\Utils\Database\QueryUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ApprovalLpjsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(
                    ApprovalLpj::query()->with([
                        'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja',
                        'tanggalFrekuensi.realisasiAnggaran',
                    ]),
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja'
                )
            )
            ->columns([
                TextColumn::make('tanggalFrekuensi.tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalFrekuensi.tanggal_mulai')
                    ->label('Bulan Pelaporan')
                    ->formatStateUsing(function ($state) {
                        if (!$state) return '-';
                        $months = [
                            1 => 'Januari',
                            2 => 'Februari',
                            3 => 'Maret',
                            4 => 'April',
                            5 => 'Mei',
                            6 => 'Juni',
                            7 => 'Juli',
                            8 => 'Agustus',
                            9 => 'September',
                            10 => 'Oktober',
                            11 => 'November',
                            12 => 'Desember'
                        ];
                        $monthNum = (int) date('n', strtotime($state));
                        return $months[$monthNum] ?? $state;
                    })
                    ->searchable()
                    ->sortable(),
                CheckboxColumn::make('status_lpj')
                    ->label('Status LPJ')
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
                    ->label('Waktu Proposal Disetujui')
                    ->dateTime()
                    ->sortable(),
                CheckboxColumn::make('status_under_review')
                    ->label('Status Under Review')
                    ->sortable()
                    ->disabled(fn($record) => ! $record->status_lpj)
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
                    ->disabled(fn($record) => ! $record->status_under_review)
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
                // SelectFilter::make('program_kerja_id')
                //     ->label('Program Kerja')
                //     ->relationship('programKerja', 'nama_program_kerja')
                //     ->searchable()
                //     ->preload(),

            ])
            ->recordUrl(fn($record) => route('filament.admin.resources.realisasi-anggarans.view', $record->tanggalFrekuensi->realisasiAnggaran->first()?->id))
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

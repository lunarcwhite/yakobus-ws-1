<?php

namespace App\Filament\Resources\CashIns\Tables;

use App\Enums\JenisPengembalian;
use App\Utils\Database\QueryUtils;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;

class CashInsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(
                    \App\Models\CashIn::query(),
                    'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'
                )->with(['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization', 'buktiPenerimaan', 'transferCashIn'])
            )
            ->columns([
                TextColumn::make('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->description(fn($record) => $record->tanggalFrekuensiPelaksanaanProject->tanggalPelaksanaanKegiatan->programKerja->nama_program_kerja)
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextInputColumn::make('tanggal_pengembalian')
                    ->label('Tanggal Pengembalian')
                    ->dateInput()
                    ->sortable(),
                // ->updateStateUsing(fn ($record, $state) => $record->update(['tanggal_pengembalian' => blank($state) ? null : $state])),
                TextColumn::make('jumlah_yang_dikembalikan')
                    ->label('Jumlah Yang Dikembalikan')
                    ->alignEnd()
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                SelectColumn::make('jenis_pengembalian')
                    ->label('Jenis Pengembalian')
                    ->options(JenisPengembalian::class)
                    ->sortable(),
                TextColumn::make('buktiPenerimaan.no_bukti')
                    ->label('No. Bukti')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Diperbarui Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.nama_kegiatan'],
                optionalColumns: [],
            ))
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                \Filament\Actions\Action::make('lihat_bukti')
                    ->label('Lihat Bukti Transfer')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->visible(fn($record) => $record->transferCashIn?->bukti_transfer)
                    ->modalHeading('Bukti Transfer')
                    ->modalContent(function ($record): \Illuminate\Contracts\View\View {
                        $file = $record->transferCashIn->bukti_transfer;
                        $url = $file ? \Illuminate\Support\Facades\Storage::url($file) : null;
                        return view('filament.components.attachment-preview', [
                            'url' => $url,
                            'title' => 'Bukti Transfer Cash In',
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Tutup'))
                    ->modalFooterActions([
                        \Filament\Actions\Action::make('download_bukti')
                            ->label('Download')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->color('primary')
                            ->action(function ($record) {
                                $path = storage_path('app/public/' . $record->transferCashIn->bukti_transfer);

                                if (!file_exists($path)) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('File tidak ditemukan')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                return response()->download($path);
                            }),
                    ]),
                \Filament\Actions\Action::make('cetak')
                    ->label('Cetak Receipt')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn($record) => route('cetak.cash-in', $record))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('link_bukti_penerimaan')
                        ->label('Hubungkan ke Bukti Penerimaan')
                        ->icon('heroicon-o-link')
                        ->form([
                            \Filament\Forms\Components\Select::make('id_bukti_penerimaan')
                                ->label('Nomor Bukti')
                                ->relationship('buktiPenerimaan', 'no_bukti')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->createOptionForm([
                                    \Filament\Forms\Components\TextInput::make('no_bukti')
                                        ->label('Nomor Bukti')
                                        ->placeholder('Otomatis dibuat jika dikosongkan')
                                        ->maxLength(255),
                                    \Filament\Forms\Components\DatePicker::make('tanggal')
                                        ->label('Tanggal Bukti')
                                        ->native(false)
                                        ->displayFormat('d M Y')
                                        ->default(now())
                                        ->required(),
                                    \Filament\Forms\Components\TextInput::make('keterangan')
                                        ->label('Keterangan')
                                        ->placeholder('Keterangan bukti penerimaan')
                                ]),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data) {
                            $records->each(function ($record) use ($data) {
                                $record->update([
                                    'id_bukti_penerimaan' => $data['id_bukti_penerimaan'],
                                ]);
                            });

                            \Filament\Notifications\Notification::make()
                                ->title('Berhasil!')
                                ->body('Data pengembalian berhasil dihubungkan ke Bukti Penerimaan secara massal.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}

<?php

namespace App\Filament\Resources\Defisits\Tables;

use App\Enums\JenisPengembalian;
use App\Utils\Database\QueryUtils;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;

class DefisitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(
                    \App\Models\Defisit::query(),
                    'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'
                )->with(['tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization', 'buktiPengeluaran', 'transferDefisit'])
            )
            ->columns([
                TextColumn::make('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->description(fn($record) => $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja)
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextInputColumn::make('tanggal_pembayaran')
                    ->label('Tanggal Pembayaran')
                    ->dateInput()
                    ->sortable(),
                TextColumn::make('jumlah_defisit')
                    ->label('Jumlah Defisit')
                    ->alignEnd()
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                SelectColumn::make('jenis_pembayaran')
                    ->label('Jenis Pembayaran')
                    ->options(JenisPengembalian::class)
                    ->sortable(),
                TextColumn::make('buktiPengeluaran.no_bukti')
                    ->label('No. Bukti Pengeluaran')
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
                Action::make('lihat_bukti')
                    ->label('Lihat Bukti Transfer')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->visible(fn($record) => $record->transferDefisit?->bukti_transfer)
                    ->modalHeading('Bukti Transfer')
                    ->modalContent(function ($record): View {
                        $file = $record->transferDefisit->bukti_transfer;
                        $url = $file ? Storage::url($file) : null;
                        return view('filament.components.attachment-preview', [
                            'url' => $url,
                            'title' => 'Bukti Transfer Defisit',
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Tutup'))
                    ->modalFooterActions([
                        Action::make('download_bukti')
                            ->label('Download')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->color('primary')
                            ->action(function ($record) {
                                $path = storage_path('app/public/' . $record->transferDefisit->bukti_transfer);

                                if (!file_exists($path)) {
                                    Notification::make()
                                        ->title('File tidak ditemukan')
                                        ->danger()
                                        ->send();

                                    return;
                                }

                                return response()->download($path);
                            }),
                    ]),
                Action::make('cetak')
                    ->label('Cetak Kwitansi')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn($record) => route('cetak.defisit', $record))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('link_bukti_pengeluaran')
                        ->label('Hubungkan ke Bukti Pengeluaran')
                        ->icon('heroicon-o-link')
                        ->form([
                            Select::make('id_bukti_pengeluaran')
                                ->label('Nomor Bukti')
                                ->relationship('buktiPengeluaran', 'no_bukti')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->createOptionForm([
                                    TextInput::make('no_bukti')
                                        ->label('Nomor Bukti')
                                        ->placeholder('Otomatis dibuat jika dikosongkan')
                                        ->maxLength(255),
                                    DatePicker::make('tanggal')
                                        ->label('Tanggal Bukti')
                                        ->native(false)
                                        ->displayFormat('d M Y')
                                        ->default(now())
                                        ->required(),
                                    TextInput::make('keterangan')
                                        ->label('Keterangan')
                                        ->placeholder('Keterangan bukti pengeluaran')
                                ]),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data) {
                            $records->each(function ($record) use ($data) {
                                $record->update([
                                    'id_bukti_pengeluaran' => $data['id_bukti_pengeluaran'],
                                ]);
                            });

                            Notification::make()
                                ->title('Berhasil!')
                                ->body('Data defisit berhasil dihubungkan ke Bukti Pengeluaran secara massal.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}

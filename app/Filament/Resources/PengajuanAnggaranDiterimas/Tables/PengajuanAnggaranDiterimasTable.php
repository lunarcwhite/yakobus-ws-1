<?php

namespace App\Filament\Resources\PengajuanAnggaranDiterimas\Tables;

use App\Models\PengajuanAnggaranDiambil;
use App\Models\PengajuanAnggaranDiterima;
use App\Utils\Formater\FormatTerbilang;
use App\Utils\Database\QueryUtils;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class PengajuanAnggaranDiterimasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(
                QueryUtils::applyAccessControl(
                    PengajuanAnggaranDiterima::query()->with([
                        'pengajuanPencairanAnggaran',
                    ]),
                    'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja'
                )
            )
            ->columns([
                TextColumn::make('pengajuanPencairanAnggaran.keterangan_kebutuhan_anggaran')
                    ->searchable()
                    ->label('Keterangan Kebutuhan Budget')
                    ->sortable(),
                TextColumn::make('pengajuanPencairanAnggaran.tanggal_dibutuhkan')
                    ->searchable()
                    ->label('Tanggal Dibutuhkan')
                    ->sortable(),
                TextColumn::make('pengajuanPencairanAnggaran.jenis_pencairan_anggaran')
                    ->searchable()
                    ->label('Jenis Pembayaran'),
                TextColumn::make('pengajuanPencairanAnggaran.tanggal_dibutuhkan')
                    ->searchable()
                    ->label('Bulan Pengajuan')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state ? Carbon::parse($state)->translatedFormat('F') : '-'),
                TextColumn::make('tanggal_cek')
                    ->label('Tanggal Cek')
                    ->dateTime('d M Y')
                    ->placeholder('Atur Tanggal Cek')
                    ->icon(fn ($state) => $state ? 'heroicon-m-calendar' : 'heroicon-m-plus-circle') // Calendar if exists, Plus if null
                    ->iconColor(fn ($state) => $state ? 'primary' : 'gray')
                    ->color(fn ($state) => $state ? 'primary' : 'gray')->sortable(),
                // ->action(
                //     Action::make('updateDate')
                //         ->label('Atur Tanggal Cek')
                //         ->form([
                //             DatePicker::make('tanggal_cek')
                //                 ->hiddenLabel()
                //                 ->required(),
                //         ])
                //         ->action(function ($record, array $data) {

                //             PengajuanAnggaranDiambil::firstOrCreate(
                //                 ['id_pengajuan_pencairan_anggaran' => $record->id_pengajuan_pencairan_anggaran],
                //             );

                //             $record->update($data);

                //         })
                //         ->modalWidth('sm')
                // ),
                TextColumn::make('no_cek')
                    ->label('Nomor Cek')
                    ->searchable(),
                TextColumn::make('no_kwitansi')
                    ->label('Nomor Kwitansi')
                    ->searchable(),
                TextColumn::make('nilai_cek_sum')
                    ->label('Nilai Cek')
                    ->money('IDR')
                    ->sortable()
                    ->searchable(query: function ($query, string $search) {
                        $query->where('no_cek', 'like', "%{$search}%");
                    })
                    ->state(function (Model $record) {

                        if (empty($record->no_cek)) {
                            return 0;
                        }

                        return 0; // Column removed
                    }),

                TextColumn::make('Bank')
                    ->searchable()
                    ->default('BCA'),
                IconColumn::make('print')->boolean(),
                TextColumn::make('total_anggaran_proker') // Nama virtual
                    ->label('Budget')
                    ->money('IDR')
                    ->state(0),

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

                EditAction::make()
                    ->modalHeading('Atur Penerimaan')
                    ->after(function (PengajuanAnggaranDiterima $record) {

                        PengajuanAnggaranDiambil::firstOrCreate(
                            ['id_pengajuan_pencairan_anggaran' => $record->id_pengajuan_pencairan_anggaran],
                        );

                    }),
                Action::make('cetak_kwitansi')
                    ->label('Cetak Kwitansi')
                    ->icon('heroicon-o-document-currency-dollar')
                    ->color('success')
                    ->modalHeading('Preview Kwitansi')
                    ->modalWidth('5xl')
                    ->hidden(fn ($record) => ! $record->print)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(function ($record) {
                        $record->load([
                            'pengajuanPencairanAnggaran.pengajuanAnggaranDiambil',
                            'pengajuanPencairanAnggaran.programKerja',
                        ]);

                        $amount = $record->pengajuanPencairanAnggaran?->total_pencairan ?? 0;
                        $amountText = strtoupper(FormatTerbilang::make($amount)).' RUPIAH';

                        $descPart1 = $record->pengajuanPencairanAnggaran?->keterangan_kebutuhan_anggaran ?? '-';
                        $descPart2 = $record->pengajuanPencairanAnggaran?->programKerja?->nama_program_kerja ?? '-';
                        $fullDescription = "$descPart1 $descPart2";

                        $tanggalDiambilPIC = $record->pengajuanPencairanAnggaran?->pengajuanAnggaranDiambil?->tanggal_diambil ?? '-';

                        return view('pdf.kwitansi-preview', [
                            'record' => $record,
                            'amountText' => $amountText,
                            'description' => $fullDescription,
                            'tanggalDiambil' => $tanggalDiambilPIC,
                        ]);
                    })
                    ->extraModalFooterActions([
                        Action::make('print_pdf')
                            ->label('Cetak PDF')
                            ->color('primary')
                            ->icon('heroicon-o-printer')
                            ->url(fn ($record) => route('cetak.kwitansi', $record))
                            ->openUrlInNewTab(),
                    ]),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ]);
    }
}

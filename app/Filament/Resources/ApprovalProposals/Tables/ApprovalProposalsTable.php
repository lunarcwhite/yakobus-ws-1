<?php

namespace App\Filament\Resources\ApprovalProposals\Tables;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Utils\FormatAngkaJadiMataUang;
use App\Utils\QueryUtils;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Database\Eloquent\Model;

class ApprovalProposalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // ->description(fn() => new HtmlString(
            //     FormatAngkaJadiMataUang::rupiahHtml(
            //         amount: QueryUtils::getGrandTotal(),
            //         label: 'Total Budget Seluruh Unit/divisi',
            //     )
            // ))
            ->modifyQueryUsing(function ($query) {
                $query->with('programKerja.organization', 'tanggalPelaksanaanKegiatan.anggaranProgramKerja', 'tanggalPelaksanaanKegiatan.employee')
                    ->where('status_approved', StatusApprovalProposal::DIAJUKAN);
            })
            ->striped()
            ->columns([
                TextColumn::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.employee.nama')
                    ->label('PIC'),
                TextColumn::make('tanggalPelaksanaanKegiatan.tanggal_mulai_kegiatan')
                    ->date('d F Y')
                    ->label('Tanggal mulai event'),
                TextColumn::make('tanggalPelaksanaanKegiatan.tanggal_selesai_kegiatan')
                    ->date('d F Y')
                    ->label('Tanggal selesai event'),
                TextColumn::make('total_budget')
                    ->getStateUsing(function (Model $record) {
                        return $record->tanggalPelaksanaanKegiatan->anggaranProgramKerja->sum('total_budget_line');
                    })
                    ->money('IDR', locale: 'id')
                    ->label('Budget'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->label('Waktu diajukan')
                    ->sortable(),
                CheckboxColumn::make('status_under_review')
                    ->getStateUsing(function (Model $record): bool {
                        if ($record->status_under_review->value == 0) {
                            return false;
                        }

                        return true;
                    })
                    ->label('Direview')
                    ->sortable()
                    ->updateStateUsing(function (Model $record) {
                        $record->update([
                            // Jika dicentang ($state = true), set waktu sekarang. 
                            // Jika hapus centang ($state = false), set kembali menjadi null.
                            'stamp_waktu_under_review' => $record->status_under_review->value == 0 ? now() : null,
                            'status_under_review' => $record->status_under_review->value == 2 ? StatusApprovalProposal::DIAJUKAN : StatusApprovalProposal::DIREVIEW
                        ]);

                        Notification::make()
                            ->title('Status proposal event berhasil diperbarui')
                            ->success()
                            ->send();
                    })
                    ->alignCenter(),
                TextColumn::make('stamp_waktu_under_review')
                    ->label('Waktu Under Review')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('id_organization')
                    ->label('Unit')
                    ->relationship('programKerja.organization', 'nama_organization')
                    ->searchable()
                    ->preload(),

            ])
            ->recordActions([
                Action::make('lihat_event')
                    ->label('Lihat event')
                    ->icon('heroicon-m-eye')
                    ->color('info')
                    ->url(
                        fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $record->id_tanggal_pelaksanaan_kegiatan]),
                    )
            ])
            ->defaultSort('created_at', 'asc');
    }
}

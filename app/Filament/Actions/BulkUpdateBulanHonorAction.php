<?php

namespace App\Filament\Actions;

use App\Enums\Bulan;
use App\Services\Honor\HonorMonthBulkUpdater;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;

class BulkUpdateBulanHonorAction
{
    /**
     * Membuat BulkAction Filament untuk mengubah bulan pengajuan honor secara massal.
     * Dibatasi hanya untuk role SUPER_ADMIN dan KEUANGAN.
     * Record yang sudah dicairkan/dibayarkan pada Rekap Honor akan otomatis dilewati.
     */
    public static function make(string $name = 'bulk_update_bulan'): BulkAction
    {
        return BulkAction::make($name)
            ->label('Ubah Bulan')
            ->icon('heroicon-o-calendar')
            ->color('warning')
            ->modalHeading('Ubah Periode Bulan Honor Terpilih')
            ->modalDescription('Pindahkan periode bulan pembayaran untuk data yang dipilih. Data yang sudah dicairkan/dibayarkan (Lunas / Sebagian) pada Rekap Honor akan dilewati secara otomatis.')
            ->visible(fn() => auth()->user()?->hasAnyRole(['SUPER_ADMIN', 'KEUANGAN']) ?? false)
            ->schema([
                Select::make('bulan')
                    ->label('Bulan Tujuan Baru')
                    ->options(Bulan::getOptionsTahunAjaran())
                    ->required()
                    ->native(false)
                    ->helperText('Pilih bulan baru sesuai kalender tahun ajaran berjalan (Juli s/d Juni).'),
            ])
            ->action(function (Collection $records, array $data) {
                $targetBulan = (int) $data['bulan'];
                $result = HonorMonthBulkUpdater::updateMonth($records, $targetBulan);

                $namaBulan = Bulan::fromInt($targetBulan);

                if ($result['updated_count'] > 0 && $result['skipped_count'] === 0) {
                    Notification::make()
                        ->title('Bulan Berhasil Diubah')
                        ->body("Sebanyak {$result['updated_count']} data honor berhasil dipindahkan ke bulan {$namaBulan}.")
                        ->success()
                        ->send();
                } elseif ($result['updated_count'] > 0 && $result['skipped_count'] > 0) {
                    Notification::make()
                        ->title('Sebagian Data Berhasil Diubah')
                        ->body("Sebanyak {$result['updated_count']} data honor berhasil dipindahkan ke bulan {$namaBulan}. Sebanyak {$result['skipped_count']} data dilewati karena sudah dicairkan/dibayarkan pada Rekap Honor.")
                        ->warning()
                        ->send();
                } else {
                    Notification::make()
                        ->title('Tidak Ada Data yang Diubah')
                        ->body("Seluruh ({$result['skipped_count']}) data honor yang dipilih dilewati karena sudah dicairkan/dibayarkan pada Rekap Honor.")
                        ->danger()
                        ->send();
                }
            })
            ->deselectRecordsAfterCompletion();
    }
}

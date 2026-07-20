<?php

namespace App\Jobs;

use App\Exports\JadwalPelaksanaanEventExport;
use App\Models\Export;
use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ExportJadwalPelaksanaanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(
        public int $exportId,
    ) {}

    public function handle(): void
    {
        $record = Export::find($this->exportId);

        if (! $record || $record->status !== 'pending') {
            // Sudah diproses / tidak ditemukan → skip
            return;
        }

        try {
            // Rebuild query dari hasil serialize (membawa filter + ACL + eager-load)
            $builder = EloquentSerializeFacade::unserialize($record->serialized_query);

            // Pastikan eager-load detail untuk export selalu ada
            // (defensive: filter query belum tentu membawa eager-load tanggalFrekuensi)
            $events = $builder->get();

            if ($events->isEmpty()) {
                $record->update([
                    'status' => 'failed',
                    'error' => 'Tidak ada data event untuk filter ini.',
                    'completed_at' => now(),
                ]);
                return;
            }

            $fileName = 'Jadwal_Pelaksanaan_Event_' . now()->format('Y_m_d_His') . '.xlsx';
            $filePath = 'exports/' . $record->id_user . '/' . $fileName;

            Excel::store(
                new JadwalPelaksanaanEventExport($events),
                $filePath,
                'local'
            );

            $record->update([
                'file_name' => $fileName,
                'file_path' => $filePath,
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::error('ExportJadwalPelaksanaanJob failed: ' . $e->getMessage(), [
                'export_id' => $this->exportId,
                'exception' => $e,
            ]);

            $record->update([
                'status' => 'failed',
                'error' => mb_substr($e->getMessage(), 0, 1000),
                'completed_at' => now(),
            ]);

            throw $e;
        }
    }
}

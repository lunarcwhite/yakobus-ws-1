<?php

namespace App\Console\Commands;

use App\Models\Export;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupExports extends Command
{
    protected $signature = 'exports:cleanup';

    protected $description = 'Hapus record & file export yang berumur lebih dari 24 jam.';

    public function handle()
    {
        $cutoff = now()->subDay();

        $exports = Export::where('created_at', '<', $cutoff)->get();

        if ($exports->isEmpty()) {
            $this->info('Tidak ada export kedaluwarsa.');
            return self::SUCCESS;
        }

        $disk = Storage::disk('local');
        $deletedFiles = 0;

        foreach ($exports as $export) {
            if ($export->file_path && $disk->exists($export->file_path)) {
                $disk->delete($export->file_path);
                $deletedFiles++;
            }
            $export->delete();
        }

        $this->info(sprintf('Dihapus %d record export (%d file).', $exports->count(), $deletedFiles));

        return self::SUCCESS;
    }
}

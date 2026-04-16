<?php

namespace App\Console\Commands;

use App\Services\SyncEkstrakurikulerFromWs2Api;
use Illuminate\Console\Command;

class SyncEkstrakurikuler extends Command
{
    protected $signature = 'sync:ekstrakurikuler';

    protected $description = 'Sync ekstrakurikuler from WS2 API';

    public function handle()
    {
        $service = new SyncEkstrakurikulerFromWs2Api;

        $this->info('Syncing data...');

        $service->execute();

        $this->info('Done');
    }
}

<?php

namespace App\Jobs;

use App\Utils\FrekuensiTanggal\GenerateOccuranceDatesEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class OccuranceDatesEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $kegiatan;

    /**
     * Create a new job instance.
     */
    public function __construct($kegiatan)
    {
        $this->kegiatan = $kegiatan;
    }

    /**
     * Execute the job.
     */
    public function handle(GenerateOccuranceDatesEvent $generator): void
    {
        $generator->execute($this->kegiatan);
    }
}

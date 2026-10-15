<?php

namespace App\Jobs;

use App\Utils\Event\GenerateOccuranceDatesProject;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class OccuranceDatesProjectJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $kegiatan;
    public int $timeout = 180;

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
    public function handle(GenerateOccuranceDatesProject $generator): void
    {
        $generator->execute($this->kegiatan);
    }
}

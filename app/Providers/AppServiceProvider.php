<?php

namespace App\Providers;

use App\Models\AktivitasKunci;
use App\Models\Outcome;
use App\Models\ProgramKerja;
use App\Observers\AktivitasKunciObserver;
use App\Observers\OutcomeObserver;
use App\Observers\ProgramKerjaObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ProgramKerja::observe(ProgramKerjaObserver::class);
        AktivitasKunci::observe(AktivitasKunciObserver::class);
        Outcome::observe(OutcomeObserver::class);
    }
}

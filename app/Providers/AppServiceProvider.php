<?php

namespace App\Providers;

use App\Models\AktivitasKunci;
use App\Models\Outcome;
use App\Models\ProgramKerja;
use App\Observers\AktivitasKunciObserver;
use App\Observers\OutcomeObserver;
use App\Observers\ProgramKerjaObserver;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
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
        TextEntry::macro('multiLineFormat', function () {
            /** @var TextEntry $this */
            $this->formatStateUsing(fn(?string $state): ?string => $state ? nl2br(e($state)) : null)
                ->html()
                ->wrap();

            return $this;
        });
        TextColumn::macro('multiLineFormat', function () {
            /** @var TextColumn $this */
            $this->formatStateUsing(fn(?string $state): ?string => $state ? nl2br(e($state)) : null)
                ->html()
                ->wrap();

            return $this;
        });
    }
}

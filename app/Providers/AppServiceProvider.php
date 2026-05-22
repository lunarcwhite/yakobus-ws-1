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

        // Clear schedule conflict cache when relevant models are modified
        $conflictModels = [
            \App\Models\TanggalPelaksanaanKegiatan::class,
            \App\Models\TanggalFrekuensiPelaksanaanProject::class,
            \App\Models\PenjadwalanAktivitas::class,
            \App\Models\PenjadwalanHariLibur::class,
            \App\Models\PenjadwalanHariPondasi::class,
            \App\Models\SasaranPesertaProgramKerja::class,
            \App\Models\SasaranPesertaEventFrekuensi::class,
            \App\Models\SasaranPesertaEvent::class,
        ];
        foreach ($conflictModels as $modelClass) {
            if (class_exists($modelClass)) {
                $modelClass::saved(fn () => \App\Utils\ScheduleConflict\EventFrekuensiConflictChecker::clearCache());
                $modelClass::deleted(fn () => \App\Utils\ScheduleConflict\EventFrekuensiConflictChecker::clearCache());
            }
        }
    }
}

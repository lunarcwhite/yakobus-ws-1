<?php

namespace App\Providers;

use App\Listeners\LogAuthActivityListener;
use App\Models\AktivitasKunci;
use App\Models\Outcome;
use App\Models\ProgramKerja;
use App\Observers\AktivitasKunciObserver;
use App\Observers\OutcomeObserver;
use App\Observers\ProgramKerjaObserver;
use App\Utils\Formater\MultiLineFormatter;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Opcodes\LogViewer\Facades\LogViewer;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\Filament\Forms\Components\Select::class, \App\Filament\Forms\Components\Select::class);
        $this->app->bind(\Filament\Tables\Table::class, \App\Filament\Tables\Table::class);
        $this->app->bind(\Filament\Tables\Columns\TextColumn::class, \App\Filament\Tables\Columns\TextColumn::class);
        $this->app->bind(\Filament\Infolists\Components\TextEntry::class, \App\Filament\Infolists\Components\TextEntry::class);
        $this->app->bind(\Filament\Tables\Columns\Summarizers\Summarizer::class, \App\Filament\Tables\Columns\Summarizers\Summarizer::class);
        $this->app->bind(\Filament\Tables\Columns\Summarizers\Sum::class, \App\Filament\Tables\Columns\Summarizers\Sum::class);
        $this->app->bind(\Filament\Tables\Columns\Summarizers\Average::class, \App\Filament\Tables\Columns\Summarizers\Average::class);
        $this->app->bind(\Filament\Tables\Columns\Summarizers\Range::class, \App\Filament\Tables\Columns\Summarizers\Range::class);
        $this->app->bind(\Filament\Tables\Columns\Summarizers\Count::class, \App\Filament\Tables\Columns\Summarizers\Count::class);
        $this->app->scoped(\App\Utils\Database\ReadQueryContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\DB::listen(function (\Illuminate\Database\Events\QueryExecuted $query): void {
            app(\App\Utils\Database\ReadQueryContext::class)->invalidate($query);
        });
        Event::listen([
            \Illuminate\Database\Events\TransactionRolledBack::class,
            \Illuminate\Database\Events\TransactionCommitted::class,
        ], fn () => app(\App\Utils\Database\ReadQueryContext::class)->clear());
        LogViewer::auth(function ($request) {
            return $request->user() && $request->user()->hasRole('SUPER_ADMIN');
        });

        $this->configureRateLimiting();

        // Gate for Laravel Pulse APM (SUPER_ADMIN only)
        \Illuminate\Support\Facades\Gate::define('viewPulse', function ($user = null) {
            return $user && $user->hasRole('SUPER_ADMIN');
        });

        // Global Gate Before: allow SUPER_ADMIN full access to all abilities & policies
        \Illuminate\Support\Facades\Gate::before(function ($user, string $ability): ?bool {
            if ($user && method_exists($user, 'hasRole') && $user->hasRole('SUPER_ADMIN')) {
                return true;
            }

            return null;
        });

        // Enrich Sentry context when authenticated and Sentry DSN is configured
        if (app()->bound('sentry') && config('sentry.dsn')) {
            \Sentry\configureScope(function (\Sentry\State\Scope $scope): void {
                if (auth()->check()) {
                    $user = auth()->user();
                    $scope->setUser([
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'active_role' => session('active_role', 'ALL'),
                        'roles' => method_exists($user, 'getRoleNames') ? $user->getRoleNames()->toArray() : [],
                        'organization_ids' => method_exists($user, 'organizationIds') ? $user->organizationIds() : [],
                    ]);
                }
            });
        }

        // Register Auth Activity logging listeners
        Event::listen(Login::class, [LogAuthActivityListener::class, 'handleLogin']);
        Event::listen(Logout::class, [LogAuthActivityListener::class, 'handleLogout']);
        Event::listen(Failed::class, [LogAuthActivityListener::class, 'handleFailed']);

        // Prevent queue workers from dying on Windows when jobs call set_time_limit
        if ($this->app->runningInConsole()) {
            Queue::looping(function () {
                @set_time_limit(0);
                @ini_set('max_execution_time', '0');
            });
        }

        // Register Global Activity Observer for universal model CRUD logging
        \App\Observers\GlobalActivityObserver::register();

        ProgramKerja::observe(ProgramKerjaObserver::class);
        AktivitasKunci::observe(AktivitasKunciObserver::class);
        Outcome::observe(OutcomeObserver::class);
        TextEntry::macro('multiLineFormat', function (int|Closure|null $limit = 3, bool|Closure $expandable = true, bool|Closure $bulleted = false) {
            /** @var TextEntry $this */
            $existingCallback = $this->hasConstantState ? $this->getConstantStateUsing : null;

            $this->state(function ($record) use ($existingCallback) {
                /** @var TextEntry $this */
                if ($existingCallback !== null) {
                    $state = $this->evaluate($existingCallback);
                } else {
                    $state = data_get($record, $this->getName());
                }

                if (blank($state)) {
                    return null;
                }

                if (! is_string($state)) {
                    return $state;
                }

                $items = MultiLineFormatter::parse($state);

                return count($items) > 1 ? $items : $state;
            })
                ->listWithLineBreaks()
                ->limitList($limit)
                ->expandableLimitedList($expandable)
                ->bulleted($bulleted);

            return $this;
        });

        TextColumn::macro('multiLineFormat', function (int|Closure|null $limit = 3, bool|Closure $expandable = true, bool|Closure $bulleted = false) {
            /** @var TextColumn $this */
            $existingCallback = $this->getStateUsing;

            $this->state(function ($record) use ($existingCallback) {
                /** @var TextColumn $this */
                if ($existingCallback !== null) {
                    $state = $this->evaluate($existingCallback);
                } else {
                    $state = data_get($record, $this->getName());
                }

                if (blank($state)) {
                    return null;
                }

                if (! is_string($state)) {
                    return $state;
                }

                $items = MultiLineFormatter::parse($state);

                return count($items) > 1 ? $items : $state;
            })
                ->listWithLineBreaks()
                ->limitList($limit)
                ->expandableLimitedList($expandable)
                ->bulleted($bulleted);

            return $this;
        });

        TextInput::macro('moneyInput', function (int $precision = 5) {
            /** @var TextInput $this */
            $this->prefix('Rp ')
                ->mask(RawJs::make("\$money(\$input, '.', ',', {$precision})"))
                ->stripCharacters(',')
                ->formatStateUsing(function ($state) use ($precision) {
                    return AppServiceProvider::normalizeMoneyValue($state, $precision);
                })
                ->dehydrateStateUsing(function ($state) use ($precision) {
                    if (blank($state)) {
                        return null;
                    }

                    $clean = str_replace(',', '', (string) $state);

                    if (! is_numeric($clean)) {
                        return null;
                    }

                    $val = (float) $clean;

                    return $precision > 0 ? round($val, $precision) : (int) round($val);
                })
                ->numeric(false)
                ->step('any');

            return $this;
        });

        TextInputColumn::macro('moneyInput', function (int $precision = 5) {
            /** @var TextInputColumn $this */
            $this->prefix('Rp ')
                ->mask(RawJs::make("\$money(\$input, '.', ',', {$precision})"))
                ->inputMode('decimal')
                ->getStateUsing(function ($record) use ($precision) {
                    $state = data_get($record, $this->getName());

                    return AppServiceProvider::normalizeMoneyValue($state, $precision);
                })
                ->updateStateUsing(function ($record, $state) use ($precision) {
                    if (blank($state)) {
                        $value = null;
                    } else {
                        $clean = str_replace(',', '', (string) $state);
                        if (! is_numeric($clean)) {
                            $value = null;
                        } else {
                            $val = (float) $clean;
                            $value = $precision > 0 ? round($val, $precision) : (int) round($val);
                        }
                    }

                    $record?->update([
                        $this->getName() => $value,
                    ]);

                    return $value;
                });

            return $this;
        });

        TextInputColumn::macro('dateInput', function () {
            /** @var TextInputColumn $this */
            $this->type('date')
                ->alignCenter()
                ->extraInputAttributes([
                    'style' => 'min-width: 155px; cursor: pointer;',
                    'onclick' => 'try { this.showPicker(); } catch (e) {}',
                ], merge: true)
                ->getStateUsing(function ($record) {
                    $value = data_get($record, $this->getName());
                    if (blank($value)) {
                        return null;
                    }
                    if ($value instanceof \DateTimeInterface) {
                        return $value->format('Y-m-d');
                    }
                    try {
                        return \Carbon\Carbon::parse($value)->format('Y-m-d');
                    } catch (\Throwable) {
                        return $value;
                    }
                });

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

        // Null-safe visibility closures for Filament soft-delete actions
        \Filament\Actions\DeleteAction::configureUsing(function (\Filament\Actions\DeleteAction $action): void {
            $action->hidden(static function (?\Illuminate\Database\Eloquent\Model $record): bool {
                if (! $record || ! method_exists($record, 'trashed')) {
                    return false;
                }

                return $record->trashed();
            });
        });

        \Filament\Actions\RestoreAction::configureUsing(function (\Filament\Actions\RestoreAction $action): void {
            $action->visible(static function (?\Illuminate\Database\Eloquent\Model $record): bool {
                if (! $record || ! method_exists($record, 'trashed')) {
                    return false;
                }

                return $record->trashed();
            });
        });

        \Filament\Actions\ForceDeleteAction::configureUsing(function (\Filament\Actions\ForceDeleteAction $action): void {
            $action->visible(static function (?\Illuminate\Database\Eloquent\Model $record): bool {
                if (! $record || ! method_exists($record, 'trashed')) {
                    return false;
                }

                return $record->trashed();
            });
        });

        // Defensive guard for Repeater cloneAction to prevent Undefined array key crashes on stale/unsynced state
        \Filament\Forms\Components\Repeater::configureUsing(function (\Filament\Forms\Components\Repeater $repeater): void {
            $repeater->cloneAction(function (\Filament\Actions\Action $action) use ($repeater): \Filament\Actions\Action {
                return $action->action(function (array $arguments, ?\Filament\Forms\Components\Repeater $component = null) use ($repeater): void {
                    $component ??= $repeater;
                    $items = $component->getRawState();

                    if (! is_array($items)) {
                        return;
                    }

                    $targetKey = $arguments['item'] ?? null;

                    if ($targetKey === null || ! array_key_exists($targetKey, $items)) {
                        return;
                    }

                    $newUuid = $component->generateUuid();

                    if ($newUuid) {
                        $items[$newUuid] = $items[$targetKey];
                    } else {
                        $items[] = $items[$targetKey];
                    }

                    $component->rawState($items);

                    $component->collapsed(false, shouldMakeComponentCollapsible: false);

                    $component->callAfterStateUpdated();

                    if ($component->shouldPartiallyRenderAfterActionsCalled()) {
                        $component->partiallyRender();
                    }
                });
            });
        });
    }

    /**
     * Configure rate limiters for API endpoints and webhooks.
     */
    protected function configureRateLimiting(): void
    {
        $standardThrottledResponse = function (Request $request, array $headers) {
            $retryAfter = (int) ($headers['Retry-After'] ?? 60);

            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak permintaan. Silakan coba kembali dalam {$retryAfter} detik.",
                'retry_after' => $retryAfter,
            ], 429, $headers);
        };

        // 1. General authenticated API rate limiter (120 req/menit per user/IP)
        RateLimiter::for('api', function (Request $request) use ($standardThrottledResponse) {
            return Limit::perMinute(120)
                ->by($request->user()?->id ?: $request->ip())
                ->response($standardThrottledResponse);
        });

        // 2. Public / Guest endpoints rate limiter (60 req/menit per IP)
        RateLimiter::for('api.public', function (Request $request) use ($standardThrottledResponse) {
            return Limit::perMinute(60)
                ->by($request->ip())
                ->response($standardThrottledResponse);
        });

        // 3. Sensitive Auth login rate limiter (10 req/menit per username & IP)
        RateLimiter::for('api.auth', function (Request $request) use ($standardThrottledResponse) {
            $key = (string) ($request->input('username') ?: $request->input('email') ?: 'guest');

            return Limit::perMinute(10)
                ->by($key.'|'.$request->ip())
                ->response($standardThrottledResponse);
        });

        // 4. Dedicated webhook rate limiter for WS-4 & WS-2 sync (60 req/menit per IP)
        RateLimiter::for('api.webhook', function (Request $request) use ($standardThrottledResponse) {
            return Limit::perMinute(60)
                ->by($request->ip())
                ->response($standardThrottledResponse);
        });

        // 5. Dedicated SSO endpoints rate limiter (120 req/menit per IP)
        RateLimiter::for('api.sso', function (Request $request) use ($standardThrottledResponse) {
            return Limit::perMinute(120)
                ->by($request->ip())
                ->response($standardThrottledResponse);
        });
    }

    /**
     * Normalize money decimal representation for display and input masks.
     * Strips unnecessary trailing zeros and decimal points if whole number.
     */
    public static function normalizeMoneyValue(mixed $state, int $precision = 5): ?string
    {
        if (blank($state)) {
            return null;
        }

        if (is_array($state) || is_object($state)) {
            return null;
        }

        $clean = str_replace(',', '', (string) $state);

        if (! is_numeric($clean)) {
            return (string) $state;
        }

        $val = (float) $clean;

        if ($precision <= 0) {
            return (string) (int) round($val);
        }

        $rounded = round($val, $precision);
        $formatted = number_format($rounded, $precision, '.', '');
        $trimmed = rtrim(rtrim($formatted, '0'), '.');

        if ($trimmed === '' || $trimmed === '-0') {
            return '0';
        }

        return $trimmed;
    }
}

<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Request;

class LogAuthActivityListener
{
    /**
     * Handle user login event.
     */
    public function handleLogin(Login $event): void
    {
        if (! config('activitylog.enabled', true)) {
            return;
        }

        $user = $event->user;
        if (! $user) {
            return;
        }

        $isSso = Request::is('sso/*') || Request::is('launch') || Request::is('sso/v1/*') || session('auth_login_method') === 'sso';

        $properties = [
            'ip_address' => Request::ip() ?? '127.0.0.1',
            'user_agent' => Request::userAgent() ?? 'Unknown',
            'guard' => $event->guard ?? 'web',
        ];

        if ($isSso) {
            $properties['method'] = 'sso';
            $properties['active_role'] = session('active_role') ?? 'ALL';
        }

        $description = 'User login: ' . ($user->name ?? $user->email) . ($isSso ? ' via Portal SSO' : '');

        activity('auth')
            ->causedBy($user)
            ->performedOn($user)
            ->event('login')
            ->withProperties($properties)
            ->log($description);
    }

    /**
     * Handle user logout event.
     */
    public function handleLogout(Logout $event): void
    {
        if (! config('activitylog.enabled', true)) {
            return;
        }

        $user = $event->user;
        if (! $user) {
            return;
        }

        activity('auth')
            ->causedBy($user)
            ->performedOn($user)
            ->event('logout')
            ->withProperties([
                'ip_address' => Request::ip() ?? '127.0.0.1',
                'user_agent' => Request::userAgent() ?? 'Unknown',
                'guard' => $event->guard ?? 'web',
            ])
            ->log('User logout: ' . ($user->name ?? $user->email));

        // Bersihkan seluruh state session switcher & tahun pelajaran saat logout
        try {
            session()->forget([
                'active_role',
                'simulated_role',
                'simulated_org_id',
                'impersonator_id',
                'impersonator_name',
                'tahun_pelajaran_aktif',
            ]);
        } catch (\Throwable $e) {
            // Abaikan jika dipanggil di luar konteks HTTP session
        }
    }

    /**
     * Handle failed login attempt event.
     */
    public function handleFailed(Failed $event): void
    {
        if (! config('activitylog.enabled', true)) {
            return;
        }

        $email = $event->credentials['email'] ?? $event->credentials['username'] ?? ($event->user?->email ?? 'unknown');

        $activity = activity('auth')
            ->event('login_failed')
            ->withProperties([
                'attempted_email' => $email,
                'ip_address' => Request::ip() ?? '127.0.0.1',
                'user_agent' => Request::userAgent() ?? 'Unknown',
                'guard' => $event->guard ?? 'web',
            ]);

        if ($event->user) {
            $activity->causedBy($event->user)->performedOn($event->user);
        }

        $activity->log('Percobaan login gagal untuk: ' . $email);
    }
}

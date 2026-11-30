<?php

namespace App\Http\Controllers\Sso;

use App\Http\Controllers\Controller;
use App\Models\SsoLinkedAccount;
use App\Models\User;
use App\Services\Sso\SsoPortalClient;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SsoLaunchController extends Controller
{
    protected SsoPortalClient $ssoClient;

    public function __construct(SsoPortalClient $ssoClient)
    {
        $this->ssoClient = $ssoClient;
    }

    /**
     * Menerima kode one-time dari Portal SSO dan melakukan pertukaran kredensial untuk auto-login ke WS1.
     */
    public function launch(Request $request)
    {
        try {
            $code = (string) ($request->input('code')
                ?? $request->query('code')
                ?? $request->input('token')
                ?? $request->query('token')
                ?? '');

            if (empty($code)) {
                $reason = 'Kode peluncuran SSO tidak ditemukan.';
                $this->logSsoFailure($reason, $request);

                return redirect('/admin/login')->withErrors(['sso' => $reason]);
            }

            // Tukarkan kode ke Portal SSO
            $exchangeResult = $this->ssoClient->exchangeCode($code);

            if (!($exchangeResult['success'] ?? false) || empty($exchangeResult['data'])) {
                $reason = $exchangeResult['message'] ?? 'Kode SSO tidak valid atau sudah kadaluwarsa.';
                $this->logSsoFailure($reason, $request, [
                    'code_preview' => $this->maskCode($code),
                    'portal_status' => $exchangeResult['status'] ?? null,
                ]);

                return redirect('/admin/login')->withErrors(['sso' => $reason]);
            }

            $data = $exchangeResult['data'];
            $appCode = $data['application_code'] ?? null;
            $expectedApp = config('sso.application_code', 'WS1');

            if ($appCode && strtoupper($appCode) !== strtoupper($expectedApp)) {
                $reason = "Aplikasi target SSO tidak cocok. Diharapkan: {$expectedApp}, Diterima: {$appCode}";
                $this->logSsoFailure($reason, $request, [
                    'expected_app' => $expectedApp,
                    'received_app' => $appCode,
                    'local_user_id' => $data['local_user_id'] ?? null,
                    'sso_email' => $data['sso_email'] ?? null,
                ]);

                return redirect('/admin/login')->withErrors(['sso' => 'Aplikasi target SSO tidak cocok.']);
            }

            $localUserId = $data['local_user_id'] ?? null;

            if (!$localUserId) {
                $reason = 'ID pengguna lokal tidak ditemukan pada data SSO.';
                $this->logSsoFailure($reason, $request, [
                    'sso_user_id' => $data['user_id'] ?? null,
                    'sso_email' => $data['sso_email'] ?? null,
                    'sso_name' => $data['sso_name'] ?? null,
                ]);

                return redirect('/admin/login')->withErrors(['sso' => $reason]);
            }

            $user = User::find($localUserId);

            if (!$user) {
                $reason = "Akun pengguna lokal (ID: {$localUserId}) tidak terdaftar di sistem WS1.";
                $this->logSsoFailure($reason, $request, [
                    'attempted_local_user_id' => $localUserId,
                    'sso_email' => $data['sso_email'] ?? null,
                    'sso_name' => $data['sso_name'] ?? null,
                    'sso_user_id' => $data['user_id'] ?? null,
                ]);

                return redirect('/admin/login')->withErrors(['sso' => 'Akun pengguna lokal tidak terdaftar di sistem WS1.']);
            }

            // Tolak launch bila penautan akun lokal berstatus tidak aktif
            // (UNLINKED/SUSPENDED/REVOKED) — dicek SEBELUM upsert agar status
            // tidak aktif tidak "hidup kembali" oleh baris updateOrCreate di bawah.
            // Akun yang belum pernah tertaut tetap diizinkan (launch langsung oleh Portal
            // hanya dilakukan dari linked account yang sudah dikonfirmasi di sisi Portal).
            $linkedAccount = SsoLinkedAccount::where('application_code', $expectedApp)
                ->where('local_user_id', $user->id)
                ->first();

            if ($linkedAccount && ! $linkedAccount->isActive()) {
                $reason = "Penautan akun SSO sedang tidak aktif (status: {$linkedAccount->status}).";
                $this->logSsoFailure($reason, $request, [
                    'user_id' => $user->id,
                    'user_email' => $user->email,
                    'linked_account_status' => $linkedAccount->status,
                    'application_code' => $expectedApp,
                ], $user);

                return redirect('/admin/login')->withErrors(['sso' => 'Penautan akun SSO Anda sedang tidak aktif. Silakan hubungi administrator.']);
            }

            // Update / catat linked account jika ID SSO tersedia
            if (!empty($data['linked_account_id']) || !empty($data['user_id'])) {
                SsoLinkedAccount::updateOrCreate(
                    [
                        'application_code' => $expectedApp,
                        'local_user_id' => $user->id,
                    ],
                    [
                        'linked_account_id' => $data['linked_account_id'] ?? null,
                        'subject' => $data['user_id'] ?? null,
                        'sso_name' => $data['sso_name'] ?? $user->name,
                        'sso_email' => $data['sso_email'] ?? $user->email,
                        'status' => 'ACTIVE',
                        'last_synced_at' => now(),
                    ]
                );
            }

            $activeRole = null;

            // Nonaktifkan sementara penguncian active_role dari Portal SSO (paksa mode ALL)
            // sampai pengiriman selected_role di sisi Portal dibetulkan.
            // Set SSO_FORCE_ALL_ROLE_ON_LAUNCH=false di .env untuk mengaktifkan kembali.
            if (! config('sso.force_all_role_on_launch', true)) {
                // Tentukan pilihan peran dari Portal SSO
                $rawRoles = $data['roles'] ?? [];
                $parsedRoles = [];
                if (is_array($rawRoles)) {
                    $parsedRoles = array_filter(array_map('trim', $rawRoles));
                } elseif (is_string($rawRoles) && trim($rawRoles) !== '') {
                    $parsedRoles = array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $rawRoles))));
                }

                $selectedRole = $data['selected_role'] ?? null;
                if (is_string($selectedRole)) {
                    $selectedRole = trim($selectedRole);
                }

                if (!$selectedRole && count($parsedRoles) === 1) {
                    $selectedRole = $parsedRoles[0];
                }

                if ($selectedRole && $user->spatieHasRole($selectedRole)) {
                    $activeRole = $selectedRole;
                }
            }

            // Bersihkan residu session switcher dari sesi sebelumnya (impersonasi / simulasi)
            $request->session()->forget([
                'impersonator_id',
                'impersonator_name',
                'simulated_role',
                'simulated_org_id',
                'active_role',
                'tahun_pelajaran_aktif',
            ]);

            // Set session login method & active role sebelum login agar listener mencatat konteks SSO secara utuh
            $request->session()->put('auth_login_method', 'sso');
            if ($activeRole) {
                $request->session()->put('active_role', $activeRole);
            }

            // Login pengguna secara lokal
            Auth::login($user);
            $request->session()->regenerate();
            $guard = Auth::getDefaultDriver();
            if ($user->getAuthPassword()) {
                $request->session()->put([
                    "password_hash_{$guard}" => $user->getAuthPassword(),
                    'password_hash_web' => $user->getAuthPassword(),
                ]);
            }

            // Log keberhasilan proses login SSO ke Laravel Log (terlihat di /admin/logs)
            $this->logSsoSuccess($user, $request, $data, $activeRole);

            Notification::make()
                ->title('Login SSO Berhasil')
                ->body("Selamat datang kembali, {$user->name}! Anda berhasil masuk melalui Portal SSO.")
                ->success()
                ->duration(6000)
                ->send();

            $rawTargetUrl = $request->input('redirect')
                ?? $request->input('redirect_to')
                ?? $request->input('target')
                ?? $request->query('redirect')
                ?? $request->query('redirect_to')
                ?? $request->query('target')
                ?? ($data['redirect_url'] ?? null);

            return $this->resolveRedirectResponse(
                $request,
                is_string($rawTargetUrl) ? trim($rawTargetUrl) : null
            )->header('Referrer-Policy', 'no-referrer');
        } catch (\Throwable $e) {
            $reason = "Kesalahan sistem saat memproses login SSO: {$e->getMessage()}";
            $this->logSsoFailure($reason, $request, [
                'exception' => get_class($e),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect('/admin/login')->withErrors(['sso' => 'Terjadi kesalahan sistem saat memproses login SSO.']);
        }
    }

    /**
     * Mencatat keberhasilan proses login SSO ke Laravel Log (terlihat di /admin/logs).
     */
    protected function logSsoSuccess(User $user, Request $request, array $data, ?string $activeRole): void
    {
        $expectedApp = config('sso.application_code', 'WS1');

        $context = [
            'event' => 'sso_login_success',
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'active_role' => $activeRole ?? 'ALL',
            'application_code' => $expectedApp,
            'sso_user_id' => $data['user_id'] ?? null,
            'linked_account_id' => $data['linked_account_id'] ?? null,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        // 1. Laravel System Log (dapat dilihat di Opcodes Log Viewer /admin/logs)
        Log::info("Login SSO Berhasil: {$user->name} ({$user->email}, ID: {$user->id})", $context);
    }

    /**
     * Mencatat kegagalan proses login SSO ke Laravel Log (terlihat di /admin/logs) dan Activity Log.
     */
    protected function logSsoFailure(string $reason, Request $request, array $extraContext = [], ?User $user = null): void
    {
        $context = array_merge([
            'event' => 'sso_login_failed',
            'reason' => $reason,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ], $extraContext);

        // 1. Laravel System Log (dapat dilihat di Opcodes Log Viewer /admin/logs)
        Log::warning("Login SSO Gagal: {$reason}", $context);

        // 2. User Activity Log (tercatat di tabel activity_log, log_name 'auth')
        if (function_exists('activity') && config('activitylog.enabled', true)) {
            try {
                $properties = array_merge([
                    'method' => 'sso',
                    'reason' => $reason,
                    'ip_address' => $request->ip() ?? '127.0.0.1',
                    'user_agent' => $request->userAgent() ?? 'Unknown',
                    'guard' => 'web',
                ], $extraContext);

                $act = activity('auth')
                    ->event('login_failed')
                    ->withProperties($properties);

                if ($user instanceof User) {
                    $act->causedBy($user)->performedOn($user);
                }

                $act->log("Percobaan login SSO gagal: {$reason}");
            } catch (\Throwable $e) {
                // Abaikan kesalahan penulisan activity log agar tidak mengganggu alur error handling/redirect
            }
        }
    }

    /**
     * Menyensor kode peluncuran SSO untuk keamanan log.
     */
    protected function maskCode(string $code): string
    {
        $len = strlen($code);
        if ($len === 0) {
            return '';
        }
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return substr($code, 0, 3) . str_repeat('*', $len - 6) . substr($code, -3);
    }

    /**
     * Memulai alur penautan akun (WS-Initiated Account Linking) dari halaman profil WS1.
     */
    public function initiateLink(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect('/admin/login');
        }

        $result = $this->ssoClient->createLinkRequest($user, url('/admin'));

        if (($result['success'] ?? false) && !empty($result['data']['authorization_url'])) {
            return redirect()->away($result['data']['authorization_url']);
        }

        return redirect()->back()->withErrors([
            'sso' => $result['message'] ?? 'Gagal menghubungi Portal SSO untuk penautan akun.',
        ]);
    }

    /**
     * Memvalidasi target redirect hasil launch SSO dan mengarahkan ke path lokal atau host tepercaya.
     */
    protected function resolveRedirectResponse(Request $request, ?string $targetUrl): \Illuminate\Http\RedirectResponse
    {
        if ($targetUrl === null || $targetUrl === '') {
            return redirect()->intended('/admin');
        }

        if (str_starts_with($targetUrl, '//')) {
            Log::warning('SSO launch blocked protocol-relative redirect URL', [
                'target_url' => $targetUrl,
                'ip' => $request->ip(),
            ]);

            return redirect()->intended('/admin');
        }

        $parsed = parse_url($targetUrl);
        if ($parsed === false) {
            Log::warning('SSO launch blocked malformed redirect URL', [
                'target_url' => $targetUrl,
                'ip' => $request->ip(),
            ]);

            return redirect()->intended('/admin');
        }

        $scheme = isset($parsed['scheme']) ? strtolower((string) $parsed['scheme']) : null;
        if ($scheme !== null && ! in_array($scheme, ['http', 'https'], true)) {
            Log::warning('SSO launch blocked unsafe redirect scheme', [
                'scheme' => $scheme,
                'ip' => $request->ip(),
            ]);

            return redirect()->intended('/admin');
        }

        $path = $parsed['path'] ?? '/';
        if (! str_starts_with($path, '/')) {
            $path = '/' . $path;
        }
        $targetPath = $path
            . (isset($parsed['query']) ? '?' . $parsed['query'] : '')
            . (isset($parsed['fragment']) ? '#' . $parsed['fragment'] : '');

        if (empty($parsed['host'])) {
            return redirect()->to($targetPath);
        }

        $targetHost = strtolower((string) $parsed['host']);
        $localHosts = array_values(array_filter(array_map(
            static fn (?string $host): ?string => $host !== null && $host !== '' ? strtolower($host) : null,
            [
                $request->getHost(),
                parse_url((string) config('app.url'), PHP_URL_HOST) ?: null,
                parse_url((string) config('sso.action_base_url'), PHP_URL_HOST) ?: null,
                parse_url((string) config('sso.callback_base_url'), PHP_URL_HOST) ?: null,
            ]
        )));

        if (in_array($targetHost, $localHosts, true)) {
            return redirect()->to($targetPath);
        }

        $extraHosts = array_filter(array_map(
            static fn (string $host): string => strtolower(trim($host)),
            explode(',', (string) config('sso.allowed_redirect_hosts', ''))
        ));
        $portalHost = parse_url((string) config('sso.portal_url'), PHP_URL_HOST);
        $allowedExternalHosts = array_values(array_filter(array_merge(
            $portalHost ? [strtolower($portalHost)] : [],
            $extraHosts
        )));

        if (in_array($targetHost, $allowedExternalHosts, true)) {
            return redirect()->away($targetUrl);
        }

        Log::warning('SSO launch blocked untrusted external redirect host', [
            'host' => $targetHost,
            'ip' => $request->ip(),
        ]);

        return redirect()->intended('/admin');
    }
}

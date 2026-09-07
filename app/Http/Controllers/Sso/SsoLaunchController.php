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
        $code = (string) ($request->input('code')
            ?? $request->query('code')
            ?? $request->input('token')
            ?? $request->query('token')
            ?? '');

        if (empty($code)) {
            Log::warning('SSO launch failed: missing one-time launch code');
            return redirect('/admin/login')->withErrors(['sso' => 'Kode peluncuran SSO tidak ditemukan.']);
        }

        // Tukarkan kode ke Portal SSO
        $exchangeResult = $this->ssoClient->exchangeCode($code);

        if (!($exchangeResult['success'] ?? false) || empty($exchangeResult['data'])) {
            $msg = $exchangeResult['message'] ?? 'Kode SSO tidak valid atau sudah kadaluwarsa.';
            return redirect('/admin/login')->withErrors(['sso' => $msg]);
        }

        $data = $exchangeResult['data'];
        $appCode = $data['application_code'] ?? null;
        $expectedApp = config('sso.application_code', 'WS1');

        if ($appCode && strtoupper($appCode) !== strtoupper($expectedApp)) {
            Log::error("SSO launch application mismatch. Expected: {$expectedApp}, Got: {$appCode}");
            return redirect('/admin/login')->withErrors(['sso' => 'Aplikasi target SSO tidak cocok.']);
        }

        $localUserId = $data['local_user_id'] ?? null;

        if (!$localUserId) {
            Log::error('SSO launch response missing local_user_id', ['data' => $data]);
            return redirect('/admin/login')->withErrors(['sso' => 'ID pengguna lokal tidak ditemukan pada data SSO.']);
        }

        $user = User::find($localUserId);

        if (!$user) {
            Log::warning("SSO launch local user not found: {$localUserId}");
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
            Log::warning("SSO launch ditolak: linked account berstatus {$linkedAccount->status}", [
                'user_id' => $user->id,
                'application_code' => $expectedApp,
            ]);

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

        // Bersihkan residu session switcher dari sesi sebelumnya (impersonasi / simulasi)
        $request->session()->forget([
            'impersonator_id',
            'impersonator_name',
            'simulated_role',
            'simulated_org_id',
            'active_role',
            'tahun_pelajaran_aktif',
        ]);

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

        // Terapkan pilihan peran dari Portal SSO jika pengguna memilih role spesifik saat launch.
        // Catatan: Admin Portal SSO dapat mengirimkan roles sebagai array, comma-separated (real case: 'KEPALA_UNIT,PIC'),
        // maupun semicolon-separated (legacy CSV: 'KEPALA_UNIT;PIC').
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

        if ($selectedRole && $user->hasRole($selectedRole)) {
            session(['active_role' => $selectedRole]);
        } else {
            session()->forget('active_role'); // Mode ALL
        }

        Log::info("SSO user successfully launched: {$user->email} (ID: {$user->id})", [
            'active_role' => session('active_role'),
            'ip' => $request->ip(),
        ]);

        Notification::make()
            ->title('Login SSO Berhasil')
            ->body("Selamat datang kembali, {$user->name}! Anda berhasil masuk melalui Portal SSO.")
            ->success()
            ->duration(6000)
            ->send();

        return redirect()->intended('/admin')
            ->header('Referrer-Policy', 'no-referrer');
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
}

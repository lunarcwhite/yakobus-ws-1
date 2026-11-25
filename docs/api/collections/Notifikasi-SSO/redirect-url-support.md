Tolong tambahkan dukungan Direct Redirection / Target URL pada endpoint SSO Launch (SsoLoginController) di aplikasi ini.

### Latar Belakang:
Ketika pengguna mengklik notifikasi di SSO Portal, Portal akan meluncurkan aplikasi ini dan menyertakan URL tujuan tindakan (action_url) baik melalui parameter query URL (`?redirect=...` / `?redirect_to=...` / `?target=...`) maupun di dalam response payload penukaran kode SSO (`$data['redirect_url']`). 

Saat ini, setelah user berhasil login (`Auth::login($user)`), aplikasi masih default me-redirect ke `/dashboard` atau `redirect()->intended('/dashboard')`, sehingga pengguna tidak langsung diarahkan ke halaman tindakan/notifikasi terkait.

### Yang Harus Dilakukan:
Pada controller penanganan SSO Launch (misal `app/Http/Controllers/Auth/SsoLoginController.php` method `launch(Request $request)`), setelah user berhasil di-resolve dan di-login (`Auth::login($user); $request->session()->regenerate();`), ubah bagian redirect menjadi:

```php
        // 1. Ambil target URL dari parameter request atau response exchange SSO
        $targetUrl = $request->input('redirect')
            ?? $request->input('redirect_to')
            ?? $request->input('target')
            ?? $request->query('redirect')
            ?? $request->query('redirect_to')
            ?? $request->query('target')
            ?? ($data['redirect_url'] ?? null);

        // 2. Jika ada target URL, arahkan langsung ke halaman tersebut
        if (!empty($targetUrl)) {
            $parsed = parse_url($targetUrl);
            $targetPath = ($parsed['path'] ?? '/') 
                . (isset($parsed['query']) ? '?' . $parsed['query'] : '') 
                . (isset($parsed['fragment']) ? '#' . $parsed['fragment'] : '');

            // Jika URL adalah path relatif atau berada di domain/host yang sama
            if (empty($parsed['host']) || $parsed['host'] === $request->getHost()) {
                return redirect()->to($targetPath)->with('success', "Berhasil masuk dari Portal SSO sebagai {$user->name}.");
            }

            // Jika URL berupa full external URL
            return redirect()->away($targetUrl)->with('success', "Berhasil masuk dari Portal SSO sebagai {$user->name}.");
        }

        // 3. Fallback jika tidak ada parameter redirect (buka dashboard seperti biasa)
        return redirect()->intended('/dashboard')->with('success', "Berhasil masuk dari Portal SSO sebagai {$user->name}.");
```

### Catatan Penting:
1. Parsing `parse_url` bertujuan agar jika `action_url` berisi full URL dari environment lain (misal dari staging/local `http://127.0.0.1:8000/path` atau `https://ws-yakobus.theprime.id/path`), aplikasi tetap mengekstrak `$targetPath` (`/path?query=...`) yang valid di host aplikasi saat ini.
2. Pastikan pesan notifikasi sukses / flash message menyesuaikan standar aplikasi ini.
3. Pastikan syntax PHP tidak memiliki error setelah perubahan dilakukan.
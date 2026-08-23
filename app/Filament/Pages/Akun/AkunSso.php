<?php

namespace App\Filament\Pages\Akun;

use App\Services\Sso\SsoPortalClient;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class AkunSso extends Page
{
    protected string $view = 'filament.pages.akun-sso';

    protected static ?int $navigationSort = 900;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    public bool $isConfigured = false;

    public ?array $activeLink = null;

    public bool $hasUnlinkedHistory = false;

    public ?string $ssoError = null;

    public function getTitle(): string|Htmlable
    {
        return 'Akun SSO';
    }

    public static function getNavigationLabel(): string
    {
        return 'Akun SSO';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Lainnya';
    }

    public function mount(SsoPortalClient $ssoClient): void
    {
        $user = auth()->user();

        abort_unless($user !== null, 403);

        // Guard konfigurasi: tanpa kredensial portal lengkap, tombol linking
        // disembunyikan dan diganti banner peringatan (lihat view).
        $this->isConfigured = $ssoClient->isConfigured();

        $links = $user->ssoLinkedAccounts()
            ->orderByDesc('status')
            ->orderByDesc('last_synced_at')
            ->get();

        $this->activeLink = optional(
            $links->first(fn ($link) => $link->isActive())
        )?->only(['linked_account_id', 'sso_name', 'sso_email', 'linked_at', 'last_synced_at']);

        $this->hasUnlinkedHistory = $links->contains(fn ($link) => $link->status === 'UNLINKED');

        // Pesan kegagalan dari initiateLink (controller me-redirect back dengan
        // error bag 'sso') ditampilkan sebagai banner danger + notifikasi panel.
        if (session()->has('errors')) {
            $this->ssoError = session('errors')->first('sso');

            if (!empty($this->ssoError)) {
                Notification::make()
                    ->title('Penautan akun gagal')
                    ->body($this->ssoError)
                    ->danger()
                    ->send();
            }
        }
    }
}

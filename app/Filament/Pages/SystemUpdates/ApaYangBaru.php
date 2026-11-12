<?php

namespace App\Filament\Pages\SystemUpdates;

use App\Services\SystemUpdates\SystemUpdateService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ApaYangBaru extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Megaphone;
    protected static string|UnitEnum|null $navigationGroup = 'Dokumen';
    protected static ?string $navigationLabel = 'Apa yang Baru';
    protected static ?string $title = 'Apa yang Baru';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.system-updates.apa-yang-baru';

    public string $search = '';
    public string $category = '';
    public string $module = '';
    public ?int $selectedId = null;

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }
        $count = app(SystemUpdateService::class)->visible($user)->where('is_read', false)->count();
        return $count ? (string) $count : null;
    }

    public function openUpdate(int $id): void
    {
        app(SystemUpdateService::class)->read(auth()->user(), $id);
        $this->selectedId = $id;
    }

    public function getUpdatesProperty()
    {
        $search = mb_strtolower(trim($this->search));
        return app(SystemUpdateService::class)->visible(auth()->user())->filter(fn ($item) =>
            ($this->category === '' || $item->category === $this->category)
            && ($this->module === '' || $item->module === $this->module)
            && ($search === '' || str_contains(mb_strtolower($item->title.' '.$item->summary.' '.$item->module), $search))
        );
    }

    public function getSelectedProperty()
    {
        if ($this->selectedId === null) {
            return null;
        }
        $revision = app(SystemUpdateService::class)->visible(auth()->user())->firstWhere('system_update_id', $this->selectedId);
        abort_unless($revision, 404);
        return $revision;
    }
}

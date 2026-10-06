<?php

namespace App\Filament\Pages\Panduan;

use App\Services\Panduan\PanduanRegistry;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PanduanSistem extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Dokumen';

    protected static ?string $navigationLabel = 'Panduan Sistem';

    protected static ?string $title = 'Pusat Panduan & Bantuan Sistem';

    protected ?string $heading = '';

    protected static ?int $navigationSort = 0;

    protected Width|string|null $maxContentWidth = 'full';

    protected string $view = 'filament.pages.panduan.panduan-sistem';

    public string $search = '';

    public string $category = 'all';

    public string $role = 'all';

    public string $activeTopicKey = 'fase-desain';

    /**
     * Halaman dapat diakses oleh seluruh pengguna yang terautentikasi
     */
    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public function mount(): void
    {
        $requestedTopic = request()->query('topic');
        if ($requestedTopic && PanduanRegistry::getTopic($requestedTopic)) {
            $this->activeTopicKey = $requestedTopic;
        }

        $requestedCategory = request()->query('category');
        if ($requestedCategory && array_key_exists($requestedCategory, PanduanRegistry::getCategories())) {
            $this->category = $requestedCategory;
        }

        // Jika user memiliki active role tertentu, role filter bisa disesuaikan
        $user = auth()->user();
        $activeRole = ($user && method_exists($user, 'currentActiveRole'))
            ? $user->currentActiveRole()
            : session('active_role');

        if ($activeRole && in_array($activeRole, ['PIC', 'KEPALA_UNIT', 'KEUANGAN', 'SUPER_ADMIN'])) {
            // Biarkan default 'all', tapi sediakan tombol filter cepat
        }
    }

    public function selectTopic(string $key): void
    {
        if (PanduanRegistry::getTopic($key)) {
            $this->activeTopicKey = $key;
            $this->dispatch('topic-changed', topic: $key);
        }
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->category = 'all';
        $this->role = 'all';
    }

    public function getTopicsProperty(): array
    {
        return PanduanRegistry::searchTopics($this->search, $this->category, $this->role);
    }

    public function getArticleProperty(): ?array
    {
        return PanduanRegistry::getArticle($this->activeTopicKey);
    }

    public function getCategoriesProperty(): array
    {
        return PanduanRegistry::getCategories();
    }
}

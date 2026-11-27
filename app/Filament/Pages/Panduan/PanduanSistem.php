<?php

namespace App\Filament\Pages\Panduan;

use App\Services\Panduan\PanduanRegistry;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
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

    #[Url(except: '')]
    public mixed $search = '';

    #[Url(except: 'all')]
    public mixed $category = 'all';

    #[Url(except: 'all')]
    public mixed $role = 'all';

    #[Url(as: 'topic', history: true, except: 'pencairan-event')]
    public mixed $activeTopicKey = 'pencairan-event';

    /**
     * Halaman dapat diakses oleh seluruh pengguna yang terautentikasi
     */
    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public function mount(): void
    {
        $this->validateGuideState();
    }

    private function validateGuideState(): void
    {
        $validator = Validator::make([
            'topic' => $this->activeTopicKey,
            'category' => $this->category,
            'role' => $this->role,
            'search' => $this->search,
        ], [
            'topic' => ['required', 'string', Rule::in(array_keys(PanduanRegistry::getTopics()))],
            'category' => ['required', 'string', Rule::in(array_keys(PanduanRegistry::getCategories()))],
            'role' => ['required', 'string', Rule::in(array_keys(self::roleLabels()))],
            'search' => ['present', 'string', 'max:250'],
        ]);
        abort_if($validator->fails(), 422, 'Pilihan atau kata pencarian panduan tidak valid.');

    }

    public static function roleLabels(): array
    {
        return [
            'all' => 'Semua Peran',
            'PIC_EVENT' => 'PIC Event',
            'PIC' => 'PIC',
            'UNIT' => 'Unit',
            'KEPALA_UNIT' => 'Kepala Unit',
            'KEUANGAN' => 'Keuangan',
            'MANAJEMEN' => 'Manajemen',
            'PLH' => 'PLH / Executive Director',
            'DIREKTUR' => 'Direktur',
            'YAYASAN' => 'Yayasan',
            'PENGURUS_YAYASAN' => 'Pengurus Yayasan',
            'SUPER_ADMIN' => 'Super Admin',
        ];
    }

    public function selectTopic(string $key): void
    {
        Validator::make(['topic' => $key], [
            'topic' => ['required', Rule::in(array_keys(PanduanRegistry::getTopics()))],
        ])->validate();
        $this->activeTopicKey = $key;
        $this->dispatch('topic-changed', topic: $key);
    }

    public function setCategory(string $category): void
    {
        Validator::make(['category' => $category], [
            'category' => ['required', Rule::in(array_keys(PanduanRegistry::getCategories()))],
        ])->validate();
        $this->category = $category;
    }

    public function setRole(string $role): void
    {
        Validator::make(['role' => $role], [
            'role' => ['required', Rule::in(array_keys(self::roleLabels()))],
        ])->validate();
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
        $this->validateGuideState();

        return PanduanRegistry::searchTopics($this->search, $this->category, $this->role);
    }

    public function getArticleProperty(): ?array
    {
        $this->validateGuideState();

        return PanduanRegistry::getArticle($this->activeTopicKey);
    }

    public function getRoleGuidanceProperty(): array
    {
        $this->validateGuideState();

        return PanduanRegistry::roleGuidance($this->activeTopicKey, auth()->user());
    }

    public function getCategoriesProperty(): array
    {
        return PanduanRegistry::getCategories();
    }
}

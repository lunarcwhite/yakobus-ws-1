<?php

namespace App\Filament\Pages\SystemUpdates;

use App\Models\SystemUpdate;
use App\Models\SystemUpdateRevision;
use App\Services\SystemUpdates\SystemUpdateService;
use App\Services\SystemUpdates\ReleaseUpdateImportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class KelolaPembaruan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::PencilSquare;
    protected static string|UnitEnum|null $navigationGroup = 'Settings';
    protected static ?string $navigationLabel = 'Kelola Pembaruan Sistem';
    protected static ?string $title = 'Kelola Pembaruan Sistem';
    protected string $view = 'filament.pages.system-updates.kelola-pembaruan';

    public array $data = [];
    public ?int $updateId = null;
    public ?int $draftId = null;
    public ?array $releasePreview = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('SUPER_ADMIN') === true;
    }

    public function mount(): void
    {
        $this->resetForm();
    }

    public function resetForm(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->resetValidation();
        $this->updateId = null;
        $this->draftId = null;
        $this->data = ['title' => '', 'category' => 'feature', 'module' => '', 'summary' => '', 'content' => '', 'important' => false, 'all_roles' => true, 'roles' => [], 'guide_key' => null, 'feature_key' => null, 'substantive' => true, 'publish_at' => now()->format('Y-m-d\TH:i')];
    }

    public function editRevision(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $revision = SystemUpdateRevision::query()->findOrFail($id);
        abort_if($revision->systemUpdate->withdrawn, 422);
        $this->data = $revision->only(['title', 'category', 'module', 'summary', 'content', 'important', 'all_roles', 'roles', 'guide_key', 'feature_key', 'substantive']);
        $this->data['publish_at'] = $revision->publish_at->format('Y-m-d\TH:i');
        $this->updateId = $revision->system_update_id;
        $this->draftId = $revision->status === 'draft' ? $revision->id : null;
        if ($revision->status !== 'draft') {
            $this->data['publish_at'] = now()->format('Y-m-d\TH:i');
            $this->data['substantive'] = true;
        }
    }

    public function save(): void
    {
        app(SystemUpdateService::class)->saveDraft(auth()->user(), $this->data, $this->updateId, $this->draftId);
        $this->resetForm();
        session()->flash('update_message', 'Draf berhasil disimpan.');
    }

    public function previewRelease(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->resetValidation();
        $this->releasePreview = null;
        $this->releasePreview = app(ReleaseUpdateImportService::class)->preview(auth()->user());
    }

    public function importRelease(): void
    {
        abort_unless(static::canAccess(), 403);
        if (! isset($this->releasePreview['file_hash'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['release' => 'Tinjau file rilis terlebih dahulu.']);
        }
        $count = app(ReleaseUpdateImportService::class)->import(auth()->user(), $this->releasePreview['file_hash']);
        $this->releasePreview = null;
        session()->flash('update_message', "{$count} draf berhasil diimpor. Tinjau sebelum menerbitkan.");
    }

    public function review(int $id): void
    {
        app(SystemUpdateService::class)->review(auth()->user(), $id);
    }

    public function publish(int $id): void
    {
        app(SystemUpdateService::class)->publish(auth()->user(), $id);
    }

    public function returnToDraft(int $id): void
    {
        app(SystemUpdateService::class)->returnToDraft(auth()->user(), $id);
    }

    public function withdraw(int $id): void
    {
        app(SystemUpdateService::class)->withdraw(auth()->user(), $id);
    }

    public function getRecordsProperty()
    {
        abort_unless(static::canAccess(), 403);
        return SystemUpdate::query()->with(['revisions' => fn ($query) => $query->orderByDesc('version')])->latest()->get();
    }
}

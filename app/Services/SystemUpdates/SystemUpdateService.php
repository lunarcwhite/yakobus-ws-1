<?php

namespace App\Services\SystemUpdates;

use App\Filament\Pages\Panduan\PanduanSistem;
use App\Filament\Pages\Event\LpjEvent;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Models\SystemUpdate;
use App\Models\SystemUpdateRead;
use App\Models\SystemUpdateRevision;
use App\Models\User;
use App\Services\Panduan\PanduanRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class SystemUpdateService
{
    public const CATEGORIES = ['feature' => 'Fitur baru', 'menu' => 'Menu baru atau dipindahkan', 'workflow' => 'Perubahan alur', 'improvement' => 'Peningkatan', 'fix' => 'Perbaikan'];
    public const FEATURES = ['panduan' => 'Pusat Panduan', 'lpj-event' => 'LPJ Event', 'program-kerja' => 'Program Kerja'];

    public function visible(User $user): Collection
    {
        return $this->visibleRevisions($user, false);
    }

    public function unreadCount(User $user): int
    {
        return $this->visibleRevisions($user, true)->where('is_read', false)->count();
    }

    private function visibleRevisions(User $user, bool $badgeOnly): Collection
    {
        $roles = $user->currentActiveRole() !== null ? [$user->currentActiveRole()] : $user->getAvailableRoles();

        return SystemUpdate::query()->where('withdrawn', false)
            ->with(['revisions' => fn ($query) => $query->where('status', 'published')->where('publish_at', '<=', now())->orderByDesc('version')
                ->when($badgeOnly, fn ($query) => $query->select(['id', 'system_update_id', 'version', 'substantive', 'all_roles', 'roles', 'important', 'publish_at'])),
                'reads' => fn ($query) => $query->where('user_id', $user->id)
                    ->when($badgeOnly, fn ($query) => $query->select(['id', 'system_update_id', 'read_generation']))])
            ->get()->map(function (SystemUpdate $update) use ($roles) {
                $revision = $update->revisions->first();
                if (! $revision || (! $revision->all_roles && ! count(array_intersect($roles, $revision->roles)))) {
                    return null;
                }
                $generation = $update->revisions->firstWhere('substantive', true)?->version;
                // A first published revision is always substantive.
                if ($generation === null) {
                    throw new \LogicException('Pembaruan terbit tidak memiliki revisi substantif.');
                }
                $revision->setAttribute('read_generation', $generation);
                $revision->setAttribute('is_read', (int) ($update->reads->first()?->read_generation ?? 0) >= $generation);
                return $revision;
            })->filter()->sortByDesc(fn ($revision) => sprintf('%d-%s-%010d', (int) $revision->important, $revision->publish_at->format('YmdHis'), $revision->id))->values();
    }

    public function read(User $user, int $id): SystemUpdateRevision
    {
        $revision = $this->visible($user)->firstWhere('system_update_id', $id);
        abort_unless($revision, 404);
        SystemUpdateRead::query()->updateOrCreate(
            ['system_update_id' => $id, 'user_id' => $user->id],
            ['read_generation' => $revision->read_generation, 'revision_id' => $revision->id, 'read_at' => now()]
        );
        return $revision;
    }

    public function saveDraft(User $actor, array $data, ?int $updateId = null, ?int $draftId = null): SystemUpdateRevision
    {
        $this->authorizeEditor($actor);
        $data = $this->validateDraft($data);

        return DB::transaction(function () use ($actor, $data, $updateId, $draftId) {
            if ($draftId !== null) {
                $draft = SystemUpdateRevision::query()->lockForUpdate()->findOrFail($draftId);
                abort_unless($draft->status === 'draft' && ! $draft->systemUpdate->withdrawn, 422);
                abort_if($draft->version === 1 && ! $data['substantive'], 422, 'Revisi pertama harus substantif.');
                $draft->fill($data)->save();
                return $draft;
            }
            $update = $updateId === null
                ? SystemUpdate::query()->create(['created_by' => $actor->id])
                : SystemUpdate::query()->lockForUpdate()->findOrFail($updateId);
            abort_if($update->withdrawn, 422, 'Pembaruan sudah ditarik.');
            abort_if($update->revisions()->whereIn('status', ['draft', 'reviewed'])->exists(), 422, 'Masih ada revisi yang belum diterbitkan.');
            $version = ((int) $update->revisions()->max('version')) + 1;
            if ($version === 1 && ! $data['substantive']) {
                abort(422, 'Revisi pertama harus substantif.');
            }
            return $update->revisions()->create($data + ['version' => $version, 'status' => 'draft', 'created_by' => $actor->id]);
        });
    }

    public function validateDraft(array $data): array
    {
        return Validator::make($data, [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'module' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:2000'],
            'content' => ['required', 'string', 'max:20000'],
            'important' => ['required', 'boolean'],
            'all_roles' => ['required', 'boolean'],
            'roles' => ['present', 'array'],
            'roles.*' => ['string', Rule::in(Role::query()->pluck('name')->all())],
            'guide_key' => ['nullable', 'string', Rule::in(array_keys(PanduanRegistry::getTopics()))],
            'feature_key' => ['nullable', Rule::in(array_keys(self::FEATURES))],
            'substantive' => ['required', 'boolean'],
            'publish_at' => ['required', 'date'],
        ])->after(function ($validator) use ($data) {
            if (empty($data['all_roles']) && empty($data['roles'])) {
                $validator->errors()->add('roles', 'Pilih setidaknya satu peran sasaran.');
            }
        })->validate();

    }

    public function review(User $actor, int $revisionId): void
    {
        $this->authorizeEditor($actor);
        DB::transaction(function () use ($actor, $revisionId) {
            $revision = SystemUpdateRevision::query()->lockForUpdate()->findOrFail($revisionId);
            abort_unless($revision->status === 'draft' && ! $revision->systemUpdate->withdrawn, 422);
            $revision->update(['status' => 'reviewed', 'reviewed_by' => $actor->id, 'reviewed_at' => now()]);
        });
    }

    public function publish(User $actor, int $revisionId): void
    {
        $this->authorizeEditor($actor);
        DB::transaction(function () use ($actor, $revisionId) {
            $revision = SystemUpdateRevision::query()->lockForUpdate()->findOrFail($revisionId);
            abort_unless($revision->status === 'reviewed' && ! $revision->systemUpdate->withdrawn, 422);
            // Later revisions must not become effective before a previously scheduled revision.
            $latestDate = $revision->systemUpdate->revisions()->where('status', 'published')->max('publish_at');
            abort_if($latestDate && $revision->publish_at->lt($latestDate), 422, 'Tanggal terbit lebih awal dari revisi sebelumnya.');
            $revision->update(['status' => 'published', 'published_by' => $actor->id, 'published_at' => now()]);
        });
    }

    public function returnToDraft(User $actor, int $revisionId): void
    {
        $this->authorizeEditor($actor);
        DB::transaction(function () use ($revisionId) {
            $revision = SystemUpdateRevision::query()->lockForUpdate()->findOrFail($revisionId);
            abort_unless($revision->status === 'reviewed' && ! $revision->systemUpdate->withdrawn, 422);
            $revision->update(['status' => 'draft', 'reviewed_by' => null, 'reviewed_at' => null]);
        });
    }

    public function withdraw(User $actor, int $updateId): void
    {
        $this->authorizeEditor($actor);
        SystemUpdate::query()->findOrFail($updateId)->update(['withdrawn' => true]);
    }

    public function featureUrl(SystemUpdateRevision $revision): ?string
    {
        return match ($revision->feature_key) {
            null => null,
            'panduan' => PanduanSistem::canAccess() ? PanduanSistem::getUrl() : null,
            'lpj-event' => LpjEvent::canAccess() ? LpjEvent::getUrl() : null,
            'program-kerja' => ProgramKerjaResource::canViewAny() ? ProgramKerjaResource::getUrl('index') : null,
            default => throw new \LogicException('Tujuan fitur tidak dikenal.'),
        };
    }

    private function authorizeEditor(User $actor): void
    {
        abort_unless($actor->hasRole('SUPER_ADMIN'), 403);
    }
}

<?php

namespace Database\Seeders;

use App\Models\SystemUpdateRevision;
use App\Models\User;
use App\Services\SystemUpdates\SystemUpdateService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HistoricalSystemUpdatesSeeder extends Seeder
{
    public function run(): void
    {
        $actorId = getenv('SYSTEM_UPDATE_SEEDER_ACTOR_ID');
        if ($actorId === false || ! preg_match('/^[1-9][0-9]*$/', $actorId)) {
            throw new RuntimeException('SYSTEM_UPDATE_SEEDER_ACTOR_ID harus berisi ID pengguna SUPER_ADMIN yang sah.');
        }
        $actor = User::query()->find($actorId);
        if (! $actor || ! $actor->spatieHasRole('SUPER_ADMIN') || ! $actor->hasRole('SUPER_ADMIN')) {
            throw new RuntimeException('Akun penerbit harus memiliki peran SUPER_ADMIN aktif.');
        }

        $path = database_path('seeders/data/historical-system-updates-2026.json');
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Data pengumuman historis tidak dapat dibaca.');
        }
        $items = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($items) || count($items) !== 20 || count(array_unique(array_column($items, 'title'))) !== 20) {
            throw new RuntimeException('Data harus memuat 20 pengumuman dengan judul unik.');
        }

        $guard = Auth::guard();
        $previousUser = $guard->user();
        $guard->setUser($actor);
        $created = 0;
        $skipped = 0;
        try {
            DB::transaction(function () use ($items, $actor, &$created, &$skipped): void {
                $service = app(SystemUpdateService::class);
                foreach ($items as $item) {
                    $updateIds = SystemUpdateRevision::query()->where('title', $item['title'])
                        ->distinct()->pluck('system_update_id');
                    if ($updateIds->count() > 1) {
                        throw new RuntimeException("Lebih dari satu pengumuman memakai judul: {$item['title']}");
                    }
                    if ($updateIds->isNotEmpty()) {
                        $revision = SystemUpdateRevision::query()->with('systemUpdate')
                            ->where('system_update_id', $updateIds->first())->where('version', 1)->firstOrFail();
                        if (! $this->sameContent($revision, $item)) {
                            throw new RuntimeException("Isi pengumuman berbeda untuk judul: {$item['title']}; tinjau secara manual.");
                        }
                        if ($revision->status !== 'published' || $revision->systemUpdate->withdrawn) {
                            throw new RuntimeException("Pengumuman belum terbit atau telah ditarik: {$item['title']}; tinjau secara manual.");
                        }
                        $skipped++;
                        continue;
                    }
                    $revision = $service->saveDraft($actor, $item + ['substantive' => true, 'publish_at' => now()->toDateTimeString()]);
                    $service->review($actor, $revision->id);
                    $service->publish($actor, $revision->id);
                    $created++;
                }
            });
        } finally {
            if ($previousUser !== null) {
                $guard->setUser($previousUser);
            } else {
                $guard->forgetUser();
            }
        }

        $this->command?->info("Pengumuman historis: {$created} diterbitkan, {$skipped} sudah ada dan tidak diubah.");
    }

    private function sameContent(SystemUpdateRevision $revision, array $item): bool
    {
        foreach (['title', 'category', 'module', 'summary', 'content', 'guide_key', 'feature_key'] as $field) {
            if ($revision->{$field} !== $item[$field]) {
                return false;
            }
        }
        if ($revision->important !== $item['important'] || $revision->all_roles !== $item['all_roles']) {
            return false;
        }
        $storedRoles = $revision->roles;
        $seedRoles = $item['roles'];
        sort($storedRoles);
        sort($seedRoles);
        return $storedRoles === $seedRoles;
    }
}

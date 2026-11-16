<?php

namespace App\Services\SystemUpdates;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReleaseUpdateImportService
{
    public function __construct(private ?string $path = null) {}

    public function preview(User $actor): array
    {
        abort_unless($actor->hasRole('SUPER_ADMIN'), 403);
        $path = $this->path ?? database_path('seeders/data/release-system-updates.json');
        if (! is_file($path) || ! is_readable($path)) {
            throw ValidationException::withMessages(['release' => 'File pembaruan rilis tidak dapat dibaca.']);
        }
        $content = file_get_contents($path);
        if ($content === false) {
            throw ValidationException::withMessages(['release' => 'File pembaruan rilis tidak dapat dibaca.']);
        }
        try {
            $items = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw ValidationException::withMessages(['release' => 'Format JSON pembaruan rilis tidak valid.']);
        }
        if (! is_array($items) || ! array_is_list($items)) {
            throw ValidationException::withMessages(['release' => 'File pembaruan harus berupa daftar JSON.']);
        }

        $seen = [];
        $result = [];
        foreach ($items as $item) {
            Validator::make(['item' => $item], [
                'item' => ['required', 'array'],
                'item.key' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9][a-z0-9._-]*$/'],
                'item.version' => ['required', 'integer', 'min:1'],
                'item.data' => ['required', 'array'],
                'item.data.guide_key' => ['present', 'nullable'],
                'item.data.feature_key' => ['present', 'nullable'],
            ])->validate();
            $key = $item['key'];
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(['release' => "ID {$key} muncul lebih dari sekali."]);
            }
            $seen[$key] = true;
            $data = app(SystemUpdateService::class)->validateDraft($item['data']);
            $version = (int) $item['version'];
            if ($version === 1 && ! $data['substantive']) {
                throw ValidationException::withMessages(['release' => "Versi pertama {$key} harus substantif."]);
            }
            $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            $previous = DB::table('system_update_release_imports')->where('source_key', $key)->orderByDesc('source_version')->first();
            $existing = DB::table('system_update_release_imports')->where('source_key', $key)->where('source_version', $version)->first();
            if ($existing && ! hash_equals($existing->content_hash, $hash)) {
                throw ValidationException::withMessages(['release' => "Isi {$key} versi {$version} berbeda dari yang sudah diimpor."]);
            }
            if (! $existing && $version !== ($previous ? $previous->source_version + 1 : 1)) {
                throw ValidationException::withMessages(['release' => "Urutan versi {$key} tidak sesuai dengan riwayat impor."]);
            }
            $updateId = $previous ? DB::table('system_update_revisions')->where('id', $previous->revision_id)->value('system_update_id') : null;
            if (! $existing && $updateId !== null) {
                $update = \App\Models\SystemUpdate::query()->findOrFail($updateId);
                if ($update->withdrawn || $update->revisions()->whereIn('status', ['draft', 'reviewed'])->exists()) {
                    throw ValidationException::withMessages(['release' => "{$key} telah ditarik atau masih memiliki revisi yang belum terbit."]);
                }
            }
            $result[] = ['key' => $key, 'version' => $version, 'data' => $data, 'hash' => $hash, 'status' => $existing ? 'existing' : 'new', 'update_id' => $updateId];
        }
        return ['file_hash' => hash('sha256', $content), 'items' => $result];
    }

    public function import(User $actor, string $expectedHash): int
    {
        abort_unless($actor->hasRole('SUPER_ADMIN'), 403);
        return DB::transaction(function () use ($actor, $expectedHash) {
            $preview = $this->preview($actor);
            if (! hash_equals($preview['file_hash'], $expectedHash)) {
                throw ValidationException::withMessages(['release' => 'File berubah. Tinjau kembali sebelum mengimpor.']);
            }
            $created = 0;
            foreach ($preview['items'] as $item) {
                if ($item['status'] === 'existing') {
                    continue;
                }
                $revision = app(SystemUpdateService::class)->saveDraft($actor, $item['data'], $item['update_id']);
                DB::table('system_update_release_imports')->insert([
                    'source_key' => $item['key'], 'source_version' => $item['version'], 'content_hash' => $item['hash'],
                    'revision_id' => $revision->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $created++;
            }
            return $created;
        });
    }
}

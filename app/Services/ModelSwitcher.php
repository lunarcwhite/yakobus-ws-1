<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Auth\Access\AuthorizationException;

class ModelSwitcher
{
    /**
     * RULE SWITCH:
     *
     * - on_get:
     *      "B" → ambil dari modelB
     *      "A" → ambil dari modelA
     *      "B_OR_A" → ambil B, jika kosong fallback A
     *
     * - on_update:
     *      "UPDATE_A_INSERT_B_IF_EMPTY"
     *      "ALWAYS_UPDATE_B"
     *
     * - on_delete:
     *      "DELETE_ON_B_IF_EXISTS"
     */

    // Contoh penggunaan

    //     $modelSwitcher = new ModelSwitcher(
    //     modelA: new UserMainModel(),
    //     modelB: new UserOverrideModel(),
    // );

    // // GET
    // $user = $modelSwitcher->get(10);

    // // UPDATE
    // $modelSwitcher->update(10, ['name' => 'Andi']);

    // // CREATE
    // $modelSwitcher->create(['name' => 'Budi']);

    // // DELETE
    // $modelSwitcher->delete(10);

    private const RULES = [
        'on_get'    => 'B_OR_A',
        'on_update' => 'UPDATE_A_INSERT_B_IF_EMPTY',
        'on_delete' => 'DELETE_ON_B_IF_EXISTS',
        'on_create' => 'CREATE_ON_A_AND_B',
    ];

    public function __construct(
        private Model $modelA,
        private Model $modelB,
    ) {}

    /* -------------------------------------------------------------
     * GET DATA
     * ----------------------------------------------------------- */

    public function get($id): ?Model
    {
        return match (self::RULES['on_get']) {
            'B'      => $this->modelB->find($id),
            'A'      => $this->modelA->find($id),
            'B_OR_A' => $this->modelB->find($id) ?: $this->modelA->find($id),
            default  => null
        };
    }

    /* -------------------------------------------------------------
     * UPDATE DATA
     * ----------------------------------------------------------- */

    public function update(int $id, array $payload): Model
    {
        return match (self::RULES['on_update']) {
            'ALWAYS_UPDATE_B' => $this->updateModelB($id, $payload),
            'UPDATE_A_INSERT_B_IF_EMPTY' => $this->updateModelAThenSyncB($id, $payload),
            default => throw new AuthorizationException("Invalid update rule"),
        };
    }

    private function updateModelAThenSyncB(int $id, array $payload): Model
    {
        // Update A
        $this->modelA->findOrFail($id)->update($payload);

        // Jika B tidak ada → insert
        $existing = $this->modelB->find($id);
        if (!$existing) {
            return $this->modelB->create(array_merge(['id' => $id], $payload));
        }

        // Jika B ada → update
        $existing->update($payload);
        return $existing;
    }

    private function updateModelB(int $id, array $payload): Model
    {
        $record = $this->modelB->findOrFail($id);
        $record->update($payload);
        return $record;
    }

    /* -------------------------------------------------------------
     * CREATE DATA
     * ----------------------------------------------------------- */

    public function create(array $payload): Model
    {
        return match (self::RULES['on_create']) {
            'CREATE_ON_A_AND_B' => $this->createInBoth($payload),
            default => throw new AuthorizationException("Invalid create rule")
        };
    }

    private function createInBoth(array $payload): Model
    {
        $recordA = $this->modelA->create($payload);

        $this->modelB->create(array_merge(['id' => $recordA->id], $payload));

        return $recordA;
    }

    /* -------------------------------------------------------------
     * DELETE DATA
     * ----------------------------------------------------------- */

    public function delete(int $id): bool
    {
        return match (self::RULES['on_delete']) {
            'DELETE_ON_B_IF_EXISTS' => $this->deleteOnBFirst($id),
            default => throw new AuthorizationException("Invalid delete rule"),
        };
    }

    private function deleteOnBFirst(int $id): bool
    {
        $recordB = $this->modelB->find($id);

        if ($recordB) {
            return $recordB->delete();
        }

        $recordA = $this->modelA->find($id);
        return $recordA ? $recordA->delete() : false;
    }
}

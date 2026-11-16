<?php

namespace App\Filament\Components\Schema;

use App\Models\ItemAnggaran;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class EventTambahanBudgetFormData
{
    /** Map the shared category/item/line form to the existing request service contract. */
    public static function toInput(array $data): array
    {
        $validated = validator($data, [
            'budgetCategory' => ['present', 'array', 'max:200'],
            'budgetCategory.*.id_kategori_item_anggaran' => ['required', 'integer', 'exists:kategori_item_anggaran,id'],
            'budgetCategory.*.items' => ['required', 'array', 'min:1'],
            'budgetCategory.*.items.*.id_item_anggaran' => ['required', 'integer', 'exists:item_anggaran,id'],
            'budgetCategory.*.items.*.id_sumber_dana' => ['required', 'integer', 'exists:sumber_danas,id'],
            'budgetCategory.*.items.*.budgetLine' => ['required', 'array', 'min:1'],
        ])->validate();
        $rows = [];
        foreach ($validated['budgetCategory'] as $categoryKey => $category) {
            foreach ($category['items'] as $itemKey => $item) {
                $master = ItemAnggaran::findOrFail($item['id_item_anggaran']);
                if ((int) $master->kategori_item_anggaran_id !== (int) $category['id_kategori_item_anggaran']) {
                    throw ValidationException::withMessages(["budgetCategory.{$categoryKey}.items.{$itemKey}.id_item_anggaran" => 'Item anggaran tidak termasuk kategori yang dipilih.']);
                }
                foreach ($item['budgetLine'] as $line) {
                    $rows[] = Arr::except($line, ['id_item_anggaran', 'id_sumber_dana']) + [
                        'id_item_anggaran' => $item['id_item_anggaran'],
                        'id_sumber_dana' => $item['id_sumber_dana'],
                    ];
                }
            }
        }

        return Arr::except($data, ['budgetCategory', 'tanpa_anggaran', 'anggaran']) + [
            'tanpa_anggaran' => $validated['budgetCategory'] === [],
            'anggaran' => $rows,
        ];
    }

    /** Reconstruct the shared form without changing stored drafts or approval snapshots. */
    public static function fromInput(array $input): array
    {
        $categories = [];
        foreach ($input['anggaran'] as $line) {
            $item = ItemAnggaran::findOrFail($line['id_item_anggaran']);
            if ($item->kategori_item_anggaran_id === null) {
                throw ValidationException::withMessages(['budgetCategory' => 'Kategori item anggaran belum ditetapkan. Lengkapi master item sebelum merevisi pengajuan.']);
            }
            $categoryId = $item->kategori_item_anggaran_id;
            $itemKey = $item->id.':'.$line['id_sumber_dana'];
            if (! isset($categories[$categoryId])) {
                $categories[$categoryId] = ['id_kategori_item_anggaran' => $categoryId, 'items' => []];
            }
            if (! isset($categories[$categoryId]['items'][$itemKey])) {
                $categories[$categoryId]['items'][$itemKey] = [
                    'id_item_anggaran' => $item->id, 'id_sumber_dana' => $line['id_sumber_dana'], 'budgetLine' => [],
                ];
            }
            $categories[$categoryId]['items'][$itemKey]['budgetLine'][] = Arr::except($line, ['id_item_anggaran', 'id_sumber_dana']);
        }
        foreach ($categories as &$category) {
            $category['items'] = array_values($category['items']);
        }
        unset($category);

        return Arr::except($input, ['tanpa_anggaran', 'anggaran']) + ['budgetCategory' => array_values($categories)];
    }
}

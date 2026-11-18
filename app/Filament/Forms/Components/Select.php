<?php

namespace App\Filament\Forms\Components;

use Closure;
use Filament\Forms\Components\Select as FilamentSelect;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;

class Select extends FilamentSelect
{
    private const MISSING_LABEL = 'Nama belum diisi';

    public function getOptions(): array
    {
        return $this->fillMissingLabels(parent::getOptions());
    }

    public function getSearchResults(string $search): array
    {
        return $this->fillMissingLabels(parent::getSearchResults($search));
    }

    public function getOptionLabelsUsing(?Closure $callback): static
    {
        return parent::getOptionLabelsUsing($callback === null ? null : function (array $values) use ($callback): array {
            $labels = $this->evaluate($callback, ['values' => $values]);

            return $this->fillMissingLabels($labels instanceof Arrayable ? $labels->toArray() : $labels);
        });
    }

    public function relationship(
        string | Closure | null $name = null,
        string | Closure | null $titleAttribute = null,
        ?Closure $modifyQueryUsing = null,
        bool $ignoreRecord = false,
    ): static {
        parent::relationship($name, $titleAttribute, $modifyQueryUsing, $ignoreRecord);

        $resolveLabel = $this->getOptionLabelUsing;

        return $this->getOptionLabelUsing(static function (FilamentSelect $component) use ($resolveLabel): ?string {
            $label = $resolveLabel($component);

            // A missing related record still has no label and must fail option validation.
            return $label ?? ($component->cachedSelectedRecord ? self::MISSING_LABEL : null);
        });
    }

    public function getOptionLabelFromRecord(Model $record): string
    {
        return $this->evaluate(
            $this->getOptionLabelFromRecordUsing,
            namedInjections: ['record' => $record],
            typedInjections: [Model::class => $record, $record::class => $record],
        ) ?? self::MISSING_LABEL;
    }

    private function fillMissingLabels(array $options): array
    {
        foreach ($options as $value => $label) {
            if (is_array($label)) {
                $options[$value] = $this->fillMissingLabels($label);
            } elseif ($label === null) {
                $options[$value] = self::MISSING_LABEL;
            }
        }

        return $options;
    }
}

<?php

namespace App\Filament\Concerns;

trait ResolvesTableNumberDefaults
{
    protected function resolveDefaultCurrency(): string
    {
        return $this->getTable()->getDefaultCurrency();
    }

    protected function resolveDefaultNumberLocale(): ?string
    {
        return $this->getTable()->getDefaultNumberLocale();
    }
}

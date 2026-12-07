<?php

namespace App\Filament\Infolists\Components;

use App\Filament\Concerns\FormatsDynamicNumbers;

class TextEntry extends \Filament\Infolists\Components\TextEntry
{
    use FormatsDynamicNumbers;

    protected function resolveDefaultCurrency(): string
    {
        return $this->getContainer()->getDefaultCurrency();
    }

    protected function resolveDefaultNumberLocale(): ?string
    {
        return $this->getContainer()->getDefaultNumberLocale();
    }
}

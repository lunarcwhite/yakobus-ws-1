<?php

namespace App\Filament\Tables\Columns\Summarizers;

use App\Filament\Concerns\FormatsDynamicNumbers;
use App\Filament\Concerns\ResolvesTableNumberDefaults;

class Count extends \Filament\Tables\Columns\Summarizers\Count
{
    use FormatsDynamicNumbers;
    use ResolvesTableNumberDefaults;
}

<?php

namespace App\Filament\Tables\Columns\Summarizers;

use App\Filament\Concerns\FormatsDynamicNumbers;
use App\Filament\Concerns\ResolvesTableNumberDefaults;

class Range extends \Filament\Tables\Columns\Summarizers\Range
{
    use FormatsDynamicNumbers;
    use ResolvesTableNumberDefaults;
}

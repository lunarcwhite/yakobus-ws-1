<?php

namespace App\Filament\Tables\Columns\Summarizers;

use App\Filament\Concerns\FormatsDynamicNumbers;
use App\Filament\Concerns\ResolvesTableNumberDefaults;

class Average extends \Filament\Tables\Columns\Summarizers\Average
{
    use FormatsDynamicNumbers;
    use ResolvesTableNumberDefaults;
}

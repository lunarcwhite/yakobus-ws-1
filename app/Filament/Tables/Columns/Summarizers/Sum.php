<?php

namespace App\Filament\Tables\Columns\Summarizers;

use App\Filament\Concerns\FormatsDynamicNumbers;
use App\Filament\Concerns\ResolvesTableNumberDefaults;

class Sum extends \Filament\Tables\Columns\Summarizers\Sum
{
    use FormatsDynamicNumbers;
    use ResolvesTableNumberDefaults;
}

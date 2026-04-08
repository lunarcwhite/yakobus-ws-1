<?php

namespace App\Filament\Helpers;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class DisplayBudgetWithJustifyContentHelper
{
    /**
     * @param  string|null  $fullString  Contoh: "Event : 1.000.000"
     * @param  string  $position  default | end
     */
    public static function render(?string $fullString, string $position = 'default'): HtmlString
    {
        $fullString = $fullString.'' ?? 'Event';

        if (Str::contains($fullString, ' : ')) {
            $title = Str::beforeLast($fullString, ' : ');
            $money = Str::afterLast($fullString, ' : ');
        } else {
            $title = $fullString;
            $money = '';
        }

        $justify = $position === 'end'
            ? 'flex-end'
            : 'space-between';

        $gap = $position === 'end'
            ? '8px'
            : '15px';

        return new HtmlString("
            <div style=\"
                display: flex;
                justify-content: {$justify};
                align-items: center;
                width: 100%;
                text-wrap: wrap;
                padding-right: 40px;
            \">
                <span style=\"
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                    text-wrap: wrap;
                    margin-right: {$gap};
                \">
                    {$title}
                </span>

                <span style=\"
                    font-weight: bold;
                    white-space: nowrap;
                    text-wrap: wrap;
                    flex-shrink: 0;
                \">
                    : {$money}
                </span>
            </div>
        ");
    }
}

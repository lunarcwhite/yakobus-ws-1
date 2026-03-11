<?php

namespace App\Slug;

use App\Models\Peran;

class PicProject
{
    public static function get(): ?string
    {
        $pic = "PIC Project";
        return $pic;
    }

    public static function getId()
    {
        $pic = static::get();
        return Peran::where('peran', $pic)->first()->value('id');
    }
}

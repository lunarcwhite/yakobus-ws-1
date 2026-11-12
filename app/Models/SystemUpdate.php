<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SystemUpdate extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['withdrawn' => 'boolean'];
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SystemUpdateRevision::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(SystemUpdateRead::class);
    }
}

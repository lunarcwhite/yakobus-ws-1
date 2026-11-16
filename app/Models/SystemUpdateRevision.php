<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemUpdateRevision extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['roles' => 'array', 'all_roles' => 'boolean', 'important' => 'boolean', 'substantive' => 'boolean', 'publish_at' => 'datetime', 'published_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function systemUpdate(): BelongsTo
    {
        return $this->belongsTo(SystemUpdate::class, 'system_update_id');
    }
}

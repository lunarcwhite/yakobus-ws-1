<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SsoLinkedAccount extends Model
{
    use HasFactory;

    protected $table = 'sso_linked_accounts';

    protected $fillable = [
        'local_user_id',
        'application_code',
        'linked_account_id',
        'issuer',
        'subject',
        'sso_name',
        'sso_email',
        'status',
        'linked_at',
        'unlinked_at',
        'last_synced_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'linked_at' => 'datetime',
            'unlinked_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'local_user_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'ACTIVE');
    }

    public function isActive(): bool
    {
        return $this->status === 'ACTIVE';
    }
}

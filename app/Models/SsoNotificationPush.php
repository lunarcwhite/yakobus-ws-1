<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SsoNotificationPush extends Model
{
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_SENT = 'SENT';
    public const STATUS_FAILED = 'FAILED';
    public const STATUS_RESOLVED = 'RESOLVED';

    protected $table = 'sso_notification_pushes';

    protected $fillable = [
        'external_id',
        'application_code',
        'notification_type',
        'recipient_user_id',
        'payload_hash',
        'status',
        'version',
        'attempts',
        'last_pushed_at',
        'resolved_at',
        'last_error',
        'last_response',
    ];

    protected function casts(): array
    {
        return [
            'recipient_user_id' => 'integer',
            'version' => 'integer',
            'attempts' => 'integer',
            'last_pushed_at' => 'datetime',
            'resolved_at' => 'datetime',
            'last_response' => 'array',
        ];
    }
}

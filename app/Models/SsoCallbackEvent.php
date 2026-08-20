<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SsoCallbackEvent extends Model
{
    use HasFactory;

    protected $table = 'sso_callback_events';

    protected $fillable = [
        'event_id',
        'event_type',
        'payload_hash',
        'status',
        'error_message',
        'received_at',
        'processed_at',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function isProcessed(): bool
    {
        return $this->status === 'PROCESSED';
    }
}

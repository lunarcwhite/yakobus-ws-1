<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanEventTambahanRiwayat extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'pengajuan_event_tambahan_riwayat';

    protected $guarded = ['id'];

    protected $casts = ['snapshot' => 'array'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \DomainException('Riwayat pengajuan tidak dapat diubah.'));
        static::deleting(fn () => throw new \DomainException('Riwayat pengajuan tidak dapat dihapus.'));
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

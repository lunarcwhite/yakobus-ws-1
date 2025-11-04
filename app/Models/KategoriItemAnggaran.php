<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriItemAnggaran extends Model
{
    protected $table = 'kategori_item_anggaran';

    protected $primaryKey = 'kode_kategori_item_anggaran';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'kode_kategori_item_anggaran',
        'nama_kategori_item_anggaran',
        'keterangan',
    ];

    // protected static function booted()
    // {
    //     static::creating(function ($model) {
    //         if (empty($model->kode_kategori_item_anggaran)) {

    //             $latest = self::orderByDesc('kode_kategori_item_anggaran')->first();
    //             $next = $latest ? (floatval(explode('-', $latest->kode_kategori_item_anggaran)[1]) + 0.01) : 11001.01;
    //             $model->kode_kategori_item_anggaran = "5-{$next}";
    //         }
    //     });
    // }

    public function itemAnggaran()
    {
        return $this->hasMany(ItemAnggaran::class, 'kategori_item_anggaran_id', 'id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KepalaUnit extends Model
{
    protected $table = 'kepala_unit';

    protected $fillable = [
            'id_organization',
            'id_employee',
            'user'
        ];

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}

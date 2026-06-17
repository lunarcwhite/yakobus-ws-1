<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EkstrakurikulerWs4 extends Model
{
    protected $table = 'ekstrakurikuler_ws4';

    protected $fillable = [
        'id_organization',
        'extracurricular_id',
        'extracurricular_name',
        'total_class',
        'school_year_id',
        'employee_id',
        'employee_name',
        'position',
    ];

    protected $casts = [
        'id_organization' => 'integer',
        'extracurricular_id' => 'integer',
        'total_class' => 'integer',
        'school_year_id' => 'integer',
        'employee_id' => 'string',
        'employee_name' => 'string',
        'position' => 'string',
    ];

    /**
     * Get the organization associated with this extracurricular.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }
}

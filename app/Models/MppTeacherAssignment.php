<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MppTeacherAssignment extends Model
{
    protected $table = 'mpp_teacher_assignments';

    protected $fillable = [
        'id_organization',
        'school_year_id',
        'employee_id',
        'employee_name',
        'job_position_id',
        'job_position_name',
        'is_vacant',
        'employee_main_branch',
        'employee_main_branch_id',
        'mpp_structurals',
        'mpp_pickets',
        'mpp_non_teachers',
    ];

    protected $casts = [
        'id_organization' => 'integer',
        'school_year_id' => 'integer',
        'employee_id' => 'integer',
        'job_position_id' => 'integer',
        'is_vacant' => 'boolean',
        'employee_main_branch_id' => 'integer',
        'mpp_structurals' => 'array',
        'mpp_pickets' => 'array',
        'mpp_non_teachers' => 'array',
    ];

    /**
     * Get the organization associated with this teacher assignment.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }

    /**
     * Get the employee associated with this teacher assignment.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_id');
    }
}


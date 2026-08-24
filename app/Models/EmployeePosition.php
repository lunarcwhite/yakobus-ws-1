<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePosition extends Model
{
    protected $table = 'employee_positions';

    protected $fillable = [
        'id_employee',
        'ws4_position_id',
        'job_position_id',
        'job_code',
        'job_name',
        'job_type',
        'job_level_id',
        'job_level_name',
        'school_year_id',
        'school_year_name',
        'branch_id',
        'branch_name',
        'mpp_status',
        'status',
        'definitive_status',
        'direct_supervisor',
        'appointment_base',
        'sk_document_no',
        'change_reason',
        'assignment_percentage',
        'is_additional',
        'effective_start',
        'effective_end',
        'position_notes',
    ];

    protected $casts = [
        'id_employee' => 'integer',
        'ws4_position_id' => 'integer',
        'job_position_id' => 'integer',
        'job_level_id' => 'integer',
        'school_year_id' => 'integer',
        'branch_id' => 'integer',
        'assignment_percentage' => 'integer',
        'is_additional' => 'boolean',
        'effective_start' => 'date',
        'effective_end' => 'date',
    ];

    /**
     * Get the employee that owns this position assignment.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }
}

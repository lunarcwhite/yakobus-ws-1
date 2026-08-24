<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ProgramOrganization extends Pivot
{
    protected $table = 'program_organization';

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization', 'id');
    }
}

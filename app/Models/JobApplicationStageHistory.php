<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records who moved an application between recruitment stages.
 */
class JobApplicationStageHistory extends Model
{
    protected $fillable = [
        'job_application_id',
        'changed_by',
        'old_stage',
        'new_stage',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}

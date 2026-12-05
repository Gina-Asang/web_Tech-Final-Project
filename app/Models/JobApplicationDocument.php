<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A private supporting document attached to one job application.
 */
class JobApplicationDocument extends Model
{
    protected $fillable = [
        'job_application_id',
        'document_type',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }
}

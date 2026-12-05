<?php

namespace App\Models; // this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Model; // Laravel's base Model class
use Illuminate\Database\Eloquent\Relations\BelongsTo; // type for "belongs to" links

// ApplicationStatusHistory = one line on an application's timeline,
// e.g. "Under review → Shortlisted, on 4 Dec, by the employer"
class ApplicationStatusHistory extends Model
{
    // Laravel would guess the table name "application_status_histories" (it adds an "s"),
    // so we tell it the real name
    protected $table = 'application_status_history';

    // columns we can fill in all at once
    protected $fillable = [
        'application_id', // which application changed
        'old_status',     // status before (empty for the first entry)
        'new_status',     // status after
        'changed_by',     // id of the user who made the change
    ];

    // the application this line belongs to
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class); // uses the application_id column
    }

    // the user who made the change (may be empty if that account was deleted)
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by'); // the column is called changed_by, not user_id
    }

    // the colour of the dot on the timeline, reusing Application's badge colours
    public function colour(): string
    {
        return Application::STATUS_COLOURS[$this->new_status] ?? 'text-bg-secondary';
    }

    // the new status as nice text, reusing the labels from Application
    public function newStatusLabel(): string
    {
        return Application::STATUSES[$this->new_status] ?? $this->new_status;
    }
}

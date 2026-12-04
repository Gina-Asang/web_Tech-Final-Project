<?php

namespace App\Models; // this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Model; // Laravel's base Model class
use Illuminate\Database\Eloquent\Relations\BelongsTo; // type for "belongs to" links
use Illuminate\Database\Eloquent\Relations\HasMany; // type for "has many" links
use Illuminate\Support\Facades\DB; // lets us run several database changes as one "all or nothing" step

// Application = one person applying for one job. It is linked to the applications table.
class Application extends Model
{
    // every status an application can have; key = saved in the database, value = shown to people
    public const STATUSES = [
        'submitted'    => 'Submitted',
        'under_review' => 'Under review',
        'shortlisted'  => 'Shortlisted',
        'interview'    => 'Interview',
        'hired'        => 'Hired',
        'rejected'     => 'Rejected',
        'withdrawn'    => 'Withdrawn',
    ];

    // which status the EMPLOYER may move an application to, from each status.
    // anything not in the list is blocked, e.g. you can't go from "rejected" back to "interview".
    // hired, rejected and withdrawn are final, so they have an empty list.
    public const EMPLOYER_TRANSITIONS = [
        'submitted'    => ['under_review', 'shortlisted', 'rejected'],
        'under_review' => ['shortlisted', 'interview', 'rejected'],
        'shortlisted'  => ['interview', 'hired', 'rejected'],
        'interview'    => ['hired', 'rejected'],
        'hired'        => [],
        'rejected'     => [],
        'withdrawn'    => [],
    ];

    // columns we can fill in all at once.
    // employer_notes is NOT here on purpose: it can only be set deliberately, one field at a time.
    protected $fillable = [
        'opportunity_id', // which job
        'user_id',        // who applied
        'cv_path',        // where their CV file is stored
        'cover_letter',   // their message to the employer
        'status',         // one of STATUSES
    ];

    // columns that are left out whenever an application is turned into JSON (data sent to the browser).
    // this is a safety net so the private employer notes can't leak to the applicant by accident.
    protected $hidden = [
        'employer_notes',
        'cv_path', // the browser never needs the real file location; we serve CVs through a checked route
    ];

    // the job this application is for
    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class); // uses the opportunity_id column
    }

    // the person who applied
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id'); // uses the user_id column
    }

    // the timeline of status changes, oldest first (so it reads top to bottom)
    public function statusHistory(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class)->oldest()->orderBy('id');
    }

    // the status as nice text, e.g. "under_review" -> "Under review"
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    // the Bootstrap colour class for each status badge ("text-bg-..." = coloured background with readable text)
    public const STATUS_COLOURS = [
        'submitted'    => 'text-bg-secondary',
        'under_review' => 'text-bg-info',
        'shortlisted'  => 'text-bg-primary',
        'interview'    => 'text-bg-warning',
        'hired'        => 'text-bg-success',
        'rejected'     => 'text-bg-danger',
        'withdrawn'    => 'text-bg-dark',
    ];

    // the colour class for this application's badge
    public function statusColour(): string
    {
        return self::STATUS_COLOURS[$this->status] ?? 'text-bg-secondary';
    }

    // true if the employer is allowed to move this application to $newStatus
    public function employerCanChangeTo(string $newStatus): bool
    {
        return in_array($newStatus, self::EMPLOYER_TRANSITIONS[$this->status] ?? [], true);
    }

    // true if the applicant can still withdraw (only while no final decision has been made)
    public function canBeWithdrawn(): bool
    {
        return ! in_array($this->status, ['hired', 'rejected', 'withdrawn'], true);
    }

    // change the status AND write a history row, as one "all or nothing" step (a "transaction"):
    // if either save fails, neither is kept, so the status and the timeline never disagree.
    // the controller must check employerCanChangeTo() / canBeWithdrawn() BEFORE calling this.
    public function changeStatus(string $newStatus, ?User $changedBy): void
    {
        DB::transaction(function () use ($newStatus, $changedBy) {
            $oldStatus = $this->status; // remember what it was before

            $this->update(['status' => $newStatus]); // save the new status

            $this->statusHistory()->create([ // add a line to the timeline
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'changed_by' => $changedBy?->id, // "?->" = use the id if there is a user, otherwise null
            ]);
        });
    }
}

<?php

namespace App\Models; // this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Builder; // type for database queries
use Illuminate\Database\Eloquent\Model; // Laravel's base Model class
use Illuminate\Database\Eloquent\Relations\BelongsTo; // type for "belongs to" links
use Illuminate\Database\Eloquent\Relations\HasMany; // type for "has many" links

// Opportunity = one job advert. It is linked to the opportunities table.
// (we don't call it "Job" because Laravel already uses that name for background tasks)
class Opportunity extends Model
{
    // the kinds of job allowed; key = what we save in the database, value = what people see
    public const TYPES = [
        'full_time'  => 'Full-time',
        'part_time'  => 'Part-time',
        'internship' => 'Internship',
        'temporary'  => 'Temporary',
        'freelance'  => 'Freelance',
    ];

    // where the work happens
    public const ARRANGEMENTS = [
        'on_site' => 'On-site',
        'remote'  => 'Remote',
        'hybrid'  => 'Hybrid',
    ];

    // how experienced the applicant should be (optional on a job)
    public const EXPERIENCE_LEVELS = [
        'entry'  => 'Entry level',
        'mid'    => 'Mid level',
        'senior' => 'Senior',
    ];

    // the stages a job advert can be in
    public const STATUSES = [
        'draft'  => 'Draft',  // saved but not shown to the public yet
        'active' => 'Active', // published, people can apply
        'closed' => 'Closed', // the employer stopped taking applications
    ];

    // columns we can fill in all at once (anything not listed here is protected)
    protected $fillable = [
        'user_id',          // the employer who posted it
        'title',            // job title
        'opportunity_type', // one of TYPES
        'description',      // what the job is about
        'responsibilities', // what the person will do
        'required_skills',  // skills needed
        'qualifications',   // certificates or degrees needed
        'experience_level', // one of EXPERIENCE_LEVELS
        'location',         // town or city
        'work_arrangement', // one of ARRANGEMENTS
        'compensation_min', // lowest pay
        'compensation_max', // highest pay
        'deadline',         // last day to apply
        'status',           // one of STATUSES
    ];

    // "casting" = turning raw database text into a handier PHP type when we read it
    protected function casts(): array
    {
        return [
            'deadline' => 'date',                // becomes a date object, so we can compare and format it
            'compensation_min' => 'decimal:2',   // always 2 decimal places, e.g. "1500.00"
            'compensation_max' => 'decimal:2',
        ];
    }

    // the user (business account) who posted this job
    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id'); // uses the user_id column
    }

    // every application sent for this job
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class); // uses applications.opportunity_id
    }

    // Opportunity::open() -> only jobs people can still apply for:
    // published (active) AND the deadline is today or later
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', 'active')
              ->whereDate('deadline', '>=', now()->toDateString()); // today counts as still open
    }

    // true if this one job is still taking applications (same rule as scopeOpen above)
    public function isOpen(): bool
    {
        return $this->status === 'active' && $this->deadline->endOfDay()->isFuture();
    }

    // true if the deadline has passed (we work this out from the date,
    // so no one has to remember to switch jobs to "expired" by hand)
    public function isExpired(): bool
    {
        return $this->deadline->endOfDay()->isPast();
    }

    // a status label that also says "Expired" when an active job's deadline has passed
    public function statusLabel(): string
    {
        if ($this->status === 'active' && $this->isExpired()) {
            return 'Expired';
        }

        return self::STATUSES[$this->status] ?? ucfirst($this->status); // fall back to the raw word
    }

    // nice labels for the page, e.g. "full_time" -> "Full-time"
    public function typeLabel(): string
    {
        return self::TYPES[$this->opportunity_type] ?? $this->opportunity_type;
    }

    public function arrangementLabel(): string
    {
        return self::ARRANGEMENTS[$this->work_arrangement] ?? $this->work_arrangement;
    }

    // the pay as nice text: "GH₵1,500 – GH₵2,500", "From GH₵1,500", "Up to GH₵2,500" or "Not stated"
    public function formattedCompensation(): string
    {
        $min = $this->compensation_min; // may be null
        $max = $this->compensation_max; // may be null

        if ($min === null && $max === null) {
            return 'Not stated'; // the employer didn't give a salary
        }

        // turn a number into "GH₵1,500" (hiding ".00" on whole numbers, like Service does)
        $money = function ($value): string {
            $decimals = fmod((float) $value, 1) == 0 ? 0 : 2;
            return 'GH₵' . number_format((float) $value, $decimals);
        };

        if ($min !== null && $max !== null) {
            return $min == $max ? $money($min) : $money($min) . ' – ' . $money($max); // one amount or a range
        }

        return $min !== null ? 'From ' . $money($min) : 'Up to ' . $money($max); // only one end given
    }
}

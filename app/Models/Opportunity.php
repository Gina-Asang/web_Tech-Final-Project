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

    // the status buttons an employer can press, and what each one is allowed to do.
    //   'from' = the status the job must have NOW for the button to work
    //   'to'   = the status it changes to
    // anything else (e.g. closed -> draft) is refused by OpportunityController@updateStatus.
    public const STATUS_ACTIONS = [
        'publish' => ['from' => ['draft'],  'to' => 'active', 'label' => 'Publish'],
        'close'   => ['from' => ['active'], 'to' => 'closed', 'label' => 'Close applications'],
        'reopen'  => ['from' => ['closed'], 'to' => 'active', 'label' => 'Reopen'],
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

    // the choices for the "Closing within" filter: number of days => label
    public const CLOSING_WITHIN = [
        7  => 'Next 7 days',
        14 => 'Next 14 days',
        30 => 'Next 30 days',
    ];

    // the choices for "Sort by"
    public const SORTS = [
        'newest'   => 'Newest first',
        'deadline' => 'Closing soonest',
        'pay_high' => 'Highest pay',
    ];

    // Opportunity::filter([...]) -> applies the search filters from the URL.
    // used by BOTH the web page and the API, so the two can never give different results.
    // any value that isn't one of our allowed choices is simply ignored (never trust the URL).
    public function scopeFilter(Builder $query, array $filters): void
    {
        // keyword: matches the title, description, skills, or the company's name
        if (! empty($filters['search'])) {
            $search = trim($filters['search']); // the words the user typed, without extra spaces
            $query->where(function ($q) use ($search) { // brackets so the "or"s only apply inside here
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('required_skills', 'like', "%{$search}%")
                  // whereHas = "where the linked row matches": employer -> their business profile -> company name
                  ->orWhereHas('employer.businessProfile', fn ($b) => $b->where('organisation_name', 'like', "%{$search}%"));
            });
        }

        // job type, e.g. "internship" (only if it is one of TYPES)
        if (array_key_exists($filters['opportunity_type'] ?? '', self::TYPES)) {
            $query->where('opportunity_type', $filters['opportunity_type']);
        }

        // work arrangement, e.g. "remote" (only if it is one of ARRANGEMENTS)
        if (array_key_exists($filters['work_arrangement'] ?? '', self::ARRANGEMENTS)) {
            $query->where('work_arrangement', $filters['work_arrangement']);
        }

        // location: "Accra" also matches "Airport City, Accra"
        if (! empty($filters['location'])) {
            $query->where('location', 'like', '%' . trim($filters['location']) . '%');
        }

        // closing within N days: the deadline is between today and today + N
        // (the open() scope already removes jobs whose deadline has passed)
        $days = (int) ($filters['closing_within'] ?? 0); // (int) turns "7" into 7, and rubbish into 0
        if (array_key_exists($days, self::CLOSING_WITHIN)) {
            $query->whereDate('deadline', '<=', now()->addDays($days)->toDateString());
        }
    }

    // Opportunity::sortBy('deadline') -> puts the results in order
    public function scopeSortBy(Builder $query, ?string $sort): void
    {
        if ($sort === 'deadline') {
            $query->orderBy('deadline')->latest(); // soonest deadline first; same day -> newest first
        } elseif ($sort === 'pay_high') {
            // jobs with no pay go last; the rest by their best pay (max, or min if no max given)
            $query->orderByRaw('COALESCE(compensation_max, compensation_min) IS NULL')
                  ->orderByRaw('COALESCE(compensation_max, compensation_min) DESC');
            // COALESCE(a, b) = "use a, but if a is empty use b"
        } else {
            $query->latest(); // newest first (the default)
        }
    }

    // the company name to show on the page: the business profile's name,
    // or the employer's own name if they haven't filled in a profile yet
    public function companyName(): string
    {
        return $this->employer?->businessProfile?->organisation_name ?? $this->employer?->name ?? 'Unknown employer';
    }

    // friendly deadline text: "Closes today", "Closes tomorrow", "Closes in 5 days" or "Closed on 3 Dec 2026"
    public function deadlineText(): string
    {
        // whole days from today to the deadline (negative if it has passed). false = keep the minus sign
        $days = (int) now()->startOfDay()->diffInDays($this->deadline->copy()->startOfDay(), false);

        return match (true) {
            $days < 0   => 'Closed on ' . $this->deadline->format('j M Y'),
            $days === 0 => 'Closes today',
            $days === 1 => 'Closes tomorrow',
            default     => 'Closes in ' . $days . ' days',
        };
    }

    // true if the deadline is within the next 3 days (the card shows it in orange as a warning)
    public function closingSoon(): bool
    {
        return $this->isOpen() && $this->deadline->lte(now()->addDays(3)->endOfDay());
    }

    // the status buttons that make sense for this job right now, e.g. a draft only gets "publish"
    public function availableActions(): array
    {
        // array_filter keeps only the actions whose 'from' list contains the job's current status
        return array_filter(self::STATUS_ACTIONS, fn ($action) => in_array($this->status, $action['from'], true));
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

    // which tab this job belongs to on the employer dashboard: draft, open, closed or expired.
    // "expired" isn't saved in the database; it's an active job whose deadline has passed.
    public function dashboardGroup(): string
    {
        if ($this->status === 'active') {
            return $this->isExpired() ? 'expired' : 'open';
        }

        return $this->status; // 'draft' or 'closed'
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

<?php

namespace App\Models; // this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Builder; // type for database queries
use Illuminate\Database\Eloquent\Model; // Laravel's base Model class
use Illuminate\Database\Eloquent\Relations\BelongsTo; // type for "belongs to" links
use Illuminate\Database\Eloquent\Relations\HasMany; // type for "has many" links

class Service extends Model // Service is linked to the services table
{
    public const AVAILABILITY_DAYS = [
        'mon' => 'Monday',
        'tue' => 'Tuesday',
        'wed' => 'Wednesday',
        'thu' => 'Thursday',
        'fri' => 'Friday',
        'sat' => 'Saturday',
        'sun' => 'Sunday',
    ];

    // columns we can fill in all at once
    protected $fillable = [
        'user_id',      // the provider
        'category_id',  // the category
        'title',        // service name
        'description',  // about the service
        'price_type',   // fixed, starting_from, hourly or negotiable
        'price',        // the price
        'location',     // where they work
        'contact_phone', // optional phone number customers can call
        'availability', // when they work
        'status',       // draft, active or paused
    ];

    // the user who offers this service
    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id'); // uses the user_id column
    }

    // the category this service is in
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class); // uses the category_id column
    }

    // the pictures for this service
    public function images(): HasMany
    {
        return $this->hasMany(ServiceImage::class)->orderBy('sort_order'); // lowest sort_order first
    }

    // the reviews written about this service (all of them, visible and hidden)
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class); // uses the service_id column on the reviews table
    }

    // the average star rating, using only visible reviews; returns 0 when there are none
    public function averageRating(): float
    {
        // visible() is the scope on Review; avg('rating') asks the database for the mean
        // (float) turns null (no reviews) into 0.0; round(..., 1) gives e.g. 4.3
        return round((float) $this->reviews()->visible()->avg('rating'), 1);
    }

    // how many visible reviews this service has (hidden ones are not counted)
    public function reviewCount(): int
    {
        return $this->reviews()->visible()->count(); // COUNT(*) done by the database
    }

    // Service::active() -> only services with status "active"
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'active');
    }

    // Service::filter([...]) -> applies the search filters from the URL
    // used by both the web page and the API, so they always match
    public function scopeFilter(Builder $query, array $filters): void
    {
        // keyword: matches title, description, category name or provider name
        if (! empty($filters['search'])) {
            $search = $filters['search']; // the word the user typed
            $query->where(function ($q) use ($search) { // brackets so the "or"s only apply here
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"))  // category name
                  ->orWhereHas('provider', fn ($p) => $p->where('name', 'like', "%{$search}%")); // provider name
            });
        }

        // category filter
        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']); // only this category
        }

        // location filter: e.g. "Accra" matches "East Legon, Accra"
        if (! empty($filters['location'])) {
            $query->where('location', 'like', '%' . $filters['location'] . '%');
        }

        // lowest price (ignored if it is not a number)
        if (is_numeric($filters['min_price'] ?? null)) {
            $query->where('price', '>=', $filters['min_price']);
        }

        // highest price (ignored if it is not a number)
        if (is_numeric($filters['max_price'] ?? null)) {
            $query->where('price', '<=', $filters['max_price']);
        }
    }

    // Service::sortBy('price_low') -> puts the results in order
    public function scopeSortBy(Builder $query, ?string $sort): void
    {
        if ($sort === 'price_low') {
            $query->orderByRaw('price IS NULL')->orderBy('price', 'asc'); // cheapest first, negotiable last
        } elseif ($sort === 'price_high') {
            $query->orderByRaw('price IS NULL')->orderBy('price', 'desc'); // most expensive first, negotiable last
        } else {
            $query->latest(); // newest first (the default)
        }
    }

    // the price as nice text for the details page, based on price_type:
    // fixed -> "GH₵250", starting_from -> "From GH₵250", hourly -> "GH₵80 / hour", negotiable -> "Negotiable"
    public function formattedPrice(): string
    {
        // negotiable, or no price saved -> nothing to show but "Negotiable"
        if ($this->price_type === 'negotiable' || $this->price === null) {
            return 'Negotiable';
        }

        // hide ".00" on whole numbers: 250.00 -> "250", 99.50 -> "99.50"
        $decimals = fmod((float) $this->price, 1) == 0 ? 0 : 2;
        $amount = 'GH₵' . number_format((float) $this->price, $decimals);

        return match ($this->price_type) {
            'starting_from' => 'From ' . $amount,
            'hourly' => $amount . ' / hour',
            default => $amount, // fixed
        };
    }

    /**
     * Store structured days and hours in the existing availability column.
     * Its compact JSON value fits the current varchar(255), so no schema change is needed.
     */
    public static function encodeAvailability(array $days, string $start, string $end): string
    {
        $orderedDays = array_values(array_filter(
            array_keys(self::AVAILABILITY_DAYS),
            fn (string $day) => in_array($day, $days, true)
        ));

        return (string) json_encode([
            'schema' => 'skillconnect.availability.v1',
            'days' => $orderedDays,
            'start' => $start,
            'end' => $end,
        ]);
    }

    /**
     * Return the form-ready schedule, including a best-effort conversion for old text values.
     * Unknown legacy text is retained for display instead of being silently discarded.
     */
    public function availabilitySchedule(): array
    {
        $raw = trim((string) $this->availability);
        $stored = json_decode($raw, true);

        if (
            is_array($stored)
            && ($stored['schema'] ?? null) === 'skillconnect.availability.v1'
            && is_array($stored['days'] ?? null)
            && $this->isValidAvailabilityTime((string) ($stored['start'] ?? ''))
            && $this->isValidAvailabilityTime((string) ($stored['end'] ?? ''))
            && (string) $stored['start'] < (string) $stored['end']
        ) {
            $days = array_values(array_intersect(array_keys(self::AVAILABILITY_DAYS), $stored['days']));
            if ($days) {
                return [
                    'days' => $days,
                    'start_time' => $stored['start'],
                    'end_time' => $stored['end'],
                    'legacy' => null,
                ];
            }
        }

        return $this->parseLegacyAvailability($raw);
    }

    /**
     * Show human-readable availability on service cards and details.
     */
    public function formattedAvailability(): ?string
    {
        if (! filled($this->availability)) {
            return null;
        }

        $schedule = $this->availabilitySchedule();
        if ($schedule['days'] && $schedule['start_time'] && $schedule['end_time']) {
            $days = array_map(
                fn (string $day) => self::AVAILABILITY_DAYS[$day],
                $schedule['days']
            );

            return implode(', ', $days) . ' · '
                . $this->formatAvailabilityTime($schedule['start_time'])
                . ' – '
                . $this->formatAvailabilityTime($schedule['end_time']);
        }

        return (string) $this->availability;
    }

    private function parseLegacyAvailability(string $raw): array
    {
        $result = ['days' => [], 'start_time' => '', 'end_time' => '', 'legacy' => $raw ?: null];
        if ($raw === '') {
            return $result;
        }

        $aliases = [
            'mon' => 'mon', 'monday' => 'mon',
            'tue' => 'tue', 'tues' => 'tue', 'tuesday' => 'tue',
            'wed' => 'wed', 'wednesday' => 'wed',
            'thu' => 'thu', 'thur' => 'thu', 'thurs' => 'thu', 'thursday' => 'thu',
            'fri' => 'fri', 'friday' => 'fri',
            'sat' => 'sat', 'saturday' => 'sat',
            'sun' => 'sun', 'sunday' => 'sun',
        ];
        $dayOrder = array_keys(self::AVAILABILITY_DAYS);

        if (preg_match('/\b(mon(?:day)?|tue(?:sday)?|wed(?:nesday)?|thu(?:rsday)?|fri(?:day)?|sat(?:urday)?|sun(?:day)?)\s*(?:-|–|to)\s*(mon(?:day)?|tue(?:sday)?|wed(?:nesday)?|thu(?:rsday)?|fri(?:day)?|sat(?:urday)?|sun(?:day)?)\b/i', $raw, $range)) {
            $first = $aliases[mb_strtolower($range[1])] ?? null;
            $last = $aliases[mb_strtolower($range[2])] ?? null;
            if ($first !== null && $last !== null) {
                $firstIndex = array_search($first, $dayOrder, true);
                $lastIndex = array_search($last, $dayOrder, true);
                $result['days'] = $lastIndex >= $firstIndex
                    ? array_slice($dayOrder, $firstIndex, $lastIndex - $firstIndex + 1)
                    : array_merge(array_slice($dayOrder, $firstIndex), array_slice($dayOrder, 0, $lastIndex + 1));
            }
        } else {
            preg_match_all('/\b(monday|tuesday|wednesday|thursday|friday|saturday|sunday|mon|tues?|wed|thur?s?|fri|sat|sun)\b/i', $raw, $matches);
            foreach ($matches[1] as $token) {
                $day = $aliases[mb_strtolower($token)] ?? null;
                if ($day !== null && ! in_array($day, $result['days'], true)) {
                    $result['days'][] = $day;
                }
            }
            usort($result['days'], fn (string $a, string $b) => array_search($a, $dayOrder, true) <=> array_search($b, $dayOrder, true));
        }

        if (preg_match_all('/\b(\d{1,2})(?::(\d{2}))?\s*(am|pm)\b/i', $raw, $times, PREG_SET_ORDER) >= 2 && count($result['days']) > 0) {
            $normalized = [];
            foreach (array_slice($times, 0, 2) as $time) {
                $hour = (int) $time[1];
                $minute = (int) ($time[2] ?? 0);
                if ($hour < 1 || $hour > 12 || $minute > 59) {
                    return $result;
                }
                $hour %= 12;
                if (mb_strtolower($time[3]) === 'pm') {
                    $hour += 12;
                }
                $normalized[] = sprintf('%02d:%02d', $hour, $minute);
            }

            if ($normalized[0] < $normalized[1]) {
                $result['start_time'] = $normalized[0];
                $result['end_time'] = $normalized[1];
                $result['legacy'] = null;
            }
        }

        return $result;
    }

    private function formatAvailabilityTime(string $time): string
    {
        return date('g:i A', strtotime($time));
    }

    private function isValidAvailabilityTime(string $time): bool
    {
        if (! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
            return false;
        }

        return true;
    }
}

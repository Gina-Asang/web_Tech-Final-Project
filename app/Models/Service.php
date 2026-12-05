<?php

namespace App\Models; // this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Builder; // type for database queries
use Illuminate\Database\Eloquent\Model; // Laravel's base Model class
use Illuminate\Database\Eloquent\Relations\BelongsTo; // type for "belongs to" links
use Illuminate\Database\Eloquent\Relations\HasMany; // type for "has many" links

class Service extends Model // Service is linked to the services table
{
    // columns we can fill in all at once
    protected $fillable = [
        'user_id',      // the provider
        'category_id',  // the category
        'title',        // service name
        'description',  // about the service
        'price_type',   // fixed, starting_from, hourly or negotiable
        'price',        // the price
        'location',     // where they work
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
}

<?php

namespace App\Models; // this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Model; // Laravel's base Model class
use Illuminate\Database\Eloquent\Builder; // type for database queries (used by the scope)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // type for "belongs to" links

class Review extends Model // Review is linked to the reviews table (Laravel guesses the name from the class)
{
    // columns we can fill in all at once (mass assignment), e.g. Review::create([...])
    protected $fillable = [
        'service_id',  // the service being reviewed
        'reviewer_id', // the user who wrote the review
        'provider_id', // the user who offers the service
        'booking_id',  // the booking this review is for (no foreign key yet, see migration TODO)
        'rating',      // 1 to 5 stars
        'comment',     // the written review
        'status',      // visible or hidden
    ];

    // the service this review is about
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class); // uses the service_id column
    }

    // the user who wrote the review
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id'); // column is reviewer_id, not the default user_id
    }

    // the user who offers the reviewed service
    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id'); // column is provider_id, not the default user_id
    }

    // Review::visible() -> only reviews with status "visible" (same idea as Service::active())
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', 'visible'); // hidden reviews are left out
    }
}

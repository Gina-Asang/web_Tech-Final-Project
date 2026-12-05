<?php

namespace App\Models; // this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Model; // Laravel's base Model class
use Illuminate\Database\Eloquent\Builder; // type for database queries (used by the scope)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // type for "belongs to" links
use App\Models\Service; // the Service model (needed for the type hints below)
use App\Models\User; // the User model (needed for the type hints below)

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

    // userHasReviewed() - true if this user has already written a review for this service.
    // Used by userCanReview() below AND by the details page (to show the "already reviewed" note).
    public static function userHasReviewed(?User $user, Service $service): bool
    {
        if ($user === null) { // a guest cannot have reviewed anything
            return false; // so the answer is "no"
        }

        return static::where('service_id', $service->id) // look at this service's reviews...
            ->where('reviewer_id', $user->id)            // ...written by this user (any status, even hidden)
            ->exists();                                  // exists() = SELECT 1 ... LIMIT 1, true or false
    }

    // userCanReview() - THE ONE PLACE that decides if a user may write a review for a service.
    // The controller (server-side check) and the Blade page (show/hide the form) both call it,
    // so the rule can never be different in two places.
    public static function userCanReview(?User $user, Service $service): bool
    {
        if ($user === null) { // rule 0: must be signed in
            return false;
        }

        if ($service->status !== 'active') { // rule 1: the service must be active (not draft or paused)
            return false;
        }

        if ((int) $service->user_id === (int) $user->id) { // rule 2: you cannot review your own service
            return false;                                  // (int) casts so "3" and 3 compare equal
        }

        if (static::userHasReviewed($user, $service)) { // rule 3: only one review per user per service
            return false;
        }

        // TODO (after Person 4's bookings table is merged): ALSO require a COMPLETED booking here, e.g.
        //   $booking = Booking::where('service_id', $service->id)
        //       ->where('customer_id', $user->id)   // (use whatever column name their table has)
        //       ->where('status', 'completed')
        //       ->doesntHave('review')              // that booking has no review yet
        //       ->first();
        //   if (! $booking) { return false; }
        // Then store() must save that booking's id in reviews.booking_id (no longer null) and the
        // unique index on booking_id will guarantee one review per booking.
        // Also add the real foreign key in the migration (see the TODO there).

        return true; // every rule passed
    }
}

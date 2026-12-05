<?php

namespace App\Models; // this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Model; // Laravel's base Model class
use Illuminate\Database\Eloquent\Builder; // type for database queries (used by the scope)
use Illuminate\Database\Eloquent\Relations\BelongsTo; // type for "belongs to" links
use App\Models\Service; // the Service model (needed for the type hints below)
use App\Models\User; // the User model (needed for the type hints below)

class Review extends Model // Review is linked to the reviews table (Laravel guesses the name from the class)
{  // the class body starts here
    // columns we can fill in all at once (mass assignment), e.g. Review::create([...])
    protected $fillable = [  // $fillable = the columns that may be filled in all at once; any other column is ignored (a safety rule)
        'service_id',  // the service being reviewed
        'reviewer_id', // the user who wrote the review
        'provider_id', // the user who offers the service
        'booking_id',  // the booking this review is for (no foreign key yet, see migration TODO)
        'rating',      // 1 to 5 stars
        'comment',     // the written review
        'status',      // visible or hidden
    ];  // end of the fillable list

    // the service this review is about
    public function service(): BelongsTo  // a relationship method; ': BelongsTo' says it returns a 'belongs to' link
    {  // start of this method
        return $this->belongsTo(Service::class); // uses the service_id column
    }  // end of service()

    // the user who wrote the review
    public function reviewer(): BelongsTo  // a relationship method: one review belongs to one writer (a User)
    {  // start of this method
        return $this->belongsTo(User::class, 'reviewer_id'); // column is reviewer_id, not the default user_id
    }  // end of reviewer()

    // the user who offers the reviewed service
    public function provider(): BelongsTo  // a relationship method: one review belongs to one provider (a User)
    {  // start of this method
        return $this->belongsTo(User::class, 'provider_id'); // column is provider_id, not the default user_id
    }  // end of provider()

    // Review::visible() -> only reviews with status "visible" (same idea as Service::active())
    public function scopeVisible(Builder $query): void  // a 'scope': Laravel lets us call it as Review::visible() (the word 'scope' is dropped); ': void' = it returns nothing
    {  // start of this method
        $query->where('status', 'visible'); // hidden reviews are left out
    }  // end of scopeVisible()

    // userHasReviewed() - true if this user has already written a review for this service.
    // Used by userCanReview() below AND by the details page (to show the "already reviewed" note).
    public static function userHasReviewed(?User $user, Service $service): bool  // static = call it without making a Review object; '?User' = a User or null (a guest); returns true or false
    {  // start of this method
        if ($user === null) { // a guest cannot have reviewed anything
            return false; // so the answer is "no"
        }  // end of the guest check

        return static::where('service_id', $service->id) // look at this service's reviews...
            ->where('reviewer_id', $user->id)            // ...written by this user (any status, even hidden)
            ->exists();                                  // exists() = SELECT 1 ... LIMIT 1, true or false
    }  // end of userHasReviewed()

    // userCanReview() - THE ONE PLACE that decides if a user may write a review for a service.
    // The controller (server-side check) and the Blade page (show/hide the form) both call it,
    // so the rule can never be different in two places.
    public static function userCanReview(?User $user, Service $service): bool  // same idea: static, takes a User (or null) and a Service, and returns true or false
    {  // start of this method
        if ($user === null) { // rule 0: must be signed in
            return false;  // a guest may not review
        }  // end of rule 0

        if ($service->status !== 'active') { // rule 1: the service must be active (not draft or paused)
            return false;  // a service that is not active may not be reviewed
        }  // end of rule 1

        if ((int) $service->user_id === (int) $user->id) { // rule 2: you cannot review your own service
            return false;                                  // (int) casts so "3" and 3 compare equal
        }  // end of rule 2

        if (static::userHasReviewed($user, $service)) { // rule 3: only one review per user per service
            return false;  // this user already reviewed this service, so a second review is not allowed
        }  // end of rule 3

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
    }  // end of userCanReview()
}  // end of the class

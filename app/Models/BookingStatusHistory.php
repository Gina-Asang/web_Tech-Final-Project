<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row each time a booking status changes.
 * The bookings table keeps the current status. This table keeps the trail
 * (who changed it, from which status, to which status) so neither side can
 * quietly overwrite the story of the request.
 */
class BookingStatusHistory extends Model
{
    protected $fillable = ['booking_id', 'changed_by', 'old_status', 'new_status'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}

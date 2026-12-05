<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's request for one service.
 *
 * customer_id is the person who asked. provider_id is the user who owns the
 * service. status starts as pending because sending the form does not confirm
 * the work. Each change is also stored in booking_status_histories.
 */
class Booking extends Model
{
    protected $fillable = [
        'customer_id', 'provider_id', 'service_id', 'requested_at',
        'location', 'description', 'reference_image', 'status', 'accepted_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'accepted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    // Every status change, newest first, with the user who made it.
    public function statusHistory()
    {
        return $this->hasMany(BookingStatusHistory::class)->with('changedBy')->latest();
    }

    public function referenceImageUrl(): ?string
    {
        if (! $this->reference_image) {
            return null;
        }

        return route('bookings.reference-image', $this);
    }
}

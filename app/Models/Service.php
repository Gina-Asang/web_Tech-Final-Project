<?php

namespace App\Models; // this file lives in the App\Models folder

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
}

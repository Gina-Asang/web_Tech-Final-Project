<?php

namespace App\Models; // this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Model; // Laravel's base Model class
use Illuminate\Database\Eloquent\Relations\BelongsTo; // type for "belongs to" links

class ServiceImage extends Model // ServiceImage is linked to the service_images table
{
    // columns we can fill in all at once
    protected $fillable = [
        'service_id', // the service this image is for
        'path',       // where the image file is saved
        'sort_order', // the order it shows in
    ];

    // the service this image belongs to
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class); // uses the service_id column
    }

    // the full web address of the image
    // full links (https://...) are used as they are; other paths are files in storage/app/public
    public function url(): string
    {
        return str_starts_with($this->path, 'http')
            ? $this->path
            : asset('storage/' . ltrim($this->path, '/'));
    }
}

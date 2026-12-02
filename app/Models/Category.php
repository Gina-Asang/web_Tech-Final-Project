<?php

namespace App\Models; // tells Laravel this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Model; // brings in Laravel's base Model class
use Illuminate\Database\Eloquent\Relations\HasMany; // type for "has many" links

class Category extends Model // Category is a model linked to the "categories" table
{
    // $fillable lists the columns we are allowed to fill in all at once (e.g. Category::create([...]))
    // any column not listed here is protected and will be ignored
    protected $fillable = [
        'name',        // the category name, e.g. Plumbing
        'type',        // informal or formal
        'description', // a short sentence describing the category
        'is_active',   // true = shown on the website, false = hidden
    ];

    // all the services in this category
    public function services(): HasMany
    {
        return $this->hasMany(Service::class); // uses the category_id column in services
    }
}

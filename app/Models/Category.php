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

    // a Bootstrap Icons name for each category (used on the cards and chips)
    public const ICONS = [
        'Hair & Beauty'            => 'bi-scissors',
        'Home Repairs'             => 'bi-hammer',
        'Plumbing'                 => 'bi-droplet-half',
        'Electrical Work'          => 'bi-lightning-charge',
        'Catering & Cooking'       => 'bi-egg-fried',
        'Tailoring & Fashion'      => 'bi-rulers',
        'Cleaning Services'        => 'bi-stars',
        'Graphic Design'           => 'bi-palette',
        'Tutoring'                 => 'bi-mortarboard',
        'Web Development'          => 'bi-code-slash',
        'Photography'              => 'bi-camera',
        'Accounting & Bookkeeping' => 'bi-calculator',
    ];

    // this category's icon; a briefcase if it isn't in the list
    public function icon(): string
    {
        return self::ICONS[$this->name] ?? 'bi-briefcase';
    }

    // all the services in this category
    public function services(): HasMany
    {
        return $this->hasMany(Service::class); // uses the category_id column in services
    }
}

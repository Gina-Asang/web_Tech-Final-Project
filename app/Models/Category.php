<?php

namespace App\Models; // tells Laravel this file lives in the App\Models folder

use Illuminate\Database\Eloquent\Model; // brings in Laravel's base Model class
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany; // type for "has many" links

class Category extends Model // Category is a model linked to the "categories" table
{
    // These are the category fields that may be assigned from validated data.
    protected $fillable = [
        'name',
        'type',
        'description',
        'is_active',
        'status',
        'icon_name',
    ];

    public const ICON_NAMES = [
        'Home & Repairs' => 'house',
        'Cleaning Services' => 'sparkles',
        'Beauty & Personal Care' => 'scissors',
        'Fashion & Design' => 'shirt',
        'Photography & Videography' => 'camera',
        'Technology & IT' => 'laptop',
        'Education & Tutoring' => 'graduation-cap',
        'Catering & Food' => 'chef-hat',
        'Events & Entertainment' => 'calendar-days',
        'Transport & Delivery' => 'truck',
        'Automotive Services' => 'car',
        'Business & Professional Services' => 'briefcase-business',
        'Health & Wellness' => 'heart-pulse',
        'Other' => 'shapes',
    ];

    /**
     * Return a supported Lucide icon identifier for category views and APIs.
     *
     * Unknown or missing identifiers use "shapes", so old category rows and
     * pending custom submissions always have a safe, consistent fallback.
     */
    public function iconIdentifier(): string
    {
        $iconName = $this->icon_name ?: (self::ICON_NAMES[$this->name] ?? 'shapes');

        return in_array($iconName, array_values(self::ICON_NAMES), true)
            ? $iconName
            : 'shapes';
    }

    /**
     * Only categories explicitly active in both the current and legacy
     * availability columns can be selected or shown publicly.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'active')
            ->where('is_active', true);
    }

    /**
     * A category can remain linked to services even when it is inactive.
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }
}

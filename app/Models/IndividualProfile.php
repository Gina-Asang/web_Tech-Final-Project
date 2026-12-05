<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Extra public details for an individual account.
 * The users table holds the login. This table holds the biography,
 * photo, skills and whether they offer services.
 */
class IndividualProfile extends Model
{
    protected $fillable = [
        'user_id',
        'profile_photo',
        'location',
        'address',
        'country',
        'headline',
        'about',
        'skills',
        'education',
        'work_experience',
        'linkedin_url',
        'github_url',
        'portfolio_url',
        'interest_mode',
        'offers_services',
    ];

    protected function casts(): array
    {
        return [
            'offers_services' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Web address of the uploaded photo, or null when they have not added one.
    public function photoUrl(): ?string
    {
        if (! $this->profile_photo) {
            return null;
        }

        return asset('storage/' . ltrim($this->profile_photo, '/'));
    }
}
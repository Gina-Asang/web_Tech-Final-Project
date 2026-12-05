<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The organisation attached to a business login.
 * owner_user_id points at users.id. Job postings use the user id, and this
 * profile supplies the public name and logo.
 */
class BusinessProfile extends Model
{
    protected $fillable = [
        'owner_user_id',
        'organisation_name',
        'logo',
        'description',
        'industry',
        'location',
        'contact_email',
        'contact_phone',
        'address',
        'website',
        'linkedin_url',
        'facebook_url',
        'instagram_url',
        'operating_hours',
        'years_experience',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        return asset('storage/' . ltrim($this->logo, '/'));
    }
}
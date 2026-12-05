<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A person who can sign in.
 *
 * account_type is only "individual" or "business". Service providers are
 * individuals whose profile has offers_services set to true. That lets a
 * customer turn on provider tools later without a second account.
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'account_type',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // One profile row for a person. The foreign key is individual_profiles.user_id.
    public function individualProfile()
    {
        return $this->hasOne(IndividualProfile::class);
    }

    // One organisation row. The foreign key is business_profiles.owner_user_id, not user_id.
    public function businessProfile()
    {
        return $this->hasOne(BusinessProfile::class, 'owner_user_id');
    }

    public function services()
    {
        return $this->hasMany(Service::class);
    }

    public function jobPostings()
    {
        return $this->hasMany(JobPosting::class);
    }

    public function jobApplications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public function isBusiness(): bool
    {
        return $this->account_type === 'business';
    }

    /**
     * True when this individual is allowed to publish services.
     * Business accounts never offer marketplace services.
     */
    public function offersServices(): bool
    {
        return $this->account_type === 'individual'
            && (bool) $this->individualProfile?->offers_services;
    }

    /**
     * Calculate completeness from required personal profile details.
     *
     * The optional profile picture is deliberately excluded. Keeping this
     * calculation on User lets the dashboard and profile pages show the same
     * percentage without storing a value that could become stale.
     */
    public function profileCompletionPercentage(): int
    {
        $profile = $this->individualProfile;
        $requiredFields = [
            $this->name,
            $this->email,
            $this->phone,
            $profile?->location,
            $profile?->about,
        ];
        if ($this->offersServices()) {
            $requiredFields[] = $profile?->headline;
            $requiredFields[] = $profile?->skills;
        }

        $completed = collect($requiredFields)->filter(fn ($value) => filled($value))->count();

        return (int) round(($completed / count($requiredFields)) * 100);
    }

    /**
     * The named route of the first page after login.
     * intended() in the login controller still wins if the user was sent to login from another page.
     */
    public function homeRouteName(): string
    {
        if ($this->isBusiness()) {
            return 'dashboard.business';
        }

        if ($this->offersServices()) {
            return 'dashboard.provider';
        }

        return 'dashboard';
    }

    // A user can add several examples of their previous work.
    public function portfolioItems()
    {
        return $this->hasMany(PortfolioItem::class);
    }

    // A user can request services and also receive requests for services they offer.
    public function customerBookings()
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    public function providerBookings()
    {
        return $this->hasMany(Booking::class, 'provider_id');
    }

    public function platformNotifications()
    {
        return $this->hasMany(PlatformNotification::class);
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A formal opportunity published by a business: a job, internship or programme.
 * This is not a marketplace service. Services live in the services table.
 */
class JobPosting extends Model
{
    public const TYPES = [
        'internship' => 'Internship',
        'graduate' => 'Graduate trainee programme',
        'full_time' => 'Full-time job',
        'part_time' => 'Part-time job',
        'freelance' => 'Freelance opportunity',
    ];

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'location',
        'employment_type',
        'deadline',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
        ];
    }

    // The business user who published it. user_id points at users.id.
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Every application submitted for this posting.
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', 'open');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->employment_type] ?? ucfirst(str_replace('_', ' ', $this->employment_type));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioItem extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'skill_category',
        'image_path',
        'is_public',
    ];

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Build the guarded application URL for previewing this item's file.
     * Files are never exposed by asking the model for a public-disk URL.
     */
    public function fileUrl(bool $download = false): ?string
    {
        if (! $this->image_path && ! $this->document_path) {
            return null;
        }

        return route('portfolio.file', [
            'portfolio' => $this->getKey(),
            'download' => $download ? 1 : 0,
        ]);
    }

    public function imageUrl(): ?string
    {
        return $this->fileUrl();
    }

    public function documentUrl(bool $download = false): ?string
    {
        return $this->document_path ? $this->fileUrl($download) : null;
    }
}

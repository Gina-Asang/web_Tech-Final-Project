<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One individual's application to one business posting.
 *
 * The legacy status column is retained for existing summaries while the
 * recruitment_stage column tracks the more detailed employer workflow.
 */
class JobApplication extends Model
{
    public const STATUSES = ['submitted', 'reviewing', 'accepted', 'rejected'];

    public const STAGES = [
        'submitted' => 'Application submitted',
        'under_review' => 'Under review',
        'shortlisted' => 'Shortlisted',
        'interview_scheduled' => 'Interview scheduled',
        'interview_completed' => 'Interview completed',
        'final_assessment' => 'Final assessment',
        'selected' => 'Selected',
        'unsuccessful' => 'Unsuccessful',
    ];

    protected $fillable = [
        'job_posting_id',
        'user_id',
        'cv_path',
        'note',
        'status',
        'applicant_name',
        'applicant_email',
        'applicant_phone',
        'address',
        'city',
        'country',
        'current_occupation',
        'education',
        'work_experience',
        'skills',
        'linkedin_url',
        'github_url',
        'portfolio_url',
        'interest_reason',
        'suitability_reason',
        'availability',
        'expected_salary',
        'recruitment_stage',
        'stage_updated_at',
    ];

    protected function casts(): array
    {
        return ['stage_updated_at' => 'datetime'];
    }

    public function posting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class, 'job_posting_id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(JobApplicationDocument::class);
    }

    public function stageHistory(): HasMany
    {
        return $this->hasMany(JobApplicationStageHistory::class)->latest();
    }

    public function notes(): HasMany
    {
        return $this->hasMany(JobApplicationNote::class)->latest();
    }

    /**
     * Keep old status-based dashboard queries consistent with the new stages.
     */
    public function moveToStage(string $stage): void
    {
        $this->recruitment_stage = $stage;
        $this->stage_updated_at = now();
        $this->status = match ($stage) {
            'submitted' => 'submitted',
            'selected' => 'accepted',
            'unsuccessful' => 'rejected',
            default => 'reviewing',
        };
    }

    public function recruitmentStageLabel(): string
    {
        $stage = $this->recruitment_stage;
        if ($stage) {
            return self::STAGES[$stage] ?? self::STAGES['submitted'];
        }

        return match ($this->status) {
            'reviewing' => self::STAGES['under_review'],
            'accepted' => self::STAGES['selected'],
            'rejected' => self::STAGES['unsuccessful'],
            default => self::STAGES['submitted'],
        };
    }

    public static function allowedNextStages(string $stage): array
    {
        return [
            'submitted' => ['under_review', 'unsuccessful'],
            'under_review' => ['shortlisted', 'unsuccessful'],
            'shortlisted' => ['interview_scheduled', 'final_assessment', 'unsuccessful'],
            'interview_scheduled' => ['interview_completed', 'unsuccessful'],
            'interview_completed' => ['final_assessment', 'unsuccessful'],
            'final_assessment' => ['selected', 'unsuccessful'],
            'selected' => [],
            'unsuccessful' => [],
        ][$stage] ?? [];
    }
}

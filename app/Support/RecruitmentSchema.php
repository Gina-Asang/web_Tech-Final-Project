<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Detects whether the additive recruitment migration is available locally.
 *
 * This lets existing job lists and dashboards remain usable before that
 * migration has been reviewed and applied.
 */
class RecruitmentSchema
{
    /**
     * Checks only the schema used to submit and review an application.
     * Optional employer notes do not block the core workflow.
     */
    public static function canSubmitApplications(): bool
    {
        $requiredColumns = [
            'job_applications' => [
                'job_posting_id', 'user_id', 'cv_path', 'status',
                'applicant_name', 'applicant_email', 'applicant_phone', 'address',
                'city', 'country', 'current_occupation', 'education', 'work_experience',
                'skills', 'linkedin_url', 'github_url', 'portfolio_url', 'interest_reason',
                'suitability_reason', 'availability', 'expected_salary', 'recruitment_stage',
                'stage_updated_at', 'created_at', 'updated_at',
            ],
            'job_application_documents' => [
                'job_application_id', 'document_type', 'disk', 'path', 'original_name',
                'mime_type', 'size', 'created_at', 'updated_at',
            ],
            'job_application_stage_histories' => [
                'job_application_id', 'changed_by', 'old_stage', 'new_stage', 'created_at', 'updated_at',
            ],
        ];

        return self::hasRequiredColumns($requiredColumns);
    }

    /**
     * Internal notes can remain disabled while application review is available.
     */
    public static function canUseEmployerNotes(): bool
    {
        return self::canSubmitApplications() && self::hasRequiredColumns([
            'job_application_notes' => [
                'job_application_id', 'author_id', 'body', 'created_at', 'updated_at',
            ],
        ]);
    }

    private static function hasRequiredColumns(array $requiredColumns): bool
    {
        foreach ($requiredColumns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                return false;
            }

            if (array_diff($columns, Schema::getColumnListing($table))) {
                return false;
            }
        }

        return true;
    }
}

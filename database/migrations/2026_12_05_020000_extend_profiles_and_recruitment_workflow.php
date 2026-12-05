<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds profile details and a private, staged recruitment workflow.
 *
 * Existing users and applications are preserved. New fields are nullable or
 * have safe defaults so current rows remain valid when this additive migration
 * is eventually approved and applied.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('individual_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('individual_profiles', 'address')) $table->string('address')->nullable();
            if (!Schema::hasColumn('individual_profiles', 'country')) $table->string('country')->nullable();
            if (!Schema::hasColumn('individual_profiles', 'education')) $table->text('education')->nullable();
            if (!Schema::hasColumn('individual_profiles', 'work_experience')) $table->text('work_experience')->nullable();
            if (!Schema::hasColumn('individual_profiles', 'linkedin_url')) $table->string('linkedin_url')->nullable();
            if (!Schema::hasColumn('individual_profiles', 'github_url')) $table->string('github_url')->nullable();
            if (!Schema::hasColumn('individual_profiles', 'portfolio_url')) $table->string('portfolio_url')->nullable();
        });

        Schema::table('business_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('business_profiles', 'address')) $table->string('address')->nullable();
            if (!Schema::hasColumn('business_profiles', 'website')) $table->string('website')->nullable();
            if (!Schema::hasColumn('business_profiles', 'linkedin_url')) $table->string('linkedin_url')->nullable();
            if (!Schema::hasColumn('business_profiles', 'facebook_url')) $table->string('facebook_url')->nullable();
            if (!Schema::hasColumn('business_profiles', 'instagram_url')) $table->string('instagram_url')->nullable();
            if (!Schema::hasColumn('business_profiles', 'operating_hours')) $table->text('operating_hours')->nullable();
            if (!Schema::hasColumn('business_profiles', 'years_experience')) $table->unsignedSmallInteger('years_experience')->nullable();
        });

        Schema::table('job_applications', function (Blueprint $table) {
            // These values preserve what the applicant submitted, even if their profile changes later.
            if (!Schema::hasColumn('job_applications', 'applicant_name')) $table->string('applicant_name')->nullable();
            if (!Schema::hasColumn('job_applications', 'applicant_email')) $table->string('applicant_email')->nullable();
            if (!Schema::hasColumn('job_applications', 'applicant_phone')) $table->string('applicant_phone', 30)->nullable();
            if (!Schema::hasColumn('job_applications', 'address')) $table->string('address')->nullable();
            if (!Schema::hasColumn('job_applications', 'city')) $table->string('city')->nullable();
            if (!Schema::hasColumn('job_applications', 'country')) $table->string('country')->nullable();
            if (!Schema::hasColumn('job_applications', 'current_occupation')) $table->string('current_occupation')->nullable();
            if (!Schema::hasColumn('job_applications', 'education')) $table->text('education')->nullable();
            if (!Schema::hasColumn('job_applications', 'work_experience')) $table->text('work_experience')->nullable();
            if (!Schema::hasColumn('job_applications', 'skills')) $table->text('skills')->nullable();
            if (!Schema::hasColumn('job_applications', 'linkedin_url')) $table->string('linkedin_url')->nullable();
            if (!Schema::hasColumn('job_applications', 'github_url')) $table->string('github_url')->nullable();
            if (!Schema::hasColumn('job_applications', 'portfolio_url')) $table->string('portfolio_url')->nullable();
            if (!Schema::hasColumn('job_applications', 'interest_reason')) $table->text('interest_reason')->nullable();
            if (!Schema::hasColumn('job_applications', 'suitability_reason')) $table->text('suitability_reason')->nullable();
            if (!Schema::hasColumn('job_applications', 'availability')) $table->string('availability')->nullable();
            if (!Schema::hasColumn('job_applications', 'expected_salary')) $table->string('expected_salary')->nullable();

            // Keep the original status column for existing integrations and add a separate recruitment stage.
            if (!Schema::hasColumn('job_applications', 'recruitment_stage')) {
                $table->string('recruitment_stage')->default('submitted')->index();
            }
            if (!Schema::hasColumn('job_applications', 'stage_updated_at')) $table->timestamp('stage_updated_at')->nullable();
        });

        // Preserve the meaning of applications already reviewed with the legacy status values.
        DB::table('job_applications')->where('status', 'reviewing')->update(['recruitment_stage' => 'under_review']);
        DB::table('job_applications')->where('status', 'accepted')->update(['recruitment_stage' => 'selected']);
        DB::table('job_applications')->where('status', 'rejected')->update(['recruitment_stage' => 'unsuccessful']);

        if (!Schema::hasTable('job_application_documents')) {
            Schema::create('job_application_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
                $table->string('document_type', 40);
                $table->string('disk', 40)->default('local');
                $table->string('path');
                $table->string('original_name');
                $table->string('mime_type', 150);
                $table->unsignedBigInteger('size');
                $table->timestamps();

                $table->index(['job_application_id', 'document_type'], 'job_app_docs_app_type_idx');
            });
        }

        if (!Schema::hasTable('job_application_stage_histories')) {
            Schema::create('job_application_stage_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
                $table->foreignId('changed_by')->constrained('users')->cascadeOnDelete();
                $table->string('old_stage', 40)->nullable();
                $table->string('new_stage', 40);
                $table->timestamps();

                $table->index(['job_application_id', 'created_at'], 'job_app_stage_histories_app_created_idx');
            });
        }

        if (!Schema::hasTable('job_application_notes')) {
            Schema::create('job_application_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
                $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->timestamps();

                $table->index(['job_application_id', 'created_at'], 'job_app_notes_app_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('job_application_notes');
        Schema::dropIfExists('job_application_stage_histories');
        Schema::dropIfExists('job_application_documents');

        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropIndex(['recruitment_stage']);
            $table->dropColumn([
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
            ]);
        });

        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'address',
                'website',
                'linkedin_url',
                'facebook_url',
                'instagram_url',
                'operating_hours',
                'years_experience',
            ]);
        });

        Schema::table('individual_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'address',
                'country',
                'education',
                'work_experience',
                'linkedin_url',
                'github_url',
                'portfolio_url',
            ]);
        });
    }
};

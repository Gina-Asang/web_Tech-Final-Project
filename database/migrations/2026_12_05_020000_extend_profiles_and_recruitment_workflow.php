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
            $table->string('address')->nullable();
            $table->string('country')->nullable();
            $table->text('education')->nullable();
            $table->text('work_experience')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('github_url')->nullable();
            $table->string('portfolio_url')->nullable();
        });

        Schema::table('business_profiles', function (Blueprint $table) {
            $table->string('address')->nullable();
            $table->string('website')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->text('operating_hours')->nullable();
            $table->unsignedSmallInteger('years_experience')->nullable();
        });

        Schema::table('job_applications', function (Blueprint $table) {
            // These values preserve what the applicant submitted, even if their profile changes later.
            $table->string('applicant_name')->nullable();
            $table->string('applicant_email')->nullable();
            $table->string('applicant_phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->string('current_occupation')->nullable();
            $table->text('education')->nullable();
            $table->text('work_experience')->nullable();
            $table->text('skills')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('github_url')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->text('interest_reason')->nullable();
            $table->text('suitability_reason')->nullable();
            $table->string('availability')->nullable();
            $table->string('expected_salary')->nullable();

            // Keep the original status column for existing integrations and add a separate recruitment stage.
            $table->string('recruitment_stage')->default('submitted')->index();
            $table->timestamp('stage_updated_at')->nullable();
        });

        // Preserve the meaning of applications already reviewed with the legacy status values.
        DB::table('job_applications')->where('status', 'reviewing')->update(['recruitment_stage' => 'under_review']);
        DB::table('job_applications')->where('status', 'accepted')->update(['recruitment_stage' => 'selected']);
        DB::table('job_applications')->where('status', 'rejected')->update(['recruitment_stage' => 'unsuccessful']);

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

            $table->index(['job_application_id', 'document_type']);
        });

        Schema::create('job_application_stage_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->constrained('users')->cascadeOnDelete();
            $table->string('old_stage', 40)->nullable();
            $table->string('new_stage', 40);
            $table->timestamps();

            $table->index(['job_application_id', 'created_at']);
        });

        Schema::create('job_application_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['job_application_id', 'created_at']);
        });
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

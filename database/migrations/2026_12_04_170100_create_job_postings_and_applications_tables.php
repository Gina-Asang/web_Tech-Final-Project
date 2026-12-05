<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formal jobs and internships. These tables are separate from services
 * and from Laravel's queue table (also named jobs). A business publishes
 * a posting; an individual applies once with a CV.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_postings', function (Blueprint $table) {
            $table->id();

            // The business user who owns this posting. Deleting the account removes their jobs.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('title');
            $table->text('description');
            $table->string('location');

            // internship, graduate, full_time, part_time or freelance. Stored as text so the list can grow.
            $table->string('employment_type');

            // Empty when the organisation has not set a closing date.
            $table->date('deadline')->nullable();

            // open = visible to applicants. closed = hidden from the public list, applications kept.
            $table->string('status')->default('open');

            $table->timestamps();

            // The public list filters by open status and employment type.
            $table->index(['status', 'employment_type']);
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();

            // The individual who applied. One person cannot apply to the same job twice.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Path of the CV file inside storage. Not a public gallery image.
            $table->string('cv_path');

            $table->text('note')->nullable();

            // submitted, reviewing, accepted or rejected.
            $table->string('status')->default('submitted');

            $table->timestamps();

            $table->unique(['job_posting_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_postings');
    }
};

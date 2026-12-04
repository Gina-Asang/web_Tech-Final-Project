<?php
// bring in the Laravel tools this file needs
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// this migration creates the applications table (one row = one person applying for one job)
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void // builds the table
    {
        Schema::create('applications', function (Blueprint $table) { // make a table called applications
            $table->id(); // unique number for each application

            // which job this application is for; if the job is deleted, its applications go too
            $table->foreignId('opportunity_id')->constrained()->cascadeOnDelete();

            // the person who applied; if their account is deleted, their applications go too
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('cv_path'); // where the uploaded CV file is saved on the server (not the file itself)
            $table->text('cover_letter')->nullable(); // the applicant's message to the employer; can be empty

            // submitted, under_review, shortlisted, interview, hired, rejected or withdrawn; starts as submitted
            $table->string('status')->default('submitted');

            // private notes only the employer can see; the applicant must never be shown this
            $table->text('employer_notes')->nullable();

            $table->timestamps(); // created_at (when they applied) and updated_at, filled in automatically

            // the database itself refuses a second application from the same user for the same job,
            // so even if two clicks arrive at once, only one is saved
            $table->unique(['opportunity_id', 'user_id']);

            $table->index(['user_id', 'status']); // makes the "My Applications" page faster
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void // undoes the migration
    {
        Schema::dropIfExists('applications'); // deletes the applications table
    }
};

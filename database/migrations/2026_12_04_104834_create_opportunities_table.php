<?php
// bring in the Laravel tools this file needs
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// this migration creates the opportunities table (one row = one job advert).
// we say "opportunity" instead of "job" because Laravel already uses a "jobs" table for background tasks
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void // builds the table
    {
        Schema::create('opportunities', function (Blueprint $table) { // make a table called opportunities
            $table->id(); // unique number for each job

            // the employer account that posted this job (deleted with the user)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('title');                       // e.g. "Junior Web Developer"
            $table->string('opportunity_type');            // full_time, part_time, internship, temporary, freelance
            $table->text('description');                   // what the job is about
            $table->text('responsibilities')->nullable();  // optional
            $table->text('required_skills')->nullable();   // optional
            $table->text('qualifications')->nullable();    // optional
            $table->string('experience_level')->nullable(); // optional, e.g. entry, mid, senior

            $table->string('location');                    // e.g. "Accra"
            $table->string('work_arrangement');            // on_site, remote, hybrid

            // compensation range; empty when the employer gives no salary
            $table->decimal('compensation_min', 10, 2)->nullable();
            $table->decimal('compensation_max', 10, 2)->nullable();

            $table->date('deadline');                      // last day to apply
            $table->string('status')->default('draft');    // draft, active, closed, expired

            $table->timestamps(); // created_at and updated_at, filled in automatically

            // makes "active jobs that haven't expired" searches faster
            $table->index(['status', 'deadline']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void // undoes the migration
    {
        Schema::dropIfExists('opportunities'); // deletes the opportunities table
    }
};

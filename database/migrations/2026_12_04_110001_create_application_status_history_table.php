<?php
// bring in the Laravel tools this file needs
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// this migration creates the history table: one row every time an application's status changes,
// so the applicant can see a timeline like "Submitted → Under review → Shortlisted"
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void // builds the table
    {
        Schema::create('application_status_history', function (Blueprint $table) { // make the history table
            $table->id(); // unique number for each history entry

            // which application changed; if the application is deleted, its history goes too
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();

            $table->string('old_status')->nullable(); // the status before the change; empty for the very first entry
            $table->string('new_status'); // the status after the change

            // who made the change (the employer, or the applicant when they withdraw);
            // if that user is deleted later, keep the history row but blank out who did it
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps(); // created_at tells us when the change happened
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void // undoes the migration
    {
        Schema::dropIfExists('application_status_history'); // deletes the history table
    }
};

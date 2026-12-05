<?php
// bring in the Laravel tools this file needs
use Illuminate\Database\Migrations\Migration; // base class every migration extends
use Illuminate\Database\Schema\Blueprint; // describes the columns of a table
use Illuminate\Support\Facades\Schema; // lets us create and drop tables

// this migration creates the reviews table
return new class extends Migration // anonymous class: Laravel runs it by its file name
{  // start of the migration class
    /**
     * Run the migrations.
     */
    public function up(): void // builds the table
    {  // start of up()
        Schema::create('reviews', function (Blueprint $table) { // make a table called reviews
            $table->id(); // unique number for each review (auto-incrementing big integer)

            $table->foreignId('service_id')->constrained()->cascadeOnDelete(); // the service being reviewed; links to services.id; if the service is deleted, its reviews go too
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete(); // the user who wrote the review; "constrained('users')" is needed because the column name is not "user_id"
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete(); // the user who offers the service (the one being reviewed); also links to users.id

            // TODO: booking_id gets a real foreign key (->constrained('bookings')) once Person 4's bookings table merges.
            // Until then it is a plain nullable number because the bookings table does not exist yet.
            $table->unsignedBigInteger('booking_id')->nullable()->unique(); // which booking this review is for; empty allowed; unique = one booking can have at most one review (many NULLs are still allowed)

            $table->unsignedTinyInteger('rating'); // star rating 1-5 (small whole number); the 1-5 range is checked in the app, see note below
            $table->text('comment'); // the written review

            $table->string('status')->default('visible'); // "visible" or "hidden"; new reviews start visible (same style as services.status)

            $table->timestamps(); // created_at and updated_at, filled in automatically

            $table->index(['service_id', 'status']); // makes "visible reviews of a service" (average/count) faster
        });  // end of the table definition and of create()

        // database-level safety net: the database itself rejects ratings outside 1-5
        // (a raw statement is used because Laravel's Blueprint has no check-constraint helper)
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_between_1_and_5 CHECK (rating BETWEEN 1 AND 5)');
    }  // end of up()

    /**
     * Reverse the migrations.
     */
    public function down(): void // undoes the migration
    {  // start of down()
        Schema::dropIfExists('reviews'); // deletes the reviews table (and its constraint with it)
    }  // end of down()
};  // end of the migration class

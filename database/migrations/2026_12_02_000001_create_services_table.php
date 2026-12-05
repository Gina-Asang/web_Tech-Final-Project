<?php
// bring in the Laravel tools this file needs
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// this migration creates the services table
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void // builds the table
    {
        Schema::create('services', function (Blueprint $table) { // make a table called services
            $table->id(); // unique number for each service

            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // the provider; if the user is deleted, their services go too
            $table->foreignId('category_id')->constrained(); // which category the service is in

            $table->string('title'); // service name, e.g. "Home Plumbing Repairs"
            $table->text('description'); // longer text about the service

            $table->string('price_type'); // fixed, starting_from, hourly or negotiable
            $table->decimal('price', 10, 2)->nullable(); // the price, e.g. 150.00; empty when negotiable

            $table->string('location'); // where they work, e.g. "East Legon, Accra"
            $table->string('availability')->nullable(); // when they work, e.g. "Mon–Sat, 8am–6pm"; can be empty

            $table->string('status')->default('draft'); // draft, active or paused; starts as draft

            $table->timestamps(); // created_at and updated_at, filled in automatically

            $table->index(['status', 'category_id']); // makes searching by status and category faster
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void // undoes the migration
    {
        Schema::dropIfExists('services'); // deletes the services table
    }
};

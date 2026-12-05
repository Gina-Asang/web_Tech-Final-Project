<?php
// bring in the Laravel tools this file needs
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// this migration creates the service_images table
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void // builds the table
    {
        Schema::create('service_images', function (Blueprint $table) { // make a table called service_images
            $table->id(); // unique number for each image
            $table->foreignId('service_id')->constrained()->cascadeOnDelete(); // which service the image belongs to; deleted with the service
            $table->string('path'); // where the image file is saved
            $table->integer('sort_order')->default(0); // order the images show in; 0 comes first
            $table->timestamps(); // created_at and updated_at, filled in automatically
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void // undoes the migration
    {
        Schema::dropIfExists('service_images'); // deletes the service_images table
    }
};

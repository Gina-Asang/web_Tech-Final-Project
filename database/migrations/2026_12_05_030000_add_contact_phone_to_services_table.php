<?php
// bring in the Laravel tools this file needs
use Illuminate\Database\Migrations\Migration; // base class every migration extends
use Illuminate\Database\Schema\Blueprint; // describes the columns of a table
use Illuminate\Support\Facades\Schema; // lets us change tables

// this migration adds an optional contact phone number to the services table
return new class extends Migration // anonymous class: Laravel runs it by its file name
{
    /**
     * Run the migrations.
     */
    public function up(): void // adds the column
    {
        Schema::table('services', function (Blueprint $table) { // change the existing services table
            $table->string('contact_phone', 20)->nullable()->after('location'); // optional phone number, up to 20 characters; empty allowed; placed after location
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void // undoes the migration
    {
        Schema::table('services', function (Blueprint $table) { // change the services table again
            $table->dropColumn('contact_phone'); // removes the column
        });
    }
};

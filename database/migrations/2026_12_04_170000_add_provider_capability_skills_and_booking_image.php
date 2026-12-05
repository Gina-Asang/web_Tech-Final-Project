<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds columns the redesign needs without changing existing account types.
 *
 * A service provider is still an individual user. offers_services records
 * that they may publish services. Existing individuals who already offer
 * services (or said they want to) are marked automatically so their
 * listings, bookings and portfolios keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('individual_profiles', function (Blueprint $table) {
            // Free-text skills shown on the public provider profile. Empty until the user fills them in.
            $table->text('skills')->nullable()->after('about');

            // False = customer only. True = they may create services, a portfolio and accept bookings.
            $table->boolean('offers_services')->default(false)->after('interest_mode');
        });

        Schema::table('bookings', function (Blueprint $table) {
            // Optional photo the customer attaches so the provider can see the job. Most requests have none.
            $table->string('reference_image')->nullable()->after('description');
        });

        // Keep current providers. interest_mode was the old way of saying "I offer services".
        DB::table('individual_profiles')
            ->whereIn('interest_mode', ['offer_services', 'both'])
            ->update(['offers_services' => true]);

        // Anyone who already has a service row must keep access even if interest_mode was empty.
        if (Schema::hasTable('services')) {
            $providerIds = DB::table('services')->distinct()->pluck('user_id');

            DB::table('individual_profiles')
                ->whereIn('user_id', $providerIds)
                ->update(['offers_services' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('individual_profiles', function (Blueprint $table) {
            $table->dropColumn(['skills', 'offers_services']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('reference_image');
        });
    }
};

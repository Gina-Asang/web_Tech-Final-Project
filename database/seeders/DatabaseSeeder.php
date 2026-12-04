<?php

namespace Database\Seeders; // tells Laravel this file lives in the database/seeders folder

use App\Models\User; // brings in the User model so we can create a test user
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder; // brings in Laravel's base Seeder class

// DatabaseSeeder is the main seeder: "php artisan db:seed" runs this one first
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void // Laravel runs this function when seeding the database
    {
        // User::factory(10)->create();

        // creates one test user with this name and email
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '0200000000',
            'account_type' => 'individual',
        ]);

        // runs CategorySeeder, which adds all the service categories
        $this->call(CategorySeeder::class);

        // runs ServiceSeeder, which adds sample providers and services (needs categories first)
        $this->call(ServiceSeeder::class);

        // runs OpportunitySeeder, which adds sample employers, jobs and applications
        $this->call(OpportunitySeeder::class);
    }
}

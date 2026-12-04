<?php

namespace Database\Seeders; // tells Laravel this file lives in the database/seeders folder

use App\Models\Category; // brings in the Category model so we can save categories with it
use Illuminate\Database\Seeder; // brings in Laravel's base Seeder class

// a seeder fills the database with starting data
class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void // Laravel runs this function when the seeder is called
    {
        // a list of all the categories we want to add
        $categories = [
            // Informal & Practical categories
            ['name' => 'Hair & Beauty', 'type' => 'informal', 'description' => 'Hairdressing, braiding, makeup and nail care.'],
            ['name' => 'Home Repairs', 'type' => 'informal', 'description' => 'Fixing doors, furniture, walls and general household repairs.'],
            ['name' => 'Plumbing', 'type' => 'informal', 'description' => 'Fixing leaks, pipes, taps, toilets and drainage.'],
            ['name' => 'Electrical Work', 'type' => 'informal', 'description' => 'Wiring, sockets, lighting and electrical repairs.'],
            ['name' => 'Catering & Cooking', 'type' => 'informal', 'description' => 'Cooking meals and catering for events and parties.'],
            ['name' => 'Tailoring & Fashion', 'type' => 'informal', 'description' => 'Sewing, clothing alterations and custom outfits.'],
            ['name' => 'Cleaning Services', 'type' => 'informal', 'description' => 'Home, office and deep cleaning services.'],

            // Formal & Professional categories
            ['name' => 'Graphic Design', 'type' => 'formal', 'description' => 'Logos, posters, branding and digital graphics.'],
            ['name' => 'Tutoring', 'type' => 'formal', 'description' => 'Lessons and homework help in school and university subjects.'],
            ['name' => 'Web Development', 'type' => 'formal', 'description' => 'Building and maintaining websites and web apps.'],
            ['name' => 'Photography', 'type' => 'formal', 'description' => 'Photo shoots for events, portraits and products.'],
            ['name' => 'Accounting & Bookkeeping', 'type' => 'formal', 'description' => 'Managing finances, records, taxes and bookkeeping.'],
        ];

        // go through the list one category at a time
        foreach ($categories as $category) {
            // updateOrCreate: if a category with this name already exists, update it;
            // if not, create it. This stops duplicates if the seeder is run more than once.
            Category::updateOrCreate(
                ['name' => $category['name']], // the column used to check if it already exists
                [
                    'type' => $category['type'],               // informal or formal
                    'description' => $category['description'], // the short description
                    'is_active' => true,                       // make the category visible on the website
                ]
            );
        }
    }
}

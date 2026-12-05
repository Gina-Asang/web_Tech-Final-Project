<?php

namespace Database\Seeders; // this file lives in the database/seeders folder

use App\Models\Category; // the Category model
use App\Models\IndividualProfile; // provider capability is stored on the individual profile
use App\Models\Service; // the Service model
use App\Models\User; // the User model
use Illuminate\Database\Seeder; // Laravel's base Seeder class
use Illuminate\Support\Facades\Hash; // used to scramble (hash) passwords

// adds sample providers and services
class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void // Laravel runs this when the seeder is called
    {
        // the sample providers
        $providers = [
            ['name' => 'Akosua Mensah', 'email' => 'akosua@example.com', 'phone' => '+233200000001'],
            ['name' => 'Kwabena Owusu', 'email' => 'kwabena@example.com', 'phone' => '+233200000002'],
            ['name' => 'Esi Boateng', 'email' => 'esi@example.com', 'phone' => '+233200000003'],
            ['name' => 'Yaw Asante', 'email' => 'yaw@example.com', 'phone' => '+233200000004'],
        ];

        $users = []; // will hold the saved users

        // save each provider
        foreach ($providers as $provider) {
            $users[$provider['name']] = User::firstOrCreate( // find by email, or make a new user
                ['email' => $provider['email']], // look for this email
                [
                    'name' => $provider['name'], // their name
                    'phone' => $provider['phone'], // required by the authentication schema
                    // Service providers are individuals with provider capability,
                    // not organisations that publish formal job opportunities.
                    'account_type' => 'individual',
                    'password' => Hash::make('password'), // password is "password"
                ]
            );

            // New sample providers must pass the same capability checks as a
            // provider who selected that role during normal registration.
            IndividualProfile::firstOrCreate(
                ['user_id' => $users[$provider['name']]->id],
                ['offers_services' => true, 'interest_mode' => 'offer_services']
            );
        }

        // the sample services (prices are in GH₵)
        $services = [
            [
                'provider' => 'Akosua Mensah',
                'category' => 'Beauty & Personal Care',
                'title' => 'Knotless Braids & Cornrows',
                'description' => 'Neat knotless braids, cornrows and twists. I can come to your home.',
                'price_type' => 'starting_from',
                'price' => 250.00,
                'location' => 'East Legon, Accra',
                'availability' => 'Mon–Sat, 8am–6pm',
                'status' => 'active',
            ],
            [
                'provider' => 'Akosua Mensah',
                'category' => 'Catering & Food',
                'title' => 'Party Jollof & Small Chops',
                'description' => 'Jollof, fried rice, kelewele and small chops for parties and events.',
                'price_type' => 'negotiable',
                'price' => null, // no price because it is negotiable
                'location' => 'East Legon, Accra',
                'availability' => 'Weekends',
                'status' => 'active',
            ],
            [
                'provider' => 'Akosua Mensah',
                'category' => 'Fashion & Design',
                'title' => 'Kente & Kaba Sewing',
                'description' => 'Custom kaba and slit, kente outfits and clothing alterations.',
                'price_type' => 'starting_from',
                'price' => 180.00,
                'location' => 'East Legon, Accra',
                'availability' => null, // not set yet
                'status' => 'draft', // not published yet
            ],
            [
                'provider' => 'Kwabena Owusu',
                'category' => 'Home & Repairs',
                'title' => 'Leak & Pipe Repairs',
                'description' => 'Fixing leaking taps, burst pipes, toilets and blocked drains.',
                'price_type' => 'fixed',
                'price' => 120.00,
                'location' => 'Adum, Kumasi',
                'availability' => 'Mon–Fri, 7am–5pm',
                'status' => 'active',
            ],
            [
                'provider' => 'Kwabena Owusu',
                'category' => 'Home & Repairs',
                'title' => 'House Wiring & Socket Repairs',
                'description' => 'Installing sockets, lights and ceiling fans, and fixing faulty wiring.',
                'price_type' => 'hourly',
                'price' => 60.00,
                'location' => 'Adum, Kumasi',
                'availability' => 'Mon–Sat, 8am–5pm',
                'status' => 'active',
            ],
            [
                'provider' => 'Kwabena Owusu',
                'category' => 'Home & Repairs',
                'title' => 'Door, Window & Furniture Fixes',
                'description' => 'Repairing doors, locks, windows and broken furniture.',
                'price_type' => 'negotiable',
                'price' => null, // no price because it is negotiable
                'location' => 'Adum, Kumasi',
                'availability' => 'Weekdays',
                'status' => 'paused', // hidden for now
            ],
            [
                'provider' => 'Esi Boateng',
                'category' => 'Education & Tutoring',
                'title' => 'WASSCE Maths & Science Tutoring',
                'description' => 'One-on-one lessons in Core Maths, Elective Maths and Physics.',
                'price_type' => 'hourly',
                'price' => 80.00,
                'location' => 'Cape Coast',
                'availability' => 'Mon–Fri, 4pm–8pm',
                'status' => 'active',
            ],
            [
                'provider' => 'Esi Boateng',
                'category' => 'Business & Professional Services',
                'title' => 'Small Business Bookkeeping',
                'description' => 'Monthly bookkeeping, sales records and GRA tax filing help.',
                'price_type' => 'fixed',
                'price' => 500.00,
                'location' => 'Cape Coast',
                'availability' => 'Mon–Fri, 9am–5pm',
                'status' => 'active',
            ],
            [
                'provider' => 'Yaw Asante',
                'category' => 'Other',
                'title' => 'Logo & Flyer Design',
                'description' => 'Logos, flyers, posters and social media graphics for your business.',
                'price_type' => 'starting_from',
                'price' => 300.00,
                'location' => 'Tema',
                'availability' => 'Mon–Sat, 9am–7pm',
                'status' => 'active',
            ],
            [
                'provider' => 'Yaw Asante',
                'category' => 'Photography & Videography',
                'title' => 'Event & Portrait Photography',
                'description' => 'Photos for weddings, birthdays, graduations and portraits.',
                'price_type' => 'fixed',
                'price' => 1200.00,
                'location' => 'Tema',
                'availability' => 'Weekends',
                'status' => 'active',
            ],
        ];

        // save each service
        foreach ($services as $service) {
            $user = $users[$service['provider']]; // get the provider
            $category = Category::where('name', $service['category'])->firstOrFail(); // find the category; stop with an error if missing

            Service::updateOrCreate( // update if it exists, or create it
                [
                    'title' => $service['title'], // match by title
                    'user_id' => $user->id,       // and by provider
                ],
                [
                    'category_id' => $category->id,             // the category
                    'description' => $service['description'],   // about the service
                    'price_type' => $service['price_type'],     // how it is priced
                    'price' => $service['price'],               // the price
                    'location' => $service['location'],         // where they work
                    'availability' => $service['availability'], // when they work
                    'status' => $service['status'],             // draft, active or paused
                ]
            );
        }
    }
}

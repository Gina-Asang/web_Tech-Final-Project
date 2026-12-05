<?php

namespace Database\Seeders; // this file lives in the database/seeders folder

use App\Models\Review; // the Review model
use App\Models\Service; // the Service model
use App\Models\User; // the User model
use Illuminate\Database\Seeder; // Laravel's base Seeder class
use Illuminate\Support\Facades\Hash; // used to scramble (hash) passwords

// adds sample reviews on the services created by ServiceSeeder
// run it with: php artisan db:seed --class=ReviewSeeder   (ServiceSeeder must have run first)
class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void // Laravel runs this when the seeder is called
    {
        // the sample customers who write the reviews
        $customers = [
            ['name' => 'Ama Darko', 'email' => 'ama@example.com', 'phone' => '+233200000011'],
            ['name' => 'Kofi Adjei', 'email' => 'kofi@example.com', 'phone' => '+233200000012'],
            ['name' => 'Nana Yeboah', 'email' => 'nana@example.com', 'phone' => '+233200000013'],
            ['name' => 'Efua Quartey', 'email' => 'efua@example.com', 'phone' => '+233200000014'], // 4th customer so each sample review has a different author
        ];

        $reviewers = []; // will hold the saved customers

        foreach ($customers as $customer) {
            $reviewers[] = User::firstOrCreate( // find by email, or make a new user (safe to run twice)
                ['email' => $customer['email']], // look for this email
                [
                    'name' => $customer['name'], // their name
                    'phone' => $customer['phone'], // required by the users table
                    'account_type' => 'individual', // customers are individual accounts
                    'password' => Hash::make('password'), // password is "password"
                ]
            );
        }

        // take the first 3 seeded services (oldest first); stop quietly if there are none
        $services = Service::orderBy('id')->take(3)->get();

        if ($services->isEmpty()) {
            $this->command->warn('No services found - run ServiceSeeder first.'); // helpful message
            return; // nothing to review
        }

        // sample review texts: [rating, comment, status]
        $samples = [
            [5, 'Excellent work, on time and very professional. Highly recommended!', 'visible'],
            [4, 'Good quality and fair price. Would book again.', 'visible'],
            [3, 'Decent service but they arrived a little late.', 'visible'],
            [1, 'This review was hidden by an admin for breaking the rules.', 'hidden'], // proves hidden reviews are not counted
        ];

        foreach ($services as $serviceIndex => $service) { // go through each service
            foreach ($samples as $i => [$rating, $comment, $status]) { // and each sample review
                // each sample uses a different customer; skip the 4th sample on the later services to vary the data
                if ($i === 3 && $serviceIndex > 0) {
                    continue;
                }

                $reviewer = $reviewers[$i % count($reviewers)]; // pick a customer in turn

                Review::firstOrCreate( // one review per customer per service, so re-running does not duplicate
                    ['service_id' => $service->id, 'reviewer_id' => $reviewer->id], // look for this pair
                    [
                        'provider_id' => $service->user_id, // the provider is the service owner
                        'booking_id' => null, // no bookings table yet (see migration TODO)
                        'rating' => $rating, // 1-5
                        'comment' => $comment, // the text
                        'status' => $status, // visible or hidden
                    ]
                );
            }
        }
    }
}

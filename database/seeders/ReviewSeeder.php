<?php

namespace Database\Seeders; // this file lives in the database/seeders folder

use App\Models\Review; // the Review model
use App\Models\Service; // the Service model
use App\Models\User; // the User model
use Illuminate\Database\Seeder; // Laravel's base Seeder class
use Illuminate\Support\Facades\Hash; // used to scramble (hash) passwords

// adds sample reviews on the services created by ServiceSeeder
// run it with: php artisan db:seed --class=ReviewSeeder   (ServiceSeeder must have run first)
class ReviewSeeder extends Seeder  // the class name must match the file name; 'extends Seeder' lets 'php artisan db:seed' run it
{  // start of this block
    /**
     * Run the database seeds.
     */
    public function run(): void // Laravel runs this when the seeder is called
    {  // start of run()
        // the sample customers who write the reviews
        $customers = [  // a list (array) of sample customers; each one has a name, an email and a phone number
            ['name' => 'Ama Darko', 'email' => 'ama@example.com', 'phone' => '+233200000011'],  // sample customer 1
            ['name' => 'Kofi Adjei', 'email' => 'kofi@example.com', 'phone' => '+233200000012'],  // sample customer 2
            ['name' => 'Nana Yeboah', 'email' => 'nana@example.com', 'phone' => '+233200000013'],  // sample customer 3
            ['name' => 'Efua Quartey', 'email' => 'efua@example.com', 'phone' => '+233200000014'], // 4th customer so each sample review has a different author
        ];  // end of the customers list

        $reviewers = []; // will hold the saved customers

        foreach ($customers as $customer) {  // repeat the block below once for every customer; $customer is the current one
            $reviewers[] = User::firstOrCreate( // find by email, or make a new user (safe to run twice)
                ['email' => $customer['email']], // look for this email
                [  // second array: the values used only when the user is created for the first time
                    'name' => $customer['name'], // their name
                    'phone' => $customer['phone'], // required by the users table
                    'account_type' => 'individual', // customers are individual accounts
                    'password' => Hash::make('password'), // password is "password"
                ]  // end of the values
            );  // end of firstOrCreate(); the saved user is added to the $reviewers list
        }  // end of the customer loop

        // take the first 3 seeded services (oldest first); stop quietly if there are none
        $services = Service::orderBy('id')->take(3)->get();

        if ($services->isEmpty()) {  // true when the database returned no services at all
            $this->command->warn('No services found - run ServiceSeeder first.'); // helpful message
            return; // nothing to review
        }  // end of the 'no services' check

        // sample review texts: [rating, comment, status]
        $samples = [  // a list of sample reviews; each item is [rating, comment, status]
            [5, 'Excellent work, on time and very professional. Highly recommended!', 'visible'],  // a 5-star visible review
            [4, 'Good quality and fair price. Would book again.', 'visible'],  // a 4-star visible review
            [3, 'Decent service but they arrived a little late.', 'visible'],  // a 3-star visible review
            [1, 'This review was hidden by an admin for breaking the rules.', 'hidden'], // proves hidden reviews are not counted
        ];  // end of the samples list

        foreach ($services as $serviceIndex => $service) { // go through each service
            foreach ($samples as $i => [$rating, $comment, $status]) { // and each sample review
                // each sample uses a different customer; skip the 4th sample on the later services to vary the data
                if ($i === 3 && $serviceIndex > 0) {  // $i === 3 is the 4th sample (the hidden one); $serviceIndex > 0 means any service except the first
                    continue;  // skip the rest of this round and go to the next sample
                }  // end of the skip check

                $reviewer = $reviewers[$i % count($reviewers)]; // pick a customer in turn

                Review::firstOrCreate( // one review per customer per service, so re-running does not duplicate
                    ['service_id' => $service->id, 'reviewer_id' => $reviewer->id], // look for this pair
                    [  // second array: the values used only when the review is created for the first time
                        'provider_id' => $service->user_id, // the provider is the service owner
                        'booking_id' => null, // no bookings table yet (see migration TODO)
                        'rating' => $rating, // 1-5
                        'comment' => $comment, // the text
                        'status' => $status, // visible or hidden
                    ]  // end of the values
                );  // end of firstOrCreate()
            }  // end of the samples loop
        }  // end of the services loop
    }  // end of run()
}  // end of the class

<?php

namespace Database\Seeders; // this file lives in the database/seeders folder

use App\Models\Application; // the Application model
use App\Models\BusinessProfile; // the BusinessProfile model
use App\Models\Opportunity; // the Opportunity (job) model
use App\Models\User; // the User model
use Illuminate\Database\Seeder; // Laravel's base Seeder class
use Illuminate\Support\Facades\Hash; // used to scramble (hash) passwords
use Illuminate\Support\Facades\Storage; // used to save the sample CV file

// adds sample employers, jobs, a job seeker and a couple of applications.
// safe to run more than once: it finds existing rows instead of making duplicates.
class OpportunitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void // Laravel runs this when the seeder is called
    {
        // ---------- 1. the employers (business accounts) ----------

        // each employer = a user login + a business profile with the company details
        $employers = [
            [
                'name' => 'Kofi Adjei', // the person who manages the account
                'email' => 'hr@techhub.example.com',
                'phone' => '0240000101', // must be unique across ALL seeders
                'organisation_name' => 'TechHub Ghana',
                'industry' => 'Information Technology',
                'location' => 'Airport City, Accra',
                'description' => 'A software company building web and mobile apps for Ghanaian businesses.',
            ],
            [
                'name' => 'Ama Darko',
                'email' => 'jobs@greenfarm.example.com',
                'phone' => '0240000102',
                'organisation_name' => 'GreenFarm Foods Ltd',
                'industry' => 'Agriculture & Food',
                'location' => 'Kumasi',
                'description' => 'We process and package local foods and sell them across West Africa.',
            ],
        ];

        $employerUsers = []; // will hold the saved employer users, by company name

        foreach ($employers as $employer) {
            // find the user by email, or make a new one
            $user = User::firstOrCreate(
                ['email' => $employer['email']], // look for this email
                [
                    'name' => $employer['name'],
                    'password' => Hash::make('password'), // password is "password"
                    'phone' => $employer['phone'],
                    'account_type' => 'business', // business accounts are the ones allowed to post jobs
                ]
            );

            // find this user's business profile, or make one (one profile per owner)
            BusinessProfile::updateOrCreate(
                ['owner_user_id' => $user->id], // match by owner
                [
                    'organisation_name' => $employer['organisation_name'],
                    'industry' => $employer['industry'],
                    'location' => $employer['location'],
                    'description' => $employer['description'],
                    'contact_email' => $employer['email'],
                    'contact_phone' => $employer['phone'],
                ]
            );

            $employerUsers[$employer['organisation_name']] = $user; // remember them for the jobs below
        }

        // ---------- 2. the jobs ----------

        // "days" = how many days from today the deadline is (negative = already passed).
        // we use days instead of fixed dates so the sample jobs never go out of date.
        $jobs = [
            [
                'employer' => 'TechHub Ghana',
                'title' => 'Junior Web Developer',
                'opportunity_type' => 'full_time',
                'description' => 'Help our team build and maintain websites for clients using Laravel and Bootstrap.',
                'responsibilities' => "Build web pages from designs\nFix bugs reported by clients\nWrite simple tests",
                'required_skills' => 'HTML, CSS, JavaScript, PHP, basic SQL',
                'qualifications' => 'BSc in Computer Science or similar (final-year students welcome)',
                'experience_level' => 'entry',
                'location' => 'Airport City, Accra',
                'work_arrangement' => 'hybrid',
                'compensation_min' => 3000,
                'compensation_max' => 4500,
                'days' => 30,
                'status' => 'active',
            ],
            [
                'employer' => 'TechHub Ghana',
                'title' => 'Software Engineering Intern',
                'opportunity_type' => 'internship',
                'description' => 'A 3-month paid internship working alongside senior developers on real projects.',
                'responsibilities' => "Join daily stand-up meetings\nPair-program with a mentor\nPresent a mini project at the end",
                'required_skills' => 'Any programming language, eagerness to learn',
                'qualifications' => 'Currently studying Computer Science, IT or Engineering',
                'experience_level' => 'entry',
                'location' => 'Airport City, Accra',
                'work_arrangement' => 'on_site',
                'compensation_min' => 1200,
                'compensation_max' => 1200, // same min and max = one fixed amount
                'days' => 14,
                'status' => 'active',
            ],
            [
                'employer' => 'TechHub Ghana',
                'title' => 'Mobile App Developer (Flutter)',
                'opportunity_type' => 'freelance',
                'description' => 'Build a delivery-tracking mobile app for one of our clients. Fully remote.',
                'responsibilities' => "Build the app screens\nConnect the app to our REST API\nPublish to the Play Store",
                'required_skills' => 'Flutter, Dart, REST APIs',
                'qualifications' => null, // no formal qualification asked for
                'experience_level' => 'mid',
                'location' => 'Accra',
                'work_arrangement' => 'remote',
                'compensation_min' => 8000,
                'compensation_max' => null, // only a minimum given -> shows "From GH₵8,000"
                'days' => 5, // closing soon
                'status' => 'active',
            ],
            [
                'employer' => 'TechHub Ghana',
                'title' => 'Senior DevOps Engineer',
                'opportunity_type' => 'full_time',
                'description' => 'Still being written; not ready for the public.',
                'responsibilities' => null,
                'required_skills' => 'Linux, Docker, CI/CD',
                'qualifications' => null,
                'experience_level' => 'senior',
                'location' => 'Airport City, Accra',
                'work_arrangement' => 'hybrid',
                'compensation_min' => null,
                'compensation_max' => null, // no salary given -> shows "Not stated"
                'days' => 45,
                'status' => 'draft', // a draft: should NOT appear on the browse page
            ],
            [
                'employer' => 'GreenFarm Foods Ltd',
                'title' => 'Sales Representative',
                'opportunity_type' => 'full_time',
                'description' => 'Visit shops and markets in the Ashanti Region to sell our packaged foods.',
                'responsibilities' => "Visit at least 10 shops a day\nTake orders and record sales\nReport weekly to the sales manager",
                'required_skills' => 'Good communication, Twi and English, basic smartphone use',
                'qualifications' => 'WASSCE or higher',
                'experience_level' => 'entry',
                'location' => 'Kumasi',
                'work_arrangement' => 'on_site',
                'compensation_min' => 2000,
                'compensation_max' => 2800,
                'days' => 21,
                'status' => 'active',
            ],
            [
                'employer' => 'GreenFarm Foods Ltd',
                'title' => 'Part-time Bookkeeper',
                'opportunity_type' => 'part_time',
                'description' => 'Keep our daily sales and expense records up to date, three days a week.',
                'responsibilities' => "Record sales and expenses\nPrepare monthly summaries\nHelp with GRA tax filing",
                'required_skills' => 'Excel or Google Sheets, basic accounting',
                'qualifications' => 'Diploma in Accounting or ICAG part qualification',
                'experience_level' => 'mid',
                'location' => 'Kumasi',
                'work_arrangement' => 'hybrid',
                'compensation_min' => null,
                'compensation_max' => 1500, // only a maximum given -> shows "Up to GH₵1,500"
                'days' => 10,
                'status' => 'active',
            ],
            [
                'employer' => 'GreenFarm Foods Ltd',
                'title' => 'Harvest Season Packer',
                'opportunity_type' => 'temporary',
                'description' => 'Help pack and label products during the busy harvest season (6 weeks).',
                'responsibilities' => "Sort and pack products\nLabel boxes\nKeep the packing area clean",
                'required_skills' => 'Careful, reliable, able to stand for long periods',
                'qualifications' => null,
                'experience_level' => null, // not specified
                'location' => 'Kumasi',
                'work_arrangement' => 'on_site',
                'compensation_min' => 900,
                'compensation_max' => 1100,
                'days' => -3, // deadline passed 3 days ago -> "Expired", hidden from browse
                'status' => 'active',
            ],
            [
                'employer' => 'GreenFarm Foods Ltd',
                'title' => 'Delivery Driver',
                'opportunity_type' => 'full_time',
                'description' => 'Deliver orders to shops around Kumasi in a company van.',
                'responsibilities' => "Load and deliver orders\nCollect payment receipts\nKeep the van clean",
                'required_skills' => 'Valid driving licence (class B), knows Kumasi roads',
                'qualifications' => null,
                'experience_level' => 'mid',
                'location' => 'Kumasi',
                'work_arrangement' => 'on_site',
                'compensation_min' => 1800,
                'compensation_max' => 2200,
                'days' => 20,
                'status' => 'closed', // the employer closed it early: hidden from browse
            ],
        ];

        $savedJobs = []; // will hold the saved jobs, by title

        foreach ($jobs as $job) {
            $employer = $employerUsers[$job['employer']]; // the employer who posts this job

            $savedJobs[$job['title']] = Opportunity::updateOrCreate( // update if it exists, or create it
                [
                    'title' => $job['title'],   // match by title
                    'user_id' => $employer->id, // and by employer
                ],
                [
                    'opportunity_type' => $job['opportunity_type'],
                    'description' => $job['description'],
                    'responsibilities' => $job['responsibilities'],
                    'required_skills' => $job['required_skills'],
                    'qualifications' => $job['qualifications'],
                    'experience_level' => $job['experience_level'],
                    'location' => $job['location'],
                    'work_arrangement' => $job['work_arrangement'],
                    'compensation_min' => $job['compensation_min'],
                    'compensation_max' => $job['compensation_max'],
                    'deadline' => now()->addDays($job['days'])->toDateString(), // today + "days"
                    'status' => $job['status'],
                ]
            );
        }

        // ---------- 3. a sample job seeker with applications ----------

        // an individual account, so "My Applications" and "Manage applicants" have something to show
        $seeker = User::firstOrCreate(
            ['email' => 'kwame.seeker@example.com'], // look for this email
            [
                'name' => 'Kwame Nkrumah Mensah',
                'password' => Hash::make('password'), // password is "password"
                'phone' => '0240000103',
                'account_type' => 'individual', // individuals are the ones allowed to apply
            ]
        );

        // save a tiny placeholder CV in PRIVATE storage (storage/app/private), not the public folder,
        // so it can only be downloaded through a route that checks who is asking
        $cvPath = 'cvs/sample-cv.pdf';
        if (! Storage::disk('local')->exists($cvPath)) { // only make it once
            Storage::disk('local')->put($cvPath, $this->tinyPdf());
        }

        // each application: which job, cover letter, and the list of statuses it went through, in order
        $applications = [
            [
                'job' => 'Junior Web Developer',
                'cover_letter' => "Hello TechHub team,\n\nI am a final-year CS student and I have built several Laravel projects. I would love to grow with your team.\n\nKwame",
                'steps' => ['submitted', 'under_review', 'shortlisted'], // moved forward twice by the employer
                'employer_notes' => 'Strong portfolio. Invite for interview next week.', // private: applicant must never see this
            ],
            [
                'job' => 'Sales Representative',
                'cover_letter' => 'I speak Twi and English fluently and enjoy meeting people. I am available to start immediately.',
                'steps' => ['submitted'], // just applied, nothing has happened yet
                'employer_notes' => null,
            ],
        ];

        foreach ($applications as $data) {
            $job = $savedJobs[$data['job']]; // the job being applied for

            // find this person's application for this job, or make it (the unique rule allows only one)
            $application = Application::firstOrCreate(
                ['opportunity_id' => $job->id, 'user_id' => $seeker->id],
                [
                    'cv_path' => $cvPath,
                    'cover_letter' => $data['cover_letter'],
                    'status' => 'submitted', // every application starts here
                ]
            );

            // only build the timeline the first time, so re-running doesn't add duplicate history lines
            if ($application->wasRecentlyCreated) { // true only if firstOrCreate just made it
                // first timeline line: "Submitted", done by the applicant themselves
                $application->statusHistory()->create([
                    'old_status' => null, // nothing before
                    'new_status' => 'submitted',
                    'changed_by' => $seeker->id,
                ]);

                // every later step is done by the employer, using the same method the real pages will use
                foreach (array_slice($data['steps'], 1) as $nextStatus) { // skip the first ("submitted")
                    $application->changeStatus($nextStatus, $job->employer);
                }

                // private notes are set on their own (they are not mass-fillable on purpose)
                $application->employer_notes = $data['employer_notes'];
                $application->save();
            }
        }
    }

    // a very small but valid one-page PDF that just says "Sample CV".
    // (writing it here means we don't need to keep a binary file in the project)
    private function tinyPdf(): string
    {
        return "%PDF-1.4\n"
            . "1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
            . "2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            . "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n"
            . "4 0 obj<</Length 44>>stream\nBT /F1 24 Tf 72 760 Td (Sample CV) Tj ET\nendstream endobj\n"
            . "5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n"
            . "trailer<</Root 1 0 R>>\n%%EOF\n";
    }
}

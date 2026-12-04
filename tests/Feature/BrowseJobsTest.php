<?php

namespace Tests\Feature; // this file lives in the tests/Feature folder

use App\Models\BusinessProfile; // to give the test employer a company name
use App\Models\Opportunity; // the job model
use App\Models\User; // the user model
use Illuminate\Foundation\Testing\DatabaseTransactions; // undoes every database change after each test
use Tests\TestCase; // Laravel's base test class

// Automatic checks for the Browse Jobs page (GET /jobs) and its live-search API (GET /api/jobs).
// Run them with: php artisan test --filter=BrowseJobsTest
//
// IMPORTANT: our tests use the real MySQL database (phpunit.xml does not switch to a test database).
// DatabaseTransactions wraps each test in a transaction and rolls it back at the end,
// so the test rows disappear and your real data is never touched.
// (Do NOT use RefreshDatabase here: that would wipe the whole database.)
class BrowseJobsTest extends TestCase
{
    use DatabaseTransactions;

    private User $employer; // the test employer, shared by the tests below

    // setUp() runs before EVERY test: make one employer with a company profile
    protected function setUp(): void
    {
        parent::setUp(); // let Laravel start up first

        $this->employer = User::create([
            'name' => 'Test Employer',
            'email' => 'browse-test-' . uniqid() . '@example.com', // uniqid() = random text, so it never clashes
            'phone' => 'BT' . uniqid(),
            'account_type' => 'business',
            'password' => 'password',
        ]);

        BusinessProfile::create([
            'owner_user_id' => $this->employer->id,
            'organisation_name' => 'Zebra Test Company',
        ]);
    }

    // helper: make one job, changing only the fields we care about in a test
    private function makeJob(array $overrides = []): Opportunity
    {
        return Opportunity::create(array_merge([
            'user_id' => $this->employer->id,
            'title' => 'Test Job ' . uniqid(),
            'opportunity_type' => 'full_time',
            'description' => 'A test job.',
            'location' => 'Testville',
            'work_arrangement' => 'on_site',
            'deadline' => now()->addDays(20)->toDateString(),
            'status' => 'active',
        ], $overrides)); // array_merge: the values in $overrides replace the defaults
    }

    public function test_page_loads_for_guests(): void
    {
        $this->get('/jobs')->assertOk()->assertSee('Find your next job'); // 200 OK and the heading is there
    }

    public function test_only_active_unexpired_jobs_are_shown(): void
    {
        $open = $this->makeJob(['title' => 'Qx Open Job']);
        $this->makeJob(['title' => 'Qx Draft Job', 'status' => 'draft']);
        $this->makeJob(['title' => 'Qx Closed Job', 'status' => 'closed']);
        $this->makeJob(['title' => 'Qx Expired Job', 'deadline' => now()->subDay()->toDateString()]);
        $this->makeJob(['title' => 'Qx Closes Today', 'deadline' => now()->toDateString()]); // today still counts

        $this->get('/jobs?search=Qx')
            ->assertSee($open->title)
            ->assertSee('Qx Closes Today')
            ->assertDontSee('Qx Draft Job')
            ->assertDontSee('Qx Closed Job')
            ->assertDontSee('Qx Expired Job');
    }

    public function test_filters_work(): void
    {
        $this->makeJob(['title' => 'Qy Remote Intern', 'opportunity_type' => 'internship', 'work_arrangement' => 'remote', 'location' => 'Kumasi']);
        $this->makeJob(['title' => 'Qy Onsite Fulltime', 'location' => 'Accra']);

        // job type
        $this->get('/jobs?search=Qy&opportunity_type=internship')->assertSee('Qy Remote Intern')->assertDontSee('Qy Onsite Fulltime');
        // work arrangement
        $this->get('/jobs?search=Qy&work_arrangement=remote')->assertSee('Qy Remote Intern')->assertDontSee('Qy Onsite Fulltime');
        // location (part of the name is enough)
        $this->get('/jobs?search=Qy&location=kum')->assertSee('Qy Remote Intern')->assertDontSee('Qy Onsite Fulltime');
        // keyword matches the company name too
        $this->get('/jobs?search=Zebra+Test')->assertSee('Qy Remote Intern');
    }

    public function test_closing_within_filter(): void
    {
        $this->makeJob(['title' => 'Qz Soon', 'deadline' => now()->addDays(3)->toDateString()]);
        $this->makeJob(['title' => 'Qz Later', 'deadline' => now()->addDays(25)->toDateString()]);

        $this->get('/jobs?search=Qz&closing_within=7')->assertSee('Qz Soon')->assertDontSee('Qz Later');
    }

    public function test_bad_filter_values_are_ignored_not_errors(): void
    {
        $this->makeJob(['title' => 'Qw Job']);

        // made-up values must not crash the page or hide everything
        $this->get('/jobs?search=Qw&opportunity_type=hacker&work_arrangement=moon&closing_within=abc&sort=drop_table')
            ->assertOk()
            ->assertSee('Qw Job');
    }

    public function test_sorting(): void
    {
        $this->makeJob(['title' => 'Qs Low Pay Late', 'compensation_min' => 500, 'deadline' => now()->addDays(29)->toDateString()]);
        $this->makeJob(['title' => 'Qs High Pay Soon', 'compensation_max' => 9000, 'deadline' => now()->addDays(2)->toDateString()]);
        $this->makeJob(['title' => 'Qs No Pay Mid', 'deadline' => now()->addDays(10)->toDateString()]);

        // assertSeeInOrder = these texts appear on the page in exactly this order
        $this->get('/jobs?search=Qs&sort=pay_high')->assertSeeInOrder(['Qs High Pay Soon', 'Qs Low Pay Late', 'Qs No Pay Mid']);
        $this->get('/jobs?search=Qs&sort=deadline')->assertSeeInOrder(['Qs High Pay Soon', 'Qs No Pay Mid', 'Qs Low Pay Late']);
    }

    public function test_api_returns_json_and_html_without_private_data(): void
    {
        $this->makeJob(['title' => 'Qv Api Job']);

        $response = $this->getJson('/api/jobs?search=Qv');

        $response->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.title', 'Qv Api Job')
            ->assertJsonPath('data.0.company', 'Zebra Test Company');

        // the employer's email must never be in the public API
        $this->assertStringNotContainsString($this->employer->email, $response->getContent());
        // the html part holds the same card as the page
        $this->assertStringContainsString('Qv Api Job', $response->json('html'));
    }
}

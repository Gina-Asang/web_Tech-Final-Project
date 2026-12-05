<?php

namespace Tests\Feature; // this file lives in the tests/Feature folder

use App\Models\Application; // the application model
use App\Models\BusinessProfile; // to give the test employer a company
use App\Models\Opportunity; // the job model
use App\Models\User; // the user model
use Illuminate\Foundation\Testing\DatabaseTransactions; // undoes every database change after each test
use Tests\TestCase; // Laravel's base test class

// Automatic checks for the Job details page (GET /jobs/{id}).
// Run them with: php artisan test --filter=JobDetailsTest
// DatabaseTransactions = every test's rows are rolled back, so the real database is never changed.
class JobDetailsTest extends TestCase
{
    use DatabaseTransactions;

    private User $employer; // posts the jobs
    private User $seeker;   // a job seeker (individual account)

    // runs before EVERY test
    protected function setUp(): void
    {
        parent::setUp();

        $this->employer = $this->makeUser('business');
        BusinessProfile::create([
            'owner_user_id' => $this->employer->id,
            'organisation_name' => 'Okapi Test Ltd',
            'description' => 'We make test things.',
        ]);

        $this->seeker = $this->makeUser('individual');
    }

    // helper: a user of the given account type with a random email and phone
    private function makeUser(string $type): User
    {
        return User::create([
            'name' => ucfirst($type) . ' Tester',
            'email' => $type . '-' . uniqid() . '@example.com',
            'phone' => 'JD' . uniqid(),
            'account_type' => $type,
            'password' => 'password',
        ]);
    }

    // helper: a job by our employer
    private function makeJob(array $overrides = []): Opportunity
    {
        return Opportunity::create(array_merge([
            'user_id' => $this->employer->id,
            'title' => 'Details Test Job',
            'opportunity_type' => 'full_time',
            'description' => "Line one of the job.\n<script>alert('x')</script>",
            'responsibilities' => "Do task A\nDo task B",
            'required_skills' => 'PHP, Laravel',
            'location' => 'Accra',
            'work_arrangement' => 'remote',
            'deadline' => now()->addDays(10)->toDateString(),
            'status' => 'active',
        ], $overrides));
    }

    public function test_guest_sees_job_details_and_login_prompt(): void
    {
        $job = $this->makeJob();

        $this->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('Details Test Job')
            ->assertSee('Okapi Test Ltd')
            ->assertSee('Do task A')              // responsibilities as bullets
            ->assertSee('Laravel')                // skills badges
            ->assertSee('Log in to apply')
            ->assertDontSee("<script>alert('x')</script>", false); // typed HTML is escaped, never run
    }

    public function test_missing_job_gives_404(): void
    {
        $this->get('/jobs/999999999')->assertNotFound();
    }

    public function test_draft_is_hidden_from_everyone_except_owner(): void
    {
        $draft = $this->makeJob(['status' => 'draft']);

        $this->get(route('jobs.show', $draft))->assertNotFound();                                  // visitor
        $this->actingAs($this->seeker)->get(route('jobs.show', $draft))->assertNotFound();         // job seeker
        $this->actingAs($this->employer)->get(route('jobs.show', $draft))->assertOk()->assertSee('Preview'); // owner
    }

    public function test_closed_and_expired_jobs_show_but_cannot_be_applied_for(): void
    {
        $closed = $this->makeJob(['status' => 'closed']);
        $expired = $this->makeJob(['deadline' => now()->subDays(2)->toDateString()]);

        $this->get(route('jobs.show', $closed))->assertOk()->assertSee('Applications closed')->assertDontSee('Log in to apply');
        $this->get(route('jobs.show', $expired))->assertOk()->assertSee('Applications closed');
    }

    public function test_job_seeker_who_already_applied_sees_warning(): void
    {
        $job = $this->makeJob();
        Application::create([
            'opportunity_id' => $job->id,
            'user_id' => $this->seeker->id,
            'cv_path' => 'cvs/test.pdf',
            'status' => 'shortlisted',
        ]);

        $this->actingAs($this->seeker)->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('You already applied for this job')
            ->assertSee('Shortlisted');
    }

    public function test_another_job_seekers_application_does_not_trigger_warning(): void
    {
        $job = $this->makeJob();
        $other = $this->makeUser('individual');
        Application::create(['opportunity_id' => $job->id, 'user_id' => $other->id, 'cv_path' => 'cvs/t.pdf', 'status' => 'submitted']);

        $this->actingAs($this->seeker)->get(route('jobs.show', $job))
            ->assertOk()
            ->assertDontSee('You already applied');
    }

    public function test_owner_and_other_employers_see_the_right_message(): void
    {
        $job = $this->makeJob();

        $this->actingAs($this->employer)->get(route('jobs.show', $job))->assertSee('This is your job');
        $this->actingAs($this->makeUser('business'))->get(route('jobs.show', $job))->assertSee('Only individual (job seeker) accounts can apply');
    }
}

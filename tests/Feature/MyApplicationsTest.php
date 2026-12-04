<?php

namespace Tests\Feature; // this file lives in the tests/Feature folder

use App\Models\Application; // the application model
use App\Models\Opportunity; // the job model
use App\Models\User; // the user model
use Illuminate\Foundation\Testing\DatabaseTransactions; // undoes every database change after each test
use Tests\TestCase; // Laravel's base test class

// Automatic checks for My Applications (GET /my-applications) and withdrawing.
// Run them with: php artisan test --filter=MyApplicationsTest
// DatabaseTransactions = every test's rows are rolled back, so the real database is never changed.
class MyApplicationsTest extends TestCase
{
    use DatabaseTransactions;

    private User $employer;
    private User $seeker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->employer = $this->makeUser('business');
        $this->seeker = $this->makeUser('individual');
    }

    private function makeUser(string $type): User
    {
        return User::create([
            'name' => 'Mine Tester',
            'email' => 'mine-' . uniqid() . '@example.com',
            'phone' => 'MA' . uniqid(),
            'account_type' => $type,
            'password' => 'password',
        ]);
    }

    // a job + an application by $user, with a "submitted" timeline line, and (optionally) employer notes
    private function makeApplication(User $user, string $title, string $status = 'submitted', ?string $notes = null): Application
    {
        $job = Opportunity::create([
            'user_id' => $this->employer->id,
            'title' => $title,
            'opportunity_type' => 'full_time',
            'description' => 'A job for the My Applications tests.',
            'location' => 'Accra',
            'work_arrangement' => 'on_site',
            'deadline' => now()->addDays(10)->toDateString(),
            'status' => 'active',
        ]);

        $application = Application::create([
            'opportunity_id' => $job->id,
            'user_id' => $user->id,
            'cv_path' => 'cvs/test.pdf',
            'status' => 'submitted',
        ]);
        $application->statusHistory()->create(['old_status' => null, 'new_status' => 'submitted', 'changed_by' => $user->id]);

        if ($status !== 'submitted') {
            $application->changeStatus($status, $this->employer); // adds a second timeline line
        }

        $application->employer_notes = $notes; // private note
        $application->save();

        return $application;
    }

    public function test_guest_and_employer_cannot_open_it(): void
    {
        $this->get(route('applications.index'))->assertRedirect(route('login'));
        $this->actingAs($this->employer)->get(route('applications.index'))->assertForbidden();
    }

    public function test_shows_only_own_applications_with_timeline_and_never_employer_notes(): void
    {
        $this->makeApplication($this->seeker, 'My Own Job', 'shortlisted', 'SECRET NOTE: strong candidate');
        $this->makeApplication($this->makeUser('individual'), 'Someone Elses Application');

        $this->actingAs($this->seeker)->get(route('applications.index'))
            ->assertOk()
            ->assertSee('My Own Job')
            ->assertSee('Shortlisted')
            ->assertSeeInOrder(['Submitted', 'Shortlisted']) // the timeline, oldest first
            ->assertDontSee('Someone Elses Application')
            ->assertDontSee('SECRET NOTE');                  // employer notes must never appear
    }

    public function test_empty_state(): void
    {
        $this->actingAs($this->seeker)->get(route('applications.index'))
            ->assertSee("You haven't applied for any jobs yet", false);
    }

    public function test_can_withdraw_own_application_and_it_adds_a_timeline_line(): void
    {
        $application = $this->makeApplication($this->seeker, 'Withdraw Me');

        $this->actingAs($this->seeker)
            ->from(route('applications.index'))
            ->patch(route('applications.withdraw', $application))
            ->assertRedirect(route('applications.index'))
            ->assertSessionHas('success');

        $this->assertSame('withdrawn', $application->fresh()->status);
        $this->assertSame(['submitted', 'withdrawn'], $application->statusHistory()->pluck('new_status')->all());
    }

    public function test_cannot_withdraw_someone_elses_application(): void
    {
        $theirs = $this->makeApplication($this->makeUser('individual'), 'Not Mine');

        $this->actingAs($this->seeker)->patch(route('applications.withdraw', $theirs))->assertForbidden();
        $this->assertSame('submitted', $theirs->fresh()->status);
    }

    public function test_cannot_withdraw_after_final_decision(): void
    {
        $rejected = $this->makeApplication($this->seeker, 'Already Rejected', 'rejected');

        $this->actingAs($this->seeker)->patch(route('applications.withdraw', $rejected))->assertSessionHas('error');
        $this->assertSame('rejected', $rejected->fresh()->status);
    }
}

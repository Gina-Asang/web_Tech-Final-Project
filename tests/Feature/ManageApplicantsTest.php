<?php

namespace Tests\Feature; // this file lives in the tests/Feature folder

use App\Models\Application; // the application model
use App\Models\Opportunity; // the job model
use App\Models\User; // the user model
use Illuminate\Foundation\Testing\DatabaseTransactions; // undoes every database change after each test
use Tests\TestCase; // Laravel's base test class

// Automatic checks for Manage Applicants (employer side): the page, status changes and private notes.
// Run them with: php artisan test --filter=ManageApplicantsTest
// DatabaseTransactions = every test's rows are rolled back, so the real database is never changed.
class ManageApplicantsTest extends TestCase
{
    use DatabaseTransactions;

    private User $employer;
    private User $seeker;
    private Opportunity $job;
    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        $this->employer = $this->makeUser('business', 'Boss Person');
        $this->seeker = $this->makeUser('individual', 'Ama Applicant');

        $this->job = Opportunity::create([
            'user_id' => $this->employer->id,
            'title' => 'Applicants Test Job',
            'opportunity_type' => 'full_time',
            'description' => 'A job for the Manage Applicants tests.',
            'location' => 'Accra',
            'work_arrangement' => 'on_site',
            'deadline' => now()->addDays(10)->toDateString(),
            'status' => 'active',
        ]);

        $this->application = Application::create([
            'opportunity_id' => $this->job->id,
            'user_id' => $this->seeker->id,
            'cv_path' => 'cvs/test.pdf',
            'cover_letter' => 'Please consider me.',
            'status' => 'submitted',
        ]);
        $this->application->statusHistory()->create(['old_status' => null, 'new_status' => 'submitted', 'changed_by' => $this->seeker->id]);
    }

    private function makeUser(string $type, string $name = 'Someone'): User
    {
        return User::create([
            'name' => $name,
            'email' => 'appl-' . uniqid() . '@example.com',
            'phone' => 'MP' . uniqid(),
            'account_type' => $type,
            'password' => 'password',
        ]);
    }

    // ----- the page -----

    public function test_owner_sees_applicants(): void
    {
        $this->actingAs($this->employer)->get(route('jobs.applicants', $this->job))
            ->assertOk()
            ->assertSee('Ama Applicant')
            ->assertSee($this->seeker->email)
            ->assertSee('Please consider me.');
    }

    public function test_others_cannot_see_applicants(): void
    {
        $this->get(route('jobs.applicants', $this->job))->assertRedirect(route('login'));
        $this->actingAs($this->seeker)->get(route('jobs.applicants', $this->job))->assertForbidden();                  // job seeker
        $this->actingAs($this->makeUser('business'))->get(route('jobs.applicants', $this->job))->assertForbidden();    // other employer
    }

    public function test_status_tab_filter(): void
    {
        $this->actingAs($this->employer)->get(route('jobs.applicants', [$this->job, 'status' => 'shortlisted']))
            ->assertOk()->assertDontSee('Ama Applicant');
        $this->actingAs($this->employer)->get(route('jobs.applicants', [$this->job, 'status' => 'submitted']))
            ->assertOk()->assertSee('Ama Applicant');
    }

    // ----- status changes (Fetch / JSON) -----

    public function test_owner_can_change_status_with_fetch_and_it_is_recorded(): void
    {
        $this->actingAs($this->employer)
            ->patchJson(route('applicants.status', $this->application), ['status' => 'shortlisted'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('counts.shortlisted', 1)
            ->assertJsonPath('counts.all', 1);

        $this->assertSame('shortlisted', $this->application->fresh()->status);

        // the timeline got a new line, made by the employer
        $last = $this->application->statusHistory()->get()->last();
        $this->assertSame('shortlisted', $last->new_status);
        $this->assertSame($this->employer->id, (int) $last->changed_by);
    }

    public function test_invalid_status_changes_are_blocked(): void
    {
        $as = $this->actingAs($this->employer);

        // not an allowed next step: submitted -> hired (skips the process)
        $as->patchJson(route('applicants.status', $this->application), ['status' => 'hired'])->assertStatus(422);
        // the employer may never set "withdrawn" (only the applicant can)
        $as->patchJson(route('applicants.status', $this->application), ['status' => 'withdrawn'])->assertStatus(422);
        // a made-up status
        $as->patchJson(route('applicants.status', $this->application), ['status' => 'fired'])->assertStatus(422);

        $this->assertSame('submitted', $this->application->fresh()->status);

        // once rejected, nothing can change any more
        $this->application->changeStatus('rejected', $this->employer);
        $as->patchJson(route('applicants.status', $this->application), ['status' => 'interview'])->assertStatus(422);
        $this->assertSame('rejected', $this->application->fresh()->status);
    }

    public function test_other_employer_cannot_change_status_or_notes(): void
    {
        $intruder = $this->makeUser('business');

        $this->actingAs($intruder)->patchJson(route('applicants.status', $this->application), ['status' => 'rejected'])->assertForbidden();
        $this->actingAs($intruder)->patchJson(route('applicants.notes', $this->application), ['employer_notes' => 'hacked'])->assertForbidden();

        $this->assertSame('submitted', $this->application->fresh()->status);
        $this->assertNull($this->application->fresh()->employer_notes);
    }

    public function test_job_seeker_cannot_change_own_status(): void
    {
        // the applicant is not a business account, so the route itself refuses (403)
        $this->actingAs($this->seeker)->patchJson(route('applicants.status', $this->application), ['status' => 'hired'])->assertForbidden();
    }

    public function test_normal_form_without_javascript_still_works(): void
    {
        $this->actingAs($this->employer)
            ->from(route('jobs.applicants', $this->job))
            ->patch(route('applicants.status', $this->application), ['status' => 'under_review'])
            ->assertRedirect(route('jobs.applicants', $this->job))
            ->assertSessionHas('success');

        $this->assertSame('under_review', $this->application->fresh()->status);
    }

    // ----- private notes -----

    public function test_notes_are_saved_and_stay_private(): void
    {
        $this->actingAs($this->employer)
            ->patchJson(route('applicants.notes', $this->application), ['employer_notes' => 'TOP SECRET: great fit'])
            ->assertOk();

        $this->assertSame('TOP SECRET: great fit', $this->application->fresh()->employer_notes);

        // the employer sees it on the applicants page...
        $this->actingAs($this->employer)->get(route('jobs.applicants', $this->job))->assertSee('TOP SECRET: great fit');
        // ...the applicant never does
        $this->actingAs($this->seeker)->get(route('applications.index'))->assertDontSee('TOP SECRET');
        $this->actingAs($this->seeker)->get(route('jobs.show', $this->job))->assertDontSee('TOP SECRET');
    }

    public function test_notes_too_long_are_rejected(): void
    {
        $this->actingAs($this->employer)
            ->patchJson(route('applicants.notes', $this->application), ['employer_notes' => str_repeat('x', 2001)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('employer_notes');
    }
}

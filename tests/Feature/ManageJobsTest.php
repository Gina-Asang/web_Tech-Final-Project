<?php

namespace Tests\Feature; // this file lives in the tests/Feature folder

use App\Models\Opportunity; // the job model
use App\Models\User; // the user model
use Illuminate\Foundation\Testing\DatabaseTransactions; // undoes every database change after each test
use Tests\TestCase; // Laravel's base test class

// Automatic checks for posting, editing, publishing, closing and reopening jobs.
// Run them with: php artisan test --filter=ManageJobsTest
// DatabaseTransactions = every test's rows are rolled back, so the real database is never changed.
class ManageJobsTest extends TestCase
{
    use DatabaseTransactions;

    private User $employer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->employer = $this->makeUser('business');
    }

    private function makeUser(string $type): User
    {
        return User::create([
            'name' => 'Manage Tester',
            'email' => 'manage-' . uniqid() . '@example.com',
            'phone' => 'MJ' . uniqid(),
            'account_type' => $type,
            'password' => 'password',
        ]);
    }

    // a complete, valid form, as the browser would send it
    private function validForm(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Posted Test Job',
            'opportunity_type' => 'part_time',
            'description' => 'This is a long enough description for the test job.',
            'location' => 'Tamale',
            'work_arrangement' => 'hybrid',
            'compensation_min' => '1000',
            'compensation_max' => '1500',
            'deadline' => now()->addDays(14)->toDateString(),
        ], $overrides);
    }

    private function makeJob(array $overrides = []): Opportunity
    {
        return Opportunity::create(array_merge([
            'user_id' => $this->employer->id,
            'title' => 'Existing Job',
            'opportunity_type' => 'full_time',
            'description' => 'An existing job description that is long enough.',
            'location' => 'Accra',
            'work_arrangement' => 'on_site',
            'deadline' => now()->addDays(10)->toDateString(),
            'status' => 'active',
        ], $overrides));
    }

    // ----- who can reach the pages -----

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('jobs.create'))->assertRedirect(route('login'));
        $this->post(route('jobs.store'), $this->validForm())->assertRedirect(route('login'));
    }

    public function test_job_seeker_is_forbidden(): void
    {
        $seeker = $this->makeUser('individual');
        $this->actingAs($seeker)->get(route('jobs.create'))->assertForbidden();
        $this->actingAs($seeker)->post(route('jobs.store'), $this->validForm())->assertForbidden();
    }

    // ----- creating -----

    public function test_employer_can_save_a_draft(): void
    {
        $this->actingAs($this->employer)->get(route('jobs.create'))->assertOk()->assertSee('Post a job');

        $response = $this->actingAs($this->employer)->post(route('jobs.store'), $this->validForm(['action' => 'draft']));

        $job = Opportunity::where('title', 'Posted Test Job')->where('user_id', $this->employer->id)->firstOrFail();
        $response->assertRedirect(route('jobs.show', $job));
        $this->assertSame('draft', $job->status);
    }

    public function test_employer_can_publish_and_cannot_fake_owner_or_status(): void
    {
        $someoneElse = $this->makeUser('business');

        // sneaky extra fields must be ignored
        $this->actingAs($this->employer)->post(route('jobs.store'), $this->validForm([
            'action' => 'publish',
            'user_id' => $someoneElse->id,
            'status' => 'closed',
        ]));

        $job = Opportunity::where('title', 'Posted Test Job')->latest('id')->firstOrFail();
        $this->assertSame($this->employer->id, (int) $job->user_id); // owner = the logged-in user
        $this->assertSame('active', $job->status);                   // status = from the button, not the fake field
    }

    public function test_validation_errors(): void
    {
        $this->actingAs($this->employer)
            ->from(route('jobs.create'))
            ->post(route('jobs.store'), $this->validForm([
                'action' => 'publish',
                'title' => '',
                'opportunity_type' => 'slavery',          // not one of our choices
                'description' => 'too short',
                'compensation_min' => '5000',
                'compensation_max' => '100',              // lower than the minimum
                'deadline' => now()->subDay()->toDateString(), // in the past, but publishing
            ]))
            ->assertRedirect(route('jobs.create'))
            ->assertSessionHasErrors(['title', 'opportunity_type', 'description', 'compensation_max', 'deadline']);
    }

    public function test_draft_may_have_past_deadline_but_published_may_not(): void
    {
        $past = now()->subDay()->toDateString();

        $this->actingAs($this->employer)->post(route('jobs.store'), $this->validForm(['action' => 'draft', 'deadline' => $past]))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->employer)->post(route('jobs.store'), $this->validForm(['action' => 'publish', 'deadline' => $past]))
            ->assertSessionHasErrors('deadline');
    }

    // ----- editing -----

    public function test_owner_can_edit(): void
    {
        $job = $this->makeJob();

        $this->actingAs($this->employer)->get(route('jobs.edit', $job))->assertOk()->assertSee('Existing Job');

        $this->actingAs($this->employer)
            ->put(route('jobs.update', $job), $this->validForm(['title' => 'Renamed Job']))
            ->assertRedirect(route('jobs.show', $job));

        $this->assertSame('Renamed Job', $job->fresh()->title);
        $this->assertSame('active', $job->fresh()->status); // editing never changes the status
    }

    public function test_other_employer_cannot_edit_or_change_status(): void
    {
        $job = $this->makeJob();
        $intruder = $this->makeUser('business');

        $this->actingAs($intruder)->get(route('jobs.edit', $job))->assertForbidden();
        $this->actingAs($intruder)->put(route('jobs.update', $job), $this->validForm(['title' => 'Hacked']))->assertForbidden();
        $this->actingAs($intruder)->patch(route('jobs.status', $job), ['action' => 'close'])->assertForbidden();

        $this->assertSame('Existing Job', $job->fresh()->title);
        $this->assertSame('active', $job->fresh()->status);
    }

    // ----- publish / close / reopen -----

    public function test_status_lifecycle(): void
    {
        $job = $this->makeJob(['status' => 'draft']);
        $as = $this->actingAs($this->employer);

        $as->patch(route('jobs.status', $job), ['action' => 'publish']);
        $this->assertSame('active', $job->fresh()->status);

        $as->patch(route('jobs.status', $job), ['action' => 'close']);
        $this->assertSame('closed', $job->fresh()->status);

        $as->patch(route('jobs.status', $job), ['action' => 'reopen']);
        $this->assertSame('active', $job->fresh()->status);
    }

    public function test_invalid_status_changes_are_blocked(): void
    {
        $draft = $this->makeJob(['status' => 'draft']);
        $as = $this->actingAs($this->employer);

        $as->patch(route('jobs.status', $draft), ['action' => 'reopen'])->assertSessionHas('error'); // can't reopen a draft
        $as->patch(route('jobs.status', $draft), ['action' => 'delete_everything'])->assertSessionHas('error'); // made up
        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_cannot_reopen_or_publish_with_past_deadline(): void
    {
        $closed = $this->makeJob(['status' => 'closed', 'deadline' => now()->subDays(2)->toDateString()]);

        $this->actingAs($this->employer)->patch(route('jobs.status', $closed), ['action' => 'reopen'])->assertSessionHas('error');
        $this->assertSame('closed', $closed->fresh()->status);
    }
}

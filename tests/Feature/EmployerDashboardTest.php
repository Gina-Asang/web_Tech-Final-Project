<?php

namespace Tests\Feature; // this file lives in the tests/Feature folder

use App\Models\Application; // the application model
use App\Models\Opportunity; // the job model
use App\Models\User; // the user model
use Illuminate\Foundation\Testing\DatabaseTransactions; // undoes every database change after each test
use Tests\TestCase; // Laravel's base test class

// Automatic checks for the employer dashboard (GET /employer/dashboard).
// Run them with: php artisan test --filter=EmployerDashboardTest
// DatabaseTransactions = every test's rows are rolled back, so the real database is never changed.
class EmployerDashboardTest extends TestCase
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
            'name' => 'Dash Tester',
            'email' => 'dash-' . uniqid() . '@example.com',
            'phone' => 'ED' . uniqid(),
            'account_type' => $type,
            'password' => 'password',
        ]);
    }

    private function makeJob(User $owner, array $overrides = []): Opportunity
    {
        return Opportunity::create(array_merge([
            'user_id' => $owner->id,
            'title' => 'Dash Job ' . uniqid(),
            'opportunity_type' => 'full_time',
            'description' => 'A dashboard test job description.',
            'location' => 'Ho',
            'work_arrangement' => 'on_site',
            'deadline' => now()->addDays(10)->toDateString(),
            'status' => 'active',
        ], $overrides));
    }

    private function apply(Opportunity $job, string $status = 'submitted'): void
    {
        Application::create([
            'opportunity_id' => $job->id,
            'user_id' => $this->makeUser('individual')->id,
            'cv_path' => 'cvs/t.pdf',
            'status' => $status,
        ]);
    }

    public function test_guest_and_job_seeker_cannot_open_it(): void
    {
        $this->get(route('employer.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($this->makeUser('individual'))->get(route('employer.dashboard'))->assertForbidden();
    }

    public function test_shows_only_own_jobs_with_counts(): void
    {
        $mine = $this->makeJob($this->employer, ['title' => 'My Dash Job']);
        $this->makeJob($this->makeUser('business'), ['title' => 'Someone Elses Job']);

        $this->apply($mine);                  // new
        $this->apply($mine);                  // new
        $this->apply($mine, 'shortlisted');   // already reviewed

        $response = $this->actingAs($this->employer)->get(route('employer.dashboard'));

        $response->assertOk()
            ->assertSee('My Dash Job')
            ->assertDontSee('Someone Elses Job')
            ->assertSee('<strong>3</strong> applications', false) // false = compare the raw HTML (the 3 is in bold)
            ->assertSee('2 new');

        $this->assertSame(3, $response->viewData('stats')['applications']);
        $this->assertSame(2, $response->viewData('stats')['new']);
    }

    public function test_tabs_filter_by_group(): void
    {
        $this->makeJob($this->employer, ['title' => 'Tab Open']);
        $this->makeJob($this->employer, ['title' => 'Tab Draft', 'status' => 'draft']);
        $this->makeJob($this->employer, ['title' => 'Tab Closed', 'status' => 'closed']);
        $this->makeJob($this->employer, ['title' => 'Tab Expired', 'deadline' => now()->subDay()->toDateString()]);

        $as = $this->actingAs($this->employer);
        $as->get(route('employer.dashboard', ['tab' => 'draft']))->assertSee('Tab Draft')->assertDontSee('Tab Open');
        $as->get(route('employer.dashboard', ['tab' => 'expired']))->assertSee('Tab Expired')->assertDontSee('Tab Closed');
        $as->get(route('employer.dashboard', ['tab' => 'open']))->assertSee('Tab Open')->assertDontSee('Tab Expired');
        // a made-up tab falls back to "all"
        $as->get(route('employer.dashboard', ['tab' => 'nonsense']))->assertOk()->assertSee('Tab Open')->assertSee('Tab Draft');
    }

    public function test_empty_dashboard(): void
    {
        $this->actingAs($this->employer)->get(route('employer.dashboard'))
            ->assertOk()->assertSee("You haven't posted any jobs yet", false);
    }
}

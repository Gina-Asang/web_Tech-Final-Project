<?php

namespace Tests\Feature; // this file lives in the tests/Feature folder

use App\Models\Application; // the application model
use App\Models\Opportunity; // the job model
use App\Models\User; // the user model
use Illuminate\Foundation\Testing\DatabaseTransactions; // undoes every database change after each test
use Illuminate\Http\UploadedFile; // makes fake uploaded files for tests
use Illuminate\Support\Facades\Storage; // to swap the real disk for a fake one
use Tests\TestCase; // Laravel's base test class

// Automatic checks for applying for a job (form -> review -> submit) and downloading CVs.
// Run them with: php artisan test --filter=ApplyForJobTest
// DatabaseTransactions = database rows are rolled back; Storage::fake = files go to a throw-away folder.
class ApplyForJobTest extends TestCase
{
    use DatabaseTransactions;

    private User $employer;
    private User $seeker;
    private Opportunity $job;

    protected function setUp(): void
    {
        parent::setUp();

        // Storage::fake('local') = during this test, the "local" disk is a temporary test folder,
        // so no real CVs are created or deleted
        Storage::fake('local');

        $this->employer = $this->makeUser('business');
        $this->seeker = $this->makeUser('individual');
        $this->job = $this->makeJob();
    }

    private function makeUser(string $type): User
    {
        return User::create([
            'name' => 'Apply Tester',
            'email' => 'apply-' . uniqid() . '@example.com',
            'phone' => 'AP' . uniqid(),
            'account_type' => $type,
            'password' => 'password',
        ]);
    }

    private function makeJob(array $overrides = []): Opportunity
    {
        return Opportunity::create(array_merge([
            'user_id' => $this->employer->id,
            'title' => 'Apply Test Job',
            'opportunity_type' => 'full_time',
            'description' => 'A job to apply for in the tests.',
            'location' => 'Accra',
            'work_arrangement' => 'remote',
            'deadline' => now()->addDays(10)->toDateString(),
            'status' => 'active',
        ], $overrides));
    }

    // a REAL temporary file wrapped as an upload. We don't use UploadedFile::fake() here, because fake files
    // report their type from the NAME only; a real file makes Laravel read the CONTENT, like a real upload.
    private function upload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'cv'); // make an empty temp file and get its path
        file_put_contents($path, $content);        // write our content into it
        return new UploadedFile($path, $name, null, null, true); // true = "test mode" (skip the real-upload check)
    }

    // a small but real PDF: it starts with "%PDF", which is how PHP recognises a PDF by its content
    private function pdf(string $name = 'my-cv.pdf', int $kb = 100): UploadedFile
    {
        return $this->upload($name, "%PDF-1.4\n" . str_repeat('A', max(0, $kb * 1024 - 9)));
    }

    // goes through step 2 and step 3 as the job seeker
    private function applyFully(?UploadedFile $cv = null, string $letter = 'Hello, please hire me.')
    {
        $this->actingAs($this->seeker)->post(route('applications.review', $this->job), [
            'cv' => $cv ?? $this->pdf(),
            'cover_letter' => $letter,
        ])->assertOk()->assertSee('Check your application');

        return $this->actingAs($this->seeker)->post(route('applications.store', $this->job));
    }

    // ----- who can apply -----

    public function test_guest_is_sent_to_login_and_employer_is_forbidden(): void
    {
        $this->get(route('applications.create', $this->job))->assertRedirect(route('login'));
        $this->actingAs($this->employer)->get(route('applications.create', $this->job))->assertForbidden();
    }

    public function test_cannot_apply_to_closed_expired_or_draft_jobs(): void
    {
        $closed = $this->makeJob(['status' => 'closed']);
        $expired = $this->makeJob(['deadline' => now()->subDay()->toDateString()]);
        $draft = $this->makeJob(['status' => 'draft']);
        $as = $this->actingAs($this->seeker);

        $as->get(route('applications.create', $closed))->assertRedirect(route('jobs.show', $closed));
        $as->post(route('applications.review', $expired), ['cv' => $this->pdf()])->assertRedirect(route('jobs.show', $expired));
        $as->get(route('applications.create', $draft))->assertNotFound();
    }

    // ----- the happy path -----

    public function test_full_apply_flow_saves_application_history_and_private_cv(): void
    {
        $this->actingAs($this->seeker)->get(route('applications.create', $this->job))->assertOk()->assertSee('Apply for Apply Test Job');

        $this->applyFully()->assertSessionHas('success');

        $application = Application::where('opportunity_id', $this->job->id)->where('user_id', $this->seeker->id)->firstOrFail();
        $this->assertSame('submitted', $application->status);
        $this->assertSame('Hello, please hire me.', $application->cover_letter);

        // the CV is in the PRIVATE "cvs" folder with a random name (not "my-cv.pdf"), and the temp folder is empty
        $this->assertStringStartsWith('cvs/', $application->cv_path);
        $this->assertStringNotContainsString('my-cv', $application->cv_path);
        Storage::disk('local')->assertExists($application->cv_path);
        $this->assertEmpty(Storage::disk('local')->files('cvs/tmp'));

        // the first timeline line was written
        $this->assertSame(['submitted'], $application->statusHistory()->pluck('new_status')->all());
    }

    public function test_review_step_does_not_save_anything_yet(): void
    {
        $this->actingAs($this->seeker)->post(route('applications.review', $this->job), ['cv' => $this->pdf()])->assertOk();

        $this->assertFalse(Application::where('opportunity_id', $this->job->id)->exists());
    }

    public function test_submit_without_review_is_sent_back(): void
    {
        $this->actingAs($this->seeker)->post(route('applications.store', $this->job))
            ->assertRedirect(route('applications.create', $this->job));
    }

    public function test_can_go_back_and_change_cover_letter_without_reuploading(): void
    {
        $as = $this->actingAs($this->seeker);
        $as->post(route('applications.review', $this->job), ['cv' => $this->pdf('first.pdf'), 'cover_letter' => 'Old text']);

        // back to the form: it shows the uploaded CV's name and the old text
        $as->get(route('applications.create', $this->job))->assertSee('first.pdf')->assertSee('Old text');

        // review again WITHOUT a new file: allowed, because the CV is already uploaded
        $as->post(route('applications.review', $this->job), ['cover_letter' => 'New text'])->assertOk()->assertSee('New text');
        $as->post(route('applications.store', $this->job));

        $this->assertSame('New text', Application::where('user_id', $this->seeker->id)->value('cover_letter'));
    }

    // ----- duplicates -----

    public function test_cannot_apply_twice(): void
    {
        $this->applyFully();

        // the form now redirects away with a message
        $this->actingAs($this->seeker)->get(route('applications.create', $this->job))
            ->assertRedirect(route('jobs.show', $this->job))
            ->assertSessionHas('error', 'You have already applied for this job.');

        $this->assertSame(1, Application::where('opportunity_id', $this->job->id)->where('user_id', $this->seeker->id)->count());
    }

    // ----- CV validation -----

    public function test_cv_is_required_and_must_be_a_real_small_pdf(): void
    {
        $as = $this->actingAs($this->seeker);

        $as->post(route('applications.review', $this->job), [])->assertSessionHasErrors('cv');

        // a Word-style file (wrong extension)
        $as->post(route('applications.review', $this->job), ['cv' => $this->upload('cv.docx', 'PK fake word file')])
            ->assertSessionHasErrors('cv');

        // a text file pretending to be a PDF by its name: the CONTENT check must catch it
        $as->post(route('applications.review', $this->job), ['cv' => $this->upload('cv.pdf', 'just text, not a pdf')])
            ->assertSessionHasErrors('cv');

        // a real PDF renamed to .exe: the NAME check must catch it
        $as->post(route('applications.review', $this->job), ['cv' => $this->upload('cv.exe', "%PDF-1.4\nhello")])
            ->assertSessionHasErrors('cv');

        // a real PDF that is too big (3 MB)
        $as->post(route('applications.review', $this->job), ['cv' => $this->pdf('big.pdf', 3 * 1024)])
            ->assertSessionHasErrors('cv');

        // cover letter too long
        $as->post(route('applications.review', $this->job), ['cv' => $this->pdf(), 'cover_letter' => str_repeat('a', 3001)])
            ->assertSessionHasErrors('cover_letter');
    }

    // ----- CV download permissions -----

    public function test_only_applicant_and_job_owner_can_download_cv(): void
    {
        $this->applyFully();
        $application = Application::where('user_id', $this->seeker->id)->firstOrFail();

        $this->actingAs($this->seeker)->get(route('applications.cv', $application))->assertOk()->assertDownload();
        $this->actingAs($this->employer)->get(route('applications.cv', $application))->assertOk()->assertDownload();

        $this->actingAs($this->makeUser('business'))->get(route('applications.cv', $application))->assertForbidden();
        $this->actingAs($this->makeUser('individual'))->get(route('applications.cv', $application))->assertForbidden();
        // log out (in tests, actingAs() keeps the last user logged in), then try as a visitor
        $this->app['auth']->forgetGuards();
        $this->get(route('applications.cv', $application))->assertRedirect(route('login'));
    }
}

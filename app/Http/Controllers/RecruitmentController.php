<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobApplicationStageHistory;
use App\Models\PlatformNotification;
use App\Support\RecruitmentSchema;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Handles employer-owned application review, private notes and interview invitations.
 */
class RecruitmentController extends Controller
{
    public function show(int $jobApplication)
    {
        $this->ensureApplicationWorkflowSchema();
        $jobApplication = JobApplication::findOrFail($jobApplication);
        $jobApplication = $this->ownedApplication($jobApplication);
        $jobApplication->load([
            'posting.organisation.businessProfile',
            'applicant.individualProfile',
            'documents',
            'stageHistory.changedBy',
        ]);
        $employerNotesAvailable = RecruitmentSchema::canUseEmployerNotes();
        if ($employerNotesAvailable) {
            $jobApplication->load('notes.author');
        }

        return view('business.jobs.application-show', compact('jobApplication', 'employerNotesAvailable'));
    }

    public function updateStage(Request $request, int $jobApplication)
    {
        $this->ensureApplicationWorkflowSchema();
        $jobApplication = JobApplication::findOrFail($jobApplication);
        $jobApplication = $this->ownedApplication($jobApplication);
        $stage = $request->validate([
            'recruitment_stage' => ['required', Rule::in(array_keys(JobApplication::STAGES))],
        ])['recruitment_stage'];

        abort_if($stage === 'interview_scheduled', 422, 'Use the interview invitation form to schedule an interview.');

        DB::transaction(function () use ($jobApplication, $stage) {
            $application = JobApplication::whereKey($jobApplication->id)->lockForUpdate()->firstOrFail();
            $oldStage = $application->recruitment_stage ?: 'submitted';
            abort_unless(
                in_array($stage, JobApplication::allowedNextStages($oldStage), true),
                422,
                'That recruitment stage change is not allowed.'
            );

            $application->moveToStage($stage);
            $application->save();
            $this->recordStageChange($application, $oldStage, $stage);
            if ($stage === 'shortlisted') {
                $this->notifyApplicant(
                    $application,
                    'Shortlisted for an interview',
                    'Congratulations, you have been shortlisted for an interview for "'
                        . $application->posting->title
                        . '". The employer will send the interview date, time and location or meeting link shortly.'
                );
            } else {
                $this->notifyApplicant($application, 'Application stage updated', 'Your application is now at: ' . JobApplication::STAGES[$stage] . '.');
            }
        });

        return back()->with('success', 'Application stage updated.');
    }

    public function addNote(Request $request, int $jobApplication)
    {
        $this->ensureEmployerNotesSchema();
        $jobApplication = JobApplication::findOrFail($jobApplication);
        $jobApplication = $this->ownedApplication($jobApplication);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $jobApplication->notes()->create([
            'author_id' => auth()->id(),
            'body' => $validated['body'],
        ]);

        return back()->with('success', 'Internal note saved.');
    }

    public function sendInterviewInvitation(Request $request, int $jobApplication)
    {
        $this->ensureApplicationWorkflowSchema();
        $jobApplication = JobApplication::findOrFail($jobApplication);
        $jobApplication = $this->ownedApplication($jobApplication);
        $validated = $request->validate([
            'format' => ['required', Rule::in(['in_person', 'online'])],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'venue' => ['nullable', 'string', 'max:2000', 'required_if:format,in_person'],
            'meeting_link' => ['nullable', 'url', 'max:2048', 'required_if:format,online'],
            'instructions' => ['nullable', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($jobApplication, $validated) {
            $application = JobApplication::whereKey($jobApplication->id)
                ->lockForUpdate()
                ->firstOrFail();
            $oldStage = $application->recruitment_stage;
            abort_unless(
                in_array($oldStage, ['under_review', 'shortlisted'], true),
                422,
                'Move the application to under review before sending an interview invitation.'
            );

            if ($oldStage === 'under_review') {
                $this->recordStageChange($application, 'under_review', 'shortlisted');
            }

            $scheduledAt = Carbon::parse($validated['scheduled_at'], config('app.timezone'));
            $application->moveToStage('interview_scheduled');
            $application->save();
            $this->recordStageChange($application, $oldStage === 'under_review' ? 'shortlisted' : $oldStage, 'interview_scheduled');
            $message = 'Congratulations, you have been shortlisted for an interview for "'
                . $application->posting->title . '" on '
                . $scheduledAt->format('l, d M Y \a\t g:i A')
                . ' (' . config('app.timezone') . ').';
            $message .= PHP_EOL . ($validated['format'] === 'online'
                ? 'Meeting link: ' . $validated['meeting_link']
                : 'Location: ' . $validated['venue']);
            if (! empty($validated['instructions'])) {
                $message .= PHP_EOL . 'Instructions: ' . $validated['instructions'];
            }
            $this->notifyApplicant(
                $application,
                'Shortlisted for an interview',
                $message
            );
        });

        return back()->with('success', 'Interview details have been sent to the applicant by notification.');
    }

    /**
     * Resolve an application only when it belongs to a posting owned by this business.
     */
    private function ownedApplication(JobApplication $jobApplication): JobApplication
    {
        return JobApplication::whereKey($jobApplication->id)
            ->whereHas('posting', fn ($query) => $query->where('user_id', auth()->id()))
            ->firstOrFail();
    }

    private function recordStageChange(JobApplication $application, ?string $oldStage, string $newStage): void
    {
        JobApplicationStageHistory::create([
            'job_application_id' => $application->id,
            'changed_by' => auth()->id(),
            'old_stage' => $oldStage,
            'new_stage' => $newStage,
        ]);
    }

    private function notifyApplicant(JobApplication $application, string $title, string $message): void
    {
        $application->loadMissing('posting');
        PlatformNotification::create([
            'user_id' => $application->user_id,
            'title' => $title,
            'message' => $message,
            'link' => route('applications.show', $application),
        ]);
    }

    private function ensureEmployerNotesSchema(): void
    {
        abort_unless(
            RecruitmentSchema::canUseEmployerNotes(),
            503,
            'Employer notes are unavailable until their schema is set up.'
        );
    }

    private function ensureApplicationWorkflowSchema(): void
    {
        abort_unless(
            RecruitmentSchema::canSubmitApplications(),
            503,
            'Application review is unavailable until the application schema is set up.'
        );
    }
}

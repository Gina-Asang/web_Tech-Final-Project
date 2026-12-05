<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\PlatformNotification;
use App\Support\RecruitmentSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Lets a business manage only its own opportunities and review their applicants.
 */
class BusinessJobPostingController extends Controller
{
    public function index()
    {
        $postings = auth()->user()->jobPostings()
            ->withCount('applications')
            ->latest()
            ->paginate(10);

        return view('business.jobs.index', compact('postings'));
    }

    public function create()
    {
        return view('business.jobs.create', ['types' => JobPosting::TYPES]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatedPosting($request);
        $validated['user_id'] = auth()->id();
        $validated['status'] = 'open';

        JobPosting::create($validated);

        return redirect()->route('business.jobs.index')
            ->with('success', 'Your opportunity has been published.');
    }

    public function edit(JobPosting $jobPosting)
    {
        $jobPosting = $this->ownedPosting($jobPosting);

        return view('business.jobs.edit', [
            'jobPosting' => $jobPosting,
            'types' => JobPosting::TYPES,
        ]);
    }

    public function update(Request $request, JobPosting $jobPosting)
    {
        $jobPosting = $this->ownedPosting($jobPosting);
        $jobPosting->update($this->validatedPosting($request));

        return redirect()->route('business.jobs.index')
            ->with('success', 'Your opportunity has been updated.');
    }

    public function updateStatus(Request $request, JobPosting $jobPosting)
    {
        $jobPosting = $this->ownedPosting($jobPosting);
        $status = $request->validate(['status' => ['required', Rule::in(['open', 'closed'])]])['status'];
        $jobPosting->update(['status' => $status]);

        return back()->with('success', 'Opportunity status updated.');
    }

    public function applications(JobPosting $jobPosting, Request $request)
    {
        $jobPosting = $this->ownedPosting($jobPosting);
        if (! Schema::hasTable('job_applications')) {
            return redirect()->route('business.jobs.index')
                ->with('info', 'Applicant lists will be available after the existing jobs schema is set up.');
        }
        $activeStage = $request->validate([
            'stage' => ['nullable', Rule::in(array_keys(JobApplication::STAGES))],
        ])['stage'] ?? null;
        $applicationWorkflowAvailable = RecruitmentSchema::canSubmitApplications();
        $employerNotesAvailable = RecruitmentSchema::canUseEmployerNotes();
        $query = $jobPosting->applications()
            ->with(['applicant.individualProfile', 'posting'])
            ->latest();
        if ($activeStage) {
            if ($applicationWorkflowAvailable) {
                $query->where('recruitment_stage', $activeStage);
            } else {
                $legacyStatuses = [
                    'submitted' => 'submitted',
                    'under_review' => 'reviewing',
                    'selected' => 'accepted',
                    'unsuccessful' => 'rejected',
                ];
                if (isset($legacyStatuses[$activeStage])) {
                    $query->where('status', $legacyStatuses[$activeStage]);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }
        }
        $applications = $query->paginate(10)->withQueryString();

        return view('business.jobs.applications', compact(
            'jobPosting',
            'applications',
            'activeStage',
            'applicationWorkflowAvailable',
            'employerNotesAvailable'
        ));
    }

    public function allApplications(Request $request)
    {
        if (! Schema::hasTable('job_applications')) {
            return redirect()->route('business.jobs.index')
                ->with('info', 'Applicant lists will be available after the existing jobs schema is set up.');
        }
        $businessId = auth()->id();
        $activeStage = $request->validate([
            'stage' => ['nullable', Rule::in(array_keys(JobApplication::STAGES))],
        ])['stage'] ?? null;
        $applicationWorkflowAvailable = RecruitmentSchema::canSubmitApplications();
        $employerNotesAvailable = RecruitmentSchema::canUseEmployerNotes();
        $query = JobApplication::whereHas('posting', fn ($query) => $query->where('user_id', $businessId))
            ->with(['posting', 'applicant.individualProfile'])
            ->latest();
        if ($activeStage) {
            if ($applicationWorkflowAvailable) {
                $query->where('recruitment_stage', $activeStage);
            } else {
                $legacyStatuses = [
                    'submitted' => 'submitted',
                    'under_review' => 'reviewing',
                    'selected' => 'accepted',
                    'unsuccessful' => 'rejected',
                ];
                if (isset($legacyStatuses[$activeStage])) {
                    $query->where('status', $legacyStatuses[$activeStage]);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }
        }
        $applications = $query->paginate(12)->withQueryString();
        $jobPosting = null;

        return view('business.jobs.applications', compact(
            'applications',
            'jobPosting',
            'activeStage',
            'applicationWorkflowAvailable',
            'employerNotesAvailable'
        ));
    }

    public function updateApplicationStatus(Request $request, JobPosting $jobPosting, int $jobApplication)
    {
        $jobPosting = $this->ownedPosting($jobPosting);
        if (! Schema::hasTable('job_applications')) {
            return redirect()->route('business.jobs.index')
                ->with('info', 'Application review will be available after the existing jobs schema is set up.');
        }
        $jobApplication = JobApplication::findOrFail($jobApplication);
        abort_unless((int) $jobApplication->job_posting_id === (int) $jobPosting->id, 404);

        $status = $request->validate([
            'status' => ['required', Rule::in(['reviewing', 'accepted', 'rejected'])],
        ])['status'];

        $applicationWorkflowAvailable = RecruitmentSchema::canSubmitApplications();
        DB::transaction(function () use ($jobApplication, $jobPosting, $status, $applicationWorkflowAvailable) {
            $application = JobApplication::whereKey($jobApplication->id)->lockForUpdate()->firstOrFail();
            $allowedTransitions = [
                'submitted' => ['reviewing', 'accepted', 'rejected'],
                'reviewing' => ['accepted', 'rejected'],
            ];
            abort_unless(
                in_array($status, $allowedTransitions[$application->status] ?? [], true),
                422,
                'That application status change is not allowed.'
            );

            if (! $applicationWorkflowAvailable) {
                $application->update(['status' => $status]);
                PlatformNotification::create([
                    'user_id' => $application->user_id,
                    'title' => 'Application status updated',
                    'message' => 'Your application for "' . $jobPosting->title . '" is now ' . ucfirst($status) . '.',
                    'link' => route('applications.index'),
                ]);

                return;
            }

            $oldStage = $application->recruitment_stage ?: 'submitted';
            $newStage = match ($status) {
                'reviewing' => 'under_review',
                'accepted' => 'selected',
                'rejected' => 'unsuccessful',
            };
            $application->moveToStage($newStage);
            $application->save();
            $application->stageHistory()->create([
                'changed_by' => auth()->id(),
                'old_stage' => $oldStage,
                'new_stage' => $newStage,
            ]);
            PlatformNotification::create([
                'user_id' => $application->user_id,
                'title' => 'Application status updated',
                'message' => 'Your application for "' . $jobPosting->title . '" is now ' . JobApplication::STAGES[$newStage] . '.',
                'link' => route('applications.show', $application),
            ]);
        });

        return back()->with('success', 'Applicant status updated.');
    }

    private function ownedPosting(JobPosting $jobPosting): JobPosting
    {
        // The authenticated business account, not a submitted user_id, defines ownership.
        return auth()->user()->jobPostings()->whereKey($jobPosting->id)->firstOrFail();
    }

    private function validatedPosting(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:20', 'max:12000'],
            'location' => ['required', 'string', 'max:255'],
            'employment_type' => ['required', Rule::in(array_keys(JobPosting::TYPES))],
            'deadline' => ['nullable', 'date', 'after_or_equal:today'],
        ]);
    }
}

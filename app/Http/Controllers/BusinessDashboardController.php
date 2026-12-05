<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Support\RecruitmentSchema;
use Illuminate\Support\Facades\Schema;

/**
 * Provides organisation-owned posting and applicant metrics for the business workspace.
 */
class BusinessDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $businessProfile = $user->businessProfile;
        $postingCount = $user->jobPostings()->count();
        $applicationTableAvailable = Schema::hasTable('job_applications');
        $postingQuery = $user->jobPostings();
        if ($applicationTableAvailable) {
            $postingQuery->withCount('applications');
        }
        $postings = $postingQuery->latest()->take(5)->get();
        if (! $applicationTableAvailable) {
            $postings->each(fn ($posting) => $posting->setAttribute('applications_count', 0));
        }
        $postingIds = $user->jobPostings()->select('id');
        $applicationCount = $applicationTableAvailable
            ? JobApplication::whereIn('job_posting_id', $postingIds)->count()
            : 0;
        $applicationWorkflowAvailable = RecruitmentSchema::canSubmitApplications();
        if (! $applicationTableAvailable) {
            $inReviewCount = 0;
            $interviewInvitationCount = 0;
            $selectedCount = 0;
        } elseif ($applicationWorkflowAvailable) {
            $inReviewCount = JobApplication::whereIn('job_posting_id', $postingIds)
                ->whereIn('recruitment_stage', ['submitted', 'under_review', 'shortlisted'])
                ->count();
            $interviewInvitationCount = JobApplication::whereIn('job_posting_id', $postingIds)
                ->where('recruitment_stage', 'interview_scheduled')
                ->count();
            $selectedCount = JobApplication::whereIn('job_posting_id', $postingIds)
                ->where('recruitment_stage', 'selected')
                ->count();
        } else {
            // Until the migration is applied, keep the previous status metrics available.
            $inReviewCount = JobApplication::whereIn('job_posting_id', $postingIds)
                ->whereIn('status', ['submitted', 'reviewing'])
                ->count();
            $interviewInvitationCount = 0;
            $selectedCount = JobApplication::whereIn('job_posting_id', $postingIds)
                ->where('status', 'accepted')
                ->count();
        }
        $openPostingCount = $user->jobPostings()
            ->where('status', 'open')
            ->where(fn ($query) => $query->whereNull('deadline')->orWhereDate('deadline', '>=', today()))
            ->count();
        $recentApplications = $applicationTableAvailable
            ? JobApplication::whereIn('job_posting_id', $postingIds)
                ->with(['posting', 'applicant'])
                ->latest()
                ->take(5)
                ->get()
            : collect();

        return view('dashboard.business', compact(
            'user',
            'businessProfile',
            'postingCount',
            'postings',
            'applicationCount',
            'inReviewCount',
            'interviewInvitationCount',
            'selectedCount',
            'applicationWorkflowAvailable',
            'openPostingCount',
            'recentApplications'
        ));
    }
}

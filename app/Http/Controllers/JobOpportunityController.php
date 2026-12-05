<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Lists active jobs and internships for individual accounts.
 * These opportunities remain separate from marketplace service listings.
 */
class JobOpportunityController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'employment_type' => ['nullable', Rule::in(array_keys(JobPosting::TYPES))],
        ]);

        $postings = JobPosting::open()
            ->where(fn ($query) => $query->whereNull('deadline')->orWhereDate('deadline', '>=', today()))
            ->with('organisation.businessProfile')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('title', 'like', '%' . $search . '%')
                        ->orWhere('description', 'like', '%' . $search . '%');
                });
            })
            ->when($filters['location'] ?? null, fn ($query, $location) => $query->where('location', 'like', '%' . $location . '%'))
            ->when($filters['employment_type'] ?? null, fn ($query, $type) => $query->where('employment_type', $type))
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('opportunities.index', [
            'postings' => $postings,
            'types' => JobPosting::TYPES,
        ]);
    }

    public function show(JobPosting $jobPosting)
    {
        abort_unless(
            $jobPosting->status === 'open'
                && (! $jobPosting->deadline || $jobPosting->deadline->endOfDay()->isFuture()),
            404
        );

        $jobPosting->load('organisation.businessProfile');
        $hasApplied = auth()->user()->jobApplications()
            ->where('job_posting_id', $jobPosting->id)
            ->exists();

        return view('opportunities.show', compact('jobPosting', 'hasApplied'));
    }
}

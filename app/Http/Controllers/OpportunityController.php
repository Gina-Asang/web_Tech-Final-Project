<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Opportunity; // the Opportunity (job) model
use Illuminate\Http\Request; // holds what the browser sent (e.g. the filters in the URL)

// handles the job pages (we say "Opportunity" in code because Laravel already uses the word "Job")
class OpportunityController extends Controller
{
    // the filter names we read from the URL, e.g. /jobs?search=developer&work_arrangement=remote
    // (shared with the API controller, so both read exactly the same filters)
    public const FILTERS = ['search', 'opportunity_type', 'location', 'work_arrangement', 'closing_within'];

    // how many jobs per page
    public const PER_PAGE = 9;

    // shows the Browse Jobs page (GET /jobs). Anyone can see it, logged in or not.
    public function index(Request $request)
    {
        $jobs = self::searchQuery($request) // the shared search (see below)
            ->paginate(self::PER_PAGE)      // only 9 jobs per page; Laravel works out the page from ?page=2
            ->withQueryString();            // keep the filters in the "next page" links

        // send everything to resources/views/jobs/index.blade.php
        return view('jobs.index', [
            'jobs' => $jobs,
            'types' => Opportunity::TYPES,                 // for the "Job type" dropdown
            'arrangements' => Opportunity::ARRANGEMENTS,   // for the "Work arrangement" dropdown
            'closingWithin' => Opportunity::CLOSING_WITHIN, // for the "Closing within" dropdown
            'sorts' => Opportunity::SORTS,                 // for the "Sort by" dropdown
        ]);
    }

    // shows ONE job's details page (GET /jobs/{opportunity}, e.g. /jobs/3).
    //
    // ROUTE MODEL BINDING: the route placeholder is called {opportunity} and this parameter is
    // "Opportunity $opportunity" (same name), so Laravel finds job 3 for us. A missing id gives a 404 page
    // automatically, before this code even runs.
    public function show(Request $request, Opportunity $opportunity)
    {
        $user = $request->user(); // the logged-in user, or null for a visitor who isn't logged in

        // is the person looking at this page the employer who posted the job?
        // (int) on both sides so we compare number with number; === means "exactly equal"
        $isOwner = $user !== null && (int) $opportunity->user_id === (int) $user->id;

        // DRAFTS are private: only their owner may preview them. Everyone else gets "404 Not Found",
        // which doesn't even reveal that the draft exists.
        // (Closed and expired jobs stay visible, so links from "My Applications" keep working;
        //  the page just says applications are closed.)
        if ($opportunity->status === 'draft' && ! $isOwner) {
            abort(404);
        }

        // load the employer and their company profile (for the company name and "About the company")
        $opportunity->load('employer.businessProfile');

        // has THIS user already applied for this job? (only job seekers can apply, so only look for them)
        // first() gives the application, or null if there isn't one
        $existingApplication = null;
        if ($user !== null && $user->account_type === 'individual') {
            $existingApplication = $opportunity->applications()
                ->where('user_id', $user->id) // only their own application, never someone else's
                ->first();
        }

        // up to 3 other open jobs from the same employer, for the "More jobs from ..." box
        $moreJobs = Opportunity::open()
            ->where('user_id', $opportunity->user_id) // same employer
            ->whereKeyNot($opportunity->id)           // but not this job
            ->latest()
            ->take(3)
            ->get();

        // send everything to resources/views/jobs/show.blade.php
        return view('jobs.show', [
            'job' => $opportunity,
            'isOwner' => $isOwner,
            'existingApplication' => $existingApplication, // null = hasn't applied (or isn't a job seeker)
            'moreJobs' => $moreJobs,
        ]);
    }

    // the search used by BOTH this page and the live-search API (Api\OpportunityController),
    // so typing in the box and pressing "Search" always give the same jobs.
    // "public static" = other classes can call it as OpportunityController::searchQuery($request)
    public static function searchQuery(Request $request)
    {
        return Opportunity::with('employer.businessProfile') // load each job's employer + company in 2 extra queries in total,
                                                            // not 2 per job (avoids the slow "N+1 problem")
            ->open()                                        // ONLY published jobs whose deadline hasn't passed
            ->filter($request->only(self::FILTERS))        // only() = take just these keys from the URL, ignore anything else
            ->sortBy($request->input('sort'));             // newest / closing soonest / highest pay
    }
}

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

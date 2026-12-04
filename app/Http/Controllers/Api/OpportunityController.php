<?php

namespace App\Http\Controllers\Api; // this file lives in the App\Http\Controllers\Api folder

use App\Http\Controllers\Controller; // Laravel's base controller
use App\Http\Controllers\OpportunityController as WebOpportunityController; // the web controller (for its shared search)
use App\Models\Opportunity; // the Opportunity (job) model
use Illuminate\Http\JsonResponse; // type for JSON replies
use Illuminate\Http\Request; // holds what the browser sent

// JSON endpoint used by the live search on the Browse Jobs page.
// JSON = a plain-text format for sending data, e.g. {"total": 5}. JavaScript can read it easily.
class OpportunityController extends Controller
{
    // GET /api/jobs?search=...&location=... -> the matching open jobs as JSON
    public function index(Request $request): JsonResponse
    {
        // EXACTLY the same search as the web page, so the results always match
        $jobs = WebOpportunityController::searchQuery($request)
            ->paginate(WebOpportunityController::PER_PAGE)
            ->withPath(route('jobs.index')) // page links point to /jobs, not /api/jobs
            ->withQueryString();            // keep the filters in the page links

        return response()->json([
            'total' => $jobs->total(),              // how many jobs matched
            'current_page' => $jobs->currentPage(), // which page this is
            'last_page' => $jobs->lastPage(),       // how many pages there are

            // the jobs as plain data. ONLY public information: no emails, phone numbers or applicant data.
            'data' => $jobs->getCollection()->map(fn (Opportunity $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'company' => $job->companyName(),
                'type' => $job->typeLabel(),
                'work_arrangement' => $job->arrangementLabel(),
                'location' => $job->location,
                'compensation' => $job->formattedCompensation(),
                'deadline' => $job->deadline->toDateString(), // e.g. "2026-12-31"
                'url' => route('jobs.show', $job),            // link to the job details page, e.g. /jobs/3
            ]),

            // the results area already built with the SAME Blade template as the page,
            // so the live results look exactly like the normal ones
            'html' => view('jobs.partials.results', ['jobs' => $jobs])->render(),
        ]);
    }
}

<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Application; // one person's application for one job
use App\Models\Opportunity; // the job model
use Illuminate\Http\Request; // holds what the browser sent
use Illuminate\Validation\Rule; // helper for validation rules, e.g. Rule::in([...])

// the EMPLOYER's side of applications: see who applied to one of their jobs, change statuses, keep private notes.
// the routes use "auth" + "account.type:business", and every method ALSO checks the job belongs to this employer.
class ApplicantController extends Controller
{
    // =====================================================================
    // THE APPLICANTS PAGE   GET /jobs/{opportunity}/applicants
    // =====================================================================
    public function index(Request $request, Opportunity $opportunity)
    {
        $this->authorizeJobOwner($request, $opportunity); // 403 if it's not their job

        // which status tab is chosen (?status=shortlisted). Anything that isn't a real status means "all".
        $status = array_key_exists($request->query('status'), Application::STATUSES) ? $request->query('status') : null;

        // all applications for THIS job, with each applicant and their timeline loaded in a few queries in total
        $applications = $opportunity->applications()
            ->with(['applicant', 'statusHistory'])
            ->when($status, fn ($q) => $q->where('status', $status)) // when() only adds the filter if a tab is chosen
            ->oldest()                                               // first come, first served
            ->get();

        return view('employer.applicants', [
            'job' => $opportunity,
            'applications' => $applications,
            'status' => $status,
            'counts' => $this->statusCounts($opportunity), // the number on each tab
        ]);
    }

    // =====================================================================
    // CHANGE AN APPLICATION'S STATUS   PATCH /applications/{application}/status
    // =====================================================================
    // Called by Fetch from manage-applicants.js (answers with JSON), or by the normal form if JavaScript is off
    // (answers with a redirect). $request->expectsJson() tells us which: Fetch sends "Accept: application/json".
    public function updateStatus(Request $request, Application $application)
    {
        $this->authorizeJobOwner($request, $application->opportunity); // only the employer of THIS job

        // the new status must be one of the real statuses...
        $request->validate(
            ['status' => ['required', Rule::in(array_keys(Application::STATUSES))]],
            ['status.required' => 'Please choose a new status.', 'status.in' => 'Please choose a status from the list.']
        );
        $newStatus = $request->input('status');

        // ...AND an allowed next step from the CURRENT status (e.g. "rejected" can never go back to "interview").
        // This is checked on the server, so editing the dropdown in the browser can't get around it.
        if (! $application->employerCanChangeTo($newStatus)) {
            return $this->reply($request, $application, 'You can\'t change a "' . $application->statusLabel()
                . '" application to "' . Application::STATUSES[$newStatus] . '".', false);
        }

        // save the status + a timeline line, together (see Application::changeStatus)
        $application->changeStatus($newStatus, $request->user());

        return $this->reply($request, $application,
            $application->applicant->name . ' is now "' . $application->statusLabel() . '".');
    }

    // =====================================================================
    // SAVE PRIVATE NOTES   PATCH /applications/{application}/notes
    // =====================================================================
    public function updateNotes(Request $request, Application $application)
    {
        $this->authorizeJobOwner($request, $application->opportunity); // only the employer of THIS job

        $validated = $request->validate(
            ['employer_notes' => ['nullable', 'string', 'max:2000']],
            ['employer_notes.max' => 'Notes must be 2000 characters or fewer.']
        );

        // employer_notes is NOT in $fillable (on purpose), so it is set directly, one field at a time
        $application->employer_notes = $validated['employer_notes'] ?? null;
        $application->save();

        return $this->reply($request, $application, 'Notes saved. Only you can see them.');
    }

    // =====================================================================
    // HELPERS
    // =====================================================================

    // the answer for both actions above.
    //   Fetch (JSON): the message, whether it worked, the re-drawn applicant card, and the new tab counts,
    //                 so the JavaScript can update the page without reloading.
    //   normal form:  go back to the applicants page with a green (or red) message.
    private function reply(Request $request, Application $application, string $message, bool $ok = true)
    {
        if ($request->expectsJson()) {
            $application->load(['applicant', 'statusHistory']); // fresh data for the card

            return response()->json([
                'ok' => $ok,
                'message' => $message,
                'html' => view('employer.partials.applicant-card', ['application' => $application])->render(),
                'counts' => $this->statusCounts($application->opportunity),
            ], $ok ? 200 : 422); // 422 = "I understood the request, but it isn't allowed"
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }

    // how many applications this job has in each status, plus "all", e.g. ['all' => 5, 'submitted' => 2, ...]
    private function statusCounts(Opportunity $opportunity): array
    {
        // one query: SELECT status, COUNT(*) ... GROUP BY status
        $counts = $opportunity->applications()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status') // ['submitted' => 2, 'shortlisted' => 1]
            ->map(fn ($n) => (int) $n)
            ->all();

        return ['all' => array_sum($counts)] + $counts;
    }

    // stops with "403 Forbidden" unless the logged-in employer posted this job.
    // Every action here calls it first, so nobody can see or change applicants of someone else's job,
    // even by typing addresses by hand or sending requests with a tool like Postman.
    private function authorizeJobOwner(Request $request, Opportunity $opportunity): void
    {
        if ((int) $opportunity->user_id !== (int) $request->user()->id) {
            abort(403, 'You can only manage applicants for your own jobs.');
        }
    }
}

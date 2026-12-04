<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Opportunity; // the Opportunity (job) model
use Illuminate\Http\Request; // holds what the browser sent (e.g. the filters in the URL)
use Illuminate\Validation\Rule; // helper for validation rules, e.g. Rule::in([...])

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

    // =====================================================================
    // POST A JOB (employers only: the routes use the "auth" and "account.type:business" middleware,
    // so a visitor is sent to the login page and a job seeker gets 403 before any of this runs)
    // =====================================================================

    // create() - shows the empty "Post a job" form. GET /jobs/create
    public function create()
    {
        // a new, empty Opportunity (NOT saved) so the shared form can use $job->title etc. without errors
        return view('jobs.create', $this->formData(new Opportunity()));
    }

    // store() - checks and saves the new job. POST /jobs
    // Laravel has already checked the CSRF token (@csrf in the form) before this runs.
    public function store(Request $request)
    {
        // which button was pressed? "Save as draft" sends action=draft, "Publish" sends action=publish.
        // anything else (someone editing the HTML) is treated as a draft, the safe choice.
        $status = $request->input('action') === 'publish' ? 'active' : 'draft';

        // VALIDATE on the server (browser checks can be switched off). If anything fails, Laravel goes back
        // to the form with the error messages and the typed text, and none of the code below runs.
        // validate() returns ONLY the fields in the rules, so a sneaky "user_id" or "status" field is thrown away.
        $validated = $request->validate($this->jobRules($status === 'active'), $this->jobMessages());

        // the owner is ALWAYS the logged-in user, never something from the form
        $validated['user_id'] = $request->user()->id;
        $validated['status'] = $status;

        $job = Opportunity::create($validated); // INSERT INTO opportunities ...

        // Post/Redirect/Get: redirect after saving, so refreshing the next page can't post the job twice.
        // the details page lets the owner preview even a draft.
        return redirect()
            ->route('jobs.show', $job)
            ->with('success', $status === 'active'
                ? 'Your job has been published and is now on Browse Jobs.'
                : 'Saved as a draft. Only you can see it until you publish it.');
    }

    // =====================================================================
    // EDIT A JOB
    // =====================================================================

    // edit() - shows the form filled in with the job's current values. GET /jobs/{opportunity}/edit
    public function edit(Request $request, Opportunity $opportunity)
    {
        $this->authorizeOwner($request, $opportunity); // stop with 403 if it's not their job

        return view('jobs.edit', $this->formData($opportunity));
    }

    // update() - checks and saves the changes. PUT /jobs/{opportunity}
    // (the form sends POST + a hidden _method=PUT, because HTML forms can only send GET or POST)
    public function update(Request $request, Opportunity $opportunity)
    {
        $this->authorizeOwner($request, $opportunity); // stop with 403 if it's not their job

        // the status does NOT change here (that's what the Publish/Close/Reopen buttons are for).
        // but if the job is active, the deadline must still be today or later.
        $validated = $request->validate($this->jobRules($opportunity->status === 'active'), $this->jobMessages());

        $opportunity->update($validated); // UPDATE opportunities SET ... WHERE id = ?

        return redirect()
            ->route('jobs.show', $opportunity)
            ->with('success', 'Your changes have been saved.');
    }

    // =====================================================================
    // PUBLISH / CLOSE / REOPEN
    // =====================================================================

    // updateStatus() - one of the status buttons was pressed. PATCH /jobs/{opportunity}/status
    // the button sends action=publish, action=close or action=reopen
    public function updateStatus(Request $request, Opportunity $opportunity)
    {
        $this->authorizeOwner($request, $opportunity); // stop with 403 if it's not their job

        $actionName = $request->input('action');                       // e.g. "close"
        $action = Opportunity::STATUS_ACTIONS[$actionName] ?? null;     // its rules, or null if made up

        // 1) is it a real action, and allowed from the job's CURRENT status? (e.g. you can't "reopen" a draft)
        if ($action === null || ! in_array($opportunity->status, $action['from'], true)) {
            return back()->with('error', 'That change is not allowed for a ' . $opportunity->statusLabel() . ' job.');
        }

        // 2) a job can only go live if its deadline hasn't passed (otherwise it would be "active" but expired)
        if ($action['to'] === 'active' && $opportunity->isExpired()) {
            return back()->with('error', 'The deadline for this job has passed. Edit the job and choose a new deadline first.');
        }

        $opportunity->update(['status' => $action['to']]); // save only the status column

        // a friendly message for each action
        $messages = [
            'publish' => 'Published! "' . $opportunity->title . '" is now on Browse Jobs.',
            'close'   => '"' . $opportunity->title . '" is closed. It no longer accepts applications.',
            'reopen'  => '"' . $opportunity->title . '" is open again and accepting applications.',
        ];

        return back()->with('success', $messages[$actionName]); // back() = the page the button was on
    }

    // =====================================================================
    // SHARED HELPERS
    // =====================================================================

    // the data both the create and edit forms need
    private function formData(Opportunity $job): array
    {
        return [
            'job' => $job,                                    // empty for create, filled in for edit
            'types' => Opportunity::TYPES,                   // dropdown choices
            'arrangements' => Opportunity::ARRANGEMENTS,
            'experienceLevels' => Opportunity::EXPERIENCE_LEVELS,
        ];
    }

    // the validation rules for the job form (used by store AND update, so they can never disagree)
    // $mustBeOpen = true when the job will be active: then the deadline can't be in the past
    private function jobRules(bool $mustBeOpen): array
    {
        $deadlineRules = ['required', 'date'];
        if ($mustBeOpen) {
            $deadlineRules[] = 'after_or_equal:today'; // today or later
        }

        return [
            'title' => ['required', 'string', 'max:255'],                           // 255 = size of a string column
            'opportunity_type' => ['required', Rule::in(array_keys(Opportunity::TYPES))], // only our own choices
            'description' => ['required', 'string', 'min:30', 'max:5000'],          // enough to be useful, not a book
            'responsibilities' => ['nullable', 'string', 'max:5000'],               // optional
            'required_skills' => ['nullable', 'string', 'max:2000'],                // optional
            'qualifications' => ['nullable', 'string', 'max:2000'],                 // optional
            'experience_level' => ['nullable', Rule::in(array_keys(Opportunity::EXPERIENCE_LEVELS))],
            'location' => ['required', 'string', 'max:255'],
            'work_arrangement' => ['required', Rule::in(array_keys(Opportunity::ARRANGEMENTS))],
            // pay: optional numbers. 99999999.99 is the biggest value a decimal(10,2) column can hold
            'compensation_min' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            // the top of the range must be at least the bottom. We compare them ourselves (below) and only
            // when BOTH are filled in, because either one may be left empty ("From GH₵..." / "Up to GH₵...").
            'compensation_max' => [
                'nullable', 'numeric', 'min:0', 'max:99999999.99',
                // a small custom rule ("closure"): $fail('message') marks the field as invalid
                function (string $attribute, $value, \Closure $fail) {
                    $min = request('compensation_min');
                    if (is_numeric($min) && is_numeric($value) && (float) $value < (float) $min) {
                        $fail('The highest pay cannot be less than the lowest pay.');
                    }
                },
            ],
            'deadline' => $deadlineRules,
        ];
    }

    // our own clear error messages (shown under each box instead of Laravel's default wording)
    private function jobMessages(): array
    {
        return [
            'title.required' => 'Please give the job a title.',
            'opportunity_type.required' => 'Please choose a job type.',
            'opportunity_type.in' => 'Please choose a job type from the list.',
            'description.required' => 'Please describe the job.',
            'description.min' => 'The description must be at least 30 characters, so applicants know what the job is.',
            'experience_level.in' => 'Please choose an experience level from the list.',
            'location.required' => 'Please say where the job is, e.g. "Accra".',
            'work_arrangement.required' => 'Please choose on-site, remote or hybrid.',
            'work_arrangement.in' => 'Please choose on-site, remote or hybrid.',
            'compensation_min.numeric' => 'Pay must be a number, e.g. 2500.',
            'compensation_max.numeric' => 'Pay must be a number, e.g. 2500.',
            'compensation_min.min' => 'Pay cannot be negative.',
            'compensation_max.min' => 'Pay cannot be negative.',
            'deadline.required' => 'Please choose the last day to apply.',
            'deadline.date' => 'Please choose a valid date.',
            'deadline.after_or_equal' => 'An open job needs a deadline of today or later.',
        ];
    }

    // stops the request with "403 Forbidden" unless the logged-in user posted this job.
    // This check runs on the SERVER for every edit/status action. Hiding the buttons is not enough:
    // anyone could type /jobs/5/edit into the address bar or send the form with a tool like Postman.
    private function authorizeOwner(Request $request, Opportunity $opportunity): void
    {
        if ((int) $opportunity->user_id !== (int) $request->user()->id) {
            abort(403, 'You can only manage your own jobs.');
        }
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

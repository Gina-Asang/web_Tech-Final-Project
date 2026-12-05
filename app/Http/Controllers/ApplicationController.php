<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Application; // one person's application for one job
use App\Models\Opportunity; // the job model
use Illuminate\Database\UniqueConstraintViolationException; // the error MySQL gives when the "one application per job" rule is broken
use Illuminate\Http\Request; // holds what the browser sent
use Illuminate\Support\Facades\DB; // for "all or nothing" transactions
use Illuminate\Support\Facades\Storage; // for saving, moving and deleting the CV files
use Illuminate\Support\Str; // for Str::uuid() (random, safe file names)
use Throwable; // the parent of every PHP error, so catch (Throwable $e) catches anything

// handles applying for a job (job seekers) and downloading CVs
class ApplicationController extends Controller
{
    // CV upload settings, kept in ONE place so the form's hint text and the real rules always match
    public const CV_MAX_KB = 2048; // 2048 KB = 2 MB ("max" on a file is measured in kilobytes)

    // the folder (inside storage/app/private) where CVs are kept. "private" = NOT reachable by a web address.
    private const CV_FOLDER = 'cvs';
    private const CV_TEMP_FOLDER = 'cvs/tmp'; // CVs waiting on the review step

    // =====================================================================
    // STEP 1: THE APPLY FORM   GET /jobs/{opportunity}/apply
    // =====================================================================
    public function create(Request $request, Opportunity $opportunity)
    {
        // can this person apply? (job open + not applied yet). If not, this returns a redirect to show instead.
        if ($blocked = $this->blockedResponse($request, $opportunity)) {
            return $blocked;
        }

        $opportunity->load('employer.businessProfile'); // for the company name on the page

        return view('applications.create', [
            'job' => $opportunity,
            'draft' => $this->draft($request, $opportunity), // what they entered before, if they came back from "review"
            'maxKb' => self::CV_MAX_KB,
        ]);
    }

    // =====================================================================
    // STEP 2: CHECK THE FORM AND SHOW THE REVIEW PAGE   POST /jobs/{opportunity}/apply/review
    // =====================================================================
    public function review(Request $request, Opportunity $opportunity)
    {
        if ($blocked = $this->blockedResponse($request, $opportunity)) {
            return $blocked;
        }

        $draft = $this->draft($request, $opportunity); // a CV they already uploaded earlier, if any

        // VALIDATE on the server (the browser's checks can be switched off or skipped).
        // If anything fails, Laravel goes back to the form with messages and the typed text.
        $request->validate([
            // the CV is required, UNLESS they already uploaded one and came back to change the cover letter
            'cv' => [
                $draft ? 'nullable' : 'required',
                'bail',                      // stop at the first failed rule, so they see one clear message
                'file',                      // a real file that uploaded properly
                'extensions:pdf',            // the NAME must end in .pdf
                'mimes:pdf',                 // the CONTENT must really be a PDF (PHP reads the first bytes of the file)
                'mimetypes:application/pdf', // same check by its official type name
                'max:' . self::CV_MAX_KB,    // at most 2 MB
            ],
            'cover_letter' => ['nullable', 'string', 'max:3000'], // optional, but not a whole book
        ], [
            'cv.required' => 'Please upload your CV.',
            'cv.file' => 'Your CV did not upload properly. Please choose it again.',
            'cv.uploaded' => 'Your CV did not upload properly (it may be bigger than 2 MB). Please choose it again.',
            'cv.extensions' => 'Your CV must be a PDF file (.pdf).',
            'cv.mimes' => 'That file is not really a PDF. Please save your CV as a PDF and try again.',
            'cv.mimetypes' => 'That file is not really a PDF. Please save your CV as a PDF and try again.',
            'cv.max' => 'Your CV is too big. It must be 2 MB or smaller.',
            'cover_letter.max' => 'Your cover letter must be 3000 characters or fewer.',
        ]);

        // a NEW file was chosen: save it in the temporary folder with a random, safe name
        if ($request->hasFile('cv')) {
            // why not the user's own file name? It could contain "../" tricks, clash with someone else's,
            // or reveal private info. A UUID (e.g. 9b1d...-2b0d) is random, unique and can't be guessed.
            $path = $request->file('cv')->storeAs(self::CV_TEMP_FOLDER, Str::uuid() . '.pdf', 'local');

            if ($draft) {
                Storage::disk('local')->delete($draft['cv_path']); // throw away the older temporary CV they replaced
            }

            $draft = [
                'cv_path' => $path,
                'cv_name' => $request->file('cv')->getClientOriginalName(), // ONLY for showing on the review page
                'cv_size' => $request->file('cv')->getSize(),              // in bytes, for showing "245 KB"
            ];
        }

        $draft['cover_letter'] = $request->input('cover_letter'); // may be empty

        // remember the draft in the SESSION (data the server keeps for this one visitor between page loads).
        // the key includes the job id, so drafts for two different jobs can't get mixed up.
        $request->session()->put($this->draftKey($opportunity), $draft);

        // show the review page. Nothing is saved as an application yet.
        return view('applications.review', [
            'job' => $opportunity->load('employer.businessProfile'),
            'draft' => $draft,
            'user' => $request->user(),
        ]);
    }

    // =====================================================================
    // STEP 3: SUBMIT   POST /jobs/{opportunity}/apply
    // =====================================================================
    public function store(Request $request, Opportunity $opportunity)
    {
        if ($blocked = $this->blockedResponse($request, $opportunity)) {
            return $blocked;
        }

        $draft = $this->draft($request, $opportunity);

        // no draft = they skipped the review step (or the session ran out). Send them back to the form.
        if (! $draft) {
            return redirect()->route('applications.create', $opportunity)
                ->with('error', 'Please fill in the form and review your application first.');
        }

        // move the CV from the temporary folder to the real one (same random name)
        $finalPath = self::CV_FOLDER . '/' . basename($draft['cv_path']);
        Storage::disk('local')->move($draft['cv_path'], $finalPath);

        try {
            // TRANSACTION: the application and its first timeline line are saved together, or not at all
            $application = DB::transaction(function () use ($request, $opportunity, $draft, $finalPath) {
                $application = Application::create([
                    'opportunity_id' => $opportunity->id,
                    'user_id' => $request->user()->id, // always the logged-in user, never from the form
                    'cv_path' => $finalPath,
                    'cover_letter' => $draft['cover_letter'],
                    'status' => 'submitted',
                ]);

                // first line of the timeline: "Submitted", done by the applicant
                $application->statusHistory()->create([
                    'old_status' => null,
                    'new_status' => 'submitted',
                    'changed_by' => $request->user()->id,
                ]);

                return $application;
            });
        } catch (UniqueConstraintViolationException $e) {
            // the database's unique rule refused a SECOND application (e.g. "Submit" clicked twice very fast,
            // or two browser tabs). Remove the extra CV file and tell them politely.
            Storage::disk('local')->delete($finalPath);
            $request->session()->forget($this->draftKey($opportunity));

            return redirect()->route('jobs.show', $opportunity)->with('error', 'You have already applied for this job.');
        } catch (Throwable $e) {
            // anything else went wrong: nothing was saved (rollback), so put the CV back where it was and let them retry
            Storage::disk('local')->move($finalPath, $draft['cv_path']);
            report($e); // write the technical details to storage/logs/laravel.log

            return redirect()->route('applications.create', $opportunity)
                ->with('error', 'Sorry, your application could not be sent. Nothing was saved, so please try again.');
        }

        // done: forget the draft (Post/Redirect/Get, so refreshing can't send it twice)
        $request->session()->forget($this->draftKey($opportunity));

        // go to My Applications, where the new application appears at the top with status "Submitted"
        return redirect()->route('applications.index')
            ->with('success', 'Your application for "' . $opportunity->title . '" has been sent!');
    }

    // =====================================================================
    // MY APPLICATIONS   GET /my-applications
    // =====================================================================
    public function index(Request $request)
    {
        // ONLY this user's applications (where user_id = them), newest first.
        // with(...) loads the job, its employer + company, and the timeline for ALL applications in a few
        // queries in total (not a few per application - the "N+1 problem").
        // employer_notes is a column on the row, but this page never prints it (and $hidden keeps it out of JSON).
        $applications = Application::where('user_id', $request->user()->id)
            ->with(['opportunity.employer.businessProfile', 'statusHistory'])
            ->latest()
            ->get();

        return view('applications.index', [
            'applications' => $applications,
            // small numbers for the top of the page
            'activeCount' => $applications->filter(fn ($a) => $a->canBeWithdrawn())->count(), // still in progress
        ]);
    }

    // =====================================================================
    // WITHDRAW   PATCH /applications/{application}/withdraw
    // =====================================================================
    public function withdraw(Request $request, Application $application)
    {
        // only the person who applied may withdraw it (403 for anyone else, even if they edit the HTML)
        if ((int) $application->user_id !== (int) $request->user()->id) {
            abort(403, 'You can only withdraw your own applications.');
        }

        // no withdrawing after a final decision (hired / rejected) or twice
        if (! $application->canBeWithdrawn()) {
            return back()->with('error', 'This application can no longer be withdrawn.');
        }

        // saves the status AND a timeline line, together (see Application::changeStatus)
        $application->changeStatus('withdrawn', $request->user());

        return back()->with('success', 'You withdrew your application for "' . $application->opportunity->title . '".');
    }

    // =====================================================================
    // DOWNLOAD A CV   GET /applications/{application}/cv
    // =====================================================================
    // CVs are private files, so they are never linked directly. This method checks WHO is asking first.
    public function downloadCv(Request $request, Application $application)
    {
        $user = $request->user();

        $isApplicant = (int) $application->user_id === (int) $user->id;                   // their own CV
        $isEmployer = (int) $application->opportunity->user_id === (int) $user->id;       // the employer of that job

        if (! $isApplicant && ! $isEmployer) {
            abort(403, 'You are not allowed to see this CV.'); // anyone else: forbidden
        }

        if (! Storage::disk('local')->exists($application->cv_path)) {
            abort(404, 'This CV file could not be found.');
        }

        // a tidy download name, e.g. "CV - Kwame Mensah.pdf" (Str::slug keeps only safe characters)
        $downloadName = 'CV - ' . Str::slug($application->applicant->name, ' ') . '.pdf';

        // send the file. "inline" would open it in the browser; download() makes the browser save it.
        return Storage::disk('local')->download($application->cv_path, $downloadName);
    }

    // =====================================================================
    // HELPERS
    // =====================================================================

    // returns a redirect if this user may NOT apply for this job right now, or null if they may.
    // used by create, review and store, so the rules are checked again at EVERY step
    // (someone could open the form, wait until the deadline passes, and then press Submit).
    private function blockedResponse(Request $request, Opportunity $opportunity)
    {
        // drafts don't exist for the public -> 404, the same as the details page
        if ($opportunity->status === 'draft') {
            abort(404);
        }

        if (! $opportunity->isOpen()) {
            return redirect()->route('jobs.show', $opportunity)
                ->with('error', 'This job is no longer accepting applications.');
        }

        $alreadyApplied = Application::where('opportunity_id', $opportunity->id)
            ->where('user_id', $request->user()->id)
            ->exists(); // true/false, without loading the row

        if ($alreadyApplied) {
            return redirect()->route('jobs.show', $opportunity)
                ->with('error', 'You have already applied for this job.');
        }

        return null; // all good
    }

    // the session key for this job's draft, e.g. "application_draft.3"
    private function draftKey(Opportunity $opportunity): string
    {
        return 'application_draft.' . $opportunity->id;
    }

    // the draft saved in the session for this job, or null. If its temporary CV file has disappeared,
    // the draft is useless, so it is treated as "no draft".
    private function draft(Request $request, Opportunity $opportunity): ?array
    {
        $draft = $request->session()->get($this->draftKey($opportunity));

        if ($draft && Storage::disk('local')->exists($draft['cv_path'] ?? '')) {
            return $draft;
        }

        return null;
    }
}

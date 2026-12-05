<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Opportunity; // the Opportunity (job) model
use Illuminate\Http\Request; // holds what the browser sent

// the employer's private dashboard: their own jobs and how many people applied to each.
// the route uses "auth" + "account.type:business", so only logged-in business accounts get here.
class EmployerDashboardController extends Controller
{
    // the tabs at the top of the job list: key = value in the URL (?tab=open), value = what people see
    public const TABS = [
        'all'     => 'All',
        'open'    => 'Open',
        'draft'   => 'Drafts',
        'closed'  => 'Closed',
        'expired' => 'Expired',
    ];

    // GET /employer/dashboard
    public function index(Request $request)
    {
        $user = $request->user(); // the logged-in employer

        // ALL of this employer's jobs (and ONLY theirs: where user_id = their id).
        // withCount() asks MySQL to COUNT the applications in the same query, instead of loading every one:
        //   applications_count     = all applications for the job
        //   new_applications_count = only those still "submitted" (nobody has looked at them yet)
        // ("as new_applications" gives the second count its own name)
        $jobs = Opportunity::where('user_id', $user->id)
            ->withCount([
                'applications',
                'applications as new_applications_count' => fn ($q) => $q->where('status', 'submitted'),
            ])
            ->latest('updated_at') // the job changed most recently comes first
            ->get();

        // the numbers for the summary tiles, worked out from the list we already have
        // (countBy groups the jobs by dashboardGroup() and counts each group, e.g. ['open' => 3, 'draft' => 1])
        $groupCounts = $jobs->countBy(fn (Opportunity $job) => $job->dashboardGroup());
        $stats = [
            'open' => $groupCounts['open'] ?? 0,     // ?? 0 = if there are none, show 0
            'draft' => $groupCounts['draft'] ?? 0,
            'closed' => ($groupCounts['closed'] ?? 0) + ($groupCounts['expired'] ?? 0),
            'applications' => $jobs->sum('applications_count'),
            'new' => $jobs->sum('new_applications_count'),
        ];

        // which tab is chosen? anything that isn't one of our tabs falls back to "all"
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'all';

        // the jobs shown in the chosen tab
        $shownJobs = $tab === 'all'
            ? $jobs
            : $jobs->filter(fn (Opportunity $job) => $job->dashboardGroup() === $tab); // keep only this group

        return view('employer.dashboard', [
            'company' => $user->businessProfile?->organisation_name ?? $user->name, // heading text
            'hasProfile' => $user->businessProfile !== null, // false -> show a "complete your profile" hint
            'stats' => $stats,
            'tabs' => self::TABS,
            'tab' => $tab,
            'tabCounts' => $groupCounts->put('all', $jobs->count()), // the small number on each tab
            'jobs' => $shownJobs,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\JobPosting;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class LandingController extends Controller
{
    /**
     * Show the public landing page with currently available platform listings.
     */
    public function __invoke(): View
    {
        $categories = Category::active()
            ->withCount(['services as active_services_count' => fn (Builder $query) => $query->active()])
            ->orderByDesc('active_services_count')
            ->orderBy('name')
            ->limit(6)
            ->get();

        $featuredServices = Service::active()
            ->whereHas('category', fn (Builder $query) => $query->active())
            ->with(['category', 'provider.individualProfile', 'images'])
            ->latest()
            ->limit(4)
            ->get();

        $opportunities = collect();

        if (Schema::hasTable('job_postings')) {
            $opportunities = JobPosting::open()
                ->where(fn (Builder $query) => $query
                    ->whereNull('deadline')
                    ->orWhereDate('deadline', '>=', today()))
                ->with('organisation.businessProfile')
                ->latest()
                ->limit(3)
                ->get();
        }

        return view('landing', compact('categories', 'featuredServices', 'opportunities'));
    }
}

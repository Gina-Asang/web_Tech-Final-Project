<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\PlatformNotification;
use Illuminate\Support\Facades\Schema;

class IndividualDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Providers use their dedicated workspace; the customer dashboard must
        // not expose provider-only actions or act as a second provider home.
        if ($user->offersServices()) {
            return redirect()->route('dashboard.provider');
        }

        $profile = $user->individualProfile;
        $profileCompletion = $user->profileCompletionPercentage();

        // Job migrations may not yet be installed on every local database.
        // Check for the existing tables before querying so the dashboard remains
        // usable during setup without creating or changing any schema.
        $opportunitiesAvailable = Schema::hasTable('job_postings');
        $applicationsAvailable = $opportunitiesAvailable && Schema::hasTable('job_applications');
        $myApplications = $applicationsAvailable
            ? JobApplication::where('user_id', $user->id)->count()
            : null;
        $customerBookings = Booking::where('customer_id', $user->id);
        $bookingCount = (clone $customerBookings)->count();
        $pendingBookings = (clone $customerBookings)->where('status', 'pending')->count();
        $upcomingBookings = (clone $customerBookings)
            ->where('status', 'accepted')
            ->where('requested_at', '>=', now())
            ->count();
        $completedBookings = (clone $customerBookings)->where('status', 'completed')->count();

        $recentBookings = Booking::with(['service', 'customer', 'provider'])
            ->where('customer_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        // Keep job opportunities separate from services while showing only open, unexpired postings.
        $recentOpportunities = $opportunitiesAvailable
            ? JobPosting::open()
                ->where(fn ($query) => $query->whereNull('deadline')->orWhereDate('deadline', '>=', today()))
                ->with('organisation.businessProfile')
                ->latest()
                ->take(4)
                ->get()
            : collect();

        $recentApplications = $applicationsAvailable
            ? JobApplication::with('posting')
                ->where('user_id', $user->id)
                ->latest()
                ->take(3)
                ->get()
            : collect();

        return view('dashboard.individual', compact(
            'user',
            'profile',
            'profileCompletion',
            'myApplications',
            'applicationsAvailable',
            'bookingCount',
            'pendingBookings',
            'upcomingBookings',
            'completedBookings',
            'recentBookings',
            'opportunitiesAvailable',
            'recentOpportunities',
            'recentApplications'
        ));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Service;

/**
 * Shows the signed-in service provider a summary of their own marketplace work.
 *
 * This controller scopes every service and booking query to the authenticated
 * provider so the dashboard never mixes records belonging to another account.
 */
class ProviderDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // The dashboard's service list and every booking metric are based on
        // rows owned by this signed-in provider, never on a user id in a URL.
        $services = Service::with(['category', 'images'])
            ->where('user_id', $user->id)
            ->latest('updated_at')
            ->take(5)
            ->get();

        $ownedBookings = Booking::where('provider_id', $user->id)
            ->whereHas('service', fn ($query) => $query->where('user_id', $user->id));

        // Cloning the scoped query keeps each statistic consistent while
        // allowing Laravel to run a small count query for each status.
        $totalBookings = (clone $ownedBookings)->count();
        $pendingRequests = (clone $ownedBookings)
            ->where('status', 'pending')
            ->count();
        $upcomingBookingsCount = (clone $ownedBookings)
            ->where('status', 'accepted')
            ->where('requested_at', '>=', now())
            ->count();
        $completedBookingsCount = (clone $ownedBookings)
            ->where('status', 'completed')
            ->count();
        $activeServices = Service::where('user_id', $user->id)
            ->where('status', 'active')
            ->count();

        // These are the actionable requests shown on the dashboard. Eager
        // loading avoids additional queries for each customer's name and
        // service title in the Blade table.
        $recentBookings = (clone $ownedBookings)
            ->with(['service', 'customer', 'statusHistory.changedBy'])
            ->latest()
            ->take(6)
            ->get();

        $upcomingBookings = (clone $ownedBookings)
            ->with(['service', 'customer'])
            ->where('status', 'accepted')
            ->where('requested_at', '>=', now())
            ->orderBy('requested_at')
            ->take(4)
            ->get();

        // The history query uses the same service-ownership boundary as the
        // booking list, so activity from another provider cannot leak in.
        $recentActivity = BookingStatusHistory::with(['booking.service', 'changedBy'])
            ->whereHas('booking', function ($query) use ($user) {
                $query->where('provider_id', $user->id)
                    ->whereHas('service', fn ($serviceQuery) => $serviceQuery->where('user_id', $user->id));
            })
            ->latest()
            ->take(6)
            ->get();

        return view('dashboard.provider', compact(
            'user',
            'services',
            'activeServices',
            'totalBookings',
            'pendingRequests',
            'upcomingBookingsCount',
            'completedBookingsCount',
            'recentBookings',
            'upcomingBookings',
            'recentActivity'
        ));
    }
}

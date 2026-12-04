<?php

namespace App\Http\Controllers;

use App\Models\Service;

class ProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user();

        if ($user->account_type === 'business') {
            $profile = $user->businessProfile;

            return view('profile.business-show', compact('user', 'profile'));
        }

        $profile = $user->individualProfile;
        $services = Service::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->with('category')
            ->latest()
            ->take(3)
            ->get();

        return view('profile.show', compact('user', 'profile', 'services'));
    }
}
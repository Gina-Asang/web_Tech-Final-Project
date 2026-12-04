<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BusinessProfileController extends Controller
{
    public function edit()
    {
        $user = request()->user();
        $profile = $user->businessProfile;

        return view('profile.business-edit', compact('user', 'profile'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'organisation_name' => 'required|string|max:255',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description' => 'nullable|string|max:2000',
            'industry' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:20',
        ]);

        $user = $request->user();
        $oldLogo = $user->businessProfile?->logo;
        $profileFields = collect($validated)->except('logo')->all();
        $newLogo = null;

        if ($request->hasFile('logo')) {
            $newLogo = $request->file('logo')->store('business-logos', 'public');
            $profileFields['logo'] = $newLogo;
        }

        $user->businessProfile()->updateOrCreate(
            ['owner_user_id' => $user->id],
            $profileFields
        );

        if ($newLogo && $oldLogo && str_starts_with($oldLogo, 'business-logos/')) {
            Storage::disk('public')->delete($oldLogo);
        }

        return redirect()
            ->route('profile.show')
            ->with('success', 'Your business profile has been updated.');
    }
}
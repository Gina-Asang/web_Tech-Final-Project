<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IndividualProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user();
        $profile = $user->individualProfile;

        return view('profile.show', compact('user', 'profile'));
    }

    public function edit()
    {
        $user = auth()->user();
        $profile = $user->individualProfile;

        return view('profile.edit', compact('user', 'profile'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'headline' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'about' => 'nullable|string|max:2000',
            'interest_mode' => 'nullable|in:offer_services,find_employment,both',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $user = $request->user();
        $oldPhoto = $user->individualProfile?->profile_photo;
        $user->update(['name' => $validated['name']]);

        $profileFields = collect($validated)->except(['name', 'profile_photo'])->all();
        $newPhoto = null;

        if ($request->hasFile('profile_photo')) {
            $newPhoto = $request->file('profile_photo')->store('profile-photos', 'public');
            $profileFields['profile_photo'] = $newPhoto;
        }

        $user->individualProfile()->updateOrCreate(
            ['user_id' => $user->id],
            $profileFields
        );

        if ($newPhoto && $oldPhoto && str_starts_with($oldPhoto, 'profile-photos/')) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()
            ->route('profile.show')
            ->with('success', 'Your profile has been updated.');
    }
}

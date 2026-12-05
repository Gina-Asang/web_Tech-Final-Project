<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Review; // the Review model (saves rows and holds the eligibility rule)
use App\Models\Service; // the Service model (the service being reviewed)
use Illuminate\Http\Request; // holds what the user sent in the form
use Illuminate\Support\Facades\Auth; // Laravel's login system (Auth::user(), Auth::id())

// handles saving reviews written on the service details page
class ReviewController extends Controller
{
    // store() - runs for POST /services/{service}/reviews (see routes/web.php)
    // "Service $service" = route model binding: Laravel loads the service from the URL id (404 if missing).
    public function store(Request $request, Service $service)
    {
        // 1) ELIGIBILITY. The 'auth' middleware already guarantees someone is signed in.
        //    Review::userCanReview() holds the whole rule (active service, not the owner, not reviewed yet).
        //    We check here on the server because hiding the form in Blade is NOT security:
        //    anyone can send a POST by hand.
        $user = Auth::user(); // the signed-in User model

        if (! Review::userCanReview($user, $service)) {
            // not allowed: go back to the reviews section with a red message (flash 'error', shown by the layout)
            return redirect()
                ->to(route('services.show', $service->id) . '#reviews')
                ->with('error', 'You cannot review this service. You may have already reviewed it, or it is your own or not active.');
        }

        // 2) VALIDATION (server side). On failure Laravel redirects back by itself, keeps the typed values
        //    for old() and puts the messages in $errors. The page then shows them.
        $validated = $request->validate(
            [
                'rating'  => ['required', 'integer', 'between:1,5'], // a whole number from 1 to 5
                'comment' => ['required', 'string', 'max:1000'],     // text, at most 1000 characters
            ],
            [
                // our own clear messages (key = field.rule)
                'rating.required'  => 'Please choose a star rating from 1 to 5.',
                'rating.integer'   => 'The rating must be a whole number from 1 to 5.',
                'rating.between'   => 'The rating must be between 1 and 5 stars.',
                'comment.required' => 'Please write a short comment about your experience.',
                'comment.string'   => 'The comment must be text.',
                'comment.max'      => 'The comment cannot be longer than 1000 characters.',
            ]
        );
        // $validated holds ONLY rating and comment, so a user cannot sneak in other fields (e.g. status).

        // 3) SAVE. Everything except rating and comment comes from the server, never from the form.
        Review::create([
            'service_id'  => $service->id,          // the service being reviewed
            'reviewer_id' => Auth::id(),            // the signed-in user who wrote it
            'provider_id' => $service->user_id,     // the service owner (the person being reviewed)
            'booking_id'  => null,                  // TODO: the completed booking's id once Person 4's bookings table exists
            'rating'      => $validated['rating'],  // 1 to 5
            'comment'     => $validated['comment'], // the written text (escaped with {{ }} when displayed)
            'status'      => 'visible',             // shown straight away
        ]);

        // 4) GO BACK to the service page, scrolled to the reviews section (#reviews), with a green message.
        return redirect()
            ->to(route('services.show', $service->id) . '#reviews')
            ->with('success', 'Thank you! Your review has been posted.');
    }
}

<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Review; // the Review model (saves rows and holds the eligibility rule)
use App\Models\Service; // the Service model (the service being reviewed)
use Illuminate\Http\Request; // holds what the user sent in the form
use Illuminate\Support\Facades\Auth; // Laravel's login system (Auth::user(), Auth::id())

// handles saving reviews written on the service details page
class ReviewController extends Controller  // the class name must match the file name; 'extends Controller' gives it Laravel's controller features
{  // the class body starts here
    // store() - runs for POST /services/{service}/reviews (see routes/web.php)
    // "Service $service" = route model binding: Laravel loads the service from the URL id (404 if missing).
    public function store(Request $request, Service $service)  // $request = what the form sent; $service = the service loaded from the id in the URL
    {  // the method body starts here
        // 1) ELIGIBILITY. The 'auth' middleware already guarantees someone is signed in.
        //    Review::userCanReview() holds the whole rule (active service, not the owner, not reviewed yet).
        //    We check here on the server because hiding the form in Blade is NOT security:
        //    anyone can send a POST by hand.
        $user = Auth::user(); // the signed-in User model

        if (! Review::userCanReview($user, $service)) {  // '!' means NOT: run the block below when this user is NOT allowed to review
            // not allowed: go back to the reviews section with a red message (flash 'error', shown by the layout)
            return redirect()  // stop here and send the browser to another page
                ->to(route('services.show', $service->id) . '#reviews')  // the service details page; '#reviews' makes the browser scroll down to the reviews section
                ->with('error', 'You cannot review this service. You may have already reviewed it, or it is your own or not active.');  // keep a one-time red message in the session; the layout shows it once, then forgets it
        }  // end of the 'not allowed' block

        // 2) VALIDATION (server side). On failure Laravel redirects back by itself, keeps the typed values
        //    for old() and puts the messages in $errors. The page then shows them.
        $validated = $request->validate(  // check the form data against the rules below; if something is wrong Laravel stops and sends the user back
            [  // first array: the rules, one list per form field
                'rating'  => ['required', 'integer', 'between:1,5'], // a whole number from 1 to 5
                'comment' => ['required', 'string', 'max:1000'],     // text, at most 1000 characters
            ],  // end of the rules array
            [  // second array: our own error messages (they replace Laravel's default wording)
                // our own clear messages (key = field.rule)
                'rating.required'  => 'Please choose a star rating from 1 to 5.',  // shown when no star was chosen
                'rating.integer'   => 'The rating must be a whole number from 1 to 5.',  // shown when the rating is not a whole number
                'rating.between'   => 'The rating must be between 1 and 5 stars.',  // shown when the rating is below 1 or above 5
                'comment.required' => 'Please write a short comment about your experience.',  // shown when the comment box is empty
                'comment.string'   => 'The comment must be text.',  // shown when the comment is not text
                'comment.max'      => 'The comment cannot be longer than 1000 characters.',  // shown when the comment is longer than 1000 characters
            ]  // end of the messages array
        );  // end of validate(); $validated now holds only the checked values
        // $validated holds ONLY rating and comment, so a user cannot sneak in other fields (e.g. status).

        // 3) SAVE. Everything except rating and comment comes from the server, never from the form.
        Review::create([  // create a new row in the reviews table and save it (Review::create uses the $fillable list in the model)
            'service_id'  => $service->id,          // the service being reviewed
            'reviewer_id' => Auth::id(),            // the signed-in user who wrote it
            'provider_id' => $service->user_id,     // the service owner (the person being reviewed)
            'booking_id'  => null,                  // TODO: the completed booking's id once Person 4's bookings table exists
            'rating'      => $validated['rating'],  // 1 to 5
            'comment'     => $validated['comment'], // the written text (escaped with {{ }} when displayed)
            'status'      => 'visible',             // shown straight away
        ]);  // end of the data list and of create()

        // 4) GO BACK to the service page, scrolled to the reviews section (#reviews), with a green message.
        return redirect()  // stop here and send the browser to another page
            ->to(route('services.show', $service->id) . '#reviews')  // the service details page, scrolled to the reviews section
            ->with('success', 'Thank you! Your review has been posted.');  // keep a one-time green thank-you message in the session
    }  // end of store()
}  // end of the class

// Live updates on the Manage Applicants page (resources/views/employer/applicants.blade.php).
// The status and notes forms are normal forms. This script sends them with Fetch instead, so the page
// doesn't reload. If JavaScript is off, the forms still work the normal way (with a page reload).
(function () {
    'use strict'; // strict mode: the browser warns us about common mistakes

    if (!window.fetch) return; // a very old browser: leave the normal forms alone

    const messageBox = document.getElementById('ajaxMessage'); // where we show "Saved" or errors
    let hideTimer = null;

    // shows a green (ok) or red (not ok) message at the bottom of the screen for a few seconds
    function showMessage(text, ok) {
        // textContent (not innerHTML) puts the text in as plain text, so it can never run as HTML
        const alert = document.createElement('div');
        alert.className = 'alert shadow mb-0 ' + (ok ? 'alert-success' : 'alert-danger');
        alert.textContent = text;
        messageBox.replaceChildren(alert); // remove the old message, show the new one
        clearTimeout(hideTimer);
        hideTimer = setTimeout(function () { messageBox.replaceChildren(); }, 4000); // hide after 4 seconds
    }

    // puts the new numbers into the tabs, e.g. { all: 5, submitted: 2, shortlisted: 1 }
    function updateCounts(counts) {
        document.querySelectorAll('[data-count-for]').forEach(function (span) {
            span.textContent = counts[span.dataset.countFor] || 0; // a status with no applications -> 0
        });
    }

    // EVENT DELEGATION: we listen for "submit" on the whole page instead of on each form.
    // Why? After an update we REPLACE the applicant's card with a new one, and the new card's forms
    // wouldn't have listeners. One listener on the document catches submits from old and new forms alike.
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!form.classList.contains('js-ajax-form')) return; // not one of our forms: do nothing

        event.preventDefault(); // stop the normal page reload

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true; // stop double clicks while it's sending

        // new FormData(form) collects every field, INCLUDING the hidden _token (CSRF) and _method=PATCH.
        // We send it as POST; Laravel sees _method=PATCH and treats it as PATCH, exactly like the normal form.
        fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',   // "please answer in JSON" -> $request->expectsJson() is true
                'X-Requested-With': 'XMLHttpRequest',
                // the CSRF token from the <meta> tag in the layout (also in FormData; sending both is harmless)
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: new FormData(form),
        })
            .then(function (response) {
                // response.json() reads the answer; we keep response.ok (true for 200, false for 403/422/500)
                return response.json().then(function (json) { return { ok: response.ok, json: json }; });
            })
            .then(function (result) {
                if (result.json.html) {
                    // swap the whole applicant card for the new one the server drew
                    const card = form.closest('article');
                    card.outerHTML = result.json.html;
                }
                if (result.json.counts) updateCounts(result.json.counts);
                // a validation error (422) has its text in "message"; our own answers do too
                showMessage(result.json.message || (result.ok ? 'Saved.' : 'Something went wrong.'), result.ok);
            })
            .catch(function (error) {
                console.error('Update failed:', error); // details for the developer (browser console)
                showMessage('Could not save. Please check your connection and try again.', false);
            })
            .finally(function () {
                // if the card was NOT replaced (an error), turn the button back on
                if (document.body.contains(button)) button.disabled = false;
            });
    });
})();

// Live search for the Browse Jobs page (resources/views/jobs/index.blade.php).
// It uses Fetch (the browser's built-in way to ask the server for data WITHOUT reloading the page).
// If this file doesn't load, or JavaScript is switched off, the page still works as a normal form.

// (function () { ... })(); wraps everything so our variable names can't clash with other scripts
(function () {
    'use strict'; // strict mode: the browser warns us about common mistakes instead of ignoring them

    // ===== Find the parts of the page we need =====
    const form = document.getElementById('jobsForm');
    if (!form || !window.fetch) return; // no form, or a very old browser without fetch: leave the normal form alone

    const results = document.getElementById('results');           // the area with the job cards
    const spinner = document.getElementById('searchSpinner');     // little loading circle in the search box
    const textInputs = [                                          // the two boxes people type in
        document.getElementById('searchInput'),
        document.getElementById('locationInput'),
    ];
    const dropdowns = form.querySelectorAll('.js-live');          // the filter dropdowns (type, arrangement, deadline, sort)

    // the addresses come from the form's data-* attributes (written by Blade, so they are always correct)
    const apiUrl = form.dataset.apiUrl;   // /api/jobs  -> returns JSON
    const pageUrl = form.dataset.pageUrl; // /jobs      -> the normal page

    // ===== Settings and state =====
    const DELAY = 350;         // wait 350 milliseconds after the last key press before searching ("debounce")
    let typingTimer = null;    // the waiting timer
    let currentRequest = null; // lets us cancel an older request that is still loading

    // ===== Helpers =====

    // turns the form's filled-in fields into text like "search=developer&location=accra" (empty ones skipped)
    function currentQuery() {
        const params = new URLSearchParams();             // a helper that builds the "?a=b&c=d" part of a URL safely
        new FormData(form).forEach(function (value, key) { // FormData reads every field of the form
            if (String(value).trim() !== '') params.append(key, value);
        });
        return params.toString();
    }

    // shows/hides the spinner and fades the results while loading
    function setLoading(isLoading) {
        spinner.classList.toggle('d-none', !isLoading);
        results.classList.toggle('is-loading', isLoading);
    }

    // ===== Load results from the API =====
    // query = the filters (and maybe ?page=2) as text.
    // fallback = true: if the API fails, load the normal page instead (used for clicks, not while typing).
    function loadResults(query, fallback) {
        if (currentRequest) currentRequest.abort(); // cancel the older request, so old results can never win the race
        currentRequest = new AbortController();     // a "cancel button" for this new request
        setLoading(true);

        // GET /api/jobs?search=... ; Accept: application/json asks Laravel to answer in JSON
        fetch(apiUrl + (query ? '?' + query : ''), {
            headers: { Accept: 'application/json' },
            signal: currentRequest.signal, // connects the cancel button
        })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status); // e.g. 500 = server error
                return response.json(); // turn the JSON text into a JavaScript object
            })
            .then(function (json) {
                results.innerHTML = json.html; // swap in the new cards (built by the same Blade partial as the page)
                // change the address bar to match, WITHOUT reloading, so refresh/bookmark/back still show this search
                history.replaceState(null, '', pageUrl + (query ? '?' + query : ''));
                setLoading(false);
            })
            .catch(function (error) {
                if (error.name === 'AbortError') return; // we cancelled it ourselves because a newer search started
                setLoading(false);
                console.error('Live job search failed:', error); // details for the developer in the browser console
                if (fallback) window.location.href = pageUrl + (query ? '?' + query : ''); // normal page load instead
            });
    }

    // ===== Connect the page to the functions above =====

    // typing in the keyword or location box: wait until the user pauses, then search
    textInputs.forEach(function (input) {
        if (!input) return;
        input.addEventListener('input', function () {
            clearTimeout(typingTimer); // they typed again, so restart the wait
            typingTimer = setTimeout(function () { loadResults(currentQuery(), false); }, DELAY);
        });
    });

    // changing a dropdown: search straight away
    dropdowns.forEach(function (select) {
        select.addEventListener('change', function () { loadResults(currentQuery(), true); });
    });

    // pressing Search / Apply filters / Enter: stop the normal page reload and search live instead
    form.addEventListener('submit', function (event) {
        event.preventDefault(); // "don't do the browser's normal thing" (reloading the page)
        clearTimeout(typingTimer);
        loadResults(currentQuery(), true);
    });

    // clicking a page number (1, 2, Next...) inside the results: load that page live.
    // We listen on "results" (which always exists) because the links inside are replaced after every search.
    results.addEventListener('click', function (event) {
        const link = event.target.closest('.pagination a'); // was the click on (or inside) a page link?
        if (!link) return;                                   // no -> let the click work normally (e.g. "View job")
        event.preventDefault();
        const query = new URL(link.href).search.slice(1);    // the part after "?" in the link, e.g. "search=dev&page=2"
        loadResults(query, true);
        results.scrollIntoView({ behavior: 'smooth', block: 'start' }); // go back up to the first card
    });
})();

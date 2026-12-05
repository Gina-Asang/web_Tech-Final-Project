// Live search for the Browse Services page.
// If this file doesn't load (or JavaScript is off), the page still works as a normal form.
(function () {
    'use strict';

    // ===== Find the parts of the page we need =====
    const form = document.getElementById('servicesForm');
    if (!form || !window.fetch) return; // no form or a very old browser: leave the normal form alone

    const input = document.getElementById('searchInput');          // keyword box
    const results = document.getElementById('results');            // results area
    const spinner = document.getElementById('searchSpinner');      // loading spinner
    const clearBtn = document.getElementById('searchClear');       // "x" button
    const list = document.getElementById('searchSuggestions');     // suggestions dropdown
    const categorySelect = document.getElementById('category_id'); // category dropdown in the sidebar
    const sortSelect = document.getElementById('sort');            // sort dropdown
    const chips = document.querySelectorAll('.js-chip');           // category chips

    // URLs come from the form's data-* attributes
    const apiUrl = form.dataset.apiUrl;
    const suggestUrl = form.dataset.suggestUrl;
    const pageUrl = form.dataset.pageUrl;

    // ===== Settings and state =====
    const DELAY = 300;            // wait 300ms after typing stops
    let typingTimer = null;       // the debounce timer
    let resultsRequest = null;    // lets us cancel an old results request
    let suggestRequest = null;    // lets us cancel an old suggestions request
    let suggestions = [];         // suggestions currently shown
    let activeIndex = -1;         // which suggestion is highlighted (-1 = none)

    // icon and label for each kind of suggestion
    const ICONS = { service: 'bi-briefcase', category: 'bi-grid', provider: 'bi-person' };
    const LABELS = { service: 'Service', category: 'Category', provider: 'Provider' };

    // ===== Helpers =====

    // turns the form's filled-in fields into "search=x&location=y" (skips empty ones)
    function currentQuery() {
        const params = new URLSearchParams();
        new FormData(form).forEach(function (value, key) {
            if (String(value).trim() !== '') params.append(key, value);
        });
        return params.toString();
    }

    // shows or hides the spinner and fades the results while loading
    function setLoading(isLoading) {
        spinner.classList.toggle('d-none', !isLoading);
        results.classList.toggle('is-loading', isLoading);
    }

    // shows the "x" only when there is text
    function updateClearButton() {
        clearBtn.classList.toggle('d-none', input.value === '');
    }

    // makes the chip for the chosen category teal
    function syncChips() {
        chips.forEach(function (chip) {
            const isSelected = chip.dataset.categoryId === categorySelect.value;
            chip.classList.toggle('active', isSelected);
            chip.setAttribute('aria-current', isSelected ? 'true' : 'false');
        });
    }

    // ===== Live results =====

    // asks the API for results and swaps them into the page
    // fallback = true: if the API fails, load the normal page instead (used for clicks, not typing)
    function loadResults(fallback) {
        const query = currentQuery();

        if (resultsRequest) resultsRequest.abort(); // cancel the older request so old results never win
        resultsRequest = new AbortController();
        setLoading(true);

        fetch(apiUrl + (query ? '?' + query : ''), {
            headers: { Accept: 'application/json' },
            signal: resultsRequest.signal,
        })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(function (json) {
                results.innerHTML = json.html; // new cards (same Blade template as the page)
                history.replaceState(null, '', pageUrl + (query ? '?' + query : '')); // update the address bar
                syncChips();
                setLoading(false);
            })
            .catch(function (error) {
                if (error.name === 'AbortError') return; // a newer request replaced this one
                setLoading(false);
                console.error('Live search failed:', error);
                if (fallback) window.location.href = pageUrl + (query ? '?' + query : ''); // normal page load instead
            });
    }

    // ===== Suggestions dropdown =====

    // asks the API for suggestions
    function loadSuggestions(q) {
        if (q.length < 2) { hideSuggestions(); return; } // need 2+ letters

        if (suggestRequest) suggestRequest.abort(); // cancel the older request
        suggestRequest = new AbortController();

        fetch(suggestUrl + '?q=' + encodeURIComponent(q), {
            headers: { Accept: 'application/json' },
            signal: suggestRequest.signal,
        })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(function (json) {
                if (input.value.trim() !== q) return; // the user kept typing: ignore old answers
                showSuggestions(json.suggestions, q);
            })
            .catch(function (error) {
                if (error.name !== 'AbortError') hideSuggestions();
            });
    }

    // writes text into an element with the matching part in bold
    // (uses text nodes, never raw HTML, so names can't inject code)
    function appendHighlighted(element, text, q) {
        const position = text.toLowerCase().indexOf(q.toLowerCase());
        if (position === -1) { element.textContent = text; return; } // no match: plain text

        const bold = document.createElement('strong');
        bold.textContent = text.slice(position, position + q.length); // the matching part
        element.append(
            document.createTextNode(text.slice(0, position)),         // before the match
            bold,
            document.createTextNode(text.slice(position + q.length))  // after the match
        );
    }

    // builds the dropdown
    function showSuggestions(items, q) {
        list.innerHTML = '';
        suggestions = items;
        activeIndex = -1;

        if (!items.length) { hideSuggestions(); return; } // nothing to show

        items.forEach(function (item, i) {
            const li = document.createElement('li');
            li.id = 'suggestion-' + i;
            li.className = 'sc-suggest-item';
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', 'false');

            const icon = document.createElement('i'); // icon showing what it is
            icon.className = 'bi ' + (ICONS[item.type] || 'bi-search') + ' sc-suggest-icon';

            const text = document.createElement('span'); // the text with bold match
            text.className = 'flex-grow-1 text-truncate';
            appendHighlighted(text, item.text, q);

            const label = document.createElement('span'); // small "Service / Category / Provider" tag
            label.className = 'sc-suggest-type';
            label.textContent = LABELS[item.type] || '';

            li.append(icon, text, label);

            // mousedown (not click) so the box doesn't lose focus first
            li.addEventListener('mousedown', function (event) {
                event.preventDefault();
                selectSuggestion(i);
            });
            li.addEventListener('mousemove', function () { setActive(i); }); // highlight on hover

            list.appendChild(li);
        });

        list.classList.remove('d-none');
        input.setAttribute('aria-expanded', 'true');
    }

    // closes the dropdown
    function hideSuggestions() {
        list.classList.add('d-none');
        list.innerHTML = '';
        suggestions = [];
        activeIndex = -1;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
    }

    // highlights one suggestion (for arrow keys and hover)
    function setActive(i) {
        activeIndex = i;
        Array.from(list.children).forEach(function (li, index) {
            const isActive = index === i;
            li.classList.toggle('active', isActive);
            li.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
        input.setAttribute('aria-activedescendant', 'suggestion-' + i); // tells screen readers
        list.children[i].scrollIntoView({ block: 'nearest' });
    }

    // puts the suggestion in the box and searches
    function selectSuggestion(i) {
        input.value = suggestions[i].text;
        hideSuggestions();
        updateClearButton();
        clearTimeout(typingTimer);
        loadResults(true);
    }

    // ===== Events =====

    // typing in the keyword box
    input.addEventListener('input', function () {
        updateClearButton();
        clearTimeout(typingTimer); // restart the wait every key press

        const value = input.value.trim();

        if (value === '') { // box emptied: show all services right away
            hideSuggestions();
            loadResults();
            return;
        }

        // wait until typing stops, then search and suggest
        typingTimer = setTimeout(function () {
            loadResults();
            loadSuggestions(value);
        }, DELAY);
    });

    // keyboard: arrows move, Enter picks, Escape closes
    input.addEventListener('keydown', function (event) {
        const isOpen = suggestions.length > 0;
        if (!isOpen) return; // dropdown closed: let Enter submit as normal

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActive((activeIndex + 1) % suggestions.length); // next (wraps to top)
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive(activeIndex <= 0 ? suggestions.length - 1 : activeIndex - 1); // previous (wraps to bottom)
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            selectSuggestion(activeIndex);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            hideSuggestions();
        }
    });

    // "x" button: clear the box and show everything
    clearBtn.addEventListener('click', function () {
        input.value = '';
        updateClearButton();
        hideSuggestions();
        clearTimeout(typingTimer);
        loadResults(true);
        input.focus();
    });

    // Search / Apply filters buttons (and Enter): load live instead of reloading the page
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearTimeout(typingTimer);
        hideSuggestions();
        loadResults(true);
    });

    // category chips: set the category and load live
    chips.forEach(function (chip) {
        chip.addEventListener('click', function (event) {
            if (event.ctrlKey || event.metaKey || event.shiftKey) return; // opening in a new tab: allow it
            event.preventDefault();
            categorySelect.value = chip.dataset.categoryId; // keep the sidebar dropdown in step
            syncChips();
            loadResults(true);
        });
    });

    // "Clear filters" links (also the one in the empty state, which is added later, so we listen on the page)
    document.addEventListener('click', function (event) {
        const link = event.target.closest('.js-clear-all');
        if (!link) return;
        event.preventDefault();

        // empty every box and reset the dropdowns
        form.querySelectorAll('input').forEach(function (field) { field.value = ''; });
        categorySelect.value = '';
        sortSelect.value = 'newest';

        updateClearButton();
        hideSuggestions();
        clearTimeout(typingTimer);
        loadResults(true);
    });

    // clicking anywhere outside the search box closes the dropdown
    document.addEventListener('click', function (event) {
        if (!event.target.closest('.sc-search-field')) hideSuggestions();
    });
})();

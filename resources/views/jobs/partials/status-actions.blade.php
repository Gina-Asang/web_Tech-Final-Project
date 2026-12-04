{{-- The Publish / Close / Reopen buttons for one job. Used on the edit page and the job details page (for the owner).
     Needs: $job. Optional: $size ('sm' for small buttons).

     Each button is its OWN tiny form, because:
       - changing data must be POST (never a plain link, which browsers and search engines may open by themselves),
       - @csrf adds the secret token so another website can't press the button for you,
       - @method('PATCH') adds a hidden field _method=PATCH, so Laravel matches Route::patch('/jobs/{opportunity}/status').
     $job->availableActions() only gives the buttons that make sense now (a draft only gets "Publish").
     The server checks again in OpportunityController@updateStatus, in case someone edits the HTML. --}}
@foreach ($job->availableActions() as $actionName => $action)
    <form method="POST" action="{{ route('jobs.status', $job) }}" class="d-inline">
        @csrf
        @method('PATCH')
        <input type="hidden" name="action" value="{{ $actionName }}">
        {{-- "close" is shown in red-outline (a "stop" action); publish/reopen in teal --}}
        <button type="submit"
                class="btn {{ ($size ?? '') === 'sm' ? 'btn-sm' : '' }} {{ $actionName === 'close' ? 'btn-outline-danger' : 'btn-teal' }}">
            {{ $action['label'] }}
        </button>
    </form>
@endforeach

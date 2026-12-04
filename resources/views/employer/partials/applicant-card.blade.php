{{-- One applicant on the Manage Applicants page.
     Used by the page AND by ApplicantController's JSON answers (the script swaps the whole card for the new one),
     so the card after an update looks exactly like a freshly loaded one.
     Needs: $application (with applicant and statusHistory loaded). EMPLOYER ONLY: it shows the private notes. --}}
@php
    $applicant = $application->applicant;
    // the statuses the employer may move this application to next (e.g. submitted -> under_review / shortlisted / rejected)
    $nextStatuses = \App\Models\Application::EMPLOYER_TRANSITIONS[$application->status] ?? [];
@endphp

{{-- id = "applicant-5": the script finds the card by this id to replace it --}}
<article class="card sc-job-row mb-3" id="applicant-{{ $application->id }}">
    <div class="card-body p-3 p-md-4">

        {{-- ===== WHO + STATUS ===== --}}
        <div class="d-flex flex-column flex-sm-row gap-2 justify-content-between mb-2">
            <div class="min-w-0">
                <h2 class="h6 fw-bold text-navy mb-1 sc-wrap">{{ $applicant->name }}</h2>
                {{-- mailto: opens their email app; tel: lets a phone call the number --}}
                <p class="small mb-0 sc-wrap">
                    <a href="mailto:{{ $applicant->email }}" class="text-teal">{{ $applicant->email }}</a>
                    @if ($applicant->phone)
                        · <a href="tel:{{ $applicant->phone }}" class="text-teal">{{ $applicant->phone }}</a>
                    @endif
                </p>
            </div>
            <div>
                <span class="badge {{ $application->statusColour() }} fs-6 fw-semibold">{{ $application->statusLabel() }}</span>
            </div>
        </div>
        <p class="small text-muted mb-3">Applied {{ $application->created_at->format('j M Y, H:i') }}</p>

        {{-- ===== BUTTONS: CV, cover letter, timeline ===== --}}
        <div class="d-flex flex-wrap gap-2 mb-3">
            {{-- the CV goes through the protected download route (it checks this employer owns the job) --}}
            <a href="{{ route('applications.cv', $application) }}" class="btn btn-sm btn-teal">
                <i class="bi bi-file-earmark-pdf me-1"></i> Download CV
            </a>
            @if (filled($application->cover_letter))
                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse"
                        data-bs-target="#letter-{{ $application->id }}" aria-expanded="false" aria-controls="letter-{{ $application->id }}">
                    <i class="bi bi-envelope-paper me-1"></i> Cover letter
                </button>
            @endif
            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse"
                    data-bs-target="#timeline-{{ $application->id }}" aria-expanded="false" aria-controls="timeline-{{ $application->id }}">
                <i class="bi bi-clock-history me-1"></i> Timeline
            </button>
        </div>

        @if (filled($application->cover_letter))
            <div class="collapse" id="letter-{{ $application->id }}">
                {{-- e() escapes the applicant's text first (so typed HTML can't run), nl2br keeps their line breaks --}}
                <div class="p-3 mb-3 bg-light rounded small sc-wrap">{!! nl2br(e($application->cover_letter)) !!}</div>
            </div>
        @endif
        <div class="collapse" id="timeline-{{ $application->id }}">
            <div class="p-3 mb-3 bg-light rounded">
                @include('applications.partials.timeline', ['history' => $application->statusHistory])
            </div>
        </div>

        <div class="row g-3 pt-3 border-top">

            {{-- ===== CHANGE STATUS =====
                 A real form (works without JavaScript). class "js-ajax-form" tells manage-applicants.js to send it
                 with Fetch instead, so the page doesn't reload. --}}
            <div class="col-md-5">
                @if (count($nextStatuses) > 0)
                    <form method="POST" action="{{ route('applicants.status', $application) }}" class="js-ajax-form">
                        @csrf
                        @method('PATCH')
                        <label for="status-{{ $application->id }}" class="form-label small fw-semibold">Move to</label>
                        <div class="input-group input-group-sm">
                            <select name="status" id="status-{{ $application->id }}" class="form-select" required>
                                {{-- ONLY the allowed next steps are offered; the server checks again anyway --}}
                                @foreach ($nextStatuses as $next)
                                    <option value="{{ $next }}">{{ \App\Models\Application::STATUSES[$next] }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-teal">Update</button>
                        </div>
                    </form>
                @else
                    {{-- hired / rejected / withdrawn are final: nothing more can change --}}
                    <p class="small text-muted mb-0"><i class="bi bi-lock me-1"></i>Final status. No further changes.</p>
                @endif
            </div>

            {{-- ===== PRIVATE NOTES ===== --}}
            <div class="col-md-7">
                <form method="POST" action="{{ route('applicants.notes', $application) }}" class="js-ajax-form">
                    @csrf
                    @method('PATCH')
                    <label for="notes-{{ $application->id }}" class="form-label small fw-semibold">
                        Private notes <span class="fw-normal text-muted">(the applicant never sees these)</span>
                    </label>
                    <textarea name="employer_notes" id="notes-{{ $application->id }}" rows="2" maxlength="2000"
                              class="form-control form-control-sm mb-2"
                              placeholder="e.g. Good portfolio, call on Monday">{{ $application->employer_notes }}</textarea>
                    <button type="submit" class="btn btn-sm btn-outline-teal">Save notes</button>
                </form>
            </div>
        </div>
    </div>
</article>

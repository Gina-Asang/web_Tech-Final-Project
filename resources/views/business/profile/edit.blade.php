@extends('layouts.services')

@section('title', 'Organisation profile | SkillConnect')

@section('content')
<div class="container py-4 py-lg-5" style="max-width: 1000px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="small text-teal fw-bold text-uppercase mb-1">Business workspace</p>
            <h1 class="h2 fw-bold text-navy mb-1">Organisation profile</h1>
            <p class="text-muted mb-0">Keep your business contact and organisation information up to date.</p>
        </div>
        <a href="{{ route('dashboard.business') }}" class="btn btn-outline-teal">Back to dashboard</a>
    </div>

    <section class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 p-md-5">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">Please review the highlighted information. No changes were saved.</div>
            @endif
            @unless ($extendedProfileAvailable)
                <div class="alert alert-info" role="status">
                    Website, address, social links, operating hours and years in operation will be available after the pending profile schema update.
                </div>
            @endunless
            @php($logoUrl = $businessProfile?->logoUrl())
            <form method="POST" action="{{ route('business.profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="mb-4">
                    <label for="logo" class="form-label fw-semibold">Organisation logo <span class="text-muted fw-normal">(optional)</span></label>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Current organisation logo" class="rounded-3" style="width: 84px;height:84px;object-fit:cover;">
                        @else
                            <span class="sc-avatar rounded-3" style="width:84px;height:84px;font-size:1.5rem;">
                                {{ mb_strtoupper(mb_substr($businessProfile?->organisation_name ?: auth()->user()->name, 0, 1)) }}
                            </span>
                        @endif
                        <div class="flex-grow-1">
                            <input type="file" id="logo" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   class="form-control @error('logo') is-invalid @enderror">
                            <div class="form-text">JPG, PNG or WEBP; maximum 5 MB.</div>
                            @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($logoUrl)
                                <div class="form-check mt-2">
                                    <input type="checkbox" class="form-check-input" id="remove_logo" name="remove_logo" value="1">
                                    <label for="remove_logo" class="form-check-label small">Remove current logo</label>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    @foreach ([
                        'organisation_name' => ['Organisation name', 'text', $businessProfile?->organisation_name, true],
                        'industry' => ['Industry', 'text', $businessProfile?->industry, false],
                        'location' => ['City or region', 'text', $businessProfile?->location, false],
                        'address' => ['Street address', 'text', $businessProfile?->address, false],
                        'contact_email' => ['Business contact email', 'email', $businessProfile?->contact_email, false],
                        'contact_phone' => ['Business contact phone', 'tel', $businessProfile?->contact_phone, false],
                        'website' => ['Website', 'url', $businessProfile?->website, false],
                        'linkedin_url' => ['LinkedIn', 'url', $businessProfile?->linkedin_url, false],
                        'facebook_url' => ['Facebook', 'url', $businessProfile?->facebook_url, false],
                        'instagram_url' => ['Instagram', 'url', $businessProfile?->instagram_url, false],
                        'years_experience' => ['Years in operation', 'number', $businessProfile?->years_experience, false],
                    ] as $field => [$label, $type, $value, $required])
                        @if ($extendedProfileAvailable || ! in_array($field, ['address', 'website', 'linkedin_url', 'facebook_url', 'instagram_url', 'years_experience'], true))
                        <div class="col-md-6">
                            <label for="{{ $field }}" class="form-label fw-semibold">{{ $label }}</label>
                            <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}"
                                   value="{{ old($field, $value) }}" class="form-control @error($field) is-invalid @enderror"
                                   @if ($required) required @endif
                                   @if ($field === 'years_experience') min="0" max="100" @endif>
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @endif
                    @endforeach
                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">About the organisation</label>
                        <textarea id="description" name="description" rows="5" maxlength="5000"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="Describe your organisation and the work you do">{{ old('description', $businessProfile?->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if ($extendedProfileAvailable)
                    <div class="col-12">
                        <label for="operating_hours" class="form-label fw-semibold">Operating hours <span class="text-muted fw-normal">(optional)</span></label>
                        <textarea id="operating_hours" name="operating_hours" rows="3" maxlength="3000"
                                  class="form-control @error('operating_hours') is-invalid @enderror"
                                  placeholder="For example, Monday-Friday, 9am-5pm">{{ old('operating_hours', $businessProfile?->operating_hours) }}</textarea>
                        @error('operating_hours')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button class="btn btn-teal" type="submit">Save organisation profile</button>
                    <a href="{{ route('dashboard.business') }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

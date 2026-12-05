@extends('layouts.services')
@section('title', 'Request Service | SkillConnect')
@section('content')
<div class="container py-5" style="max-width:760px;">
    <a href="{{ route('services.show', $service->id) }}" class="text-teal text-decoration-none"><i class="bi bi-arrow-left"></i> Back to service</a>
    <div class="card border-0 shadow-sm rounded-4 mt-3"><div class="card-body p-4 p-md-5">
        <h1 class="h3 fw-bold text-navy">Request this service</h1>
        <p class="text-muted">You are requesting <strong>{{ $service->title }}</strong> from {{ $service->provider->name }}.</p>
        <div class="alert alert-info small">Your request will be marked as <strong>Pending</strong>. The service is not confirmed until the provider accepts it. No payment is collected through this form.</div>
        <form method="POST" action="{{ route('bookings.store', $service) }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
                <label for="requested_at" class="form-label fw-semibold">Preferred date and time</label>
                <input type="datetime-local" class="form-control" id="requested_at" name="requested_at" min="{{ now()->addMinute()->format('Y-m-d\\TH:i') }}" value="{{ old('requested_at') }}" required>
                @error('requested_at')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="location" class="form-label fw-semibold">Where do you need the service?</label>
                <input class="form-control" id="location" name="location" maxlength="255" value="{{ old('location') }}" placeholder="e.g. Madina, Accra" required>
                @error('location')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="mb-4">
                <label for="description" class="form-label fw-semibold">Tell the provider what you need (optional)</label>
                <textarea class="form-control" id="description" name="description" rows="4" maxlength="2000">{{ old('description') }}</textarea>
                @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="mb-4">
                <label for="reference_image" class="form-label fw-semibold">Reference image <span class="text-muted fw-normal">(optional)</span></label>
                <input type="file" class="form-control @error('reference_image') is-invalid @enderror"
                       id="reference_image" name="reference_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <div class="form-text">JPG, PNG or WEBP; maximum 5 MB. Only you and the provider can view this image.</div>
                @error('reference_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <img id="referenceImagePreview" class="img-thumbnail mt-3 d-none" alt="Selected reference image preview" style="max-height:220px;">
            </div>
            <button class="btn btn-teal"><i class="bi bi-send me-1"></i> Send request</button>
            <a href="{{ route('services.show', $service->id) }}" class="btn btn-light">Cancel</a>
        </form>
    </div></div>
</div>
@endsection
@push('scripts')
<script>
    (() => {
        const input = document.getElementById('reference_image');
        const preview = document.getElementById('referenceImagePreview');
        let previewUrl = null;
        input.addEventListener('change', () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            const file = input.files[0];
            if (!file) {
                preview.src = '';
                preview.classList.add('d-none');
                return;
            }

            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.classList.remove('d-none');
        });
    })();
</script>
@endpush

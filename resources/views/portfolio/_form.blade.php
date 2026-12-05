@php
    $hasExistingFile = $hasExistingFile ?? false;
    $isPublic = old('is_public', $portfolio->is_public ?? true);
    $currentPath = $portfolio->image_path ?? null;
    $imageExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    $currentIsImage = $currentPath
        && in_array(strtolower(pathinfo($currentPath, PATHINFO_EXTENSION)), $imageExtensions, true);
@endphp

<div class="mb-3">
    <label class="form-label fw-semibold" for="title">Title</label>
    <input class="form-control" id="title" name="title" value="{{ old('title', $portfolio->title ?? '') }}"
           maxlength="150" required>
    @error('title')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label fw-semibold" for="skill_category">Category <span class="text-muted fw-normal">(optional)</span></label>
    <input class="form-control" id="skill_category" name="skill_category"
           value="{{ old('skill_category', $portfolio->skill_category ?? '') }}" maxlength="100"
           placeholder="For example: Work photo, Award, Certificate, Design">
    @error('skill_category')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label fw-semibold" for="description">Description <span class="text-muted fw-normal">(optional)</span></label>
    <textarea class="form-control" id="description" name="description" rows="4" maxlength="3000">{{ old('description', $portfolio->description ?? '') }}</textarea>
    @error('description')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>

@if ($currentPath)
    <div class="card bg-light border-0 rounded-3 p-3 mb-3">
        <div class="small fw-semibold mb-2">Current file</div>
        @if ($currentIsImage)
            <a href="{{ $portfolio->fileUrl() }}" target="_blank" rel="noopener">
                <img src="{{ $portfolio->fileUrl() }}" alt="{{ $portfolio->title }}"
                     class="rounded-3" style="max-width:220px;max-height:180px;object-fit:cover;">
            </a>
        @else
            <a href="{{ $portfolio->fileUrl() }}" target="_blank" rel="noopener" class="btn btn-outline-teal btn-sm align-self-start">
                <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Open current document
            </a>
        @endif
    </div>
@endif

<div class="mb-3">
    <label class="form-label fw-semibold" for="file">Photo or document</label>
    <input class="form-control" type="file" id="file" name="file"
           accept=".jpg,.jpeg,.png,.webp,.pdf" @required(! $hasExistingFile)>
    <div class="form-text">JPG, PNG or WEBP photos up to 5 MB; PDF documents up to 10 MB.</div>
    @error('file')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>

<div class="form-check mb-4">
    <input type="hidden" name="is_public" value="0">
    <input class="form-check-input" type="checkbox" id="is_public" name="is_public" value="1"
           @checked((bool) $isPublic)>
    <label class="form-check-label fw-semibold" for="is_public">Share this item publicly</label>
    <div class="form-text">Private items are visible only to you while signed in.</div>
    @error('is_public')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>

@props(['item', 'manage' => false])

@php
    $itemPath = $item->getAttribute('document_path') ?: $item->image_path;
    $extension = strtolower(pathinfo($itemPath ?? '', PATHINFO_EXTENSION));
    $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true);
    $isDocument = $itemPath && ! $isImage;
@endphp

<article class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
    @if ($isImage)
        <a href="{{ $item->imageUrl() }}" target="_blank" rel="noopener"
           class="portfolio-preview-link" aria-label="Open {{ $item->title }}">
            <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}"
                 class="w-100 portfolio-item-preview" style="height:210px;object-fit:cover;" loading="lazy">
        </a>
    @elseif ($isDocument)
        <div class="portfolio-document-preview d-flex align-items-center justify-content-center" style="height:210px;">
            <i class="bi {{ $extension === 'pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark-text' }} display-4 text-teal" aria-hidden="true"></i>
        </div>
    @else
        <div class="portfolio-document-preview d-flex align-items-center justify-content-center" style="height:210px;">
            <i class="bi bi-image display-4 text-teal" aria-hidden="true"></i>
        </div>
    @endif

    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <h3 class="h6 fw-bold text-navy mb-0">{{ $item->title }}</h3>
            @if ($manage)
                <span class="badge {{ $item->is_public ? 'bg-success' : 'bg-secondary' }}">
                    {{ $item->is_public ? 'Public' : 'Private' }}
                </span>
            @endif
        </div>

        @if ($item->skill_category)
            <span class="badge sc-badge align-self-start mb-2">{{ $item->skill_category }}</span>
        @endif
        @if ($item->description)
            <p class="small text-muted mb-3">{{ $item->description }}</p>
        @endif

        @if ($isDocument)
            <div class="d-flex flex-wrap gap-2 mt-auto mb-3">
                <a href="{{ $item->fileUrl() }}" target="_blank" rel="noopener"
                   class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-eye me-1" aria-hidden="true"></i>Open file
                </a>
                <a href="{{ $item->fileUrl(true) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-download me-1" aria-hidden="true"></i>Download
                </a>
            </div>
        @endif

        @if ($manage)
            <div class="d-flex gap-2 mt-auto">
                <a href="{{ route('portfolio.edit', $item) }}" class="btn btn-outline-teal btn-sm">Edit</a>
                <form method="POST" action="{{ route('portfolio.destroy', $item) }}"
                      onsubmit="return confirm('Delete this portfolio item and its uploaded file?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                </form>
            </div>
        @endif
    </div>
</article>

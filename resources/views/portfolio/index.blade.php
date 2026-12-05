@extends('layouts.services')
@section('title', 'My Portfolio | SkillConnect')
@section('content')
<div class="container py-4 py-lg-5">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold text-navy mb-1">My portfolio</h1>
            <p class="text-muted mb-0">Share work photos, documents and awards in one gallery.</p>
        </div>
        <a href="{{ route('portfolio.create') }}" class="btn btn-teal">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add to work gallery
        </a>
    </div>

    <section>
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
            <div>
                <h2 class="h4 fw-bold text-navy mb-1">Work Gallery</h2>
                <p class="small text-muted mb-0">Upload photos of your work, supporting documents or awards.</p>
            </div>
        </div>

        @if ($workItems->isEmpty() && $serviceImages->isEmpty())
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <p class="text-muted mb-3">Your gallery is empty. Add a work photo, document or award to get started.</p>
                <a href="{{ route('portfolio.create') }}" class="btn btn-teal align-self-start">Add gallery item</a>
            </div>
        @else
            <div class="row g-3">
                @foreach ($workItems as $item)
                    <div class="col-sm-6 col-xl-4">
                        <x-portfolio-item-card :item="$item" :manage="true" />
                    </div>
                @endforeach

                @foreach ($serviceImages as $serviceImage)
                    <div class="col-sm-6 col-xl-4">
                        <article class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                            <img src="{{ $serviceImage->url() }}" alt="Work example for {{ $serviceImage->service->title }}"
                                 class="w-100" style="height:210px;object-fit:cover;" loading="lazy">
                            <div class="card-body">
                                <span class="small text-muted">Service photo</span>
                                <h3 class="h6 fw-semibold text-navy mb-0">{{ $serviceImage->service->title }}</h3>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            @if ($workItems->hasPages())
                <div class="mt-3">{{ $workItems->links() }}</div>
            @endif
            @if ($serviceImages->hasPages())
                <div class="mt-3">{{ $serviceImages->links() }}</div>
            @endif
        @endif
    </section>
</div>
@endsection

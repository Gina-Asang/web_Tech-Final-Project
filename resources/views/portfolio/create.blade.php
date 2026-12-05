@extends('layouts.services')
@section('title', 'Add to Work Gallery | SkillConnect')
@section('content')
<div class="container py-5" style="max-width:760px;">
    <a href="{{ route('portfolio.index') }}" class="text-teal text-decoration-none"><i class="bi bi-arrow-left"></i> My portfolio</a>
    <div class="card border-0 shadow-sm rounded-4 mt-3"><div class="card-body p-4 p-md-5">
        <h1 class="h3 fw-bold text-navy">Add to Work Gallery</h1>
        <p class="text-muted">Share a photo of your work, a professional document or an award.</p>
        <form method="POST" action="{{ route('portfolio.store') }}" enctype="multipart/form-data">
            @csrf
            @include('portfolio._form')
            <button class="btn btn-teal" type="submit">Save to gallery</button>
            <a href="{{ route('portfolio.index') }}" class="btn btn-light">Cancel</a>
        </form>
    </div></div>
</div>
@endsection

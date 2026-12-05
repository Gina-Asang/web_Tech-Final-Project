@extends('layouts.services')
@section('title', 'Edit Work Gallery Item | SkillConnect')
@section('content')
<div class="container py-5" style="max-width:760px;">
    <a href="{{ route('portfolio.index') }}" class="text-teal text-decoration-none"><i class="bi bi-arrow-left"></i> My portfolio</a>
    <div class="card border-0 shadow-sm rounded-4 mt-3"><div class="card-body p-4 p-md-5">
        <h1 class="h3 fw-bold text-navy">Edit Work Gallery Item</h1>
        <p class="text-muted">Update its title, category, description, file or visibility.</p>
        <form method="POST" action="{{ route('portfolio.update', $portfolio) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            @include('portfolio._form')
            <button class="btn btn-teal" type="submit">Save changes</button>
            <a href="{{ route('portfolio.index') }}" class="btn btn-light">Cancel</a>
        </form>
    </div></div>
</div>
@endsection

@extends('layouts.services')
@section('title', 'Notifications | SkillConnect')
@section('content')
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div><h1 class="h2 fw-bold text-navy mb-1">Notifications</h1><p class="text-muted mb-0">Updates about your service requests, job applications and account activity.</p></div>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf @method('PATCH')<button class="btn btn-outline-teal btn-sm">Mark all as read</button></form>
    </div>
    @forelse ($notifications as $notification)
        @php
            $meetingLink = null;
            if ($notification->title === 'Shortlisted for an interview'
                && preg_match('/^Meeting link:\s*(https?:\/\/\S+)$/m', $notification->message, $matches)) {
                $meetingLink = $matches[1];
            }
        @endphp
        <div class="card border-0 shadow-sm rounded-4 mb-3"><div class="card-body d-flex justify-content-between align-items-center gap-3">
            <div>
                <div class="fw-semibold text-navy">{{ $notification->title }} @if (!$notification->read_at)<span class="badge bg-success ms-1">New</span>@endif</div>
                <p class="text-muted mb-1">{{ $notification->message }}</p>
                @if ($meetingLink)
                    <a href="{{ $meetingLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-teal mb-2">
                        Open online meeting link
                    </a>
                @endif
                <span class="small text-muted">{{ $notification->created_at->format('d M Y, g:i A') }}</span>
            </div>
            @if (!$notification->read_at)
                <form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf @method('PATCH')<button class="btn btn-outline-teal btn-sm">Open</button></form>
            @elseif ($notification->link)
                <a href="{{ $notification->link }}" class="btn btn-light btn-sm">View</a>
            @endif
        </div></div>
    @empty
        <div class="card border-0 shadow-sm rounded-4 text-center p-5"><i class="bi bi-bell display-4 text-teal"></i><h2 class="h5 fw-bold text-navy mt-3">You're all caught up</h2><p class="text-muted mb-0">New booking and application updates will show here.</p></div>
    @endforelse
    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection

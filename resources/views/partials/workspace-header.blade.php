<header class="customer-topbar navbar navbar-expand bg-white border-bottom sticky-top">
    <div class="container-fluid px-3 px-lg-4">
        {{-- Desktop clicks collapse the sidebar; mobile clicks open it as a Bootstrap offcanvas. --}}
        <button class="btn btn-link text-navy me-2 p-1 workspace-sidebar-toggle" type="button"
                id="workspaceSidebarToggle" aria-controls="customerSidebar"
                aria-expanded="true" aria-label="Collapse navigation" title="Collapse navigation">
            <i class="bi bi-list fs-3" aria-hidden="true"></i>
        </button>

        <a class="navbar-brand fw-bold text-navy d-flex align-items-center gap-2 me-auto"
           href="{{ route(auth()->user()->homeRouteName()) }}">
            <span class="brand-mark"><i class="bi bi-people-fill"></i></span>
            <span>SkillConnect</span>
        </a>

        <div class="d-flex align-items-center gap-2 gap-sm-3">
            @include('partials.theme-toggle')
            @php
                // The authenticated user's relationship keeps the header count scoped to that account.
                $unreadCount = auth()->user()->platformNotifications()->whereNull('read_at')->count();
                $headerPhoto = auth()->user()->isBusiness()
                    ? auth()->user()->businessProfile?->logoUrl()
                    : auth()->user()->individualProfile?->photoUrl();
            @endphp
            <a href="{{ route('notifications.index') }}"
               class="btn btn-light position-relative rounded-circle topbar-icon"
               aria-label="Notifications{{ $unreadCount ? ', ' . $unreadCount . ' unread' : '' }}">
                <i class="bi bi-bell" aria-hidden="true"></i>
                @if ($unreadCount > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        {{ $unreadCount }}
                    </span>
                @endif
            </a>

            <div class="dropdown">
                <button class="btn account-menu d-flex align-items-center gap-2 dropdown-toggle"
                        type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    @if ($headerPhoto)
                        <img src="{{ $headerPhoto }}" class="account-avatar" alt=""
                             style="object-fit:cover;">
                    @else
                        <span class="account-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    @endif
                    <span class="d-none d-md-inline text-start">
                        <span class="d-block fw-semibold text-navy">{{ auth()->user()->name }}</span>
                        <span class="d-block small text-muted">
                            {{ auth()->user()->isBusiness() ? 'Business account' : (auth()->user()->offersServices() ? 'Service Provider' : 'Individual account') }}
                        </span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                    @if (auth()->user()->isBusiness())
                        <li><a class="dropdown-item" href="{{ route('dashboard.business') }}"><i class="bi bi-building me-2"></i>Business dashboard</a></li>
                        <li><a class="dropdown-item" href="{{ route('business.jobs.index') }}"><i class="bi bi-briefcase me-2"></i>Manage opportunities</a></li>
                        <li><a class="dropdown-item" href="{{ route('business.profile.edit') }}"><i class="bi bi-person-vcard me-2"></i>Organisation profile</a></li>
                    @else
                        <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>My profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-pencil me-2"></i>Edit profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('services.create') }}"><i class="bi bi-plus-lg me-2"></i>Post a service</a></li>
                        <li><a class="dropdown-item" href="{{ route('my-services.index') }}"><i class="bi bi-briefcase me-2"></i>My services</a></li>
                    @endif
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item text-danger" type="submit">
                                <i class="bi bi-box-arrow-right me-2"></i>Log out
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>

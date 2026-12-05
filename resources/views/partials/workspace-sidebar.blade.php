<div class="offcanvas-header d-lg-none border-bottom">
    <h2 class="offcanvas-title h6 fw-bold text-navy" id="customerSidebarLabel">Menu</h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
            data-bs-target="#customerSidebar" aria-label="Close navigation"></button>
</div>
<div class="offcanvas-body p-3 p-lg-4">
    @if (auth()->user()->offersServices())
        <nav class="workspace-nav" aria-label="Service provider navigation">
            <span class="nav-section-label">WORKSPACE</span>
            <a class="workspace-link {{ request()->routeIs('dashboard.provider') ? 'active' : '' }}"
               href="{{ route('dashboard.provider') }}" aria-label="Dashboard" title="Dashboard"
               @if (request()->routeIs('dashboard.provider')) aria-current="page" @endif>
                <i class="bi bi-grid-1x2" aria-hidden="true"></i><span>Dashboard</span>
            </a>
            <a class="workspace-link {{ request()->routeIs('my-services.*', 'services.create', 'services.edit', 'services.show') ? 'active' : '' }}"
               href="{{ route('my-services.index') }}" aria-label="My Services" title="My Services"
               @if (request()->routeIs('my-services.*', 'services.create', 'services.edit', 'services.show')) aria-current="page" @endif>
                <i class="bi bi-tools" aria-hidden="true"></i><span>My Services</span>
            </a>
            <a class="workspace-link {{ request()->routeIs('portfolio.*') ? 'active' : '' }}"
               href="{{ route('portfolio.index') }}" aria-label="Portfolio" title="Portfolio"
               @if (request()->routeIs('portfolio.*')) aria-current="page" @endif>
                <i class="bi bi-images" aria-hidden="true"></i><span>Portfolio</span>
            </a>
            <a class="workspace-link {{ request()->routeIs('bookings.*') ? 'active' : '' }}"
               href="{{ route('bookings.index') }}" aria-label="Bookings" title="Bookings"
               @if (request()->routeIs('bookings.*')) aria-current="page" @endif>
                <i class="bi bi-calendar-check" aria-hidden="true"></i><span>Bookings</span>
            </a>
        </nav>
    @elseif (auth()->user()->isBusiness())
        @php($sidebarUnreadCount = auth()->user()->platformNotifications()->whereNull('read_at')->count())
        <nav class="workspace-nav" aria-label="Business workspace navigation">
            <span class="nav-section-label">WORKSPACE</span>
            <a class="workspace-link {{ request()->routeIs('dashboard.business') ? 'active' : '' }}"
               href="{{ route('dashboard.business') }}" @if (request()->routeIs('dashboard.business')) aria-current="page" @endif>
                <i class="bi bi-grid-1x2" aria-hidden="true"></i><span>Dashboard</span>
            </a>
            <a class="workspace-link {{ request()->routeIs('business.jobs.*') && ! request()->routeIs('business.jobs.applications') ? 'active' : '' }}"
               href="{{ route('business.jobs.index') }}"
               @if (request()->routeIs('business.jobs.*') && ! request()->routeIs('business.jobs.applications')) aria-current="page" @endif>
                <i class="bi bi-briefcase" aria-hidden="true"></i><span>Job postings</span>
            </a>
            <a class="workspace-link {{ request()->routeIs('business.applications.*') || request()->routeIs('business.jobs.applications') ? 'active' : '' }}"
               href="{{ route('business.applications.index') }}"
               @if (request()->routeIs('business.applications.*') || request()->routeIs('business.jobs.applications')) aria-current="page" @endif>
                <i class="bi bi-people" aria-hidden="true"></i><span>Applicants</span>
            </a>

            <span class="nav-section-label mt-4">ACCOUNT</span>
            <a class="workspace-link {{ request()->routeIs('business.profile.*') ? 'active' : '' }}"
               href="{{ route('business.profile.edit') }}" @if (request()->routeIs('business.profile.*')) aria-current="page" @endif>
                <i class="bi bi-building" aria-hidden="true"></i><span>Organisation profile</span>
            </a>
            <a class="workspace-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}"
               href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                <i class="bi bi-bell" aria-hidden="true"></i><span>Notifications</span>
                @if ($sidebarUnreadCount > 0)
                    <small class="notification-count">{{ $sidebarUnreadCount }}</small>
                @endif
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button class="workspace-link logout-link w-100 border-0 bg-transparent text-start"
                        type="submit" aria-label="Log out">
                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Log out</span>
                </button>
            </form>
        </nav>
    @else
        @php($sidebarUnreadCount = auth()->user()->platformNotifications()->whereNull('read_at')->count())
        <nav class="workspace-nav" aria-label="Individual account navigation">
            <span class="nav-section-label">WORKSPACE</span>
            <a class="workspace-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
               href="{{ route('dashboard') }}" aria-label="Dashboard" title="Dashboard"
               @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <i class="bi bi-grid-1x2" aria-hidden="true"></i><span>Dashboard</span>
            </a>
            <a class="workspace-link {{ request()->routeIs('profile.*') ? 'active' : '' }}"
               href="{{ route('profile.edit') }}" aria-label="My Profile" title="My Profile"
               @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                <i class="bi bi-person" aria-hidden="true"></i><span>My Profile</span>
            </a>
            <a class="workspace-link {{ request()->routeIs('services.index') ? 'active' : '' }}"
               href="{{ route('services.index') }}" aria-label="Browse Services" title="Browse Services"
               @if (request()->routeIs('services.index')) aria-current="page" @endif>
                <i class="bi bi-search" aria-hidden="true"></i><span>Browse Services</span>
            </a>
            <a class="workspace-link {{ request()->routeIs('bookings.*') ? 'active' : '' }}"
               href="{{ route('bookings.index') }}" aria-label="My Bookings" title="My Bookings"
               @if (request()->routeIs('bookings.*')) aria-current="page" @endif>
                <i class="bi bi-calendar-check" aria-hidden="true"></i><span>My Bookings</span>
            </a>

            <span class="nav-section-label mt-4">CAREER</span>
            <a class="workspace-link {{ request()->routeIs('opportunities.*') ? 'active' : '' }}"
               href="{{ route('opportunities.index') }}" @if (request()->routeIs('opportunities.*')) aria-current="page" @endif>
                <i class="bi bi-briefcase" aria-hidden="true"></i><span>Jobs &amp; Opportunities</span>
            </a>
            <a class="workspace-link {{ request()->routeIs('applications.*') ? 'active' : '' }}"
               href="{{ route('applications.index') }}" @if (request()->routeIs('applications.*')) aria-current="page" @endif>
                <i class="bi bi-file-earmark-person" aria-hidden="true"></i><span>My Applications</span>
            </a>

            <span class="nav-section-label mt-4">ACCOUNT</span>
            <a class="workspace-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}"
               href="{{ route('notifications.index') }}" aria-label="Notifications" title="Notifications"
               @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                <i class="bi bi-bell" aria-hidden="true"></i><span>Notifications</span>
                @if ($sidebarUnreadCount > 0)
                    <small class="notification-count">{{ $sidebarUnreadCount }}</small>
                @endif
            </a>
            <span class="workspace-link is-disabled" aria-disabled="true" aria-label="Settings, unavailable"
                  title="Settings are not available yet">
                <i class="bi bi-gear" aria-hidden="true"></i><span>Settings</span>
            </span>
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button class="workspace-link logout-link w-100 border-0 bg-transparent text-start"
                        type="submit" aria-label="Logout" title="Logout">
                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Logout</span>
                </button>
            </form>
        </nav>
    @endif
</div>

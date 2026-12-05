<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="{{ asset('js/theme.js') }}"></script>
    <title>@yield('title', 'SkillConnect')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/customer-dashboard.css') }}" rel="stylesheet">
    @stack('styles')
    <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
</head>
<body>
    @include('partials.workspace-header')

    <div class="customer-workspace">
        <aside class="offcanvas-lg offcanvas-start customer-sidebar" tabindex="-1"
               id="customerSidebar" aria-labelledby="customerSidebarLabel">
            @include('partials.workspace-sidebar')
        </aside>

        <main class="customer-main">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if ($errors->has('profile'))
                <div class="alert alert-danger" role="alert">{{ $errors->first('profile') }}</div>
            @endif
            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/workspace-sidebar.js') }}"></script>
    @stack('scripts')
</body>
</html>

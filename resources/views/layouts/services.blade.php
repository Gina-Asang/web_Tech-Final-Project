{{-- TEMPORARY layout for the Services pages. Switch to layouts.app once the main layout exists. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1"> {{-- works on phones --}}
    <title>@yield('title', 'SkillConnect')</title> {{-- page title, set by each page --}}

    {{-- Bootstrap 5 from a CDN --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- our brand colours --}}
    <style>
        :root {
            --sc-navy: #0B2545; /* navy */
            --sc-teal: #0E7C74; /* teal */
        }
        .bg-navy { background-color: var(--sc-navy) !important; }
        .text-navy { color: var(--sc-navy) !important; }
        .text-teal { color: var(--sc-teal) !important; }
        .btn-teal { background-color: var(--sc-teal); border-color: var(--sc-teal); color: #fff; }
        .btn-teal:hover { background-color: #0a5f59; border-color: #0a5f59; color: #fff; }
        .btn-outline-teal { border-color: var(--sc-teal); color: var(--sc-teal); }
        .btn-outline-teal:hover { background-color: var(--sc-teal); color: #fff; }
    </style>
</head>
<body class="bg-light">

    {{-- top bar --}}
    <nav class="navbar navbar-dark bg-navy">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ url('/') }}">SkillConnect</a>
            <a class="nav-link text-white" href="{{ route('services.index') }}">Browse Services</a>
        </div>
    </nav>

    {{-- each page's content goes here --}}
    <main class="py-4">
        @yield('content')
    </main>

    {{-- Bootstrap's JavaScript --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

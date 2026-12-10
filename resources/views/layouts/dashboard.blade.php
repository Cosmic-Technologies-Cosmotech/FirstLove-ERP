<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Overview | First Love Arusha</title>
    @vite(['resources/css/app.css', 'resources/js/dashboard.js'])
</head>
<body class="db-page">
    <a class="db-skip" href="#dashboard-main">Skip to dashboard</a>
    <aside class="db-sidebar">
        <a class="db-brand" href="{{ route('welcome') }}"><img src="{{ asset('images/login_logo.png') }}" alt="" width="42" height="42"><span>First Love<small>ARUSHA</small></span></a>
        <p class="db-nav-caption">{{ $isAdmin ? 'CHURCH MANAGEMENT' : 'YOUR BACENTA' }}</p>
        <nav aria-label="Main navigation">@include('dashboard.navigation')</nav>
        <div class="db-sidebar-message"><x-dashboard-icon name="heart"/><p>One family.<br>One purpose.</p><span>Every person matters.</span></div>
        <p class="db-sidebar-footer">First Love Arusha &copy; {{ $today->year }}</p>
    </aside>

    <div class="db-workspace">
        <header class="db-topbar">
            <details class="db-mobile-navigation">
                <summary aria-label="Toggle navigation"><x-dashboard-icon name="menu"/></summary>
                <nav aria-label="Mobile navigation">@include('dashboard.navigation')</nav>
            </details>
            <div class="db-breadcrumb"><span>First Love Arusha</span><span aria-hidden="true">/</span><strong>Overview</strong></div>
            <div class="db-account"><span class="db-avatar">{{ mb_strtoupper(mb_substr($viewer, 0, 1)) }}</span><div><strong>{{ $viewer }}</strong><span>{{ $isAdmin ? 'Administrator' : 'Bacenta account' }}</span></div></div>
        </header>
        <main id="dashboard-main" class="db-main" tabindex="-1">@yield('content')</main>
        <footer class="db-footer"><span>First Love Arusha</span><span>Serving our church family, together. <span aria-hidden="true">♡</span></span></footer>
    </div>
</body>
</html>

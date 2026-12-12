@php
    $shellIsSonta = request()->is('sonta/*');
    $shellIsAdmin = Auth::guard('web')->check() && !request()->is('bacenta/*') && !$shellIsSonta;
    $shellUser = Auth::guard($shellIsSonta ? 'sonta' : ($shellIsAdmin ? 'web' : 'bacenta'))->user();
    $shellViewer = $shellIsSonta ? ($shellUser?->name ?? 'Sonta') : ($shellIsAdmin ? ($shellUser?->name ?? 'Administrator') : ($shellUser?->bacenta_name ?? 'Bacenta'));
    $shellTitle = trim($__env->yieldContent('title')) ?: ($pageTitle ?? (request()->routeIs('profile.*') ? 'My profile' : 'Overview'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $shellTitle }} | First Love Arusha</title>
    @include('layouts.favicon')
    @hasSection('modern')
    @else
        @vite(['resources/css/main.css', 'resources/js/main.min.js'])
        <link rel="stylesheet" href="https://cdn.materialdesignicons.com/4.9.95/css/materialdesignicons.min.css">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/dashboard.js', 'resources/js/workspace.js'])
    @stack('styles')
</head>
<body class="db-page">
    <a class="db-skip" href="#dashboard-main">Skip to page content</a>
    <aside class="db-sidebar">
        <a class="db-brand" href="{{ route('welcome') }}"><img src="{{ asset('images/login_logo.png') }}" alt="" width="42" height="42"><span>First Love<small>ARUSHA</small></span></a>
        <p class="db-nav-caption">{{ $shellIsSonta ? 'YOUR SONTA' : ($shellIsAdmin ? 'CHURCH MANAGEMENT' : 'YOUR BACENTA') }}</p>
        <nav aria-label="Main navigation">@include('dashboard.navigation')</nav>
        <div class="db-sidebar-message"><x-dashboard-icon name="heart"/><p>One family.<br>One purpose.</p><span>Every person matters.</span></div>
        <p class="db-sidebar-footer">First Love Arusha &copy; {{ now()->year }}</p>
    </aside>
    <div class="db-workspace">
        <header class="db-topbar">
            <details class="db-mobile-navigation">
                <summary aria-label="Toggle navigation"><x-dashboard-icon name="menu"/></summary>
                <nav aria-label="Mobile navigation">@include('dashboard.navigation')</nav>
            </details>
            <div class="db-breadcrumb"><span>First Love Arusha</span><span aria-hidden="true">/</span><strong>{{ $shellTitle }}</strong></div>
            <div class="db-account"><span class="db-avatar">{{ mb_strtoupper(mb_substr($shellViewer, 0, 1)) }}</span><div><strong>{{ $shellViewer }}</strong><span>{{ $shellIsSonta ? 'Sonta account' : ($shellIsAdmin ? 'Administrator' : 'Bacenta account') }}</span></div></div>
        </header>
        <main id="dashboard-main" class="db-main @hasSection('modern') @else legacy-content @endif" tabindex="-1">
            @if (session('success'))
                <div class="fl-notice fl-notice-success" role="status"><x-dashboard-icon name="check"/><span>{{ session('success') }}</span></div>
            @endif
            @yield('content')
            {{ $slot ?? '' }}
        </main>
        <footer class="db-footer"><span>First Love Arusha</span><span>SSMG · SSSHABBIE SHEPHERDING MUUSSSTTT GO. Every person known, every story shepherded. <span aria-hidden="true">♡</span></span></footer>
    </div>
    @stack('scripts')
@include('components.page-guide')
@include('components.page-loader')
</body>
</html>

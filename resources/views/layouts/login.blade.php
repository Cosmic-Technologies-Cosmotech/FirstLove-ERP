@extends('layouts.landing')

@section('content')
<div class="welcome-page login-page">
    <a class="welcome-skip" href="#login-form">Skip to sign in</a>

    <header class="welcome-header">
        <a class="welcome-brand" href="{{ route('welcome') }}" aria-label="First Love Arusha home">
            <span class="welcome-brand-mark"><img src="{{ asset('images/login_logo.png') }}" alt="" width="48" height="48"></span>
            <span class="welcome-brand-name">First Love<span>ARUSHA</span></span>
        </a>
        <a class="login-home" href="{{ route('welcome') }}"><span aria-hidden="true">←</span> Back to home</a>
    </header>

    <main class="login-main">
        <aside class="login-story" aria-label="Our church family">
            <img class="login-story-image" src="@yield('login-image')" alt="@yield('login-image-alt')" width="2048" height="@yield('login-image-height', '1365')" fetchpriority="high">
            <div class="login-story-shade" aria-hidden="true"></div>
            <div class="login-story-top">
                <span class="welcome-photo-label"><span aria-hidden="true"></span> @yield('login-photo-label')</span>
                <svg class="welcome-story-star" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M24 2v44M2 24h44M8.5 8.5l31 31M8.5 39.5l31-31"/></svg>
            </div>
            <div class="login-story-copy">
                <p class="welcome-story-kicker">@yield('login-story-kicker')</p>
                <h2>@yield('login-story-title')</h2>
                <p class="login-story-description">@yield('login-story-description')</p>
                <div class="welcome-story-rule" aria-hidden="true"></div>
                <span class="welcome-story-signature">One family. One purpose. First Love.</span>
            </div>
        </aside>

        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-portal-caption">YOUR SPACE TO SERVE</div>
            <nav class="login-portals" aria-label="Choose your login portal">
                <a href="{{ route('login') }}" class="@yield('admin-tab-class')" aria-current="@yield('admin-current', 'false')"><x-dashboard-icon name="home"/><span>Admin</span></a>
                <a href="{{ route('bacenta.login') }}" class="@yield('bacenta-tab-class')" aria-current="@yield('bacenta-current', 'false')"><x-dashboard-icon name="groups"/><span>Bacenta</span></a>
                <a href="{{ route('sonta.login') }}" class="@yield('sonta-tab-class')" aria-current="@yield('sonta-current', 'false')"><x-dashboard-icon name="heart"/><span>Sonta</span></a>
            </nav>

            <div class="login-heading">
                <p class="welcome-eyebrow"><span aria-hidden="true"></span> @yield('login-eyebrow')</p>
                <h1 id="login-title">Welcome back.</h1>
                <p>@yield('login-introduction')</p>
            </div>

            @if (session('status'))
                <div class="login-status" role="status">{{ session('status') }}</div>
            @endif

            @yield('login-form')

            <div class="login-support">
                <span class="login-support-icon" aria-hidden="true">?</span>
                <p>@yield('login-help')</p>
            </div>
        </section>
    </main>

    <footer class="welcome-footer">
        <p>&copy; {{ now()->year }} First Love Arusha</p>
        <p>Serving our church family, together. <span aria-hidden="true">♡</span></p>
    </footer>
</div>
@vite('resources/js/login.js')
@endsection

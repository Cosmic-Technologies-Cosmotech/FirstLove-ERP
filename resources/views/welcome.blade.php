@extends('layouts.landing')

@section('title', 'Welcome | First Love Arusha')
@section('description', 'Welcome to First Love Arusha. Sign in to your admin or Bacenta account to care for our church family.')

@section('content')
<div class="welcome-page">
    <a class="welcome-skip" href="#login-options">Skip to login options</a>

    <header class="welcome-header">
        <a class="welcome-brand" href="{{ route('welcome') }}" aria-label="First Love Arusha home">
            <span class="welcome-brand-mark">
                <img src="{{ asset('images/login_logo.png') }}" alt="" width="48" height="48">
            </span>
            <span class="welcome-brand-name">First Love<span>ARUSHA</span></span>
        </a>

        <div class="welcome-header-right">
            <span class="welcome-location">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                Arusha, Tanzania
            </span>
            <a class="welcome-sign-in" href="#login-options">Sign in <span aria-hidden="true">↗</span></a>
        </div>
    </header>

    <main class="welcome-main">
        <div class="welcome-intro">
            <p class="welcome-eyebrow"><span aria-hidden="true"></span> A church. A family. A home.</p>
            <h1>One family.<br>One purpose.<br><em>First Love.</em></h1>
            <p class="welcome-description">We believe in Jesus, soul winning, and working for the Lord all day long. Together, we care for every person and help our church family grow.</p>

            <section class="welcome-access" id="login-options" aria-labelledby="welcome-access-title" tabindex="-1">
                <div class="welcome-access-heading">
                    <h2 id="welcome-access-title">Welcome back.</h2>
                    <p>Choose your space to get started.</p>
                </div>

                <div class="welcome-login-grid">
                    <a class="welcome-login-card welcome-login-admin" href="{{ route('login') }}" aria-labelledby="admin-login-title" aria-describedby="admin-login-description">
                        <span class="welcome-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3.5" y="3.5" width="6" height="6" rx="1.5"/><rect x="14.5" y="3.5" width="6" height="6" rx="1.5"/><rect x="3.5" y="14.5" width="6" height="6" rx="1.5"/><rect x="14.5" y="14.5" width="6" height="6" rx="1.5"/></svg>
                        </span>
                        <h3 id="admin-login-title">Admin Login</h3>
                        <p id="admin-login-description">Care for the church.<br>Manage members and services.</p>
                        <span class="welcome-card-action">Enter admin portal <span aria-hidden="true">↗</span></span>
                    </a>

                    <a class="welcome-login-card welcome-login-bacenta" href="{{ route('bacenta.login') }}" aria-labelledby="bacenta-login-title" aria-describedby="bacenta-login-description">
                        <span class="welcome-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="9" cy="7.5" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 4.7a3 3 0 0 1 0 5.6M18 12.5a5 5 0 0 1 3 4.6V20"/></svg>
                        </span>
                        <h3 id="bacenta-login-title">Bacenta Login</h3>
                        <p id="bacenta-login-description">Lead your community.<br>Connect members and attendance.</p>
                        <span class="welcome-card-action">Enter Bacenta portal <span aria-hidden="true">↗</span></span>
                    </a>
                    <a class="welcome-login-card welcome-login-sonta" href="{{ route('sonta.login') }}" aria-labelledby="sonta-login-title" aria-describedby="sonta-login-description">
                        <span class="welcome-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="9" cy="7.5" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 4.7a3 3 0 0 1 0 5.6M18 12.5a5 5 0 0 1 3 4.6V20"/></svg>
                        </span>
                        <h3 id="sonta-login-title">Sonta Login</h3>
                        <p id="sonta-login-description">Lead your community.<br>Know your team and record ministry.</p>
                        <span class="welcome-card-action">Enter Sonta portal <span aria-hidden="true">↗</span></span>
                    </a>
                </div>

                <p class="welcome-help">Need help signing in? Please contact your church administrator.</p>
            </section>
        </div>

        <aside class="welcome-story" aria-label="Our church community">
            <img class="welcome-story-image" src="{{ asset('images/church1.jpg') }}" alt="A congregation gathered together for a First Love church service" width="2048" height="1365" fetchpriority="high">
            <div class="welcome-story-shade" aria-hidden="true"></div>

            <div class="welcome-story-top">
                <span class="welcome-photo-label"><span aria-hidden="true"></span> Life at First Love</span>
                <svg class="welcome-story-star" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M24 2v44M2 24h44M8.5 8.5l31 31M8.5 39.5l31-31"/></svg>
            </div>

            <div class="welcome-story-bottom">
                <p class="welcome-story-kicker">BETTER TOGETHER</p>
                <h2>A place to belong.<br>A purpose to live for.</h2>
                <p>Growing in faith. Serving with love.</p>
                <div class="welcome-story-rule" aria-hidden="true"></div>
                <span class="welcome-story-signature">This is First Love.</span>
            </div>
        </aside>
    </main>

    <footer class="welcome-footer">
        <p>&copy; {{ now()->year }} First Love Arusha</p>
        <p>Made for the people. Built on love. <span aria-hidden="true">♡</span></p>
    </footer>
</div>
@endsection

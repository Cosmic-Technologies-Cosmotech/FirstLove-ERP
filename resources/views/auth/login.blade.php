@extends('layouts.login')

@section('title', 'Admin Login | First Love Arusha')
@section('description', 'Sign in to the First Love Arusha admin portal.')
@section('login-image', asset('images/church5.jpg'))
@section('login-image-alt', 'A speaker ministering among the congregation at First Love')
@section('login-photo-label', 'Caring for our church')
@section('login-story-kicker', 'SERVE WITH PURPOSE')
@section('login-story-title')
    A little care.<br>A greater impact.
@endsection
@section('login-story-description', 'Behind every record is a person. Thank you for helping our church family thrive.')
@section('admin-tab-class', 'is-current')
@section('admin-current', 'page')
@section('login-eyebrow', 'Admin portal')
@section('login-introduction', 'Sign in to care for our members, coordinate services, and keep our church connected.')
@section('login-help', 'Need access to the admin portal? Please contact your church administrator.')

@section('login-form')
<form class="login-form" id="login-form" method="POST" action="{{ route('login') }}" tabindex="-1">
    @csrf

    <div class="login-field">
        <label for="email">Email address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required
            autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false"
            placeholder="you@example.com"
            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
            @error('email') aria-describedby="email-error" @enderror>
        @error('email')
            <p class="login-error" id="email-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    @include('auth.partials.login-password')

    <div class="login-form-options">
        <a href="{{ route('password.request') }}">Forgot your password?</a>
    </div>

    <button class="login-submit" type="submit">Sign in as Admin <span aria-hidden="true">↗</span></button>
    <p class="login-switch-note">Leading a Bacenta? <a href="{{ route('bacenta.login') }}">Sign in here <span aria-hidden="true">→</span></a></p>
</form>
@endsection

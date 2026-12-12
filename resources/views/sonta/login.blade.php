@extends('layouts.login')

@section('title', 'Sonta Login | First Love Arusha')
@section('description', 'Sign in to your First Love Arusha Sonta portal.')
@section('login-image', asset('images/church12.jpg'))
@section('login-image-height', '1774')
@section('login-image-alt', 'A member of the congregation worshipping with a raised hand')
@section('login-photo-label', 'Growing together in faith')
@section('login-story-kicker', 'LEAD WITH LOVE')
@section('login-story-title')
    Every person matters.<br>Every connection counts.
@endsection
@section('login-story-description', 'A simple welcome can make someone feel at home. Thank you for bringing your Sonta together.')
@section('sonta-tab-class', 'is-current')
@section('sonta-current', 'page')
@section('login-eyebrow', 'Sonta portal')
@section('login-introduction', 'Your community starts with you. Sign in to care for your members and record who ministered.')
@section('login-help', 'Forgot your password or username? Your church administrator can help you regain access.')

@section('login-form')
<form class="login-form" id="login-form" method="POST" action="{{ route('sonta.login') }}" tabindex="-1">
    @csrf

    <div class="login-field">
        <label for="username">Sonta username</label>
        <input id="username" type="text" name="username" value="{{ old('username') }}" required
            autocomplete="username" autocapitalize="none" spellcheck="false"
            placeholder="Enter your Sonta username"
            aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
            @error('username') aria-describedby="username-error" @enderror>
        @error('username')
            <p class="login-error" id="username-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    @include('auth.partials.login-password')

    <p class="login-account-note">Use the account details provided by your church administrator.</p>

    <button class="login-submit" type="submit">Sign in to Sonta <span aria-hidden="true">↗</span></button>
    <p class="login-switch-note">Church administrator? <a href="{{ route('login') }}">Sign in here <span aria-hidden="true">→</span></a></p>
</form>
@endsection

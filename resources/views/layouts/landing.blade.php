<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('layouts.favicon')
    <title>@yield('title', 'First Love Arusha')</title>
    <meta name="description" content="@yield('description', 'First Love Arusha church portal.')">
    @vite(['resources/css/app.css', 'resources/js/app.js']) <!-- Tailwind CSS -->
    <style>
        html { scroll-behavior: smooth; }
    </style>
</head>
<body class="overflow-x-hidden">

    @yield('content')

    <footer class="ssmg-public-note">SSMG · SSSHABBIE SHEPHERDING MUUSSSTTT GO. Every person known, every story shepherded.</footer>

@include('components.page-guide')
@include('components.page-loader')
</body>
</html>

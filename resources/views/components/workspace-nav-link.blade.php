@props(['route', 'icon', 'active' => false])
<a href="{{ route($route) }}" class="db-nav-link {{ $active ? 'is-current' : '' }}" @if($active) aria-current="page" @endif>
    <x-dashboard-icon :name="$icon"/> {{ $slot }}
    @if($active)<span class="db-nav-dot"></span>@endif
</a>

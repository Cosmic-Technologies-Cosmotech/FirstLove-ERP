@props(['name'])
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>
    @switch($name)
        @case('camera') <path d="M8 5 9.5 3h5L16 5h4a1 1 0 0 1 1 1v13H3V6a1 1 0 0 1 1-1Z"/><circle cx="12" cy="12" r="4"/> @break
        @case('edit') <path d="m15 4 5 5M4 20l5-1L21 7a2 2 0 0 0-5-5L4 14Z"/> @break
        @case('phone') <path d="M7 3H4a1 1 0 0 0-1 1c0 9.4 7.6 17 17 17a1 1 0 0 0 1-1v-3l-5-2-2 2a14 14 0 0 1-7-7l2-2Z"/> @break
        @case('message') <path d="M21 11.5A9 9 0 0 1 7.5 19.3L3 21l1.7-4.5A9 9 0 1 1 21 11.5Z"/><path d="M8 9h8M8 13h5"/> @break
        @case('home') <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z"/> @break
        @case('members') <circle cx="9" cy="7" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3m2-17a3 3 0 0 1 0 6m1 3a5 5 0 0 1 3 5v3"/> @break
        @case('groups') <path d="m3 10 9-7 9 7v11H3Zm6 11v-7h6v7M12 3v7m-3-3h6"/> @break
        @case('chart') <path d="M4 3v18h17M9 16v-4m5 4V8m5 8V5"/> @break
        @case('heart') <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18m-13 5h2m4 0h2"/> @break
        @case('bus') <rect x="4" y="3" width="16" height="16" rx="3"/><path d="M4 11h16M8 19v2m8-2v2M8 15h.01M16 15h.01M12 3v8"/> @break
        @case('arrow') <path d="M5 12h14m-5-5 5 5-5 5"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('logout') <path d="M9 4H4v16h5m6-12 4 4-4 4M9 12h10"/> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('check') <path d="m5 12 4 4L19 6"/> @break
        @case('gift') <rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13m0-13H8a2.5 2.5 0 1 1 2.4-3.2L12 8Zm0 0h4a2.5 2.5 0 1 0-2.4-3.2L12 8Z"/> @break
        @case('crown') <path d="m3 8 5 4 4-7 4 7 5-4-2 12H5L3 8Z"/><path d="M6 16h12M3 21h18"/> @break
    @endswitch
</svg>

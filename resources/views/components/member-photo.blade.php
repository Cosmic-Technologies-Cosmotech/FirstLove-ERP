@props(['member', 'alt' => '', 'lazy' => true])
<span class="member-photo-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->first_name, 0, 1).mb_substr($member->last_name, 0, 1)) }}</span>
@if($member->profile_picture)
    <img src="{{ asset($member->profile_picture) }}" alt="{{ $alt }}" @if($lazy) loading="lazy" @endif data-member-photo onerror="this.hidden=true" onload="this.hidden=false">
@endif

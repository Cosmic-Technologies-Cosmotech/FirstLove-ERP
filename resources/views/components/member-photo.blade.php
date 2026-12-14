@props(['member', 'alt' => '', 'lazy' => true])
<span class="member-photo-frame">
    <span class="member-photo-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->first_name, 0, 1).mb_substr($member->last_name, 0, 1)) }}</span>
    @if($member->profile_picture)
        <img src="{{ asset($member->profile_picture) }}" alt="{{ $alt }}" width="114" height="114" @if($lazy) loading="lazy" @endif decoding="async" data-member-photo onerror="this.hidden=true" onload="this.hidden=false">
    @endif
</span>
